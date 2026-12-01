<?php

use App\Http\Controllers\AdministradorController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\GestorController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\SuperadministradorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Login (solo para quien NO tiene sesión)
Route::middleware('invitado')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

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

        // Gestión de salones y auditoría: solo existen para el superadministrador.
        if ($rol === 'superadministrador') {
            Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');

            Route::resource('salones', SalonController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['salones' => 'salon']);
        }
    });
}
