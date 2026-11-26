<?php

namespace App\Modules\Admissions\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Admissions\Models\Transferencia;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Communication\Services\NotificacaoService;
use App\Modules\Identity\Models\User;
use App\Modules\OfficialDocuments\Services\DocumentoOficialService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transferências de alunos entre escolas da mesma rede. A escola de origem pede a transferência
 * (é emitida a guia, com as classificações até à data); a escola de destino aceita e matricula o
 * aluno numa turma (a conta do aluno passa para a nova escola e a matrícula de origem fica
 * "transferida"), ou recusa.
 */
class TransferenciaService
{
    public function __construct(
        private readonly ContextoEscola $contexto,
        private readonly DocumentoOficialService $documentos,
        private readonly MatriculaService $matriculas,
        private readonly AuditoriaService $auditoria,
        private readonly NotificacaoService $notificacoes,
    ) {}

    /**
     * Escolas da mesma rede para onde a escola em contexto pode transferir alunos.
     *
     * @return Collection<int, Entidade>
     */
    public function escolasDaRede(): Collection
    {
        $escola = $this->contexto->escola();

        if ($escola?->rede_id === null) {
            return collect();
        }

        return Entidade::query()->escolas()->where('activo', true)->where('rede_id', $escola->rede_id)->whereKeyNot($escola->id)->orderBy('nome')->get(['id', 'nome']);
    }

    /**
     * @throws ValidationException
     */
    public function pedir(Aluno $aluno, Entidade $destino, ?string $motivo, User $user): Transferencia
    {
        if (! $this->escolasDaRede()->contains('id', $destino->id)) {
            throw ValidationException::withMessages(['escola_destino_id' => __('Só é possível transferir para outra escola activa da mesma rede.')]);
        }

        $matricula = Matricula::query()->where('aluno_id', $aluno->id)->where('estado', EstadoMatricula::Activa->value)
            ->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0)->first();

        if ($matricula === null) {
            throw ValidationException::withMessages(['aluno_id' => __('O aluno não tem matrícula activa no ano corrente.')]);
        }

        if (Transferencia::query()->where('aluno_id', $aluno->id)->where('estado', 'pedida')->exists()) {
            throw ValidationException::withMessages(['aluno_id' => __('Já existe uma transferência pendente deste aluno.')]);
        }

        return DB::transaction(function () use ($aluno, $destino, $motivo, $user, $matricula) {
            $guia = $this->documentos->emitir($aluno, 'guia_transferencia', ['escola_destino' => $destino->nome, 'finalidade' => __('transferência')], $user);

            $transferencia = Transferencia::query()->create([
                'escola_origem_id' => $this->contexto->id(),
                'escola_destino_id' => $destino->id,
                'aluno_id' => $aluno->id,
                'matricula_id' => $matricula->id,
                'motivo' => $motivo,
                'estado' => 'pedida',
                'documento_oficial_id' => $guia->id,
                'pedido_por' => $user->id,
            ]);

            $this->auditoria->registar('transferencia.pedida', __('Transferência de :aluno para :escola pedida', ['aluno' => $aluno->user?->name, 'escola' => $destino->nome]), $transferencia);

            return $transferencia;
        });
    }

    /**
     * A escola de destino aceita: cria o aluno na nova escola e matricula-o na turma indicada.
     *
     * @throws ValidationException
     */
    public function aceitar(Transferencia $transferencia, Turma $turma, User $user): Transferencia
    {
        $this->exigirPendente($transferencia);

        return DB::transaction(function () use ($transferencia, $turma, $user) {
            $origem = Aluno::query()->withoutGlobalScopes()->with('user')->findOrFail($transferencia->aluno_id);
            $ano = AnoLectivo::corrente()?->ano ?? (int) now()->format('Y');

            $novo = Aluno::query()->create([
                ...$origem->only(['user_id', 'data_nascimento', 'sexo', 'bi', 'naturalidade', 'morada', 'encarregado_nome', 'encarregado_contacto']),
                'numero_matricula' => Aluno::gerarNumeroMatricula($ano),
            ]);

            $origem->user->update(['entidade_id' => $this->contexto->id()]);
            $this->matriculas->matricular($novo->setRelation('user', $origem->user), $turma);

            Matricula::query()->withoutGlobalScopes()->whereKey($transferencia->matricula_id)->update(['estado' => EstadoMatricula::Transferida->value]);

            $transferencia->update(['estado' => 'aceite', 'aluno_destino_id' => $novo->id, 'decidido_por' => $user->id, 'decidido_em' => now()]);

            $this->auditoria->registar('transferencia.aceite', __('Transferência de :aluno aceite (turma :turma)', ['aluno' => $origem->user->name, 'turma' => $turma->nome]), $transferencia);
            $this->notificacoes->aoAluno($novo, __('Transferência aceite'), __(':aluno foi transferido(a) e matriculado(a) na :escola, turma :turma.', [
                'aluno' => $origem->user->name, 'escola' => $this->contexto->escola()?->nome, 'turma' => $turma->nome,
            ]));

            return $transferencia;
        });
    }

    /**
     * @throws ValidationException
     */
    public function recusar(Transferencia $transferencia, string $resposta, User $user): Transferencia
    {
        $this->exigirPendente($transferencia);
        $transferencia->update(['estado' => 'recusada', 'resposta' => $resposta, 'decidido_por' => $user->id, 'decidido_em' => now()]);
        $this->auditoria->registar('transferencia.recusada', __('Transferência recusada: :motivo', ['motivo' => $resposta]), $transferencia);

        return $transferencia;
    }

    /**
     * @throws ValidationException
     */
    public function cancelar(Transferencia $transferencia): Transferencia
    {
        $this->exigirPendente($transferencia);
        $transferencia->update(['estado' => 'cancelada']);

        return $transferencia;
    }

    /**
     * Guia de transferência (documento da escola de origem), para consulta pela escola de destino.
     */
    public function guia(Transferencia $transferencia): string
    {
        return $this->contexto->executarEm($transferencia->escolaOrigem, fn () => $this->documentos->html($transferencia->documento()->firstOrFail()));
    }

    /**
     * @throws ValidationException
     */
    private function exigirPendente(Transferencia $transferencia): void
    {
        if ($transferencia->estado !== 'pedida') {
            throw ValidationException::withMessages(['estado' => __('A transferência já foi tratada.')]);
        }
    }
}
