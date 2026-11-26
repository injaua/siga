<?php

namespace App\Modules\Students\Resources;

use App\Modules\Students\Models\Encarregado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Encarregado
 */
class EncarregadoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'ativo' => $this->user->ativo,
            'contacto' => $this->contacto,
            'profissao' => $this->profissao,
            'parentesco' => $this->pivot?->parentesco,
            'educandos_count' => $this->whenCounted('educandos'),
        ];
    }
}
