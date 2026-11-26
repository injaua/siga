<?php

namespace App\Modules\Identity\Resources;

use App\Modules\Identity\Models\Perfil;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Perfil
 */
class PerfilResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'nome' => $this->nome,
            'grupo' => $this->grupo,
            'nivel' => $this->nivel->value,
            'nivel_label' => $this->nivel->label(),
            'descricao' => $this->descricao,
            'restricoes' => $this->restricoes,
            'sistema' => $this->sistema,
            'entidade_id' => $this->entidade_id,
            'entidade' => $this->whenLoaded('entidade', fn () => $this->entidade?->nome),
            'permissoes' => $this->whenLoaded('permissoes', fn () => $this->permissoes->pluck('chave')->values()),
            'permissoes_count' => $this->whenCounted('permissoes'),
            'users_count' => $this->whenCounted('users'),
            'administrador' => $this->isAdministrador(),
            'editavel' => $this->when($request->user() !== null, fn () => $request->user()->can('update', $this->resource)),
            'eliminavel' => $this->when($request->user() !== null, fn () => $request->user()->can('delete', $this->resource)),
        ];
    }
}
