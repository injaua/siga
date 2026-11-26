<?php

namespace App\Shared\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o idioma das respostas (mensagens de validação e erros) a partir do cabeçalho
 * X-Locale enviado pelo frontend. Sem cabeçalho válido, mantém o idioma padrão (português).
 */
class DefinirIdioma
{
    /**
     * Idiomas disponíveis na aplicação.
     *
     * @var list<string>
     */
    public const IDIOMAS = ['pt', 'en'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $idioma = substr((string) $request->header('X-Locale'), 0, 2);

        if (in_array($idioma, self::IDIOMAS, true)) {
            App::setLocale($idioma);
        }

        return $next($request);
    }
}
