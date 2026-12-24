<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bienvenido a {{ $config->nombre_marca }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <div style="background:{{ $config->colorPrimarioSeguro() }}; padding:20px 24px; color:#ffffff;">
            <p style="margin:0; font-size:12px; text-transform:uppercase; letter-spacing:0.08em; opacity:0.85;">{{ $config->nombre_marca }}</p>
            <h1 style="margin:6px 0 0; font-size:20px;">Tu cuenta ya está activa</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin-top:0;">Hola <strong>{{ $usuario->nombre }}</strong>,</p>
            <p>Se ha creado tu cuenta en <strong>{{ $config->nombre_marca }}</strong>@if($nombreRol) con el rol <strong>{{ $nombreRol }}</strong>@endif.</p>
            <p>Puedes ingresar usando tu correo <strong>{{ $usuario->email }}</strong>:</p>
            <p style="margin:22px 0;">
                <a href="{{ route('login') }}" style="display:inline-block; background:{{ $config->colorPrimarioSeguro() }}; color:#ffffff; text-decoration:none; font-weight:700; padding:12px 22px; border-radius:10px;">
                    Iniciar sesión ahora
                </a>
            </p>
            <p style="font-size:12px; color:#475569;">
                Si aún no tienes o no recuerdas tu contraseña, puedes definir una nueva en cualquier momento desde <a href="{{ route('password.request') }}" style="color:{{ $config->colorPrimarioSeguro() }};">Recuperar contraseña</a>.
            </p>
        </div>
    </div>
</body>
</html>
