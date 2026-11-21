<?php

namespace App\Exceptions;

use Exception;

class CuentaInactivaException extends Exception
{
    public function __construct()
    {
        parent::__construct('Tu cuenta está desactivada. Contacta a un administrador.');
    }
}
