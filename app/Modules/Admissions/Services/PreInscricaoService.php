<?php

namespace App\Modules\Admissions\Services;

use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\PreInscricao;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Communication\Services\NotificacaoService;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Services\AlunoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pré-inscrição online: o candidato submete os dados e os documentos na página pública da escola,
 * acompanha o pedido com um código, e a escola analisa, admite (dentro das vagas), coloca em lista
 * de espera ou rejeita, e por fim matricula o aluno.
 */
class PreInscricaoService
{
    public function __construct(
        private readonly AlunoService $alunos,
        private readonly AuditoriaService $auditoria,
        private readonly NotificacaoService $notificacoes,
    ) {}

    public function abertas(): bool
    {
        return Configuracao::valor('inscricoes_abertas') === '1';
    }

    /**
     * Classes aceites (vazio = todas, da 1.ª à 12.ª).
     *
     * @return list<int>
     */
    public function classes(): array
    {
        $lista = array_values(array_filter(array_map('intval', explode(',', (string) Configuracao::valor('inscricoes_classes')))));

        return $lista !== [] ? $lista : range(1, 12);
    }

    /**
     * @return array<int, int> vagas por classe (as classes sem limite não aparecem)
     */
    public function vagas(): array
    {
        $vagas = [];
        foreach (array_filter(explode(',', (string) Configuracao::valor('inscricoes_vagas'))) as $par) {
            [$classe, $quantidade] = array_map('intval', array_pad(explode(':', $par), 2, 0));
            $vagas[$classe] = $quantidade;
        }

        return $vagas;
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<UploadedFile>  $documentos
     *
     * @throws ValidationException
     */
    public function submeter(array $dados, array $documentos): PreInscricao
    {
        if (! $this->abertas()) {
            throw ValidationException::withMessages(['classe' => __('As pré-inscrições desta escola estão fechadas.')]);
        }

        if (! in_array((int) $dados['classe'], $this->classes(), true)) {
            throw ValidationException::withMessages(['classe' => __('A escola não aceita pré-inscrições para esta classe.')]);
        }

        $repetida = PreInscricao::query()->where('nome', $dados['nome'])->whereDate('data_nascimento', $dados['data_nascimento'])
            ->whereNotIn('estado', ['rejeitada'])->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['nome' => __('Já existe uma pré-inscrição para este candidato.')]);
        }

        return DB::transaction(function () use ($dados, $documentos) {
            $inscricao = PreInscricao::query()->create([
                ...$dados,
                'numero' => $this->proximoNumero(),
                'codigo' => $this->novoCodigo(),
                'estado' => 'submetida',
            ]);

            foreach ($documentos as $ficheiro) {
                $inscricao->documentos()->create([
                    'nome' => Str::limit($ficheiro->getClientOriginalName(), 200, ''),
                    'caminho' => $ficheiro->store('pre-inscricoes/'.$inscricao->escola_id),
                    'tamanho' => $ficheiro->getSize(),
                ]);
            }

            return $inscricao;
        });
    }

    /**
     * Posição na lista de espera da classe (por ordem de submissão), ou nula.
     */
    public function posicaoNaLista(PreInscricao $inscricao): ?int
    {
        if ($inscricao->estado !== 'lista_espera') {
            return null;
        }

        return PreInscricao::query()->where('classe', $inscricao->classe)->where('estado', 'lista_espera')
            ->where('created_at', '<=', $inscricao->created_at)->where('id', '<=', $inscricao->id)->count();
    }

    /**
     * Admitir respeita as vagas da classe; sem vaga, a candidatura vai para a lista de espera.
     *
     * @throws ValidationException
     */
    public function decidir(PreInscricao $inscricao, string $estado, ?string $notas, User $user): PreInscricao
    {
        if ($inscricao->estado === 'matriculada') {
            throw ValidationException::withMessages(['estado' => __('O candidato já foi matriculado.')]);
        }

        if ($estado === 'admitida' && ($limite = $this->vagas()[$inscricao->classe] ?? null) !== null) {
            $ocupadas = PreInscricao::query()->where('classe', $inscricao->classe)->whereIn('estado', ['admitida', 'matriculada'])->where('id', '!=', $inscricao->id)->count();
            if ($ocupadas >= $limite) {
                $estado = 'lista_espera';
            }
        }

        $inscricao->update([
            'estado' => $estado,
            'notas_internas' => $notas ?? $inscricao->notas_internas,
            'decidido_por' => $user->id,
            'decidido_em' => now(),
        ]);

        if (in_array($estado, ['admitida', 'lista_espera', 'rejeitada'], true)) {
            $this->notificacoes->aoContacto($inscricao->encarregado_contacto, __('Pré-inscrição'), __(':escola: a pré-inscrição :numero de :nome foi :estado. Acompanhe com o código :codigo.', [
                'escola' => Configuracao::valor('escola_nome'), 'numero' => $inscricao->numero, 'nome' => $inscricao->nome,
                'estado' => ['admitida' => __('admitida'), 'lista_espera' => __('colocada em lista de espera'), 'rejeitada' => __('recusada')][$estado], 'codigo' => $inscricao->codigo,
            ]));
        }

        $this->auditoria->registar('pre_inscricao.decidida', __('Pré-inscrição :numero: :estado', ['numero' => $inscricao->numero, 'estado' => __($estado)]), $inscricao);

        return $inscricao;
    }

    /**
     * Cria o aluno (com a conta) e matricula-o na turma indicada.
     *
     * @throws ValidationException
     */
    public function matricular(PreInscricao $inscricao, Turma $turma, ?string $email): Aluno
    {
        if ($inscricao->estado !== 'admitida') {
            throw ValidationException::withMessages(['estado' => __('Só é possível matricular candidatos admitidos.')]);
        }

        $email ??= 'aluno.'.Str::lower(Str::slug($inscricao->numero, '')).'.'.$inscricao->escola_id.'@siga.local';

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('Já existe uma conta com este email.')]);
        }

        return DB::transaction(function () use ($inscricao, $turma, $email) {
            $aluno = $this->alunos->criar([
                'name' => $inscricao->nome,
                'email' => $email,
                'data_nascimento' => $inscricao->data_nascimento?->toDateString(),
                'sexo' => $inscricao->sexo,
                'bi' => $inscricao->bi,
                'naturalidade' => $inscricao->naturalidade,
                'morada' => $inscricao->morada,
                'encarregado_nome' => $inscricao->encarregado_nome,
                'encarregado_contacto' => $inscricao->encarregado_contacto,
                'turma_id' => $turma->id,
            ]);

            $inscricao->update(['estado' => 'matriculada', 'aluno_id' => $aluno->id]);

            return $aluno;
        });
    }

    private function proximoNumero(): string
    {
        $prefixo = 'P'.today()->format('Y').'/';
        $ultimo = PreInscricao::query()->where('numero', 'like', $prefixo.'%')->lockForUpdate()->orderByDesc('id')->value('numero');

        return $prefixo.str_pad((string) ((int) substr((string) $ultimo, strlen($prefixo)) + 1), 4, '0', STR_PAD_LEFT);
    }

    private function novoCodigo(): string
    {
        do {
            $codigo = strtoupper(Str::random(10));
        } while (PreInscricao::query()->withoutGlobalScopes()->where('codigo', $codigo)->exists());

        return $codigo;
    }
}
