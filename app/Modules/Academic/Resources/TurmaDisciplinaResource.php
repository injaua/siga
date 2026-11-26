<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\TurmaDisciplina;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TurmaDisciplina
 */
class TurmaDisciplinaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'turma_id' => $this->turma_id,
            'disciplina_id' => $this->disciplina_id,
            'professor_id' => $this->professor_id,
            'carga_horaria' => $this->carga_horaria,
            'tempos_alocados' => $this->whenCounted('horarios'),
            'turma' => new TurmaResource($this->whenLoaded('turma')),
            'disciplina' => new DisciplinaResource($this->whenLoaded('disciplina')),
            'professor' => $this->whenLoaded('professor', fn () => $this->professor ? [
                'id' => $this->professor->id,
                'name' => $this->professor->user->name,
                'email' => $this->professor->user->email,
            ] : null),
            'aulas_count' => $this->whenCounted('aulas'),
            'aulas' => AulaResource::collection($this->whenLoaded('aulas')),
        ];
    }
}
