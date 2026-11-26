<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Material
 */
class MaterialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'aula_id' => $this->aula_id,
            'titulo' => $this->titulo,
            'nome_original' => $this->nome_original,
            'tamanho' => $this->tamanho,
            'download_url' => route('materiais.download', $this->resource, false),
        ];
    }
}
