<?php

namespace App\Modules\Branding\Controllers;

use App\Modules\Branding\Requests\UpdateIdentidadeVisualRequest;
use App\Modules\Branding\Resources\IdentidadeVisualResource;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Personalização (identidade visual) da plataforma, de uma rede ou de uma escola.
 * Sem "entidade_id", a do nível do próprio utilizador.
 */
class IdentidadeVisualController extends Controller
{
    public function __construct(private readonly IdentidadeVisualService $identidades) {}

    public function show(UpdateIdentidadeVisualRequest $request): IdentidadeVisualResource
    {
        return new IdentidadeVisualResource($request->identidade());
    }

    /**
     * Enviado como multipart (POST) por causa do logótipo e do favicon.
     */
    public function update(UpdateIdentidadeVisualRequest $request): JsonResponse
    {
        $identidade = $this->identidades->actualizar(
            $request->identidade(),
            $request->safe()->only(['nome', 'sigla', 'slogan', 'cor_primaria', 'cor_secundaria', 'email', 'telefone', 'website', 'rodape']),
            $request->imagens(),
            $request->validated('remover', []),
        );

        // 200 mesmo quando o nível ainda não tinha registo próprio (é uma actualização).
        return (new IdentidadeVisualResource($identidade->refresh()->load('entidade')))->response()->setStatusCode(Response::HTTP_OK);
    }
}
