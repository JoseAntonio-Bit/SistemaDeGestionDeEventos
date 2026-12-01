@extends('layouts.panel')

@section('titulo', 'Auditoría')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
    <link href="{{ asset('css/pagos.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    @php
        $colores = ['pago' => 'text-bg-warning', 'evento' => 'text-bg-primary', 'salon' => 'text-bg-info', 'acceso' => 'text-bg-secondary', 'usuario' => 'text-bg-dark'];
    @endphp

    <div class="encabezado mb-4">
        <h1 class="titulo-serif">Auditoría</h1>
        <p class="text-muted mb-0">Registro de solo lectura de lo que hace cada persona en el sistema.</p>
    </div>

    @if ($errorFiltros)
        <div class="alert alert-warning" role="alert">{{ $errorFiltros }} Se muestran todos los registros.</div>
    @endif

    {{-- Filtros --}}
    <form method="GET" action="{{ $usuario->ruta('auditoria.index') }}" class="filtros row g-2 align-items-end mb-4">
        <div class="col-12 col-md-6 col-xl-3">
            <label for="f-usuario" class="form-label mb-1">Usuario</label>
            <select id="f-usuario" name="usuario" class="form-select">
                <option value="">Todos</option>
                @foreach ($usuarios as $u)
                    <option value="{{ $u->id }}" @selected((string) ($filtros['usuario'] ?? '') === (string) $u->id)>{{ $u->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <label for="f-accion" class="form-label mb-1">Acción</label>
            <select id="f-accion" name="accion" class="form-select">
                <option value="">Todas</option>
                @foreach ($acciones as $modulo => $lista)
                    <optgroup label="{{ $modulos[$modulo] }}">
                        @foreach ($lista as $clave => $etiqueta)
                            <option value="{{ $clave }}" @selected(($filtros['accion'] ?? '') === $clave)>{{ $etiqueta }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-xl-2">
            <label for="f-desde" class="form-label mb-1">Desde</label>
            <input type="date" id="f-desde" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="form-control">
        </div>
        <div class="col-6 col-xl-2">
            <label for="f-hasta" class="form-label mb-1">Hasta</label>
            <input type="date" id="f-hasta" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="form-control">
        </div>
        <div class="col-12 col-xl-2">
            <label for="f-buscar" class="form-label mb-1">Buscar en la descripción</label>
            <input type="search" id="f-buscar" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" maxlength="100" class="form-control">
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-principal">Filtrar</button>
            @if ($filtros)
                <a href="{{ $usuario->ruta('auditoria.index') }}" class="btn btn-secundario">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($registros->isEmpty())
        <div class="bloque text-center py-5">
            <p class="mb-1">{{ $filtros ? 'Ningún registro coincide con los filtros.' : 'Aún no hay registros en la bitácora.' }}</p>
            @if ($filtros)
                <a href="{{ $usuario->ruta('auditoria.index') }}">Quitar los filtros</a>
            @endif
        </div>
    @else
        <section class="bloque">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Usuario</th>
                            <th scope="col">Acción</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">IP</th>
                            <th scope="col"><span class="visually-hidden">Detalle</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($registros as $r)
                            @php
                                $quien = ($r->usuario_nombre ?? 'Sistema') . ($r->usuario_rol ? ' (' . ucfirst($r->usuario_rol) . ')' : '');
                                $detalle = [
                                    'fecha'       => $r->created_at->format('d/m/Y H:i:s'),
                                    'usuario'     => $quien,
                                    'accion'      => \App\Models\Bitacora::etiquetaAccion($r->accion),
                                    'descripcion' => $r->descripcion,
                                    'motivo'      => $r->motivo,
                                    'ip'          => $r->ip,
                                    'navegador'   => $r->user_agent,
                                    'cambios'     => $r->cambios(),
                                ];
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $r->usuario_nombre ?? 'Sistema' }}@if ($r->usuario_rol)<br><small class="text-muted">{{ ucfirst($r->usuario_rol) }}</small>@endif</td>
                                <td><span class="badge {{ $colores[$r->modulo()] ?? 'text-bg-light' }}">{{ \App\Models\Bitacora::etiquetaAccion($r->accion) }}</span></td>
                                <td>{{ $r->descripcion }}</td>
                                <td class="text-nowrap text-muted">{{ $r->ip ?? '—' }}</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-secundario btn-sm" data-detalle
                                            data-info="{{ json_encode($detalle) }}">Detalle</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">
            <p class="text-muted mb-0">Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ number_format($registros->total()) }} registros</p>
            {{ $registros->links('pagination.eventos') }}
        </div>
    @endif

    {{-- Modal: detalle de un registro --}}
    <div class="modal fade modal-evento" id="modal-detalle" tabindex="-1" aria-labelledby="titulo-detalle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-detalle">Detalle del registro</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="pago-resumen mb-3">
                        <dl>
                            <dt>Fecha</dt><dd id="d-fecha"></dd>
                            <dt>Usuario</dt><dd id="d-usuario"></dd>
                            <dt>Acción</dt><dd id="d-accion"></dd>
                            <dt>Descripción</dt><dd id="d-descripcion"></dd>
                            <dt>Motivo</dt><dd id="d-motivo"></dd>
                            <dt>IP</dt><dd id="d-ip"></dd>
                            <dt>Navegador</dt><dd id="d-navegador" class="small text-muted"></dd>
                        </dl>
                    </div>
                    <h3 class="h6">Cambios</h3>
                    <div id="d-cambios"></div>
                </div>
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
    const modal = bootstrap.Modal.getOrCreateInstance($('modal-detalle'));

    function el(tag, clase, texto) {
        const n = document.createElement(tag);
        if (clase) n.className = clase;
        if (texto !== undefined) n.textContent = texto;      // textContent: nada de lo guardado se interpreta como HTML
        return n;
    }

    document.querySelectorAll('[data-detalle]').forEach(b => b.addEventListener('click', () => {
        const d = JSON.parse(b.dataset.info);
        $('d-fecha').textContent = d.fecha;
        $('d-usuario').textContent = d.usuario;
        $('d-accion').textContent = d.accion;
        $('d-descripcion').textContent = d.descripcion;
        $('d-motivo').textContent = d.motivo || '—';
        $('d-ip').textContent = d.ip || '—';
        $('d-navegador').textContent = d.navegador || '—';

        if (!d.cambios.length) {
            $('d-cambios').replaceChildren(el('p', 'text-muted', 'Este registro no guarda cambios de valores.'));
        } else {
            const tabla = el('table', 'table table-sm mb-0');
            const cab = el('tr');
            ['Campo', 'Antes', 'Después'].forEach(t => cab.append(el('th', '', t)));
            tabla.append(el('thead', '')); tabla.firstChild.append(cab);
            const cuerpo = el('tbody', '');
            d.cambios.forEach(c => {
                const fila = el('tr');
                [c.campo, c.antes, c.despues].forEach(t => fila.append(el('td', '', t)));
                cuerpo.append(fila);
            });
            tabla.append(cuerpo);
            $('d-cambios').replaceChildren(tabla);
        }
        modal.show();
    }));
})();
</script>
@endpush
