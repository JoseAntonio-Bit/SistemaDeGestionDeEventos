<?php

namespace App\Interfaces;

use App\Models\TokenCuenta;
use App\Models\User;

interface ICuentaService
{
    /**
     * Genera un enlace de un solo uso para el usuario y devuelve el código en claro (solo existe aquí y en el correo).
     * Cualquier enlace anterior del mismo usuario deja de funcionar.
     */
    public function emitirToken(User $usuario, string $tipo, ?User $creador = null): string;

    /** Enlace válido: existe, no ha vencido y la cuenta sigue activa. Si no, null. */
    public function buscarVigente(string $token): ?TokenCuenta;

    /**
     * Guarda la contraseña, activa la cuenta (si era una invitación), invalida el enlace y cierra las demás sesiones.
     * Devuelve null si el enlace ya no es válido.
     */
    public function establecerContrasena(string $token, string $contrasena): ?User;

    /** Envía el correo con el enlace. Devuelve false (sin lanzar error) si el correo no se pudo enviar. */
    public function enviarCorreo(User $usuario, string $token, string $tipo): bool;
}
