<?php

namespace App\Modules\Assessments\Resources;

use App\Modules\Assessments\Models\Submissao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Submissao
 */
class SubmissaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tarefa_id' => $this->tarefa_id,
            'aluno_id' => $this->aluno_id,
            'aluno' => $this->whenLoaded('aluno', fn () => [
                'id' => $this->aluno->id,
                'name' => $this->aluno->user->name,
                'numero_matricula' => $this->aluno->numero_matricula,
            ]),
            'resposta' => $this->resposta,
            'nome_original' => $this->nome_original,
            'download_url' => $this->ficheiro ? route('submissoes.download', $this->resource, false) : null,
            'nota' => $this->nota,
            'feedback' => $this->feedback,
            'avaliada' => $this->isAvaliada(),
            'avaliado_em' => $this->avaliado_em?->format('Y-m-d H:i'),
            'submetido_em' => $this->updated_at?->format('Y-m-d H:i'),
            'dentro_do_prazo' => $this->whenLoaded('tarefa', fn () => $this->updated_at <= $this->tarefa->data_limite),
        ];
    }
}
