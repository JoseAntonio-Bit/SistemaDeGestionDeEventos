<?php

use App\Http\Controllers\AdministradorController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\GestorController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\SuperadministradorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Login (solo para quien NO tiene sesión)
Route::middleware('invitado')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Enlaces de los correos (invitación y restablecimiento de contraseña). Públicos, de un solo uso y con límite de intentos.
Route::middleware('throttle:10,1')->group(function () {
    Route::get('/cuenta/activar/{token}', [CuentaController::class, 'mostrar'])
        ->where('token', '[A-Za-z0-9]{64}')->name('cuenta.activar');
    Route::post('/cuenta/activar/{token}', [CuentaController::class, 'guardar'])
        ->where('token', '[A-Za-z0-9]{64}')->name('cuenta.activar.guardar');
});

// Un grupo por rol: cada middleware deja pasar únicamente a su rol.
// Nombres de ruta: {rol}.panel, {rol}.eventos.index, {rol}.eventos.store, etc.
$paneles = [
    'superadministrador' => SuperadministradorController::class,
    'administrador'      => AdministradorController::class,
    'gestor'             => GestorController::class,
];

foreach ($paneles as $rol => $controlador) {
    Route::prefix($rol)->name("{$rol}.")->middleware("rol.{$rol}")->group(function () use ($rol, $controlador) {
        Route::get('/panel', [$controlador, 'panel'])->name('panel');

        // El gestor no tiene ruta para eliminar eventos.
        Route::resource('eventos', EventoController::class)
            ->only($rol === 'gestor' ? ['index', 'store', 'update'] : ['index', 'store', 'update', 'destroy']);

        // Pagos y adeudos: lista de adeudos / historial y registro manual de pagos.
        Route::get('pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::post('pagos/{evento}', [PagoController::class, 'store'])->name('pagos.store');
        Route::put('pagos/{pago}', [PagoController::class, 'update'])->name('pagos.update');
        Route::post('pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');
        Route::get('pagos/{id}/historial', [PagoController::class, 'historial'])->whereNumber('id')->name('pagos.historial');

        // Agenda: calendario mensual y su fuente de datos (JSON).
        Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
        Route::get('agenda/eventos', [AgendaController::class, 'eventos'])->name('agenda.eventos');

        // Horarios ocupados de un salón en un día (solo horas) para avisar al crear o editar eventos.
        Route::get('disponibilidad', [DisponibilidadController::class, 'index'])->name('disponibilidad.index');

        // Alta y administración de cuentas: superadministrador (todas) y administrador (sus gestores).
        if (in_array($rol, ['superadministrador', 'administrador'], true)) {
            Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
            Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
            Route::put('usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
            Route::post('usuarios/{usuario}/activar', [UsuarioController::class, 'activar'])->name('usuarios.activar');
            Route::post('usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
            Route::post('usuarios/{usuario}/invitacion', [UsuarioController::class, 'reenviarInvitacion'])->name('usuarios.invitacion');
            Route::delete('usuarios/{usuario}/invitacion', [UsuarioController::class, 'cancelarInvitacion'])->name('usuarios.invitacion.cancelar');
            Route::post('usuarios/{usuario}/restablecer', [UsuarioController::class, 'restablecer'])->name('usuarios.restablecer');
        }

        // Gestión de salones y auditoría: solo existen para el superadministrador.
        if ($rol === 'superadministrador') {
            Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');

            Route::resource('salones', SalonController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['salones' => 'salon']);
        }
    });
}
