<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Servicio Suspendido • Software Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full font-sans antialiased bg-slate-950 text-slate-100 flex items-center justify-center p-6 selection:bg-rose-600 selection:text-white">
    
    <div class="max-w-lg w-full bg-slate-900 border-2 border-rose-600/40 rounded-3xl p-8 shadow-2xl text-center space-y-6 animate-in fade-in zoom-in-95 duration-300">
        
        <div class="w-20 h-20 mx-auto rounded-3xl bg-rose-600/10 border-2 border-rose-600/30 flex items-center justify-center text-4xl shadow-inner">
            ⛔
        </div>

        <div class="space-y-2">
            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-rose-500/20 text-rose-400 border border-rose-500/30 inline-block">
                Estado: Licencia Inactiva / Suspendida
            </span>
            <h1 class="text-2xl font-black text-white tracking-tight">
                Sistema Temporalmente Bloqueado
            </h1>
            <p class="text-xs text-slate-400">
                La operatividad de este software ha sido suspendida por el administrador de licencias.
            </p>
        </div>

        <div class="p-5 bg-slate-950 rounded-2xl border border-slate-800 text-xs text-slate-300 leading-relaxed text-left space-y-2">
            <strong class="text-white block font-bold">Mensaje de Administración:</strong>
            <p class="text-slate-400">
                {{ $config->mensaje_bloqueo ?: 'Por favor comuníquese con el soporte técnico o proveedor del software para restablecer el servicio.' }}
            </p>
            @if($config->telefono_soporte_licencia)
                <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-xs font-mono">
                    <span class="text-slate-400">Canal de Contacto:</span>
                    <strong class="text-emerald-400 font-bold">{{ $config->telefono_soporte_licencia }}</strong>
                </div>
            @endif
        </div>

        <div class="text-[11px] text-slate-600 font-mono">
            Código de Seguridad: LOCK-{{ md5($config->id . 'ERP') }}
        </div>

    </div>

</body>
</html>
