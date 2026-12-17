<?php

use App\Http\Middleware\AutorizarCategoriaLegacy;
use App\Models\UsuarioLegacy;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('web', AutorizarCategoriaLegacy::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, AutorizarCategoriaLegacy::class);

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();
            $categoria = $user instanceof UsuarioLegacy
                ? $user->categoria()
                : mb_strtoupper(trim((string) ($user->CATEGORIA ?? '')));

            return $categoria === UsuarioLegacy::CATEGORIA_ALMACEN
                ? route('almacen.create')
                : route('estado');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
