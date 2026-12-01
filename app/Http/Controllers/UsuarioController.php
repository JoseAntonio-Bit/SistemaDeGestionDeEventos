<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Interfaces\IUsuarioService;
use App\Models\Rol;
use App\Models\TokenCuenta;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Alta y administración de cuentas.
 * Superadministrador: administradores y gestores. Administrador: solo sus gestores.
 * La política UserPolicy decide sobre qué cuentas puede actuar cada quien.
 */
class UsuarioController extends Controller
{
    public function __construct(private readonly IUsuarioService $servicio)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', User::class);

        $actor   = $request->user()->loadMissing('rol');
        $esSuper = $actor->tieneRol(Rol::SUPERADMINISTRADOR);

        $buscar = is_string($request->query('buscar')) ? trim($request->query('buscar')) : '';
        $buscar = $buscar !== '' ? mb_substr($buscar, 0, 100) : null;
        $rol    = $esSuper && in_array($request->query('rol'), [Rol::ADMINISTRADOR, Rol::GESTOR], true) ? $request->query('rol') : null;
        $estado = in_array($request->query('estado'), ['pendiente', 'activa', 'desactivada'], true) ? $request->query('estado') : null;

        $usuarios = $this->servicio->listar($actor, $buscar, $rol, $estado);

        // Si se eliminó la última cuenta de la última página, vuelve a la página anterior.
        if ($usuarios->currentPage() > 1 && $usuarios->isEmpty()) {
            return redirect()->to($usuarios->url($usuarios->lastPage()));
        }

        return view('usuarios.index', [
            'usuario'         => $actor,
            'usuarios'        => $usuarios,
            'esSuper'         => $esSuper,
            'administradores' => $esSuper ? $this->servicio->administradoresActivos() : collect(),
            'buscar'          => $buscar ?? '',
            'rol'             => $rol,
            'estado'          => $estado,
            'vigenciaHoras'   => TokenCuenta::VIGENCIA_HORAS,
        ]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $r = $this->servicio->crear($request->user(), $request->validated());
        $u = $r['usuario']->loadMissing('rol');

        $redireccion = redirect()->to($request->user()->ruta('usuarios.index'))
            ->with('exito', "Se creó la cuenta de «{$u->nombre}» ({$u->rol->nombre}).");

        return $r['correo_enviado']
            ? $redireccion->with('exito', "Se creó la cuenta de «{$u->nombre}» ({$u->rol->nombre}) y se envió una invitación a {$u->email}. El enlace vence en " . TokenCuenta::VIGENCIA_HORAS[TokenCuenta::INVITACION] . ' horas.')
            : $redireccion->with('aviso', 'La cuenta se creó, pero no se pudo enviar el correo. Usa «Reenviar invitación» cuando el correo esté configurado.');
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $r = $this->servicio->actualizar($request->user(), $usuario, $request->validated());

        $redireccion = back()->with('exito', "La cuenta de «{$usuario->nombre}» se actualizó correctamente.");

        if ($r['correo_enviado'] === true) {
            $redireccion->with('exito', "La cuenta de «{$usuario->nombre}» se actualizó y se envió una nueva invitación a {$usuario->email}.");
        } elseif ($r['correo_enviado'] === false) {
            $redireccion->with('aviso', 'Se guardó el nuevo correo, pero no se pudo enviar la invitación. Usa «Reenviar invitación».');
        }

        return $redireccion;
    }

    public function desactivar(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('desactivar', $usuario);

        $r = $this->servicio->cambiarEstado($request->user(), $usuario, false);

        $mensaje = "La cuenta de «{$usuario->nombre}» se desactivó y se cerraron sus sesiones.";
        if ($r['gestores_activos'] > 0) {
            $mensaje .= " Sus {$r['gestores_activos']} gestores siguen activos.";
        }

        return back()->with('exito', $mensaje);
    }

    public function activar(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('activar', $usuario);

        $this->servicio->cambiarEstado($request->user(), $usuario, true);

        return back()->with('exito', "La cuenta de «{$usuario->nombre}» se activó.");
    }

    public function reenviarInvitacion(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('reenviarInvitacion', $usuario);

        return $this->servicio->reenviarInvitacion($request->user(), $usuario)
            ? back()->with('exito', "Se envió una nueva invitación a {$usuario->email}. El enlace anterior ya no funciona.")
            : back()->with('aviso', 'No se pudo enviar el correo. Revisa la configuración del correo e inténtalo de nuevo.');
    }

    public function cancelarInvitacion(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('cancelarInvitacion', $usuario);

        $nombre = $usuario->nombre;
        $this->servicio->cancelarInvitacion($request->user(), $usuario);

        return back()->with('exito', "Se canceló la invitación de «{$nombre}» y se eliminó la cuenta pendiente.");
    }

    public function restablecer(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('restablecer', $usuario);

        return $this->servicio->enviarRestablecimiento($request->user(), $usuario)
            ? back()->with('exito', "Se envió a {$usuario->email} un enlace para crear una nueva contraseña. Vence en " . TokenCuenta::VIGENCIA_HORAS[TokenCuenta::RESTABLECER] . ' horas.')
            : back()->with('aviso', 'No se pudo enviar el correo. Revisa la configuración del correo e inténtalo de nuevo.');
    }
}
