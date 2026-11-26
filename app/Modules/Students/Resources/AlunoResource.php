<?php

namespace App\Modules\Students\Resources;

use App\Modules\Admissions\Resources\MatriculaResource;
use App\Modules\Students\Models\Aluno;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Aluno
 */
class AlunoResource extends JsonResource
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
            'numero_matricula' => $this->numero_matricula,
            'data_nascimento' => $this->data_nascimento?->toDateString(),
            'sexo' => $this->sexo,
            'bi' => $this->bi,
            'naturalidade' => $this->naturalidade,
            'morada' => $this->morada,
            'encarregado_nome' => $this->encarregado_nome,
            'encarregado_contacto' => $this->encarregado_contacto,
            'matricula_actual' => new MatriculaResource($this->whenLoaded('matriculaActual')),
            'matriculas' => MatriculaResource::collection($this->whenLoaded('matriculas')),
        ];
    }
}
