<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Repositories\PerfilRepository;
use App\Modules\Identity\Requests\SavePerfilRequest;
use App\Modules\Identity\Resources\PerfilResource;
use App\Modules\Identity\Services\PerfilService;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Models\Entidade;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Tipos de utilizador (perfis) dinâmicos. Os do sistema são o modelo inicial de cada nível e
 * podem ser ajustados pela administração; cada nível pode criar os seus perfis.
 */
class PerfilController extends Controller
{
    public function __construct(
        private readonly PerfilRepository $perfis,
        private readonly PerfilService $servico,
    ) {}

    /**
     * Com "entidade_id" devolve os perfis que podem ser atribuídos aos utilizadores dessa
     * entidade (vazio = contas da plataforma); sem ele, os perfis geridos no âmbito do utilizador.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $filtros = $request->only(['nivel', 'q']);

        if (! $request->has('entidade_id')) {
            return PerfilResource::collection($this->perfis->geridosPor($user, $filtros));
        }

        $entidade = $request->filled('entidade_id') ? Entidade::query()->findOrFail($request->integer('entidade_id')) : null;
        abort_unless($entidade ? $user->abrange($entidade->id) : $user->isPlataforma(), Response::HTTP_NOT_FOUND);

        return PerfilResource::collection($this->perfis->atribuiveisEm($entidade, $filtros));
    }

    public function store(SavePerfilRequest $request): PerfilResource
    {
        $perfil = $this->servico->criar($request->user(), $request->nivel(), $request->validated(), $request->validated('permissoes'));

        return $this->resposta($perfil);
    }

    public function update(SavePerfilRequest $request, Perfil $perfil): PerfilResource
    {
        return $this->resposta($this->servico->actualizar($perfil, $request->validated(), $request->validated('permissoes')));
    }

    /**
     * Repõe os valores iniciais de um perfil do sistema.
     */
    public function repor(Perfil $perfil): PerfilResource
    {
        Gate::authorize('repor', $perfil);
        abort_unless(isset(CatalogoAcessos::perfis()[$perfil->slug]), Response::HTTP_NOT_FOUND);

        return $this->resposta($this->servico->repor($perfil));
    }

    public function destroy(Perfil $perfil): Response
    {
        Gate::authorize('delete', $perfil);

        $this->servico->eliminar($perfil);

        return response()->noContent();
    }

    private function resposta(Perfil $perfil): PerfilResource
    {
        return new PerfilResource($perfil->load(['permissoes:id,chave', 'entidade:id,nome'])->loadCount('users'));
    }
}
