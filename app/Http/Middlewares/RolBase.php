<?php

namespace App\Http\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base de los middlewares por rol.
 * - Sin sesión            -> redirige al login.
 * - Cuenta desactivada    -> cierra sesión y redirige al login.
 * - Sesión con otro rol   -> 403 (página "sin acceso").
 */
abstract class RolBase
{
    abstract protected function rolPermitido(): string;

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('aviso', 'Inicia sesión para continuar.');
        }

        $usuario = Auth::user();

        if (! $usuario->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['credenciales' => 'Tu cuenta está desactivada. Contacta a un administrador.']);
        }

        if (! $usuario->tieneRol($this->rolPermitido())) {
            abort(403);
        }

        $respuesta = $next($request);

        // Evita que el botón "atrás" muestre el panel tras cerrar sesión.
        $respuesta->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        return $respuesta;
    }
}
