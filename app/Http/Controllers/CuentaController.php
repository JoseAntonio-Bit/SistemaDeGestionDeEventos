<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContrasenaRequest;
use App\Interfaces\ICuentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

/**
 * Páginas públicas a las que lleva el enlace del correo: crear la contraseña (invitación) o restablecerla.
 * Nada de lo que se muestra revela si una cuenta existe: un enlace inválido, vencido o ya usado da el mismo mensaje.
 */
class CuentaController extends Controller
{
    public function __construct(private readonly ICuentaService $cuentas)
    {
    }

    public function mostrar(string $token): Response
    {
        $registro = $this->cuentas->buscarVigente($token);

        if (! $registro) {
            return $this->protegida(response()->view('cuenta.enlace-invalido', [], 410));
        }

        return $this->protegida(response()->view('cuenta.activar', [
            'token'   => $token,
            'usuario' => $registro->usuario,
            'tipo'    => $registro->tipo,
            'vence'   => $registro->expires_at,
        ]));
    }

    public function guardar(ContrasenaRequest $request, string $token): Response|RedirectResponse
    {
        $usuario = $this->cuentas->establecerContrasena($token, $request->validated('password'));

        if (! $usuario) {
            return $this->protegida(response()->view('cuenta.enlace-invalido', [], 410));
        }

        // Si había otra sesión abierta en este navegador, se cierra: la persona debe entrar con su cuenta.
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->with('estado', 'Tu contraseña quedó guardada. Ya puedes iniciar sesión.');
    }

    /** Estas páginas llevan el código en la URL: no se guardan en caché ni se comparten como referencia. */
    private function protegida(Response $respuesta): Response
    {
        $respuesta->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
        $respuesta->headers->set('Referrer-Policy', 'no-referrer');

        return $respuesta;
    }
}
