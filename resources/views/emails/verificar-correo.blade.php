<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verifica tu correo</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <div style="background:{{ $config->colorPrimarioSeguro() }}; padding:20px 24px; color:#ffffff;">
            <p style="margin:0; font-size:12px; text-transform:uppercase; letter-spacing:0.08em; opacity:0.85;">{{ $config->nombre_marca }}</p>
            <h1 style="margin:6px 0 0; font-size:20px;">Confirma tu dirección de correo</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin-top:0;">Hola <strong>{{ $usuario->nombre }}</strong>,</p>
            <p>Gracias por registrarte. Confirma tu dirección de correo electrónico haciendo clic en el siguiente botón para activar todas las notificaciones y respaldo de tu cuenta:</p>
            <p style="margin:24px 0;">
                <a href="{{ $urlVerificacion }}" style="display:inline-block; background:{{ $config->colorPrimarioSeguro() }}; color:#ffffff; text-decoration:none; font-weight:700; padding:12px 22px; border-radius:10px;">
                    Verificar correo electrónico
                </a>
            </p>
            <p style="font-size:12px; color:#475569;">
                Este enlace firmado tiene validez durante 24 horas. Si no creaste esta cuenta, puedes ignorar este mensaje.
            </p>
        </div>
    </div>
</body>
</html>
