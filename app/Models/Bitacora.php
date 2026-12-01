<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de auditoría. Solo se crea a través de AuditoriaService.
 * Desde la aplicación no se puede editar ni borrar (los eventos "updating" y "deleting" se cancelan).
 */
class Bitacora extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'bitacora';

    protected $guarded = [];

    public const MODULOS = [
        'pago'    => 'Pagos',
        'evento'  => 'Eventos',
        'salon'   => 'Salones',
        'acceso'  => 'Accesos',
        'usuario' => 'Usuarios',
    ];

    /** [módulo => [acción => etiqueta]] */
    public const ACCIONES = [
        'pago' => [
            'pago.registrado' => 'Pago registrado',
            'pago.modificado' => 'Pago modificado',
            'pago.anulado'    => 'Pago anulado',
        ],
        'evento' => [
            'evento.creado'              => 'Evento creado',
            'evento.modificado'          => 'Evento modificado',
            'evento.eliminado'           => 'Evento eliminado',
            'evento.estado_actualizado'  => 'Estado de evento actualizado',
        ],
        'salon' => [
            'salon.creado'     => 'Salón creado',
            'salon.modificado' => 'Salón modificado',
            'salon.eliminado'  => 'Salón eliminado',
        ],
        'acceso' => [
            'sesion.iniciada'   => 'Inicio de sesión',
            'sesion.cerrada'    => 'Cierre de sesión',
            'cuenta.bloqueada'  => 'Cuenta bloqueada',
        ],
        'usuario' => [
            'usuario.creado'                   => 'Cuenta creada',
            'usuario.modificado'               => 'Cuenta modificada',
            'usuario.activado'                 => 'Cuenta activada',
            'usuario.desactivado'              => 'Cuenta desactivada',
            'usuario.invitacion_enviada'       => 'Invitación enviada',
            'usuario.invitacion_cancelada'     => 'Invitación cancelada',
            'usuario.restablecimiento_enviado' => 'Enlace de restablecimiento enviado',
            'usuario.contrasena_establecida'   => 'Contraseña establecida',
        ],
    ];

    private const ETIQUETAS_CAMPOS = [
        'nombre' => 'Nombre', 'cliente' => 'Cliente', 'lugar' => 'Lugar', 'inicio' => 'Inicio', 'fin' => 'Fin',
        'estado' => 'Estado', 'costo_total' => 'Costo total', 'descripcion' => 'Descripción',
        'monto' => 'Monto', 'metodo' => 'Método', 'fecha_pago' => 'Fecha del pago', 'referencia' => 'Referencia', 'notas' => 'Notas',
        'capacidad' => 'Capacidad', 'direccion' => 'Dirección', 'margen_minutos' => 'Margen (min)', 'activo' => 'Activo', 'imagen' => 'Imagen',
        'email' => 'Correo', 'rol' => 'Rol', 'administrador' => 'Administrador responsable',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    protected function casts(): array
    {
        return [
            'antes'      => 'array',
            'despues'    => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return array<string,string> acción => etiqueta, de todos los módulos */
    public static function todasLasAcciones(): array
    {
        return array_merge(...array_values(self::ACCIONES));
    }

    public static function etiquetaAccion(string $accion): string
    {
        return self::todasLasAcciones()[$accion] ?? $accion;
    }

    public function modulo(): string
    {
        foreach (self::ACCIONES as $modulo => $acciones) {
            if (array_key_exists($this->accion, $acciones)) {
                return $modulo;
            }
        }

        return 'acceso';
    }

    /** Lista legible de cambios: [['campo' => ..., 'antes' => ..., 'despues' => ...], ...] */
    public function cambios(): array
    {
        $antes   = $this->antes ?? [];
        $despues = $this->despues ?? [];
        $campos  = array_unique([...array_keys($antes), ...array_keys($despues)]);

        return array_values(array_map(fn ($campo) => [
            'campo'   => self::ETIQUETAS_CAMPOS[$campo] ?? ucfirst(str_replace('_', ' ', $campo)),
            'antes'   => array_key_exists($campo, $antes) ? self::formatear($campo, $antes[$campo]) : '—',
            'despues' => array_key_exists($campo, $despues) ? self::formatear($campo, $despues[$campo]) : '—',
        ], $campos));
    }

    public static function formatear(string $campo, mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return match (true) {
            in_array($campo, ['monto', 'costo_total'], true) => '$' . number_format((float) $valor, 2),
            is_bool($valor)                                  => $valor ? 'Sí' : 'No',
            in_array($campo, ['estado', 'metodo'], true)     => ucfirst((string) $valor),
            default                                          => (string) $valor,
        };
    }

    /**
     * Deja solo los campos que cambiaron.
     *
     * @return array{0: array, 1: array} [antes, despues]
     */
    public static function diferencias(array $antes, array $despues): array
    {
        $a = [];
        $d = [];

        foreach (array_unique([...array_keys($antes), ...array_keys($despues)]) as $clave) {
            $valorAntes   = $antes[$clave] ?? null;
            $valorDespues = $despues[$clave] ?? null;

            if (json_encode($valorAntes) !== json_encode($valorDespues)) {
                $a[$clave] = $valorAntes;
                $d[$clave] = $valorDespues;
            }
        }

        return [$a, $d];
    }
}
