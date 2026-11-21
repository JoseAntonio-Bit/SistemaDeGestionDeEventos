<?php

namespace App\Exceptions;

use Exception;

class CredencialesInvalidasException extends Exception
{
    public function __construct(public readonly ?int $intentosRestantes = null)
    {
        $mensaje = 'El correo o la contraseña no son correctos.';
        if ($intentosRestantes !== null) {
            $mensaje .= " Te quedan {$intentosRestantes} " . ($intentosRestantes === 1 ? 'intento' : 'intentos') . '.';
        }
        parent::__construct($mensaje);
    }
}
