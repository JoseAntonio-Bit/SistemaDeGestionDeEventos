@extends('layouts.panel')

@section('titulo', 'Agenda')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
    <link href="{{ asset('css/agenda.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    <div class="encabezado d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="titulo-serif">Agenda</h1>
        <a href="{{ $urlNuevo }}" class="btn btn-principal">Nuevo evento</a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xxl-9">
            <section class="agenda" id="agenda" aria-label="Calendario de eventos"
                     data-url-eventos="{{ $urlEventos }}" data-url-nuevo="{{ $urlNuevo }}"
                     data-hoy="{{ $hoy }}" data-mes="{{ $mes }}" data-salon="{{ $salon }}">

                <div class="agenda-cabecera">
                    <div aria-live="polite" class="d-flex align-items-baseline gap-2">
                        <h2 class="agenda-mes" id="agenda-mes"></h2>
                    </div>
                    <button type="button" class="agenda-flecha" id="agenda-anterior" aria-label="Mes anterior">&larr;</button>
                    <button type="button" class="btn btn-secundario btn-sm" id="agenda-hoy">Hoy</button>
                    <span class="agenda-linea" aria-hidden="true"></span>
                    <button type="button" class="agenda-flecha" id="agenda-siguiente" aria-label="Mes siguiente">&rarr;</button>
                    <span class="agenda-periodo" id="agenda-periodo"></span>
                </div>

                <div class="selector-salon d-flex flex-wrap align-items-center gap-2 mb-3">
                    <label for="agenda-salon" class="mb-0">Ver ocupación de:</label>
                    <select id="agenda-salon" class="form-select form-select-sm w-auto">
                        <option value="">Mis eventos</option>
                        @foreach ($salones as $s)
                            <option value="{{ $s->id }}" @selected((string) $salon === (string) $s->id)>{{ $s->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="alert alert-danger d-none" id="agenda-aviso" role="alert"></div>

                <div class="agenda-semana" aria-hidden="true">
                    @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $dia)
                        <div><span class="d-none d-md-inline">{{ $dia }}</span><span class="d-md-none">{{ mb_substr($dia, 0, 3) }}</span></div>
                    @endforeach
                </div>
                <div class="agenda-cuadricula" id="agenda-cuadricula"></div>
            </section>
        </div>

        <div class="col-12 col-xxl-3">
            <section class="bloque resumen-mes">
                <h2 class="bloque-titulo">Resumen del mes</h2>
                <dl>
                    <dt>Eventos</dt><dd id="res-total">…</dd>
                    <dt>Pendientes</dt><dd id="res-pendiente">…</dd>
                    <dt>Confirmados</dt><dd id="res-confirmado">…</dd>
                    <dt>Finalizados</dt><dd id="res-finalizado">…</dd>
                    <dt>Ocupado por otros</dt><dd id="res-ocupado">—</dd>
                </dl>
                <ul class="leyenda">
                    <li><i class="ev-pendiente"></i>Pendiente (sin concretar)</li>
                    <li><i class="ev-confirmado"></i>Confirmado</li>
                    <li><i class="ev-finalizado"></i>Finalizado</li>
                    <li><i class="ev-ocupado"></i>Ocupado por otro equipo (al elegir un salón)</li>
                </ul>
                <p class="text-muted small mt-3 mb-0">Los eventos cancelados no se muestran.</p>
            </section>
        </div>
    </div>

    {{-- Modal: eventos de un día --}}
    <div class="modal fade modal-evento" id="modal-dia" tabindex="-1" aria-labelledby="titulo-dia" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-dia"></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <ul class="lista-dia" id="lista-dia"></ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cerrar</button>
                    <a href="{{ $urlNuevo }}" class="btn btn-principal" id="enlace-nuevo-dia">Nuevo evento este día</a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/agenda.js') }}"></script>
@endpush
