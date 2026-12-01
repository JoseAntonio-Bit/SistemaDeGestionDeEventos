<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>Enlace no válido | {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/login.css') }}" rel="stylesheet">
</head>
<body class="login-body">
<main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="login-card">
        <h2>Este enlace ya no es válido</h2>
        <p class="subtitulo">
            Puede haber vencido, ya se usó o fue reemplazado por uno más reciente.
            Pide a tu administrador que te envíe uno nuevo.
        </p>
        <a href="{{ route('login') }}" class="btn btn-oro w-100">Ir al inicio de sesión</a>
    </div>
</main>
</body>
</html>
