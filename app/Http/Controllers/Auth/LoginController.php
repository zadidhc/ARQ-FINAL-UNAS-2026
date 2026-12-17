<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UsuarioLegacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login con el sistema de autenticación propio de Laravel (guard "web", sesión)
 * respaldado por la tabla legacy FBUSERSV4.
 */
class LoginController extends Controller
{
    /** Intentos fallidos permitidos por usuario e IP antes de bloquear un minuto. */
    public const MAX_INTENTOS = 5;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'username' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'max:255'],
        ], [], [
            'username' => 'usuario',
            'password' => 'contraseña',
        ]);

        $usuario = mb_strtoupper(trim($datos['username']));
        $llave = Str::transliterate($usuario.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)) {
            throw ValidationException::withMessages([
                'username' => 'Demasiados intentos. Intenta de nuevo en '.RateLimiter::availableIn($llave).' segundos.',
            ]);
        }

        if (! Auth::attempt(['username' => $usuario, 'password' => $datos['password']], false)) {
            RateLimiter::hit($llave);

            throw ValidationException::withMessages([
                'username' => 'Usuario o contraseña incorrectos.',
            ]);
        }

        RateLimiter::clear($llave);
        $request->session()->regenerate();

        $autenticado = Auth::user();
        $categoria = $autenticado instanceof UsuarioLegacy
            ? $autenticado->categoria()
            : mb_strtoupper(trim((string) ($autenticado->CATEGORIA ?? '')));

        if (! in_array($categoria, [UsuarioLegacy::CATEGORIA_ADMIN, UsuarioLegacy::CATEGORIA_ALMACEN], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403, 'Tu categoría de usuario no tiene acceso autorizado.');
        }

        $destino = $categoria === UsuarioLegacy::CATEGORIA_ALMACEN
            ? route('almacen.create')
            : route('cuentas.index');

        return redirect()->intended($destino);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
