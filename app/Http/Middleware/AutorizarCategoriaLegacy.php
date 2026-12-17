<?php

namespace App\Http\Middleware;

use App\Models\UsuarioLegacy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Control de acceso por categoría de usuario (FBUSERSV4.CATEGORIA).
 * Protege rutas GET, POST y demás métodos HTTP sin depender de la interfaz visual.
 */
class AutorizarCategoriaLegacy
{
    /** Nombres de rutas permitidas para ALMACEN. */
    private const RUTAS_ALMACEN = [
        'almacen.*',
        'ajuste.*',
        'traslados.*',
        'traslado.*',
        'productos.buscar',
    ];

    /** Prefijos de ruta URL permitidos para ALMACEN (cubre rutas sin nombre explícito). */
    private const PATRONES_ALMACEN = [
        'almacen',
        'almacen/*',
        'ajuste-stock',
        'ajuste-stock/*',
        'traslados',
        'traslados/*',
        'traslado',
        'traslado/*',
        'productos/buscar',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->routeIs('login', 'login.store', 'logout') || $request->is('login', 'logout', 'up')) {
            return $next($request);
        }

        $categoria = $user instanceof UsuarioLegacy
            ? $user->categoria()
            : mb_strtoupper(trim((string) ($user->CATEGORIA ?? '')));

        if ($categoria === UsuarioLegacy::CATEGORIA_ADMIN) {
            return $next($request);
        }

        if ($categoria === UsuarioLegacy::CATEGORIA_ALMACEN) {
            if ($request->routeIs(...self::RUTAS_ALMACEN) || $request->is(...self::PATRONES_ALMACEN)) {
                return $next($request);
            }

            abort(403, 'No tienes permisos para acceder a este módulo.');
        }

        abort(403, 'Tu categoría de usuario no tiene acceso autorizado.');
    }
}

