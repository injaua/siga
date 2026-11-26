<?php

namespace App\Modules\Identity\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Termina a sessão de utilizadores desactivados ou cuja entidade foi suspensa.
 */
class EnsureUserIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && ! $request->user()->ativo) {
            Auth::guard('web')->logout();

            abort(Response::HTTP_FORBIDDEN, __('A sua conta está desactivada.'));
        }

        if ($request->user()?->entidade?->activo === false) {
            Auth::guard('web')->logout();

            abort(Response::HTTP_FORBIDDEN, __('A sua instituição está suspensa.'));
        }

        return $next($request);
    }
}
