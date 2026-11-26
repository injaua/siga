<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\Disciplina;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Disciplina
 */
class DisciplinaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'codigo' => $this->codigo,
            'turma_disciplinas_count' => $this->whenCounted('turmaDisciplinas'),
        ];
    }
}
