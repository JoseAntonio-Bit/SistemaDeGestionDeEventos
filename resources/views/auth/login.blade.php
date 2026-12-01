<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/login.css') }}" rel="stylesheet">
</head>
<body class="login-body">
<div class="container-fluid">
    <div class="row min-vh-100">

        {{-- Panel de marca (solo escritorio) --}}
        <section class="col-lg-6 d-none d-lg-flex login-marca" aria-hidden="true">
            <div class="marca-contenido">
                <svg class="marca-sello" viewBox="0 0 52 52" fill="none" stroke="#c9a24b" stroke-width="1.4">
                    <rect x="6" y="10" width="40" height="36" rx="3"/>
                    <path d="M6 20h40M16 5v10M36 5v10"/>
                    <path d="M18 33l6 6 11-12" stroke="#7da2ff" stroke-width="2"/>
                </svg>
                <h1 class="marca-titulo">Cada evento, bajo control.</h1>
                <p class="marca-texto">Agenda, pagos y clientes en un solo lugar para que tu equipo se concentre en que todo salga bien.</p>
            </div>
        </section>

        {{-- Formulario --}}
        <section class="col-12 col-lg-6 d-flex align-items-center justify-content-center p-4">
            <main class="login-card">
                <h2>Iniciar sesión</h2>
                <p class="subtitulo">Accede con la cuenta que te dio tu administrador.</p>

                @if (session('estado'))
                    <div class="alerta alerta-info" role="status">{{ session('estado') }}</div>
                @endif
                @if (session('aviso'))
                    <div class="alerta alerta-info" role="status">{{ session('aviso') }}</div>
                @endif
                @error('credenciales')
                    <div class="alerta alerta-error" role="alert" id="alerta-error">{{ $message }}</div>
                @enderror

                <form method="POST" action="{{ route('login.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="nombre@dominio.com" autocomplete="username" autofocus required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Contraseña</label>
                        <div class="input-group has-validation">
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="current-password" required>
                            <button type="button" class="btn btn-ver" id="ver-password"
                                    aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="recordar" id="recordar" value="1">
                        <label class="form-check-label" for="recordar">Mantener la sesión iniciada</label>
                    </div>

                    <button type="submit" class="btn btn-oro w-100" id="btn-entrar">Entrar</button>
                </form>

                <p class="login-pie">¿Olvidaste tu contraseña o no tienes cuenta? Pide a tu administrador que te envíe un enlace por correo.</p>
            </main>
        </section>
    </div>
</div>

<script>
    // Mostrar / ocultar contraseña
    const campo = document.getElementById('password');
    const boton = document.getElementById('ver-password');
    boton.addEventListener('click', () => {
        const visible = campo.type === 'text';
        campo.type = visible ? 'password' : 'text';
        boton.textContent = visible ? 'Mostrar' : 'Ocultar';
        boton.setAttribute('aria-pressed', String(!visible));
        boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
    });

    // Cuenta regresiva cuando la cuenta está bloqueada
    @if (session('bloqueo_segundos'))
    (function () {
        let restante = {{ (int) session('bloqueo_segundos') }};
        const entrar = document.getElementById('btn-entrar');
        const alerta = document.getElementById('alerta-error');
        const mensaje = alerta ? alerta.textContent : '';
        entrar.disabled = true;
        const pintar = () => {
            const m = String(Math.floor(restante / 60)).padStart(2, '0');
            const s = String(restante % 60).padStart(2, '0');
            entrar.textContent = `Disponible en ${m}:${s}`;
        };
        pintar();
        const t = setInterval(() => {
            restante--;
            if (restante <= 0) {
                clearInterval(t);
                entrar.disabled = false;
                entrar.textContent = 'Entrar';
                if (alerta) alerta.textContent = 'Ya puedes intentarlo de nuevo.';
            } else { pintar(); }
        }, 1000);
    })();
    @endif
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
