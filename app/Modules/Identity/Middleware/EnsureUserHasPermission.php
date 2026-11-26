<?php

namespace App\Modules\Identity\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe a rota a quem tenha pelo menos uma das permissões indicadas,
 * ex.: "permissao:alunos.ver,alunos.gerir".
 */
class EnsureUserHasPermission
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissoes): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $user->temPermissao(...$permissoes), Response::HTTP_FORBIDDEN, __('Sem permissão para aceder a este recurso.'));

        return $next($request);
    }
}
