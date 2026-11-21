<?php

namespace App\Http\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Si ya hay sesión y se visita /login, manda al usuario a su panel. */
class RedirigirSiAutenticado
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->rutaPanel());
        }

        return $next($request);
    }
}
