<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $tipo === 'invitacion' ? 'Crea tu contraseña' : 'Restablece tu contraseña' }} | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/login.css') }}" rel="stylesheet">
</head>
<body class="login-body">
<main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="login-card">
        <h2>{{ $tipo === 'invitacion' ? 'Crea tu contraseña' : 'Restablece tu contraseña' }}</h2>
        <p class="subtitulo">
            Hola, {{ $usuario->nombre }}. Esta será la contraseña de <strong>{{ $usuario->email }}</strong>.
        </p>

        @if ($errors->any())
            <div class="alerta alerta-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('cuenta.activar.guardar', ['token' => $token]) }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="password" class="form-label">Nueva contraseña</label>
                <div class="input-group has-validation">
                    <input type="password" id="password" name="password" minlength="12" autocomplete="new-password" autofocus required
                           class="form-control @error('password') is-invalid @enderror" aria-describedby="requisitos">
                    <button type="button" class="btn btn-ver" id="ver-password" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                </div>
                <ul class="mt-2 mb-0 small text-secondary ps-3" id="requisitos">
                    <li>Mínimo 12 caracteres</li>
                    <li>Mayúsculas y minúsculas</li>
                    <li>Al menos un número</li>
                </ul>
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Repite la contraseña</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required class="form-control">
            </div>

            <button type="submit" class="btn btn-oro w-100">Guardar contraseña</button>
        </form>

        <p class="login-pie">Este enlace es de un solo uso y vence el {{ $vence->format('d/m/Y \a \l\a\s H:i') }}.</p>
    </div>
</main>

<script>
    const campo = document.getElementById('password');
    const boton = document.getElementById('ver-password');
    boton.addEventListener('click', () => {
        const visible = campo.type === 'text';
        campo.type = visible ? 'password' : 'text';
        boton.textContent = visible ? 'Mostrar' : 'Ocultar';
        boton.setAttribute('aria-pressed', String(!visible));
        boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
    });
</script>
</body>
</html>
