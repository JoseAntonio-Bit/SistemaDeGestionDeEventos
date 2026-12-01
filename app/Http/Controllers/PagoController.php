<?php

namespace App\Http\Controllers;

use App\Http\Requests\PagoAnulacionRequest;
use App\Http\Requests\PagoRequest;
use App\Interfaces\IAuditoriaService;
use App\Interfaces\IPagoService;
use App\Models\Bitacora;
use App\Models\Evento;
use App\Models\Pago;
use App\Models\Rol;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pagos y adeudos para los 3 roles; cada uno ve únicamente lo suyo (User::idsVisibles). */
class PagoController extends Controller
{
    public function __construct(
        private readonly IPagoService $servicio,
        private readonly IAuditoriaService $auditoria,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $usuario = $request->user()->loadMissing('rol');
        $vista   = $request->query('vista') === 'historial' ? 'historial' : 'adeudos';
        $buscar  = is_string($request->query('buscar')) ? trim($request->query('buscar')) : '';
        $buscar  = $buscar !== '' ? mb_substr($buscar, 0, 100) : null;

        $lista = $vista === 'historial'
            ? $this->servicio->historial($usuario, $buscar)
            : $this->servicio->adeudos($usuario, $buscar);

        // Al liquidar el último adeudo de la última página, vuelve a la página anterior.
        if ($lista->currentPage() > 1 && $lista->isEmpty()) {
            return redirect()->to($lista->url($lista->lastPage()));
        }

        return view('pagos.index', [
            'usuario'        => $usuario,
            'vista'          => $vista,
            'buscar'         => $buscar ?? '',
            'lista'          => $lista,
            'resumen'        => $this->servicio->resumen($usuario),
            'metodos'        => Pago::METODOS,
            'verResponsable' => ! $usuario->tieneRol(Rol::GESTOR),
            'puedeAnular'    => ! $usuario->tieneRol(Rol::GESTOR),
        ]);
    }

    public function store(PagoRequest $request, Evento $evento): RedirectResponse
    {
        $r = $this->servicio->registrar($request->user(), $evento, $request->validated());

        $mensaje = 'Pago de $' . number_format((float) $r['pago']->monto, 2) . " registrado en «{$evento->nombre}»."
            . $this->cierre($r);

        return back()->with('exito', $mensaje);
    }

    public function update(PagoRequest $request, Pago $pago): RedirectResponse
    {
        $r = $this->servicio->actualizar($request->user(), $pago, $request->validated());

        $mensaje = "Pago modificado en «{$pago->evento->nombre}»: de $" . number_format($r['monto_anterior'], 2)
            . ' a $' . number_format((float) $r['pago']->monto, 2) . '.'
            . $this->cierre($r);

        return back()->with('exito', $mensaje);
    }

    public function anular(PagoAnulacionRequest $request, Pago $pago): RedirectResponse
    {
        $r = $this->servicio->anular($request->user(), $pago, $request->validated('motivo_anulacion'));

        $mensaje = 'Pago de $' . number_format($r['monto_anterior'], 2) . " anulado en «{$pago->evento->nombre}»."
            . $this->cierre($r);

        return back()->with('exito', $mensaje);
    }

    /** Movimientos de un pago (de la bitácora). Incluye pagos anulados, por eso no usa el binding del modelo. */
    public function historial(int $id): JsonResponse
    {
        $pago = Pago::withoutGlobalScopes()->with('evento:id,nombre')->findOrFail($id);
        Gate::authorize('historial', $pago);

        $movimientos = $this->auditoria->historialDe('pago', $pago->id)->map(fn (Bitacora $b) => [
            'fecha'       => $b->created_at->format('d/m/Y H:i'),
            'usuario'     => ($b->usuario_nombre ?? 'Sistema') . ($b->usuario_rol ? ' (' . ucfirst($b->usuario_rol) . ')' : ''),
            'accion'      => Bitacora::etiquetaAccion($b->accion),
            'descripcion' => $b->descripcion,
            'motivo'      => $b->motivo,
            'cambios'     => $b->cambios(),
        ])->values();

        return response()->json([
            'pago' => [
                'evento'  => $pago->evento->nombre,
                'monto'   => '$' . number_format((float) $pago->monto, 2),
                'anulado' => $pago->estaAnulado(),
            ],
            'movimientos' => $movimientos,
        ]);
    }

    /** Frase final del mensaje: saldo restante o liquidación, y cambio de estado si lo hubo. */
    private function cierre(array $r): string
    {
        $cambio = $r['estado_nuevo'] !== $r['estado_anterior'];
        $nuevo  = '«' . ucfirst($r['estado_nuevo']) . '»';

        if ($r['liquidado']) {
            return ' El evento quedó liquidado' . ($cambio ? " y pasó a {$nuevo}" : '') . '.';
        }

        return ' Saldo pendiente: $' . number_format($r['saldo'], 2) . '.'
            . ($cambio ? " El evento volvió a {$nuevo} porque tiene saldo pendiente." : '');
    }
}
