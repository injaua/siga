<?php

namespace App\Modules\Schools\Middleware;

use App\Modules\Schools\Support\ContextoEscola;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Os dados operacionais (alunos, turmas, notas, …) pertencem sempre a uma escola:
 * exige que haja uma escola em contexto.
 */
class EnsureEscolaSeleccionada
{
    public function __construct(private readonly ContextoEscola $contexto) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->contexto->definida(), Response::HTTP_CONFLICT, __('Seleccione uma escola para aceder a estes dados.'));

        return $next($request);
    }
}
