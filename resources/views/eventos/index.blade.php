@extends('layouts.panel')

@section('titulo', 'Eventos')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    @php
        // Si el formulario falló, se vuelve a abrir el modal en el mismo modo (crear o editar).
        $modoAnterior   = old('_modo', 'crear');
        $idAnterior     = old('_evento_id');
        $editandoAhora  = $modoAnterior === 'editar' && $idAnterior;
        $abrirModal     = ($errors->any() && old('_modo')) || request()->boolean('nuevo');
        $urlCrear       = $usuario->ruta('eventos.store');
        $urlInicial     = $editandoAhora ? $usuario->ruta('eventos.update', $idAnterior) : $urlCrear;

        // Viene de la agenda: ?nuevo=1&fecha=YYYY-MM-DD&salon=ID precarga fecha y salón.
        $f = request('fecha');
        $fechaPrefill = is_string($f) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $f : null;
        $s = request('salon');
        $salonPrefill = is_string($s) && ctype_digit($s) && $salones->contains('id', (int) $s) ? (int) $s : null;
    @endphp

    <div class="encabezado d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="titulo-serif">Eventos</h1>
        <button type="button" class="btn btn-principal" id="btn-nuevo">Nuevo evento</button>
    </div>

    @if (session('exito'))
        <div class="alert alert-success" role="status">{{ session('exito') }}</div>
    @endif

    {{-- Búsqueda y filtro --}}
    <form method="GET" action="{{ $usuario->ruta('eventos.index') }}" class="filtros row g-2 align-items-end mb-4">
        <div class="col-12 col-md">
            <label for="buscar" class="form-label mb-1">Buscar por nombre</label>
            <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" maxlength="100"
                   class="form-control" placeholder="Ej. Graduación">
        </div>
        <div class="col-12 col-md-4 col-lg-3">
            <label for="filtro-estado" class="form-label mb-1">Estado</label>
            <select id="filtro-estado" name="estado" class="form-select" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach ($estados as $e)
                    <option value="{{ $e }}" @selected($estado === $e)>{{ ucfirst($e) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-auto d-flex gap-2">
            <button type="submit" class="btn btn-principal">Buscar</button>
            @if ($buscar !== '' || $estado)
                <a href="{{ $usuario->ruta('eventos.index') }}" class="btn btn-secundario">Limpiar</a>
            @endif
        </div>
    </form>

    {{-- Tarjetas de eventos --}}
    @if ($eventos->isEmpty())
        <div class="bloque text-center py-5">
            @if ($buscar !== '' || $estado)
                <p class="mb-1">Ningún evento coincide con tu búsqueda.</p>
                <a href="{{ $usuario->ruta('eventos.index') }}">Ver todos los eventos</a>
            @else
                <p class="mb-1">Aún no hay eventos registrados.</p>
                <p class="text-muted mb-0">Crea el primero con «Nuevo evento».</p>
            @endif
        </div>
    @else
        <div class="row g-4">
            @foreach ($eventos as $evento)
                @php
                    $pagado = (float) ($evento->pagos_sum_monto ?? 0);
                    $saldo  = max((float) $evento->costo_total - $pagado, 0);
                    $datos  = [
                        'nombre'       => $evento->nombre,
                        'cliente_id'   => $evento->cliente_id,
                        'fecha_inicio' => $evento->fecha_inicio->format('Y-m-d\TH:i'),
                        'fecha_fin'    => $evento->fecha_fin?->format('Y-m-d\TH:i'),
                        'salon_id'     => $evento->salon_id ?? 'externo',
                        'lugar'        => $evento->lugar,
                        'descripcion'  => $evento->descripcion,
                        'estado'       => $evento->estado,
                        'costo_total'  => $evento->costo_total,
                        'url'          => $usuario->ruta('eventos.update', $evento),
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
                            <dt>Lugar</dt><dd>{{ $evento->lugarTexto() }}@unless ($evento->salon_id) <span class="text-muted">(externo)</span>@endunless</dd>
                            <dt>Costo</dt><dd>${{ number_format($evento->costo_total, 2) }}</dd>
                            <dt>Pagado</dt><dd>${{ number_format($pagado, 2) }}</dd>
                            <dt>Saldo</dt>
                            <dd>
                                @if ($evento->estado === 'cancelado')
                                    Cancelado
                                @elseif ($saldo > 0)
                                    <span class="saldo-pendiente">${{ number_format($saldo, 2) }}</span>
                                @else
                                    Liquidado
                                @endif
                            </dd>
                            @if ($verResponsable)
                                <dt>Responsable</dt><dd>{{ $evento->creador->nombre }}</dd>
                            @endif
                        </dl>

                        <footer class="evento-card__pie">
                            <button type="button" class="btn btn-secundario btn-sm" data-editar
                                    data-evento="{{ json_encode($datos) }}">Modificar</button>
                            @if ($puedeEliminar)
                                <button type="button" class="btn btn-peligro btn-sm" data-eliminar
                                        data-nombre="{{ $evento->nombre }}"
                                        data-url="{{ $usuario->ruta('eventos.destroy', $evento) }}">Eliminar</button>
                            @endif
                        </footer>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">
            <p class="text-muted mb-0">Mostrando {{ $eventos->firstItem() }}–{{ $eventos->lastItem() }} de {{ $eventos->total() }} eventos</p>
            {{ $eventos->links('pagination.eventos') }}
        </div>
    @endif

    {{-- Modal: crear / modificar --}}
    <div class="modal fade modal-evento" id="modal-evento" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" id="form-evento" method="POST" action="{{ $urlInicial }}" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" id="campo-method" {{ $editandoAhora ? '' : 'disabled' }}>
                <input type="hidden" name="_modo" id="campo-modo" value="{{ $modoAnterior }}">
                <input type="hidden" name="_evento_id" id="campo-evento-id" value="{{ $idAnterior }}">

                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-modal">{{ $editandoAhora ? 'Modificar evento' : 'Nuevo evento' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="nombre" class="form-label">Nombre del evento</label>
                            <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="255"
                                   class="form-control @error('nombre') is-invalid @enderror" placeholder="Ej. Graduación de Mariana" required>
                            @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="cliente_id" class="form-label">Cliente</label>
                            <select id="cliente_id" name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror" required>
                                <option value="">Selecciona un cliente</option>
                                @foreach ($clientes as $cliente)
                                    <option value="{{ $cliente->id }}" @selected((string) old('cliente_id') === (string) $cliente->id)>{{ $cliente->nombre }}</option>
                                @endforeach
                                <option value="nuevo" @selected(old('cliente_id') === 'nuevo')>+ Registrar cliente nuevo</option>
                            </select>
                            @error('cliente_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 {{ old('cliente_id') === 'nuevo' ? '' : 'd-none' }}" id="bloque-cliente-nuevo">
                            <div class="bloque-cliente-nuevo row g-3">
                                <div class="col-12">
                                    <label for="cliente_nombre" class="form-label">Nombre del cliente</label>
                                    <input type="text" id="cliente_nombre" name="cliente_nombre" value="{{ old('cliente_nombre') }}" maxlength="255"
                                           class="form-control @error('cliente_nombre') is-invalid @enderror">
                                    @error('cliente_nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="cliente_email" class="form-label">Correo (opcional)</label>
                                    <input type="email" id="cliente_email" name="cliente_email" value="{{ old('cliente_email') }}"
                                           class="form-control @error('cliente_email') is-invalid @enderror">
                                    @error('cliente_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="cliente_telefono" class="form-label">Teléfono (opcional)</label>
                                    <input type="text" id="cliente_telefono" name="cliente_telefono" value="{{ old('cliente_telefono') }}" maxlength="30"
                                           class="form-control @error('cliente_telefono') is-invalid @enderror">
                                    @error('cliente_telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="fecha_inicio" class="form-label">Inicio</label>
                            <input type="datetime-local" id="fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}"
                                   class="form-control @error('fecha_inicio') is-invalid @enderror" required>
                            @error('fecha_inicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="fecha_fin" class="form-label">Fin</label>
                            <input type="datetime-local" id="fecha_fin" name="fecha_fin" value="{{ old('fecha_fin') }}"
                                   class="form-control @error('fecha_fin') is-invalid @enderror" required>
                            @error('fecha_fin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="salon_id" class="form-label">Salón</label>
                            <select id="salon_id" name="salon_id" class="form-select @error('salon_id') is-invalid @enderror" required>
                                <option value="">Selecciona un salón</option>
                                @foreach ($salones as $salon)
                                    <option value="{{ $salon->id }}" @selected((string) old('salon_id') === (string) $salon->id)>{{ $salon->nombre }}</option>
                                @endforeach
                                <option value="externo" @selected(old('salon_id') === 'externo')>Lugar externo (otro lugar)</option>
                            </select>
                            @error('salon_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 {{ old('salon_id') === 'externo' ? '' : 'd-none' }}" id="bloque-lugar">
                            <label for="lugar" class="form-label">¿Dónde será?</label>
                            <input type="text" id="lugar" name="lugar" value="{{ old('lugar') }}" maxlength="255"
                                   class="form-control @error('lugar') is-invalid @enderror" placeholder="Dirección o nombre del lugar">
                            @error('lugar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 mt-0">
                            <div class="form-text" id="nota-disponibilidad" aria-live="polite"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="estado" class="form-label">Estado</label>
                            <select id="estado" name="estado" class="form-select @error('estado') is-invalid @enderror" required>
                                @foreach ($estados as $e)
                                    <option value="{{ $e }}" @selected(old('estado', 'pendiente') === $e)>{{ ucfirst($e) }}</option>
                                @endforeach
                            </select>
                            @error('estado') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="costo_total" class="form-label">Costo total (MXN)</label>
                            <input type="number" id="costo_total" name="costo_total" value="{{ old('costo_total') }}" min="0" step="0.01"
                                   class="form-control @error('costo_total') is-invalid @enderror" required>
                            @error('costo_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label">Descripción (opcional)</label>
                            <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000"
                                      class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion') }}</textarea>
                            @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-principal">Confirmar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: confirmar eliminación --}}
    @if ($puedeEliminar)
        <div class="modal fade modal-evento" id="modal-eliminar" tabindex="-1" aria-labelledby="titulo-eliminar" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="form-eliminar" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title" id="titulo-eliminar">Eliminar evento</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-1">Vas a eliminar <strong id="eliminar-nombre"></strong>.</p>
                        <p class="text-muted mb-0">Dejará de aparecer en el sistema y liberará su salón, pero su historial de pagos se conserva.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-peligro">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const modalEvento = bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-evento'));
    const form        = document.getElementById('form-evento');
    const metodo      = document.getElementById('campo-method');
    const modo        = document.getElementById('campo-modo');
    const eventoId    = document.getElementById('campo-evento-id');
    const titulo      = document.getElementById('titulo-modal');
    const selCliente  = document.getElementById('cliente_id');
    const bloqueNuevo = document.getElementById('bloque-cliente-nuevo');
    const selSalon    = document.getElementById('salon_id');
    const bloqueLugar = document.getElementById('bloque-lugar');
    const nota        = document.getElementById('nota-disponibilidad');
    const urlCrear    = @json($urlCrear);
    const urlDisp     = @json($usuario->ruta('disponibilidad.index'));

    const campos = ['nombre', 'cliente_id', 'cliente_nombre', 'cliente_email', 'cliente_telefono',
                    'fecha_inicio', 'fecha_fin', 'salon_id', 'lugar', 'estado', 'costo_total', 'descripcion'];

    function limpiarErrores() {
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
    }

    function mostrarBloqueCliente() {
        bloqueNuevo.classList.toggle('d-none', selCliente.value !== 'nuevo');
    }

    function mostrarLugar() {
        bloqueLugar.classList.toggle('d-none', selSalon.value !== 'externo');
    }

    // ---------- Aviso de disponibilidad (informativo; el servidor es quien decide) ----------
    let tokenDisp = 0;

    function hh(s) { return s.slice(11, 16); }

    function pintarDisponibilidad(d) {
        if (!d.ocupado.length) {
            nota.className = 'form-text text-success';
            nota.textContent = 'El salón está libre ese día.';
            return;
        }

        const lista = d.ocupado.map(o => o.inicio.slice(0, 10) === o.fin.slice(0, 10)
            ? `${hh(o.inicio)}–${hh(o.fin)}`
            : `${o.inicio.slice(8, 10)}/${o.inicio.slice(5, 7)} ${hh(o.inicio)} – ${o.fin.slice(8, 10)}/${o.fin.slice(5, 7)} ${hh(o.fin)}`
        ).join(', ');

        const margen = d.margen_minutos * 60000;
        const ini = new Date(form.elements['fecha_inicio'].value);
        const fin = new Date(form.elements['fecha_fin'].value);
        const choca = !isNaN(ini) && !isNaN(fin) && d.ocupado.some(o =>
            ini.getTime() < new Date(o.fin.replace(' ', 'T')).getTime() + margen &&
            fin.getTime() > new Date(o.inicio.replace(' ', 'T')).getTime() - margen);

        nota.className = 'form-text' + (choca ? ' text-danger fw-semibold' : '');
        nota.textContent = `Horarios ocupados ese día: ${lista}.` + (choca ? ' Tu horario se empalma.' : '');
    }

    async function consultarDisponibilidad() {
        const salon = selSalon.value;
        const inicio = form.elements['fecha_inicio'].value;
        nota.className = 'form-text';
        nota.textContent = '';
        if (!salon || salon === 'externo' || !inicio) return;

        const mio = ++tokenDisp;
        const excluir = modo.value === 'editar' ? eventoId.value : '';
        try {
            const r = await fetch(`${urlDisp}?salon=${encodeURIComponent(salon)}&fecha=${inicio.slice(0, 10)}` +
                (excluir ? `&excluir=${encodeURIComponent(excluir)}` : ''), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!r.ok) throw new Error();
            const datos = await r.json();
            if (mio === tokenDisp) pintarDisponibilidad(datos);
        } catch (e) {
            if (mio === tokenDisp) nota.textContent = 'No se pudo consultar la disponibilidad del salón.';
        }
    }

    function rellenar(valores) {
        campos.forEach(c => { form.elements[c].value = valores[c] ?? ''; });
        mostrarBloqueCliente();
        mostrarLugar();
        consultarDisponibilidad();
    }

    selCliente.addEventListener('change', mostrarBloqueCliente);
    selSalon.addEventListener('change', () => { mostrarLugar(); consultarDisponibilidad(); });
    form.elements['fecha_inicio'].addEventListener('change', consultarDisponibilidad);
    form.elements['fecha_fin'].addEventListener('change', consultarDisponibilidad);

    document.getElementById('btn-nuevo').addEventListener('click', () => {
        limpiarErrores();
        rellenar({ estado: 'pendiente' });
        form.action = urlCrear;
        metodo.disabled = true;
        modo.value = 'crear';
        eventoId.value = '';
        titulo.textContent = 'Nuevo evento';
        modalEvento.show();
    });

    document.querySelectorAll('[data-editar]').forEach(btn => btn.addEventListener('click', () => {
        const e = JSON.parse(btn.dataset.evento);
        limpiarErrores();
        form.action = e.url;
        metodo.disabled = false;
        modo.value = 'editar';
        eventoId.value = e.url.split('/').pop();
        titulo.textContent = 'Modificar evento';
        rellenar(e);
        modalEvento.show();
    }));

    const modalEliminarEl = document.getElementById('modal-eliminar');
    if (modalEliminarEl) {
        const modalEliminar = bootstrap.Modal.getOrCreateInstance(modalEliminarEl);
        document.querySelectorAll('[data-eliminar]').forEach(btn => btn.addEventListener('click', () => {
            document.getElementById('form-eliminar').action = btn.dataset.url;
            document.getElementById('eliminar-nombre').textContent = '«' + btn.dataset.nombre + '»';
            modalEliminar.show();
        }));
    }

    @if ($abrirModal)
        @if (! $errors->any() && $fechaPrefill)
            form.elements['fecha_inicio'].value = @json($fechaPrefill . 'T18:00');
            form.elements['fecha_fin'].value = @json($fechaPrefill . 'T23:00');
        @endif
        @if (! $errors->any() && $salonPrefill)
            form.elements['salon_id'].value = @json((string) $salonPrefill);
        @endif
        mostrarLugar();
        consultarDisponibilidad();
        modalEvento.show();
    @endif
})();
</script>
@endpush
