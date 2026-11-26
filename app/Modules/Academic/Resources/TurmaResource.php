<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Admissions\Resources\MatriculaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Turma
 */
class TurmaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'classe' => $this->classe,
            // Nível de ensino e ciclo da classe (null se a escola não a tiver registada).
            'ensino' => app(EstruturaEnsinoService::class)->descrever($this->classe),
            'turno' => $this->turno,
            'sala' => $this->sala,
            'ano_lectivo_id' => $this->ano_lectivo_id,
            'ano_lectivo' => $this->whenLoaded('anoLectivo', fn () => $this->anoLectivo->ano),
            'alunos_count' => $this->whenCounted('matriculasActivas'),
            'disciplinas_count' => $this->whenCounted('turmaDisciplinas'),
            'turma_disciplinas' => TurmaDisciplinaResource::collection($this->whenLoaded('turmaDisciplinas')),
            'matriculas' => MatriculaResource::collection($this->whenLoaded('matriculasActivas')),
        ];
    }
}
