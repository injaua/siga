<?php

namespace App\Modules\Audit\Services;

use App\Modules\Audit\Models\RegistoAuditoria;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Regista no histórico de auditoria as operações de administração (quem, o quê, onde).
 */
class AuditoriaService
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function registar(string $accao, string $descricao, ?Model $alvo = null, array $dados = [], ?int $entidadeId = null): RegistoAuditoria
    {
        /** @var User|null $autor */
        $autor = $this->request->user();

        return RegistoAuditoria::query()->create([
            'user_id' => $autor?->id,
            'entidade_id' => $entidadeId ?? $autor?->entidade_id,
            'accao' => $accao,
            'descricao' => $descricao,
            'alvo_type' => $alvo?->getMorphClass(),
            'alvo_id' => $alvo?->getKey(),
            'dados' => $dados ?: null,
            'ip' => $this->request->ip(),
        ]);
    }
}
