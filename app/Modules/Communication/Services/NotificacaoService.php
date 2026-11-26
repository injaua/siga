<?php

namespace App\Modules\Communication\Services;

use App\Modules\Schools\Models\Configuracao;
use App\Modules\Students\Models\Aluno;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Avisos automáticos ao aluno e aos encarregados (documento pronto, pagamento confirmado,
 * ocorrência, transferência): sempre na plataforma e, se a escola o activar e tiver SMS
 * configurado, também por SMS. Só são enviados depois de a operação ficar gravada.
 */
class NotificacaoService
{
    public function __construct(private readonly ComunicacaoService $comunicacoes) {}

    public function aoAluno(Aluno $aluno, string $assunto, string $mensagem): void
    {
        DB::afterCommit(function () use ($aluno, $assunto, $mensagem) {
            $aluno->loadMissing(['user', 'encarregados.user']);

            $this->enviar('plataforma', $assunto, $mensagem, [
                'tipo' => 'utilizadores',
                'utilizadores' => $aluno->encarregados->pluck('user_id')->push($aluno->user_id)->filter()->unique()->values()->all(),
            ]);

            if ($this->smsActivo()) {
                $contactos = $aluno->encarregados->map(fn ($e) => $e->contacto ?? $e->user?->telefone)
                    ->push($aluno->encarregados->isEmpty() ? $aluno->encarregado_contacto : null)->filter()->implode(',');
                $this->enviar('sms', $assunto, $mensagem, ['tipo' => 'contactos', 'contactos' => $contactos]);
            }
        });
    }

    /**
     * Aviso por SMS a quem ainda não tem conta (ex.: encarregado de um candidato).
     */
    public function aoContacto(?string $contacto, string $assunto, string $mensagem): void
    {
        if (blank($contacto)) {
            return;
        }

        DB::afterCommit(function () use ($contacto, $assunto, $mensagem) {
            if ($this->comunicacoes->canaisDisponiveis()['sms'] ?? false) {
                $this->enviar('sms', $assunto, $mensagem, ['tipo' => 'contactos', 'contactos' => $contacto]);
            }
        });
    }

    private function smsActivo(): bool
    {
        return Configuracao::valor('notificacoes_sms') === '1' && ($this->comunicacoes->canaisDisponiveis()['sms'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $criterios
     */
    private function enviar(string $canal, string $assunto, string $mensagem, array $criterios): void
    {
        try {
            $this->comunicacoes->criar(['canal' => $canal, 'assunto' => $assunto, 'mensagem' => $mensagem, 'criterios' => $criterios], null);
        } catch (ValidationException) {
            // Sem destinatários com contacto para o canal: o aviso não é enviado.
        }
    }
}
