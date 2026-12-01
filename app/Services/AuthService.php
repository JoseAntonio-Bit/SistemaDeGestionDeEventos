<?php

namespace App\Services;

use App\Exceptions\CredencialesInvalidasException;
use App\Exceptions\CuentaBloqueadaException;
use App\Exceptions\CuentaInactivaException;
use App\Interfaces\IAuditoriaService;
use App\Interfaces\IAuthService;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthService implements IAuthService
{
    public const MAX_INTENTOS = 5;
    public const MINUTOS_BLOQUEO = 3;

    public function __construct(private readonly IAuditoriaService $auditoria)
    {
    }

    public function iniciarSesion(string $email, string $password, bool $recordar = false): User
    {
        $usuario = User::with('rol')->where('email', mb_strtolower(trim($email)))->first();

        if (! $usuario) {
            Hash::make($password); // iguala el tiempo de respuesta para no revelar qué correos existen
            throw new CredencialesInvalidasException();
        }

        // Si el bloqueo ya venció, la cuenta vuelve a tener sus 5 intentos.
        if ($usuario->bloqueado_hasta && $usuario->bloqueado_hasta->isPast()) {
            $usuario->forceFill(['intentos_fallidos' => 0, 'bloqueado_hasta' => null])->save();
        }

        if ($usuario->estaBloqueado()) {
            throw new CuentaBloqueadaException($usuario->segundosDeBloqueo());
        }

        if (! Hash::check($password, $usuario->password)) {
            $intentos = $usuario->intentos_fallidos + 1;

            if ($intentos >= self::MAX_INTENTOS) {
                $usuario->forceFill([
                    'intentos_fallidos' => 0,
                    'bloqueado_hasta'   => now()->addMinutes(self::MINUTOS_BLOQUEO),
                ])->save();

                $this->auditoria->registrar(
                    accion: 'cuenta.bloqueada',
                    descripcion: 'La cuenta de ' . $usuario->email . ' se bloqueó ' . self::MINUTOS_BLOQUEO
                        . ' minutos por ' . self::MAX_INTENTOS . ' intentos fallidos de contraseña',
                    entidadTipo: 'usuario',
                    entidadId: $usuario->id,
                    usuario: $usuario,
                );

                throw new CuentaBloqueadaException(self::MINUTOS_BLOQUEO * 60);
            }

            $usuario->forceFill(['intentos_fallidos' => $intentos])->save();

            throw new CredencialesInvalidasException(self::MAX_INTENTOS - $intentos);
        }

        if (! $usuario->activo) {
            throw new CuentaInactivaException();
        }

        $usuario->forceFill(['intentos_fallidos' => 0, 'bloqueado_hasta' => null])->save();

        Auth::login($usuario, $recordar);

        $this->auditoria->registrar(
            accion: 'sesion.iniciada',
            descripcion: 'Inició sesión',
            entidadTipo: 'usuario',
            entidadId: $usuario->id,
            usuario: $usuario,
        );

        return $usuario;
    }

    public function cerrarSesion(): void
    {
        if ($usuario = Auth::user()) {
            $this->auditoria->registrar(
                accion: 'sesion.cerrada',
                descripcion: 'Cerró sesión',
                entidadTipo: 'usuario',
                entidadId: $usuario->id,
                usuario: $usuario,
            );
        }

        Auth::logout();
    }
}
