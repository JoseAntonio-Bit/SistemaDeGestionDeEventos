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

    <div class="row g-4">
        @foreach ($tarjetas as $tarjeta)
            <div class="col-12 col-md-6">
                <div class="tarjeta-dato">
                    <div class="t">{{ $tarjeta['titulo'] }}</div>
                    <div class="v">{{ $tarjeta['valor'] }}</div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
