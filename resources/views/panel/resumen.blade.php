@extends('layouts.panel')

@section('titulo', 'Resumen general')

@section('contenido')
    <div class="encabezado d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="titulo-serif">Resumen general</h1>

        <div class="d-flex flex-wrap gap-2">
            @foreach ($acciones as $accion)
                <a href="{{ $accion['href'] }}"
                   class="btn {{ $accion['principal'] ? 'btn-principal' : 'btn-secundario' }}">{{ $accion['etiqueta'] }}</a>
            @endforeach
        </div>
    </div>

    {{-- Métricas --}}
    <div class="row g-4 mb-4">
        @foreach ($tarjetas as $tarjeta)
            <div class="col-12 col-md-6">
                <div class="tarjeta-dato">
                    <div class="t">{{ $tarjeta['titulo'] }}</div>
                    <div class="v">{{ $tarjeta['valor'] }}</div>
                    @foreach ($tarjeta['detalle'] as $linea)
                        <div class="d">{{ $linea }}</div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        {{-- Desglose (superadministrador y administrador) --}}
        @if ($desglose)
            <div class="col-12 col-xl-6">
                <section class="bloque">
                    <h2 class="bloque-titulo">{{ $desglose['titulo'] }}</h2>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    @foreach ($desglose['columnas'] as $i => $col)
                                        <th scope="col" class="{{ $i > 0 ? 'text-end' : '' }}">{{ $col }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($desglose['filas'] as $fila)
                                    <tr>
                                        @foreach ($fila as $i => $celda)
                                            <td class="{{ $i > 0 ? 'text-end' : '' }}">{{ $celda }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($desglose['columnas']) }}" class="text-muted">Aún no hay datos.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        @endif

        {{-- Próximos eventos (todos los roles) --}}
        <div class="{{ $desglose ? 'col-12 col-xl-6' : 'col-12' }}">
            <section class="bloque">
                <h2 class="bloque-titulo">Próximos eventos</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Fecha</th>
                                <th scope="col">Evento</th>
                                <th scope="col">Cliente</th>
                                @if ($verResponsable) <th scope="col">Responsable</th> @endif
                                <th scope="col">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($proximos as $evento)
                                <tr>
                                    <td class="text-nowrap">{{ $evento->fecha_inicio->format('d/m/Y H:i') }}</td>
                                    <td>{{ $evento->nombre }}</td>
                                    <td>{{ $evento->cliente->nombre }}</td>
                                    @if ($verResponsable) <td>{{ $evento->creador->nombre }}</td> @endif
                                    <td><span class="badge {{ $evento->claseEstado() }}">{{ $evento->etiquetaEstado() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $verResponsable ? 5 : 4 }}" class="text-muted">No hay eventos próximos. Crea el primero con «Nuevo evento».</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
