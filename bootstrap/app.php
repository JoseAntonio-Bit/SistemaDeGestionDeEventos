<?php

use App\Http\Middlewares\RedirigirSiAutenticado;
use App\Http\Middlewares\SoloAdministrador;
use App\Http\Middlewares\SoloGestor;
use App\Http\Middlewares\SoloSuperadministrador;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'invitado'               => RedirigirSiAutenticado::class,
            'rol.superadministrador' => SoloSuperadministrador::class,
            'rol.administrador'      => SoloAdministrador::class,
            'rol.gestor'             => SoloGestor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Las vistas resources/views/errors/{403,404,419,429,500}.blade.php se usan automáticamente.
    })->create();
