<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\Aula;
use App\Modules\Assessments\Resources\TarefaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Aula
 */
class AulaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'turma_disciplina_id' => $this->turma_disciplina_id,
            'titulo' => $this->titulo,
            'descricao' => $this->descricao,
            // "data" colidiria com o envelope "data" das API Resources.
            'data_aula' => $this->data?->toDateString(),
            'conteudos_count' => $this->whenCounted('conteudos'),
            'materiais_count' => $this->whenCounted('materiais'),
            'tarefas_count' => $this->whenCounted('tarefas'),
            'presencas_count' => $this->whenCounted('presencas'),
            'turma_disciplina' => new TurmaDisciplinaResource($this->whenLoaded('turmaDisciplina')),
            'conteudos' => ConteudoAulaResource::collection($this->whenLoaded('conteudos')),
            'materiais' => MaterialResource::collection($this->whenLoaded('materiais')),
            'tarefas' => TarefaResource::collection($this->whenLoaded('tarefas')),
        ];
    }
}
