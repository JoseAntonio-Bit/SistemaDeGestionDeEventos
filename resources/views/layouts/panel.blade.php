<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Panel') | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/panel.css') }}" rel="stylesheet">
    @stack('estilos')
</head>
<body class="panel-body">
<div class="d-flex flex-column flex-lg-row">

    {{-- Barra lateral --}}
    <aside class="barra p-3 flex-shrink-0">
        <a href="{{ $urlPanel }}" class="barra-marca">{{ $tituloPanel }}</a>

        <div class="dropdown mt-3">
            <button class="btn btn-cuenta dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                Cuenta
            </button>
            <ul class="dropdown-menu dropdown-menu-cuenta">
                <li class="px-3 py-2">
                    <div class="text-white">{{ $usuario->nombre }}</div>
                    <div class="rol-etiqueta">{{ $usuario->rol->nombre }}</div>
                </li>
                <li><hr class="dropdown-divider border-secondary"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">Cerrar sesión</button>
                    </form>
                </li>
            </ul>
        </div>

        <div class="barra-seccion">Gestión</div>
        <nav class="nav flex-column">
            @foreach ($menuGestion as $item)
                <a class="nav-link {{ $item['activo'] ? 'active' : '' }}" href="{{ $item['href'] }}"
                   @if($item['activo']) aria-current="page" @endif>{{ $item['etiqueta'] }}</a>
            @endforeach
        </nav>

        @if (count($menuExtra))
            <div class="barra-seccion">Administración</div>
            <nav class="nav flex-column">
                @foreach ($menuExtra as $item)
                    <a class="nav-link" href="{{ $item['href'] }}">{{ $item['etiqueta'] }}</a>
                @endforeach
            </nav>
        @endif
    </aside>

    {{-- Contenido --}}
    <main class="flex-grow-1 p-4 p-xl-5">
        @yield('contenido')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
