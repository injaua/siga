<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Requests\LoginRequest;
use App\Modules\Identity\Resources\UserResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): UserResource
    {
        $credenciais = $request->safe()->only(['email', 'password']);

        if (! Auth::guard('web')->attempt($credenciais, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('Credenciais inválidas.')]);
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        if (! $user->ativo) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages(['email' => __('A sua conta está desactivada. Contacte a secretaria.')]);
        }

        if ($user->entidade?->activo === false) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages(['email' => __('A sua instituição está suspensa.')]);
        }

        $request->session()->regenerate();

        return new UserResource($user->load(['aluno', 'professor', 'encarregado', 'entidade', 'perfis']));
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request): UserResource|JsonResponse
    {
        return new UserResource($request->user()->load(['aluno', 'professor', 'encarregado', 'entidade', 'perfis']));
    }
}
