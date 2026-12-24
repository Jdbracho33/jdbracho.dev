<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado oficial emitido</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <div style="background:{{ $config->colorPrimarioSeguro() }}; padding:20px 24px; color:#ffffff;">
            <p style="margin:0; font-size:12px; text-transform:uppercase; letter-spacing:0.08em; opacity:0.85;">{{ $config->nombre_marca }} · Academia</p>
            <h1 style="margin:6px 0 0; font-size:20px;">¡Felicitaciones por tu certificado!</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin-top:0;">Hola <strong>{{ $certificado->usuario?->nombre ?? 'Estudiante' }}</strong>,</p>
            <p>Has completado satisfactoriamente el curso <strong>{{ $certificado->curso?->titulo ?? 'Academia' }}</strong> y tu certificado oficial verificable ya está disponible.</p>
            <p style="background:#f1f5f9; border-radius:10px; padding:12px 14px; font-family:monospace; font-size:12px;">
                Código UUID: {{ $certificado->codigo_verificacion }}
            </p>
            <p style="margin:22px 0;">
                <a href="{{ $urlVerificacion }}" style="display:inline-block; background:{{ $config->colorPrimarioSeguro() }}; color:#ffffff; text-decoration:none; font-weight:700; padding:11px 18px; border-radius:10px; margin-right:8px;">
                    Ver certificado en línea
                </a>
                <a href="{{ $urlPdf }}" style="display:inline-block; background:#0f172a; color:#ffffff; text-decoration:none; font-weight:700; padding:11px 18px; border-radius:10px;">
                    Descargar PDF
                </a>
            </p>
        </div>
    </div>
</body>
</html>
