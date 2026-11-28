@extends('layouts.panel')

@section('titulo', 'Pagos y adeudos')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
    <link href="{{ asset('css/pagos.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    @php
        // Si el envío falló, se vuelve a abrir el modal en el mismo modo (registrar o modificar).
        $modoAnterior = old('_modo');
        $idAnterior   = old('_id');
        $abrirModal   = $errors->any() && $modoAnterior && $idAnterior;
        $money        = fn ($v) => '$' . number_format((float) $v, 2);
    @endphp

    <div class="encabezado mb-4">
        <h1 class="titulo-serif">Pagos y adeudos</h1>
    </div>

    @if (session('exito'))
        <div class="alert alert-success" role="status">{{ session('exito') }}</div>
    @endif

    <div class="resumen-pagos row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="chip"><div class="t">Por cobrar (eventos confirmados)</div><div class="v">{{ $money($resumen['porCobrar']) }}</div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="chip"><div class="t">Cobrado</div><div class="v">{{ $money($resumen['cobrado']) }}</div></div>
        </div>
    </div>

    {{-- Pestañas --}}
    <ul class="nav nav-tabs pestanas mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $vista === 'adeudos' ? 'active' : '' }}"
               href="{{ $usuario->ruta('pagos.index', ['vista' => 'adeudos', 'buscar' => $buscar ?: null]) }}"
               @if($vista === 'adeudos') aria-current="page" @endif>Adeudos</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $vista === 'historial' ? 'active' : '' }}"
               href="{{ $usuario->ruta('pagos.index', ['vista' => 'historial', 'buscar' => $buscar ?: null]) }}"
               @if($vista === 'historial') aria-current="page" @endif>Pagos registrados</a>
        </li>
    </ul>

    {{-- Búsqueda por nombre del evento --}}
    <form method="GET" action="{{ $usuario->ruta('pagos.index') }}" class="filtros row g-2 align-items-end mb-4">
        <input type="hidden" name="vista" value="{{ $vista }}">
        <div class="col-12 col-md">
            <label for="buscar" class="form-label mb-1">Buscar por nombre del evento</label>
            <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" maxlength="100"
                   class="form-control" placeholder="Ej. Boda">
        </div>
        <div class="col-12 col-md-auto d-flex gap-2">
            <button type="submit" class="btn btn-principal">Buscar</button>
            @if ($buscar !== '')
                <a href="{{ $usuario->ruta('pagos.index', ['vista' => $vista]) }}" class="btn btn-secundario">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($lista->isEmpty())
        <div class="bloque text-center py-5">
            @if ($buscar !== '')
                <p class="mb-1">Ningún resultado coincide con tu búsqueda.</p>
                <a href="{{ $usuario->ruta('pagos.index', ['vista' => $vista]) }}">Quitar la búsqueda</a>
            @elseif ($vista === 'adeudos')
                <p class="mb-1">No hay adeudos pendientes.</p>
                <p class="text-muted mb-0">Aquí aparecen los eventos confirmados con saldo por cobrar.</p>
            @else
                <p class="mb-1">Aún no hay pagos registrados.</p>
            @endif
        </div>
    @elseif ($vista === 'adeudos')
        {{-- Adeudos: tarjetas --}}
        <div class="row g-4">
            @foreach ($lista as $evento)
                @php
                    $costo  = (float) $evento->costo_total;
                    $pagado = (float) ($evento->pagos_sum_monto ?? 0);
                    $saldo  = max($costo - $pagado, 0);
                    $avance = $costo > 0 ? min(100, round($pagado / $costo * 100)) : 0;
                    $datos  = [
                        'modo'    => 'registrar',
                        'id'      => $evento->id,
                        'nombre'  => $evento->nombre,
                        'cliente' => $evento->cliente->nombre,
                        'fecha'   => $evento->rangoFechas(),
                        'costo'   => $costo,
                        'pagado'  => $pagado,
                        'saldo'   => $saldo,
                        'max'     => $saldo,
                        'url'     => $usuario->ruta('pagos.store', $evento),
                    ];
                @endphp
                <div class="col-12 col-xl-6">
                    <article class="evento-card">
                        <header class="evento-card__cabecera">
                            <h2>{{ $evento->nombre }}</h2>
                            <span class="badge {{ $evento->claseEstado() }}">{{ $evento->etiquetaEstado() }}</span>
                        </header>

                        <dl class="evento-datos">
                            <dt>Cliente</dt><dd>{{ $evento->cliente->nombre }}</dd>
                            <dt>Fecha</dt><dd>{{ $evento->rangoFechas() }}</dd>
                            <dt>Costo total</dt><dd>{{ $money($costo) }}</dd>
                            <dt>Pagado</dt><dd>{{ $money($pagado) }} <span class="text-muted">({{ $avance }}%)</span></dd>
                            <dt>Debe</dt><dd><span class="deuda">{{ $money($saldo) }}</span></dd>
                            @if ($verResponsable)
                                <dt>Responsable</dt><dd>{{ $evento->creador->nombre }}</dd>
                            @endif
                        </dl>

                        <div class="progress progreso" role="progressbar" aria-label="Avance de pago"
                             aria-valuenow="{{ $avance }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $avance }}%"></div>
                        </div>

                        <footer class="evento-card__pie">
                            <button type="button" class="btn btn-principal btn-sm" data-pago data-id="{{ $evento->id }}"
                                    data-info="{{ json_encode($datos) }}">Registrar pago</button>
                        </footer>
                    </article>
                </div>
            @endforeach
        </div>
    @else
        {{-- Historial: tabla --}}
        <section class="bloque">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Evento</th>
                            <th scope="col">Cliente</th>
                            <th scope="col" class="text-end">Monto</th>
                            <th scope="col">Método</th>
                            <th scope="col">Referencia</th>
                            @if ($verResponsable) <th scope="col">Registró</th> @endif
                            <th scope="col"><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lista as $pago)
                            @php
                                $ev     = $pago->evento;
                                $costo  = (float) $ev->costo_total;
                                $pagado = (float) ($ev->pagos_sum_monto ?? 0);
                                $monto  = (float) $pago->monto;
                                $datos  = [
                                    'modo'       => 'editar',
                                    'id'         => $pago->id,
                                    'nombre'     => $ev->nombre,
                                    'cliente'    => $ev->cliente->nombre,
                                    'fecha'      => $ev->rangoFechas(),
                                    'costo'      => $costo,
                                    'pagado'     => $pagado,
                                    'saldo'      => max($costo - $pagado, 0),
                                    'max'        => max($costo - ($pagado - $monto), 0),
                                    'url'        => $usuario->ruta('pagos.update', $pago),
                                    'monto'      => $monto,
                                    'metodo'     => $pago->metodo,
                                    'fecha_pago' => $pago->fecha_pago->format('Y-m-d'),
                                    'referencia' => $pago->referencia,
                                    'notas'      => $pago->notas,
                                ];
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ $pago->fecha_pago->format('d/m/Y') }}</td>
                                <td>{{ $ev->nombre }}</td>
                                <td>{{ $ev->cliente->nombre }}</td>
                                <td class="text-end text-nowrap">{{ $money($monto) }}</td>
                                <td>{{ ucfirst($pago->metodo) }}</td>
                                <td>{{ $pago->referencia ?: '—' }}</td>
                                @if ($verResponsable) <td>{{ $pago->registrador?->nombre ?? '—' }}</td> @endif
                                <td class="text-end">
                                    <button type="button" class="btn btn-secundario btn-sm" data-pago-editar data-id="{{ $pago->id }}"
                                            data-info="{{ json_encode($datos) }}">Modificar</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if (! $lista->isEmpty())
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">
            <p class="text-muted mb-0">Mostrando {{ $lista->firstItem() }}–{{ $lista->lastItem() }} de {{ $lista->total() }}</p>
            {{ $lista->links('pagination.eventos') }}
        </div>
    @endif

    {{-- Modal: registrar o modificar pago --}}
    <div class="modal fade modal-evento" id="modal-pago" tabindex="-1" aria-labelledby="titulo-pago" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" id="form-pago" method="POST" action="" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" id="campo-method" {{ $modoAnterior === 'editar' ? '' : 'disabled' }}>
                <input type="hidden" name="_modo" id="campo-modo" value="{{ $modoAnterior ?? 'registrar' }}">
                <input type="hidden" name="_id" id="campo-id" value="{{ $idAnterior }}">

                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-pago">{{ $modoAnterior === 'editar' ? 'Modificar pago' : 'Registrar pago' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="pago-resumen mb-3">
                        <dl>
                            <dt>Evento</dt><dd id="r-nombre"></dd>
                            <dt>Cliente</dt><dd id="r-cliente"></dd>
                            <dt>Fecha</dt><dd id="r-fecha"></dd>
                            <dt>Costo total</dt><dd id="r-costo"></dd>
                            <dt>Pagado</dt><dd id="r-pagado"></dd>
                            <dt>Debe</dt><dd><span class="deuda" id="r-saldo"></span></dd>
                        </dl>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="monto" class="form-label">Monto del pago (MXN)</label>
                            <div class="input-group has-validation">
                                <input type="number" id="monto" name="monto" value="{{ old('monto') }}" min="0.01" step="0.01"
                                       class="form-control @error('monto') is-invalid @enderror" required>
                                <button type="button" class="btn btn-secundario" id="btn-liquidar">Liquidar saldo</button>
                                @error('monto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-text" id="nota-restante" aria-live="polite"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="metodo" class="form-label">Método de pago</label>
                            <select id="metodo" name="metodo" class="form-select @error('metodo') is-invalid @enderror" required>
                                @foreach ($metodos as $m)
                                    <option value="{{ $m }}" @selected(old('metodo', 'efectivo') === $m)>{{ ucfirst($m) }}</option>
                                @endforeach
                            </select>
                            @error('metodo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="fecha_pago" class="form-label">Fecha del pago</label>
                            <input type="date" id="fecha_pago" name="fecha_pago" value="{{ old('fecha_pago', now()->format('Y-m-d')) }}"
                                   max="{{ now()->format('Y-m-d') }}" class="form-control @error('fecha_pago') is-invalid @enderror" required>
                            @error('fecha_pago') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="referencia" class="form-label">Referencia (opcional)</label>
                            <input type="text" id="referencia" name="referencia" value="{{ old('referencia') }}" maxlength="255"
                                   class="form-control @error('referencia') is-invalid @enderror" placeholder="Folio, últimos 4 dígitos, clave de rastreo…">
                            @error('referencia') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="notas" class="form-label">Notas (opcional)</label>
                            <textarea id="notas" name="notas" rows="2" maxlength="1000"
                                      class="form-control @error('notas') is-invalid @enderror">{{ old('notas') }}</textarea>
                            @error('notas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-principal" id="btn-confirmar">{{ $modoAnterior === 'editar' ? 'Confirmar cambios' : 'Confirmar pago' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const modal   = bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-pago'));
    const form    = document.getElementById('form-pago');
    const monto   = document.getElementById('monto');
    const nota    = document.getElementById('nota-restante');
    const metodo  = document.getElementById('campo-method');
    const hoy     = @json(now()->format('Y-m-d'));
    let maximo = 0;   // lo máximo que puede valer este pago (saldo al registrar; saldo + monto actual al modificar)

    const dinero = v => '$' + Number(v).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function actualizarNota() {
        const valor = parseFloat(monto.value);
        if (isNaN(valor) || valor <= 0) { nota.textContent = 'Máximo permitido: ' + dinero(maximo) + '.'; return; }
        const restante = Math.round((maximo - valor) * 100) / 100;
        if (restante < 0)        nota.textContent = 'El monto supera el máximo permitido de ' + dinero(maximo) + '.';
        else if (restante === 0) nota.textContent = 'Con este monto el evento quedará liquidado.';
        else                     nota.textContent = 'Con este monto quedará un saldo de ' + dinero(restante) + '.';
    }

    function abrir(boton, conservarCampos) {
        const d = JSON.parse(boton.dataset.info);
        const editando = d.modo === 'editar';
        maximo = d.max;

        document.getElementById('r-nombre').textContent  = d.nombre;
        document.getElementById('r-cliente').textContent = d.cliente;
        document.getElementById('r-fecha').textContent   = d.fecha;
        document.getElementById('r-costo').textContent   = dinero(d.costo);
        document.getElementById('r-pagado').textContent  = dinero(d.pagado);
        document.getElementById('r-saldo').textContent   = dinero(d.saldo);
        monto.max = d.max;

        form.action = d.url;
        metodo.disabled = !editando;                                    // _method=PUT solo al modificar
        document.getElementById('campo-modo').value = d.modo;
        document.getElementById('campo-id').value = d.id;
        document.getElementById('titulo-pago').textContent = editando ? 'Modificar pago' : 'Registrar pago';
        document.getElementById('btn-confirmar').textContent = editando ? 'Confirmar cambios' : 'Confirmar pago';

        if (!conservarCampos) {
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            form.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
            monto.value = editando ? d.monto : '';
            form.elements['metodo'].value = editando ? d.metodo : 'efectivo';
            form.elements['fecha_pago'].value = editando ? d.fecha_pago : hoy;
            form.elements['referencia'].value = editando ? (d.referencia ?? '') : '';
            form.elements['notas'].value = editando ? (d.notas ?? '') : '';
        }

        actualizarNota();
        modal.show();
    }

    document.querySelectorAll('[data-pago], [data-pago-editar]').forEach(b => b.addEventListener('click', () => abrir(b, false)));
    monto.addEventListener('input', actualizarNota);
    document.getElementById('btn-liquidar').addEventListener('click', () => {
        monto.value = maximo.toFixed(2);
        actualizarNota();
    });

    @if ($abrirModal)
        // El envío falló: se vuelve a abrir el modal del mismo registro con los errores.
        const selector = @json($modoAnterior === 'editar' ? '[data-pago-editar]' : '[data-pago]') + '[data-id="' + @json((string) $idAnterior) + '"]';
        const previo = document.querySelector(selector);
        if (previo) abrir(previo, true);
    @endif
})();
</script>
@endpush
