<?php

namespace App\Modules\Assessments\Resources;

use App\Modules\Academic\Resources\AulaResource;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Students\Support\AlunoRepresentado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tarefa
 */
class TarefaResource extends JsonResource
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
            'descricao' => $this->descricao,
            'data_limite' => $this->data_limite?->format('Y-m-d H:i'),
            'prazo_expirado' => $this->prazoExpirado(),
            'submissoes_count' => $this->whenCounted('submissoes'),
            'por_avaliar_count' => $this->when(isset($this->por_avaliar_count), fn () => (int) $this->por_avaliar_count),
            'aula' => new AulaResource($this->whenLoaded('aula')),
            'minha_submissao' => $this->when(
                $this->relationLoaded('submissoes') && AlunoRepresentado::doPedido($request) !== null,
                fn () => ($submissao = $this->submissoes->firstWhere('aluno_id', AlunoRepresentado::doPedido($request)->id))
                    ? new SubmissaoResource($submissao)
                    : null,
            ),
        ];
    }
}
