<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('codigo') | {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Figtree:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/error.css') }}" rel="stylesheet">
</head>
<body class="error-body">
    <main class="error-caja">
        <div class="error-codigo">@yield('codigo')</div>
        <h1>@yield('encabezado')</h1>
        <p>@yield('mensaje')</p>
        @if (auth()->check())
            <a href="{{ route(auth()->user()->rutaPanel()) }}" class="btn btn-oro">Ir a mi panel</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-oro">Ir al inicio de sesión</a>
        @endif
    </main>
</body>
</html>
