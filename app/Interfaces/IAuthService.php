<?php

namespace App\Interfaces;

use App\Models\User;

interface IAuthService
{
    /**
     * @throws \App\Exceptions\CredencialesInvalidasException
     * @throws \App\Exceptions\CuentaBloqueadaException
     * @throws \App\Exceptions\CuentaInactivaException
     */
    public function iniciarSesion(string $email, string $password, bool $recordar = false): User;

    public function cerrarSesion(): void;
}
