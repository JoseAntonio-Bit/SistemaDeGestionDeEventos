<?php

namespace App\Providers;

use App\Interfaces\IAdministradorService;
use App\Interfaces\IAgendaService;
use App\Interfaces\IAuditoriaService;
use App\Interfaces\IAuthService;
use App\Interfaces\ICuentaService;
use App\Interfaces\IDisponibilidadService;
use App\Interfaces\IEventoService;
use App\Interfaces\IGestorService;
use App\Interfaces\IMenuService;
use App\Interfaces\IMetricasService;
use App\Interfaces\IPagoService;
use App\Interfaces\ISalonService;
use App\Interfaces\IUsuarioService;
use App\Interfaces\ISuperadministradorService;
use App\Services\AdministradorService;
use App\Services\AgendaService;
use App\Services\AuditoriaService;
use App\Services\AuthService;
use App\Services\CuentaService;
use App\Services\DisponibilidadService;
use App\Services\EventoService;
use App\Services\GestorService;
use App\Services\MenuService;
use App\Services\MetricasService;
use App\Services\PagoService;
use App\Services\SalonService;
use App\Services\UsuarioService;
use App\Services\SuperadministradorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(IAuthService::class, AuthService::class);
        $this->app->bind(IMetricasService::class, MetricasService::class);
        $this->app->bind(IMenuService::class, MenuService::class);
        $this->app->bind(IEventoService::class, EventoService::class);
        $this->app->bind(IPagoService::class, PagoService::class);
        $this->app->bind(IAgendaService::class, AgendaService::class);
        $this->app->bind(IAuditoriaService::class, AuditoriaService::class);
        $this->app->bind(ICuentaService::class, CuentaService::class);
        $this->app->bind(IUsuarioService::class, UsuarioService::class);
        $this->app->bind(ISalonService::class, SalonService::class);
        $this->app->bind(IDisponibilidadService::class, DisponibilidadService::class);
        $this->app->bind(ISuperadministradorService::class, SuperadministradorService::class);
        $this->app->bind(IAdministradorService::class, AdministradorService::class);
        $this->app->bind(IGestorService::class, GestorService::class);
    }

    public function boot(): void
    {
        // El layout del panel recibe menú, título y usuario sin que cada controlador los pase.
        View::composer('layouts.panel', function ($vista) {
            if ($usuario = Auth::user()) {
                $vista->with(app(IMenuService::class)->para($usuario->loadMissing('rol')));
            }
        });
    }
}
