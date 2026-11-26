<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Repositories\PermissaoRepository;
use App\Modules\Identity\Requests\SavePermissaoRequest;
use App\Modules\Identity\Resources\PermissaoResource;
use App\Modules\Identity\Services\PermissaoService;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Catálogo de permissões agrupado por módulo (opcionalmente apenas as aplicáveis a um nível).
 * A administração da plataforma renomeia as permissões e cria novas permissões.
 */
class PermissaoController extends Controller
{
    public function __construct(
        private readonly PermissaoRepository $permissoes,
        private readonly PermissaoService $servico,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $nivel = NivelOrganizacional::tryFrom($request->string('nivel')->toString());

        $modulos = $this->permissoes->catalogoPorModulo($nivel)->map(fn (array $modulo) => [
            ...$modulo,
            'permissoes' => PermissaoResource::collection($modulo['permissoes'])->resolve($request),
        ]);

        return response()->json(['data' => $modulos]);
    }

    public function store(SavePermissaoRequest $request): JsonResponse
    {
        return (new PermissaoResource($this->servico->criar($request->validated())))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SavePermissaoRequest $request, Permissao $permissao): PermissaoResource
    {
        return new PermissaoResource($this->servico->actualizar($permissao, $request->validated()));
    }

    public function destroy(Permissao $permissao): Response
    {
        $this->servico->eliminar($permissao);

        return response()->noContent();
    }
}
