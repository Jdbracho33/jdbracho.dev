<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Acceso restringido</title>
    @php
        $faviconErr = null;
        try { $faviconErr = \App\Models\ConfiguracionSitio::obtener()->urlFaviconVersionada(); } catch (\Throwable) {}
    @endphp
    @if($faviconErr)
        <link rel="icon" href="{{ $faviconErr }}">
        <link rel="shortcut icon" href="{{ $faviconErr }}">
    @endif
    <script>
        (function () {
            try {
                const t = localStorage.getItem('plataforma_tema') || 'sistema';
                const d = t === 'dark' || (t === 'sistema' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', d);
                document.documentElement.setAttribute('data-theme', d ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 flex items-center justify-center p-6 font-sans">
    <div class="max-w-md w-full text-center space-y-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-3xl shadow-xl">
        <div class="inline-flex w-14 h-14 items-center justify-center rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 font-black text-xl">
            403
        </div>
        <div class="space-y-2">
            <h1 class="text-2xl font-black tracking-tight">Acceso restringido</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                No cuentas con los permisos necesarios para acceder a esta sección de la plataforma.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('inicio') }}" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs transition">
                Volver al inicio
            </a>
            @auth
                <a href="{{ route('cuenta.perfil') }}" class="px-5 py-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 font-bold rounded-xl text-xs transition">
                    Mi cuenta
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
