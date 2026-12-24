<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $asunto }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <div style="background:{{ $config->colorPrimarioSeguro() }}; padding:22px 26px; color:#ffffff;">
            <p style="margin:0; font-size:11px; text-transform:uppercase; letter-spacing:0.1em; opacity:0.85;">{{ $config->nombre_marca }}</p>
            <h1 style="margin:6px 0 0; font-size:21px; line-height:1.3;">{{ $asunto }}</h1>
        </div>
        <div style="padding:26px; font-size:14px; line-height:1.65; color:#1e293b;">
            <div style="margin-top:0;">
                {!! $htmlContenido !!}
            </div>

            @if($ctaTexto && $ctaUrl)
                <p style="margin:26px 0 12px;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block; background:{{ $config->colorPrimarioSeguro() }}; color:#ffffff; text-decoration:none; font-weight:700; padding:12px 22px; border-radius:10px;">
                        {{ $ctaTexto }}
                    </a>
                </p>
            @endif
        </div>
        <div style="padding:16px 26px; background:#f8fafc; border-top:1px solid #e2e8f0; font-size:12px; color:#64748b;">
            <p style="margin:0;">
                Enviado por <strong>{{ $config->nombre_marca }}</strong> · <a href="{{ url('/') }}" style="color:{{ $config->colorPrimarioSeguro() }}; text-decoration:none;">Visitar plataforma</a>
                @if($config->email_contacto)
                    · Contacto: {{ $config->email_contacto }}
                @endif
            </p>
        </div>
    </div>
</body>
</html>
