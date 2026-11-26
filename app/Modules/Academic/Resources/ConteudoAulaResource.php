<?php

namespace App\Modules\Academic\Resources;

use App\Modules\Academic\Models\ConteudoAula;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ConteudoAula
 */
class ConteudoAulaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'aula_id' => $this->aula_id,
            'tipo' => $this->tipo->value,
            'titulo' => $this->titulo,
            'conteudo' => $this->conteudo,
        ];
    }
}
