<?php

namespace App\Modules\Communication\Jobs;

use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Communication\Services\ComunicacaoService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Envia uma comunicação em segundo plano, com a escola da comunicação em contexto.
 */
class EnviarComunicacao implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(public int $comunicacaoId, public int $escolaId) {}

    public function handle(ContextoEscola $contexto, ComunicacaoService $comunicacoes): void
    {
        $escola = Entidade::query()->findOrFail($this->escolaId);

        $contexto->executarEm($escola, function () use ($comunicacoes) {
            $comunicacao = Comunicacao::query()->find($this->comunicacaoId);

            if ($comunicacao !== null) {
                $comunicacoes->enviar($comunicacao);
            }
        });
    }
}
