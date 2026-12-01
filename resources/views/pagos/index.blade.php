@extends('layouts.panel')

@section('titulo', 'Pagos y adeudos')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
    <link href="{{ asset('css/pagos.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    @php
        // Si el envío falló, se vuelve a abrir el modal en el mismo modo (registrar, modificar o anular).
        $modoAnterior = old('_modo');
        $idAnterior   = old('_id');
        $abrirModal   = $errors->any() && $modoAnterior && $idAnterior;
        $modoPrincipal = in_array($modoAnterior, ['registrar', 'editar'], true) ? $modoAnterior : 'registrar';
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
                                $ev       = $pago->evento;
                                $anulado  = $pago->estaAnulado();
                                $costo    = (float) $ev->costo_total;
                                $pagado   = (float) ($ev->pagos_sum_monto ?? 0);
                                $monto    = (float) $pago->monto;
                                $datos    = [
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
                                $datosAnular = [
                                    'id'         => $pago->id,
                                    'evento'     => $ev->nombre,
                                    'monto'      => $monto,
                                    'fecha_pago' => $pago->fecha_pago->format('d/m/Y'),
                                    'url'        => $usuario->ruta('pagos.anular', $pago),
                                ];
                            @endphp
                            <tr class="{{ $anulado ? 'fila-anulada' : '' }}">
                                <td class="text-nowrap">{{ $pago->fecha_pago->format('d/m/Y') }}</td>
                                <td>
                                    {{ $ev->nombre }}
                                    @if ($anulado)
                                        <span class="badge text-bg-danger ms-1" title="Motivo: {{ $pago->motivo_anulacion }}">Anulado</span>
                                    @endif
                                </td>
                                <td>{{ $ev->cliente->nombre }}</td>
                                <td class="text-end text-nowrap"><span class="{{ $anulado ? 'monto-anulado' : '' }}">{{ $money($monto) }}</span></td>
                                <td>{{ ucfirst($pago->metodo) }}</td>
                                <td>{{ $pago->referencia ?: '—' }}</td>
                                @if ($verResponsable) <td>{{ $pago->registrador?->nombre ?? '—' }}</td> @endif
                                <td class="text-end text-nowrap">
                                    @unless ($anulado)
                                        <button type="button" class="btn btn-secundario btn-sm" data-pago-editar data-id="{{ $pago->id }}"
                                                data-info="{{ json_encode($datos) }}">Modificar</button>
                                        @if ($puedeAnular)
                                            <button type="button" class="btn btn-peligro btn-sm" data-pago-anular data-id="{{ $pago->id }}"
                                                    data-info="{{ json_encode($datosAnular) }}">Anular</button>
                                        @endif
                                    @endunless
                                    <button type="button" class="btn btn-secundario btn-sm" data-historial
                                            data-url="{{ $usuario->ruta('pagos.historial', $pago->id) }}">Historial</button>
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
                <input type="hidden" name="_method" value="PUT" id="campo-method" {{ $modoPrincipal === 'editar' ? '' : 'disabled' }}>
                <input type="hidden" name="_modo" id="campo-modo" value="{{ $modoPrincipal }}">
                <input type="hidden" name="_id" id="campo-id" value="{{ $modoAnterior === 'anular' ? '' : $idAnterior }}">

                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-pago">{{ $modoPrincipal === 'editar' ? 'Modificar pago' : 'Registrar pago' }}</h2>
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

                        {{-- Solo al modificar: queda registrado en la bitácora --}}
                        <div class="col-12 {{ $modoPrincipal === 'editar' ? '' : 'd-none' }}" id="bloque-motivo">
                            <label for="motivo" class="form-label">Motivo del cambio</label>
                            <textarea id="motivo" name="motivo" rows="2" maxlength="500" {{ $modoPrincipal === 'editar' ? '' : 'disabled' }}
                                      class="form-control @error('motivo') is-invalid @enderror"
                                      placeholder="Ej. El monto se capturó mal">{{ old('motivo') }}</textarea>
                            @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Queda guardado en la bitácora junto con el valor anterior y el nuevo.</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-principal" id="btn-confirmar">{{ $modoPrincipal === 'editar' ? 'Confirmar cambios' : 'Confirmar pago' }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: anular pago --}}
    @if ($puedeAnular)
        <div class="modal fade modal-evento" id="modal-anular" tabindex="-1" aria-labelledby="titulo-anular" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="form-anular" method="POST" action="" novalidate>
                    @csrf
                    <input type="hidden" name="_modo" value="anular">
                    <input type="hidden" name="_id" id="campo-anular-id" value="{{ $modoAnterior === 'anular' ? $idAnterior : '' }}">

                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-anular">Anular pago</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Vas a anular el pago de <strong id="a-monto"></strong> del <span id="a-fecha"></span> en <strong id="a-evento"></strong>.</p>
                        <p class="text-muted">El pago no se borra: queda en el historial como anulado, deja de contar en ingresos y el evento vuelve a deber ese monto.</p>
                        <label for="motivo_anulacion" class="form-label">Motivo de la anulación</label>
                        <textarea id="motivo_anulacion" name="motivo_anulacion" rows="3" maxlength="500"
                                  class="form-control @error('motivo_anulacion') is-invalid @enderror"
                                  placeholder="Ej. Pago duplicado">{{ old('motivo_anulacion') }}</textarea>
                        @error('motivo_anulacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-peligro">Anular pago</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal: historial de movimientos de un pago --}}
    <div class="modal fade modal-evento" id="modal-historial" tabindex="-1" aria-labelledby="titulo-historial" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-historial">Historial del pago</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="historial-contenido"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const dinero = v => '$' + Number(v).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const hoy = @json(now()->format('Y-m-d'));

    function el(tag, clase, texto) {
        const n = document.createElement(tag);
        if (clase) n.className = clase;
        if (texto !== undefined) n.textContent = texto;      // textContent: nada de lo guardado se interpreta como HTML
        return n;
    }

    function limpiarErrores(form) {
        form.querySelectorAll('.is-invalid').forEach(x => x.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach(x => x.remove());
    }

    // ================= Registrar / modificar =================
    const modal   = bootstrap.Modal.getOrCreateInstance($('modal-pago'));
    const form    = $('form-pago');
    const monto   = $('monto');
    const nota    = $('nota-restante');
    const metodo  = $('campo-method');
    const motivo  = $('motivo');
    let maximo = 0;   // lo máximo que puede valer este pago (saldo al registrar; saldo + monto actual al modificar)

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

        $('r-nombre').textContent  = d.nombre;
        $('r-cliente').textContent = d.cliente;
        $('r-fecha').textContent   = d.fecha;
        $('r-costo').textContent   = dinero(d.costo);
        $('r-pagado').textContent  = dinero(d.pagado);
        $('r-saldo').textContent   = dinero(d.saldo);
        monto.max = d.max;

        form.action = d.url;
        metodo.disabled = !editando;                                    // _method=PUT solo al modificar
        $('campo-modo').value = d.modo;
        $('campo-id').value = d.id;
        $('titulo-pago').textContent = editando ? 'Modificar pago' : 'Registrar pago';
        $('btn-confirmar').textContent = editando ? 'Confirmar cambios' : 'Confirmar pago';
        $('bloque-motivo').classList.toggle('d-none', !editando);
        motivo.disabled = !editando;

        if (!conservarCampos) {
            limpiarErrores(form);
            monto.value = editando ? d.monto : '';
            form.elements['metodo'].value = editando ? d.metodo : 'efectivo';
            form.elements['fecha_pago'].value = editando ? d.fecha_pago : hoy;
            form.elements['referencia'].value = editando ? (d.referencia ?? '') : '';
            form.elements['notas'].value = editando ? (d.notas ?? '') : '';
            motivo.value = '';
        }

        actualizarNota();
        modal.show();
    }

    document.querySelectorAll('[data-pago], [data-pago-editar]').forEach(b => b.addEventListener('click', () => abrir(b, false)));
    monto.addEventListener('input', actualizarNota);
    $('btn-liquidar').addEventListener('click', () => { monto.value = maximo.toFixed(2); actualizarNota(); });

    // ================= Anular =================
    const modalAnularEl = $('modal-anular');
    let abrirAnular = () => {};
    if (modalAnularEl) {
        const modalAnular = bootstrap.Modal.getOrCreateInstance(modalAnularEl);
        const formAnular = $('form-anular');
        abrirAnular = (boton, conservar) => {
            const d = JSON.parse(boton.dataset.info);
            $('a-monto').textContent = dinero(d.monto);
            $('a-fecha').textContent = d.fecha_pago;
            $('a-evento').textContent = d.evento;
            formAnular.action = d.url;
            $('campo-anular-id').value = d.id;
            if (!conservar) { limpiarErrores(formAnular); $('motivo_anulacion').value = ''; }
            modalAnular.show();
        };
        document.querySelectorAll('[data-pago-anular]').forEach(b => b.addEventListener('click', () => abrirAnular(b, false)));
    }

    // ================= Historial =================
    const modalHistorial = bootstrap.Modal.getOrCreateInstance($('modal-historial'));

    function pintarHistorial(d) {
        const cont = $('historial-contenido');
        const cabecera = el('p', 'mb-3');
        cabecera.append(el('strong', '', d.pago.evento), document.createTextNode(' · ' + d.pago.monto + ' '));
        if (d.pago.anulado) cabecera.append(el('span', 'badge text-bg-danger', 'Anulado'));
        const nodos = [cabecera];

        if (!d.movimientos.length) {
            nodos.push(el('p', 'text-muted', 'Este pago no tiene movimientos en la bitácora (se registró antes de activarla).'));
        }

        d.movimientos.forEach(m => {
            const bloque = el('div', 'mov');
            bloque.append(el('div', 'mov__titulo', m.accion));
            bloque.append(el('div', 'mov__meta', `${m.fecha} · ${m.usuario}`));
            bloque.append(el('div', '', m.descripcion));
            if (m.motivo) {
                const p = el('p', 'mov__motivo');
                p.append(el('strong', '', 'Motivo: '), document.createTextNode(m.motivo));
                bloque.append(p);
            }
            if (m.cambios.length) {
                const tabla = el('table', 'mov__cambios');
                const cab = el('tr');
                ['Campo', 'Antes', 'Después'].forEach(t => cab.append(el('th', '', t)));
                tabla.append(cab);
                m.cambios.forEach(c => {
                    const fila = el('tr');
                    [c.campo, c.antes, c.despues].forEach(t => fila.append(el('td', '', t)));
                    tabla.append(fila);
                });
                bloque.append(tabla);
            }
            nodos.push(bloque);
        });

        cont.replaceChildren(...nodos);
    }

    document.querySelectorAll('[data-historial]').forEach(b => b.addEventListener('click', async () => {
        $('historial-contenido').replaceChildren(el('p', 'text-muted', 'Cargando…'));
        modalHistorial.show();
        try {
            const r = await fetch(b.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!r.ok) throw new Error();
            pintarHistorial(await r.json());
        } catch (e) {
            $('historial-contenido').replaceChildren(el('p', 'text-danger', 'No se pudo cargar el historial.'));
        }
    }));

    @if ($abrirModal)
        // El envío falló: se vuelve a abrir el modal del mismo registro con los errores.
        @if ($modoAnterior === 'anular')
            const previoAnular = document.querySelector('[data-pago-anular][data-id="{{ $idAnterior }}"]');
            if (previoAnular) abrirAnular(previoAnular, true);
        @else
            const selector = @json($modoAnterior === 'editar' ? '[data-pago-editar]' : '[data-pago]') + '[data-id="' + @json((string) $idAnterior) + '"]';
            const previo = document.querySelector(selector);
            if (previo) abrir(previo, true);
        @endif
    @endif
})();
</script>
@endpush
