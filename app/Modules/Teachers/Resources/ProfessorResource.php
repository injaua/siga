<?php

namespace App\Modules\Teachers\Resources;

use App\Modules\Academic\Resources\TurmaDisciplinaResource;
use App\Modules\Planning\Resources\FuncaoPedagogicaResource;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Professor
 */
class ProfessorResource extends JsonResource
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
            'especialidade' => $this->especialidade,
            'disciplinas' => $this->whenLoaded('disciplinas', fn () => $this->disciplinas->map(fn ($disciplina) => ['id' => $disciplina->id, 'nome' => $disciplina->nome])->values()),
            'contacto' => $this->contacto,
            'turma_disciplinas_count' => $this->whenCounted('turmaDisciplinas'),
            'turma_disciplinas' => TurmaDisciplinaResource::collection($this->whenLoaded('turmaDisciplinas')),
            'funcoes' => $this->when($this->user->relationLoaded('funcoesPedagogicas'), fn () => FuncaoPedagogicaResource::collection($this->user->funcoesPedagogicas)),
            'permissoes' => $this->when($this->user->relationLoaded('permissoesDirectas'), fn () => $this->user->permissoesDirectas->pluck('chave')->values()),
        ];
    }
}
