<?php

namespace App\Modules\Planning\Resources;

use App\Modules\Planning\Models\FuncaoPedagogica;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FuncaoPedagogica
 */
class FuncaoPedagogicaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'funcao' => $this->funcao->value,
            'funcao_label' => $this->funcao->label(),
            'nivel' => $this->nivel?->value,
            'nivel_label' => $this->nivel?->label(),
            'ciclo' => $this->ciclo?->value,
            'ciclo_label' => $this->ciclo?->label(),
            'classe' => $this->classe,
            'disciplina' => $this->whenLoaded('disciplina', fn () => $this->disciplina ? ['id' => $this->disciplina->id, 'nome' => $this->disciplina->nome] : null),
            'disciplina_id' => $this->disciplina_id,
            'turma_id' => $this->turma_id,
            'turma' => $this->whenLoaded('turma', fn () => $this->turma ? ['id' => $this->turma->id, 'nome' => $this->turma->nome, 'classe' => $this->turma->classe] : null),
        ];
    }
}
