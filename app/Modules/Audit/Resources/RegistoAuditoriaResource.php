<?php

namespace App\Modules\Audit\Resources;

use App\Modules\Audit\Models\RegistoAuditoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RegistoAuditoria
 */
class RegistoAuditoriaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'accao' => $this->accao,
            'descricao' => $this->descricao,
            'dados' => $this->dados,
            'ip' => $this->ip,
            'user' => $this->whenLoaded('user', fn () => $this->user?->name),
            'entidade' => $this->whenLoaded('entidade', fn () => $this->entidade?->nome),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
