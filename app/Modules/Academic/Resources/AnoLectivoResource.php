<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\AnoLectivo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AnoLectivo
 */
class AnoLectivoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ano' => $this->ano,
            'data_inicio' => $this->data_inicio?->toDateString(),
            'data_fim' => $this->data_fim?->toDateString(),
            'activo' => $this->activo,
            'turmas_count' => $this->whenCounted('turmas'),
            'matriculas_count' => $this->whenCounted('matriculas'),
        ];
    }
}
