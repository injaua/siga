<?php

namespace App\Modules\Admissions\Resources;

use App\Modules\Academic\Resources\TurmaResource;
use App\Modules\Admissions\Models\Matricula;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Matricula
 */
class MatriculaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'aluno_id' => $this->aluno_id,
            'turma_id' => $this->turma_id,
            'ano_lectivo_id' => $this->ano_lectivo_id,
            'data_matricula' => $this->data_matricula?->toDateString(),
            'estado' => $this->estado->value,
            'turma' => new TurmaResource($this->whenLoaded('turma')),
            'ano_lectivo' => $this->whenLoaded('anoLectivo', fn () => $this->anoLectivo->ano),
            'aluno' => $this->whenLoaded('aluno', fn () => [
                'id' => $this->aluno->id,
                'name' => $this->aluno->user->name,
                'numero_matricula' => $this->aluno->numero_matricula,
                'sexo' => $this->aluno->sexo,
            ]),
        ];
    }
}
