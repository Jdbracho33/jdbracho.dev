<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Licencia aprobada</title>
</head>
<body style="font-family: system-ui, -apple-system, sans-serif; background-color: #f8fafc; color: #0f172a; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px;">
        <p style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #4f46e5; margin: 0 0 8px;">
            {{ $config->nombre_marca }}
        </p>
        <h1 style="font-size: 22px; margin: 0 0 16px; color: #0f172a;">
            ¡Tu solicitud de licencia ha sido aprobada!
        </h1>
        <p style="font-size: 14px; line-height: 1.6; color: #334155;">
            Hola <strong>{{ $solicitud->nombre }}</strong>, confirmamos la aprobación de tu licencia para
            <strong>{{ $programa?->nombre ?? 'nuestro software' }}</strong>
            ({{ $solicitud->plan_solicitado }}).
        </p>

        @if($accesoActivado)
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 14px; margin: 16px 0; font-size: 13px; color: #065f46;">
                <strong>Acceso activado automáticamente:</strong> Tu cuenta registrada ya cuenta con permiso autorizado para descargar las compilaciones premium.
            </div>
        @endif

        @if($solicitud->notas_internas)
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin: 16px 0; font-size: 13px; color: #334155;">
                <strong>Instrucciones del equipo:</strong><br>
                {{ $solicitud->notas_internas }}
            </div>
        @endif

        @if($programa)
            <p style="margin: 24px 0;">
                <a href="{{ route('programas.mostrar', ['slug' => $programa->slug]) }}"
                   style="display: inline-block; padding: 12px 20px; border-radius: 10px; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 13px;">
                    Ir a la ficha y descargas del programa
                </a>
            </p>
        @endif

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
        <p style="font-size: 12px; color: #64748b; margin: 0;">
            {{ $config->nombre_marca }} · {{ $config->email_contacto }}
        </p>
    </div>
</body>
</html>
