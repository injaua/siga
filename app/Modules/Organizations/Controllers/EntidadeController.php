<?php

namespace App\Modules\Organizations\Controllers;

use App\Modules\Organizations\Models\Entidade;
use App\Modules\Organizations\Repositories\EntidadeRepository;
use App\Modules\Organizations\Requests\SaveEntidadeRequest;
use App\Modules\Organizations\Resources\EntidadeResource;
use App\Modules\Organizations\Services\EstruturaService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Escolas e redes de escolas no âmbito do utilizador.
 */
class EntidadeController extends Controller
{
    public function __construct(
        private readonly EntidadeRepository $entidades,
        private readonly EstruturaService $estrutura,
    ) {}

    /**
     * Com "todas", lista simples para selecção (sem paginação).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->only(['q', 'nivel', 'rede_id', 'provincia', 'per_page']);

        return EntidadeResource::collection($request->boolean('todas')
            ? $this->entidades->todasNoAmbito($request->user(), $filtros)
            : $this->entidades->pesquisarNoAmbito($request->user(), $filtros));
    }

    public function show(Entidade $entidade): EntidadeResource
    {
        Gate::authorize('view', $entidade);

        return new EntidadeResource($entidade->load('rede')->loadCount(['escolasDaRede', 'users']));
    }

    /**
     * Regista a escola ou rede e, automaticamente, o seu administrador, as configurações
     * iniciais da escola e o registo de auditoria (regra de criação automática).
     */
    public function store(SaveEntidadeRequest $request): EntidadeResource
    {
        $entidade = $this->estrutura->criar(
            $request->dadosDaEntidade(),
            $request->validated('administrador'),
            $request->validated('director'),
        );

        return new EntidadeResource($entidade->load('rede')->loadCount(['escolasDaRede', 'users']));
    }

    public function update(SaveEntidadeRequest $request, Entidade $entidade): EntidadeResource
    {
        $this->estrutura->actualizar($entidade, $request->dadosDaEntidade());

        return new EntidadeResource($entidade->load('rede')->loadCount(['escolasDaRede', 'users']));
    }

    public function alternarEstado(Entidade $entidade): EntidadeResource
    {
        Gate::authorize('suspender', $entidade);

        return new EntidadeResource($this->estrutura->alternarEstado($entidade)->load('rede'));
    }

    /**
     * Só se eliminam redes sem escolas e escolas sem utilizadores nem dados escolares
     * (ver EstruturaService::eliminar); para as restantes, a operação adequada é a suspensão.
     */
    public function destroy(Entidade $entidade): Response
    {
        Gate::authorize('suspender', $entidade);

        $this->estrutura->eliminar($entidade);

        return response()->noContent();
    }
}
