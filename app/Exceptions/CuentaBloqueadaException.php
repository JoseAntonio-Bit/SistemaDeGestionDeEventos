<?php

namespace App\Exceptions;

use Exception;

class CuentaBloqueadaException extends Exception
{
    public function __construct(public readonly int $segundosRestantes)
    {
        $min = (int) ceil($segundosRestantes / 60);
        parent::__construct(
            "Demasiados intentos fallidos. Vuelve a intentarlo en {$min} " . ($min === 1 ? 'minuto' : 'minutos') . '.'
        );
    }
}
