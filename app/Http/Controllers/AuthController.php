<?php

namespace App\Http\Controllers;

use App\Exceptions\CredencialesInvalidasException;
use App\Exceptions\CuentaBloqueadaException;
use App\Exceptions\CuentaInactivaException;
use App\Http\Requests\LoginRequest;
use App\Interfaces\IAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly IAuthService $authService)
    {
    }

    public function mostrarLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        try {
            $usuario = $this->authService->iniciarSesion(
                $request->input('email'),
                $request->input('password'),
                $request->boolean('recordar'),
            );
        } catch (CuentaBloqueadaException $e) {
            return back()->withInput($request->only('email'))
                ->withErrors(['credenciales' => $e->getMessage()])
                ->with('bloqueo_segundos', $e->segundosRestantes);
        } catch (CredencialesInvalidasException | CuentaInactivaException $e) {
            return back()->withInput($request->only('email'))
                ->withErrors(['credenciales' => $e->getMessage()]);
        }

        $request->session()->regenerate(); // evita fijación de sesión

        return redirect()->route($usuario->rutaPanel());
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->cerrarSesion();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('estado', 'Cerraste sesión correctamente.');
    }
}
