<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva solicitud de licencia</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <div style="background:{{ $config->colorPrimarioSeguro() }}; padding:20px 24px; color:#ffffff;">
            <p style="margin:0; font-size:12px; text-transform:uppercase; letter-spacing:0.08em; opacity:0.85;">{{ $config->nombre_marca }} · Alerta Comercial</p>
            <h1 style="margin:6px 0 0; font-size:20px;">Nueva solicitud de licencia</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin-top:0;">Se recibió una nueva solicitud desde tu portafolio:</p>
            <ul style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px 20px; list-style:none; margin:16px 0; font-size:13px;">
                <li><strong>Programa:</strong> {{ $solicitud->programa?->nombre ?? 'N/D' }} ({{ $solicitud->plan_solicitado }})</li>
                <li><strong>Solicitante:</strong> {{ $solicitud->nombre }} @if($solicitud->empresa) ({{ $solicitud->empresa }}) @endif</li>
                <li><strong>Correo:</strong> {{ $solicitud->correo }}</li>
                <li><strong>WhatsApp:</strong> {{ $solicitud->whatsapp }}</li>
            </ul>
            @if($solicitud->mensaje)
                <p style="font-size:13px; background:#f1f5f9; border-radius:10px; padding:12px 14px;">
                    <strong>Mensaje:</strong><br>{{ $solicitud->mensaje }}
                </p>
            @endif
            <p style="margin:22px 0 0;">
                <a href="{{ route('admin.programas') }}" style="display:inline-block; background:{{ $config->colorPrimarioSeguro() }}; color:#ffffff; text-decoration:none; font-weight:700; padding:11px 20px; border-radius:10px;">
                    Atender en Panel Admin
                </a>
            </p>
        </div>
    </div>
</body>
</html>
