<?php

namespace App\Shared\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

/**
 * Representação genérica de um registo: os atributos visíveis do modelo (com os casts e os
 * atributos acrescentados) e as relações carregadas. Usada pelos recursos de gestão simples;
 * os recursos com regras de apresentação próprias têm o seu Resource.
 *
 * @mixin Model
 */
class RegistoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->resource->toArray();
    }

    /**
     * Embrulha sempre em "data": vários modelos têm uma coluna chamada "data" (a data do
     * movimento), que o Laravel confundiria com uma resposta já embrulhada.
     *
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse
    {
        $criado = $this->resource instanceof Model && $this->resource->wasRecentlyCreated;

        return response()->json(['data' => $this->resolve($request), ...$this->additional], $criado ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
