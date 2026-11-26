<?php

namespace App\Providers;

use App\Interfaces\IAdministradorService;
use App\Interfaces\IAuthService;
use App\Interfaces\IGestorService;
use App\Interfaces\IMetricasService;
use App\Interfaces\ISuperadministradorService;
use App\Services\AdministradorService;
use App\Services\AuthService;
use App\Services\GestorService;
use App\Services\MetricasService;
use App\Services\SuperadministradorService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(IAuthService::class, AuthService::class);
        $this->app->bind(IMetricasService::class, MetricasService::class);
        $this->app->bind(ISuperadministradorService::class, SuperadministradorService::class);
        $this->app->bind(IAdministradorService::class, AdministradorService::class);
        $this->app->bind(IGestorService::class, GestorService::class);
    }

    public function boot(): void
    {
        //
    }
}
