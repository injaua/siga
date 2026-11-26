<?php

namespace App\Modules\Schools\Middleware;

use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define a escola em contexto no pedido: a escola do utilizador ou, para a plataforma e as
 * redes de escolas, a escola do seu âmbito indicada no cabeçalho X-Escola.
 */
class DefinirEscolaActual
{
    public function __construct(private readonly ContextoEscola $contexto) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->user()?->refrescarPermissoes();

        $this->contexto->definir($this->resolver($request));

        try {
            return $next($request);
        } finally {
            $this->contexto->definir(null);
        }
    }

    private function resolver(Request $request): ?Entidade
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        if ($user->entidade?->isEscola()) {
            return $user->entidade;
        }

        $escolhida = (int) $request->header(ContextoEscola::CABECALHO);

        if ($escolhida <= 0 || ! $user->abrange($escolhida)) {
            return null;
        }

        return Entidade::query()->escolas()->find($escolhida);
    }
}
