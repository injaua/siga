<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Repositories\UserRepository;
use App\Modules\Identity\Requests\SaveUserRequest;
use App\Modules\Identity\Resources\UserResource;
use App\Modules\Identity\Services\UtilizadorService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Gestão de utilizadores em cada nível: a plataforma gere todas as contas (incluindo as contas
 * da plataforma, sem entidade); uma rede gere as suas contas e as das suas escolas; uma escola,
 * as suas. Alunos, professores e encarregados são criados nos respectivos módulos.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UtilizadorService $utilizadores,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return UserResource::collection($this->users->pesquisarNoAmbito(
            $request->user(),
            $request->only(['q', 'entidade_id', 'perfil_id', 'ativo', 'per_page']),
        ));
    }

    public function store(SaveUserRequest $request): UserResource
    {
        $user = $this->utilizadores->criar($request->dadosDaConta(), $request->perfis(), $request->permissoes());

        return new UserResource($user->load(['entidade', 'perfis', 'permissoesDirectas']));
    }

    public function update(SaveUserRequest $request, User $user): UserResource
    {
        $this->utilizadores->actualizar($user, $request->dadosDaConta(), $request->perfis(), $request->permissoes());

        return new UserResource($user->refresh()->load(['entidade', 'perfis', 'permissoesDirectas']));
    }

    public function destroy(Request $request, User $user): Response
    {
        Gate::authorize('delete', $user);

        $this->utilizadores->eliminar($user, $request->user());

        return response()->noContent();
    }
}
