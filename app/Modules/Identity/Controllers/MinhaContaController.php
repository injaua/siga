<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Requests\UpdateFotoRequest;
use App\Modules\Identity\Requests\UpdateMinhaContaRequest;
use App\Modules\Identity\Requests\UpdateSenhaRequest;
use App\Modules\Identity\Resources\UserResource;
use App\Modules\Identity\Services\MinhaContaService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Minha conta: o utilizador autenticado edita os seus dados, a imagem de perfil e a senha.
 */
class MinhaContaController extends Controller
{
    public function __construct(private readonly MinhaContaService $conta) {}

    public function update(UpdateMinhaContaRequest $request): UserResource
    {
        return $this->resposta($this->conta->actualizarDados($request->user(), $request->validated()));
    }

    public function senha(UpdateSenhaRequest $request): Response
    {
        $this->conta->alterarSenha($request->user(), $request->validated('password'));

        return response()->noContent();
    }

    public function foto(UpdateFotoRequest $request): UserResource
    {
        return $this->resposta($this->conta->definirFoto($request->user(), $request->file('foto')));
    }

    public function removerFoto(Request $request): UserResource
    {
        return $this->resposta($this->conta->removerFoto($request->user()));
    }

    private function resposta(User $user): UserResource
    {
        return new UserResource($user->load(['aluno', 'professor', 'encarregado', 'entidade', 'perfis']));
    }
}
