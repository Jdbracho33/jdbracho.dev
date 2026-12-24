<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Correo de prueba</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <div style="background:{{ $config->colorPrimarioSeguro() }}; padding:20px 24px; color:#ffffff;">
            <p style="margin:0; font-size:12px; text-transform:uppercase; letter-spacing:0.08em; opacity:0.85;">{{ $config->nombre_marca }}</p>
            <h1 style="margin:6px 0 0; font-size:20px;">Verificación de correo de envío</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin-top:0;">Hola <strong>{{ $nombreOperador }}</strong>,</p>
            <p>Este es un correo de prueba enviado correctamente desde el panel de Super Administrador de <strong>{{ $config->nombre_marca }}</strong>.</p>
            <div style="background:#f1f5f9; border-radius:12px; padding:14px 16px; font-size:13px; margin:18px 0;">
                <p style="margin:0 0 6px;"><strong>Remitente activo (From):</strong> {{ $remitente->name }} &lt;{{ $remitente->address }}&gt;</p>
                <p style="margin:0;"><strong>Modo de transporte:</strong> {{ strtoupper($config->mail_driver ?: 'env') }}</p>
            </div>
            <p style="font-size:12px; color:#475569; margin-bottom:0;">
                Todos los mensajes automáticos hacia los usuarios de tu portafolio (verificación de cuenta, recuperación de contraseña y aprobación de licencias) utilizarán esta configuración.
            </p>
        </div>
    </div>
</body>
</html>
