<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:24px;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#1a1d29;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0"
                   style="max-width:560px;width:100%;background:#ffffff;border-radius:8px;border-top:4px solid #c9a24b;">
                <tr>
                    <td style="padding:32px;">
                        <h1 style="font-size:22px;margin:0 0 20px;color:#0d1a3d;">{{ config('app.name') }}</h1>

                        <p style="margin:0 0 12px;">Hola, {{ $usuario->nombre }}.</p>

                        @if ($tipo === 'invitacion')
                            <p style="margin:0 0 12px;">
                                Te dieron de alta como <strong>{{ $usuario->rol->nombre }}</strong>.
                                Para empezar, crea tu contraseña con el siguiente botón.
                            </p>
                        @else
                            <p style="margin:0 0 12px;">
                                Se solicitó restablecer la contraseña de tu cuenta.
                                Usa el siguiente botón para crear una nueva.
                            </p>
                        @endif

                        <p style="text-align:center;margin:28px 0;">
                            <a href="{{ $url }}"
                               style="display:inline-block;background:#2f62e0;color:#ffffff;padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:bold;">
                                {{ $tipo === 'invitacion' ? 'Crear mi contraseña' : 'Restablecer mi contraseña' }}
                            </a>
                        </p>

                        <p style="font-size:13px;color:#6b6f80;margin:0 0 12px;">
                            El enlace vence en {{ $horas }} horas y solo se puede usar una vez.
                            Si el botón no funciona, copia y pega esta dirección en tu navegador:<br>
                            <span style="word-break:break-all;">{{ $url }}</span>
                        </p>

                        <p style="font-size:13px;color:#6b6f80;margin:0;">
                            Si no esperabas este correo, puedes ignorarlo: nadie podrá entrar a tu cuenta sin ese enlace.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
