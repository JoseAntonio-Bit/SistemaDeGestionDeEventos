<?php

namespace App\Services;

use App\Interfaces\IAuditoriaService;
use App\Interfaces\ICuentaService;
use App\Interfaces\IUsuarioService;
use App\Models\Bitacora;
use App\Models\Rol;
use App\Models\TokenCuenta;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UsuarioService implements IUsuarioService
{
    public function __construct(
        private readonly ICuentaService $cuentas,
        private readonly IAuditoriaService $auditoria,
    ) {
    }

    public function listar(User $actor, ?string $buscar, ?string $rol, ?string $estado, int $porPagina = 10): LengthAwarePaginator
    {
        $esSuper = $actor->tieneRol(Rol::SUPERADMINISTRADOR);

        return User::query()
            ->with(['rol:id,nombre,slug', 'creador:id,nombre', 'tokensCuenta'])
            ->when(! $esSuper, fn ($q) => $q
                ->where('creado_por', $actor->id)
                ->whereHas('rol', fn ($q) => $q->where('slug', Rol::GESTOR)))
            ->when($buscar, fn ($q) => $q->where(fn ($q) => $q
                ->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('email', 'like', "%{$buscar}%")))
            ->when($rol, fn ($q) => $q->whereHas('rol', fn ($q) => $q->where('slug', $rol)))
            ->when($estado === 'pendiente', fn ($q) => $q->whereNull('activado_at'))
            ->when($estado === 'activa', fn ($q) => $q->whereNotNull('activado_at')->where('activo', true))
            ->when($estado === 'desactivada', fn ($q) => $q->whereNotNull('activado_at')->where('activo', false))
            ->orderBy('nombre')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function administradoresActivos(): Collection
    {
        return User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', Rol::ADMINISTRADOR))
            ->where('activo', true)
            ->whereNotNull('activado_at')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    public function crear(User $actor, array $datos): array
    {
        $esSuper  = $actor->tieneRol(Rol::SUPERADMINISTRADOR);
        $rolSlug  = $esSuper ? $datos['rol'] : Rol::GESTOR;
        // El gestor "pertenece" al administrador responsable; el administrador, a quien lo dio de alta.
        $creadoPor = $rolSlug === Rol::GESTOR
            ? ($esSuper ? (int) $datos['administrador_id'] : $actor->id)
            : $actor->id;

        [$usuario, $token] = DB::transaction(function () use ($actor, $datos, $rolSlug, $creadoPor) {
            $usuario = User::create([
                'nombre'     => $datos['nombre'],
                'email'      => $datos['email'],
                'password'   => Str::random(64),                       // contraseña desconocida: nadie puede entrar hasta aceptar la invitación
                'rol_id'     => Rol::where('slug', $rolSlug)->value('id'),
                'activo'     => true,
                'creado_por' => $creadoPor,
            ]);

            $token = $this->cuentas->emitirToken($usuario, TokenCuenta::INVITACION, $actor);

            $this->auditoria->registrar(
                accion: 'usuario.creado',
                descripcion: "Cuenta de «{$usuario->nombre}» ({$usuario->loadMissing('rol')->rol->nombre}) creada",
                entidadTipo: 'usuario',
                entidadId: $usuario->id,
                despues: $this->instantanea($usuario),
                usuario: $actor,
            );

            return [$usuario, $token];
        });

        // El correo se envía ya confirmada la transacción.
        return ['usuario' => $usuario, 'correo_enviado' => $this->enviar($actor, $usuario, $token, TokenCuenta::INVITACION)];
    }

    public function actualizar(User $actor, User $objetivo, array $datos): array
    {
        $email        = mb_strtolower(trim($datos['email']));
        $cambioCorreo = $email !== $objetivo->email;

        if ($cambioCorreo && ! $objetivo->estaPendiente()) {
            throw ValidationException::withMessages(['email' => 'El correo de una cuenta ya activada no se puede cambiar.']);
        }

        $token = DB::transaction(function () use ($actor, $objetivo, $datos, $email, $cambioCorreo) {
            $antes = $this->instantanea($objetivo);

            $objetivo->nombre = $datos['nombre'];
            $objetivo->email  = $email;

            if ($actor->tieneRol(Rol::SUPERADMINISTRADOR) && $objetivo->tieneRol(Rol::GESTOR) && ! empty($datos['administrador_id'])) {
                $objetivo->creado_por = (int) $datos['administrador_id'];
            }

            $objetivo->save();
            $objetivo->unsetRelation('creador');

            [$cambiosAntes, $cambiosDespues] = Bitacora::diferencias($antes, $this->instantanea($objetivo));

            if ($cambiosDespues) {
                $this->auditoria->registrar(
                    accion: 'usuario.modificado',
                    descripcion: "Cuenta de «{$objetivo->nombre}» modificada",
                    entidadTipo: 'usuario',
                    entidadId: $objetivo->id,
                    antes: $cambiosAntes,
                    despues: $cambiosDespues,
                    usuario: $actor,
                );
            }

            // Si se corrigió el correo de una invitación pendiente, el enlace anterior ya no sirve.
            return $cambioCorreo ? $this->cuentas->emitirToken($objetivo, TokenCuenta::INVITACION, $actor) : null;
        });

        return [
            'usuario'        => $objetivo,
            'correo_enviado' => $token ? $this->enviar($actor, $objetivo, $token, TokenCuenta::INVITACION) : null,
        ];
    }

    public function cambiarEstado(User $actor, User $objetivo, bool $activo): array
    {
        if ($objetivo->estaPendiente()) {
            $this->rechazar('Esta cuenta aún no se activa. Reenvía o cancela la invitación.');
        }

        if ((bool) $objetivo->activo === $activo) {
            return ['gestores_activos' => 0];
        }

        DB::transaction(function () use ($actor, $objetivo, $activo) {
            $objetivo->forceFill(['activo' => $activo, 'remember_token' => null])->save();

            if (! $activo) {
                $this->cerrarSesiones($objetivo);
            }

            $this->auditoria->registrar(
                accion: $activo ? 'usuario.activado' : 'usuario.desactivado',
                descripcion: "Cuenta de «{$objetivo->nombre}» " . ($activo ? 'activada' : 'desactivada'),
                entidadTipo: 'usuario',
                entidadId: $objetivo->id,
                antes: ['activo' => ! $activo],
                despues: ['activo' => $activo],
                usuario: $actor,
            );
        });

        // Los gestores de un administrador desactivado siguen activos (acordado).
        $gestores = (! $activo && $objetivo->tieneRol(Rol::ADMINISTRADOR))
            ? $objetivo->gestores()->where('users.activo', true)->count()
            : 0;

        return ['gestores_activos' => $gestores];
    }

    public function reenviarInvitacion(User $actor, User $objetivo): bool
    {
        if (! $objetivo->estaPendiente()) {
            $this->rechazar('Esta cuenta ya está activada.');
        }

        $token = DB::transaction(fn () => $this->cuentas->emitirToken($objetivo, TokenCuenta::INVITACION, $actor));

        return $this->enviar($actor, $objetivo, $token, TokenCuenta::INVITACION);
    }

    public function cancelarInvitacion(User $actor, User $objetivo): void
    {
        if (! $objetivo->estaPendiente()) {
            $this->rechazar('Solo se puede cancelar la invitación de una cuenta que aún no se activa.');
        }
        if ($objetivo->usuariosCreados()->exists()) {
            $this->rechazar('No se puede cancelar: esta cuenta tiene otras cuentas asignadas.');
        }

        DB::transaction(function () use ($actor, $objetivo) {
            $this->auditoria->registrar(
                accion: 'usuario.invitacion_cancelada',
                descripcion: "Invitación de «{$objetivo->nombre}» cancelada; la cuenta pendiente se eliminó",
                entidadTipo: 'usuario',
                entidadId: $objetivo->id,
                antes: $this->instantanea($objetivo),
                usuario: $actor,
            );

            $objetivo->delete();   // una cuenta pendiente no tiene actividad; sus enlaces se borran en cascada
        });
    }

    public function enviarRestablecimiento(User $actor, User $objetivo): bool
    {
        if ($objetivo->estaPendiente()) {
            $this->rechazar('Esta cuenta aún no se activa: reenvía la invitación.');
        }
        if (! $objetivo->activo) {
            $this->rechazar('La cuenta está desactivada. Actívala primero.');
        }

        $token = DB::transaction(fn () => $this->cuentas->emitirToken($objetivo, TokenCuenta::RESTABLECER, $actor));

        return $this->enviar($actor, $objetivo, $token, TokenCuenta::RESTABLECER);
    }

    /** Envía el correo y, si salió, deja constancia en la bitácora. */
    private function enviar(User $actor, User $usuario, string $token, string $tipo): bool
    {
        $enviado = $this->cuentas->enviarCorreo($usuario, $token, $tipo);

        if ($enviado) {
            $invitacion = $tipo === TokenCuenta::INVITACION;

            $this->auditoria->registrar(
                accion: $invitacion ? 'usuario.invitacion_enviada' : 'usuario.restablecimiento_enviado',
                descripcion: ($invitacion ? 'Invitación enviada a ' : 'Enlace para restablecer la contraseña enviado a ') . $usuario->email,
                entidadTipo: 'usuario',
                entidadId: $usuario->id,
                usuario: $actor,
            );
        }

        return $enviado;
    }

    private function cerrarSesiones(User $usuario): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
        }
    }

    /** Datos de la cuenta tal como se guardan en la bitácora (nunca incluye contraseñas). */
    private function instantanea(User $usuario): array
    {
        $usuario->loadMissing(['rol:id,nombre,slug', 'creador:id,nombre']);

        return [
            'nombre'        => $usuario->nombre,
            'email'         => $usuario->email,
            'rol'           => $usuario->rol?->nombre,
            'administrador' => $usuario->tieneRol(Rol::GESTOR) ? $usuario->creador?->nombre : null,
            'activo'        => (bool) $usuario->activo,
        ];
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['accion' => $mensaje]);
    }
}
