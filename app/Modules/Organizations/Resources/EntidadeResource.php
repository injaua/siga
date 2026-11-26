<?php

namespace App\Modules\Organizations\Resources;

use App\Modules\Organizations\Models\Entidade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Entidade
 */
class EntidadeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nivel' => $this->nivel->value,
            'nivel_label' => $this->nivel->label(),
            'nome' => $this->nome,
            'codigo' => $this->codigo,
            'rede_id' => $this->rede_id,
            'rede' => $this->whenLoaded('rede', fn () => $this->rede ? ['id' => $this->rede->id, 'nome' => $this->rede->nome] : null),
            'provincia' => $this->provincia,
            'distrito' => $this->distrito,
            'zip' => $this->zip,
            'localizacao_administrativa' => $this->localizacaoAdministrativa(),
            'localizacao' => $this->localizacao,
            'contacto' => $this->contacto,
            'email' => $this->email,
            'tipo_escola' => $this->tipo_escola,
            'nivel_ensino' => $this->nivel_ensino,
            'activo' => $this->activo,
            'editavel' => $request->user()?->can('update', $this->resource) ?? false,
            'escolas_da_rede_count' => $this->whenCounted('escolasDaRede'),
            'users_count' => $this->whenCounted('users'),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
