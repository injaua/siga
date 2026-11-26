<?php

use App\Modules\Identity\Middleware\EnsureUserHasPermission;
use App\Modules\Identity\Middleware\EnsureUserIsActive;
use App\Modules\Schools\Middleware\DefinirEscolaActual;
use App\Modules\Schools\Middleware\EnsureEscolaSeleccionada;
use App\Shared\Middleware\DefinirIdioma;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->api(prepend: [DefinirIdioma::class]);

        $middleware->alias([
            'permissao' => EnsureUserHasPermission::class,
            'activo' => EnsureUserIsActive::class,
            'contexto' => DefinirEscolaActual::class,
            'escola' => EnsureEscolaSeleccionada::class,
        ]);

        // A escola em contexto tem de estar definida antes da ligação dos modelos às rotas,
        // para que /alunos/{aluno} nunca encontre um aluno de outra escola.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureUserIsActive::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, DefinirEscolaActual::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
