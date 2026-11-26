<?php

namespace App\Modules\Communication\Services;

use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Communication\Jobs\EnviarComunicacao;
use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Communication\Support\FalhaEnvio;
use App\Modules\Communication\Support\Telefone;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Integrations\Services\IntegracaoService;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Comunicações por email, SMS, WhatsApp ou na plataforma: resolve os destinatários (turmas,
 * perfis, funcionários, utilizadores ou números), guarda-os e envia em segundo plano.
 */
class ComunicacaoService
{
    public function __construct(
        private readonly IntegracaoService $integracoes,
        private readonly FabricaCanal $canais,
        private readonly ContextoEscola $contexto,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * Canais disponíveis na escola em contexto.
     *
     * @return array<string, bool>
     */
    public function canaisDisponiveis(): array
    {
        $escola = $this->contexto->escola();

        return [
            'plataforma' => true,
            'email' => true,
            'sms' => $escola !== null && $this->integracoes->efectiva($escola, Integracao::SMS) !== null,
            'whatsapp' => $escola !== null && $this->integracoes->efectiva($escola, Integracao::WHATSAPP) !== null,
        ];
    }

    /**
     * @param  array{canal: string, assunto?: string|null, mensagem: string, criterios: array<string, mixed>}  $dados
     *
     * @throws ValidationException
     */
    public function criar(array $dados, ?User $autor): Comunicacao
    {
        if (! ($this->canaisDisponiveis()[$dados['canal']] ?? false)) {
            throw ValidationException::withMessages(['canal' => __('O envio por :canal não está configurado nem activado nesta escola.', ['canal' => $dados['canal']])]);
        }

        $destinatarios = $this->destinatarios($dados['canal'], $dados['criterios']);

        if ($destinatarios->isEmpty()) {
            throw ValidationException::withMessages(['criterios' => __('Não há destinatários com contacto para este canal.')]);
        }

        $comunicacao = DB::transaction(function () use ($dados, $autor, $destinatarios) {
            $comunicacao = Comunicacao::query()->create([...$dados, 'user_id' => $autor?->id, 'total' => $destinatarios->count()]);
            $comunicacao->destinatarios()->createMany($destinatarios->all());

            return $comunicacao;
        });

        $this->auditoria->registar('comunicacao.criada', __('Comunicação por :canal para :total destinatários', [
            'canal' => $dados['canal'], 'total' => $destinatarios->count(),
        ]), $comunicacao);

        EnviarComunicacao::dispatch($comunicacao->id, $this->contexto->id());

        return $comunicacao;
    }

    /**
     * Envia aos destinatários pendentes (chamado pela fila, com a escola em contexto).
     */
    public function enviar(Comunicacao $comunicacao): void
    {
        $comunicacao->update(['estado' => 'enviando']);

        if ($comunicacao->canal === 'plataforma') {
            $comunicacao->destinatarios()->where('estado', 'pendente')->update(['estado' => 'enviado', 'enviado_em' => now()]);
        } else {
            $this->enviarPorCanal($comunicacao);
        }

        $enviados = $comunicacao->destinatarios()->where('estado', 'enviado')->count();
        $falhados = $comunicacao->destinatarios()->where('estado', 'falhado')->count();

        $comunicacao->update([
            'enviados' => $enviados,
            'falhados' => $falhados,
            'estado' => $enviados === 0 && $falhados > 0 ? 'falhada' : 'concluida',
            'enviado_em' => now(),
        ]);
    }

    private function enviarPorCanal(Comunicacao $comunicacao): void
    {
        $escola = $this->contexto->escola();
        $tipo = $comunicacao->canal === 'sms' ? Integracao::SMS : Integracao::WHATSAPP;
        $remetente = app(IdentidadeVisualService::class)->efectiva($escola)['nome'] ?? null;

        try {
            $canal = $this->canais->para($comunicacao->canal, $comunicacao->canal === 'email' ? null : $this->integracoes->efectiva($escola, $tipo), $remetente);
        } catch (FalhaEnvio $erro) {
            $comunicacao->destinatarios()->where('estado', 'pendente')->update(['estado' => 'falhado', 'erro' => $erro->getMessage()]);

            return;
        }

        foreach ($comunicacao->destinatarios()->where('estado', 'pendente')->cursor() as $destinatario) {
            try {
                $canal->enviar($destinatario->contacto, $comunicacao->assunto, $comunicacao->mensagem);
                $destinatario->update(['estado' => 'enviado', 'enviado_em' => now(), 'erro' => null]);
            } catch (FalhaEnvio $erro) {
                $destinatario->update(['estado' => 'falhado', 'erro' => mb_substr($erro->getMessage(), 0, 250)]);
            }
        }
    }

    /**
     * Destinatários únicos com contacto para o canal.
     *
     * Critérios: tipo = turmas (com publico alunos|encarregados|ambos), perfis, funcionarios,
     * utilizadores ou contactos (números/emails livres, só para canais externos).
     *
     * @param  array<string, mixed>  $criterios
     * @return Collection<int, array{user_id: int|null, nome: string, contacto: string|null}>
     */
    public function destinatarios(string $canal, array $criterios): Collection
    {
        $pessoas = match ($criterios['tipo'] ?? null) {
            'turmas' => $this->daTurmas($criterios['turmas'] ?? [], $criterios['publico'] ?? 'encarregados'),
            'perfis' => User::query()->where('entidade_id', $this->contexto->id())->where('ativo', true)
                ->whereHas('perfis', fn ($query) => $query->whereIn('perfis.id', $criterios['perfis'] ?? []))->get()
                ->map(fn (User $user) => $this->pessoa($user)),
            'funcionarios' => Funcionario::query()->where('estado', 'activo')->with('user')->get()
                ->map(fn (Funcionario $funcionario) => ['user' => $funcionario->user, 'nome' => $funcionario->nome, 'telefone' => $funcionario->contacto ?? $funcionario->user?->telefone, 'email' => $funcionario->email ?? $funcionario->user?->email]),
            'utilizadores' => User::query()->where('entidade_id', $this->contexto->id())->whereIn('id', $criterios['utilizadores'] ?? [])->get()
                ->map(fn (User $user) => $this->pessoa($user)),
            'contactos' => collect(preg_split('/[\s,;]+/', (string) ($criterios['contactos'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn (string $contacto) => ['user' => null, 'nome' => $contacto, 'telefone' => $contacto, 'email' => $contacto]),
            default => collect(),
        };

        return $pessoas
            ->map(fn (array $pessoa) => [
                'user_id' => $pessoa['user']?->id,
                'nome' => $pessoa['nome'],
                'contacto' => match ($canal) {
                    'email' => filter_var($pessoa['email'], FILTER_VALIDATE_EMAIL) ?: null,
                    'sms', 'whatsapp' => Telefone::normalizar($pessoa['telefone']),
                    default => null,
                },
            ])
            ->filter(fn (array $destinatario) => $canal === 'plataforma' ? $destinatario['user_id'] !== null : $destinatario['contacto'] !== null)
            ->unique(fn (array $destinatario) => $canal === 'plataforma' ? $destinatario['user_id'] : $destinatario['contacto'])
            ->values();
    }

    /**
     * @param  list<int>  $turmas
     * @return Collection<int, array{user: User|null, nome: string, telefone: string|null, email: string|null}>
     */
    private function daTurmas(array $turmas, string $publico): Collection
    {
        $matriculas = Matricula::query()
            ->whereIn('turma_id', $turmas)
            ->where('estado', EstadoMatricula::Activa->value)
            ->with(['aluno.user', 'aluno.encarregados.user'])
            ->get();

        return $matriculas->flatMap(function (Matricula $matricula) use ($publico) {
            $aluno = $matricula->aluno;
            $pessoas = [];

            if (in_array($publico, ['alunos', 'ambos'], true)) {
                $pessoas[] = $this->pessoa($aluno->user);
            }

            if (in_array($publico, ['encarregados', 'ambos'], true)) {
                foreach ($aluno->encarregados as $encarregado) {
                    $pessoas[] = ['user' => $encarregado->user, 'nome' => $encarregado->user->name, 'telefone' => $encarregado->contacto ?? $encarregado->user->telefone, 'email' => $encarregado->user->email];
                }

                if ($aluno->encarregados->isEmpty() && filled($aluno->encarregado_contacto)) {
                    $pessoas[] = ['user' => null, 'nome' => $aluno->encarregado_nome ?? __('Encarregado'), 'telefone' => $aluno->encarregado_contacto, 'email' => null];
                }
            }

            return $pessoas;
        });
    }

    /**
     * @return array{user: User, nome: string, telefone: string|null, email: string|null}
     */
    private function pessoa(User $user): array
    {
        return ['user' => $user, 'nome' => $user->name, 'telefone' => $user->telefone, 'email' => $user->email];
    }
}
