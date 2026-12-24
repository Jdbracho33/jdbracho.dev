<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 · Página no encontrada</title>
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
        <div class="inline-flex w-14 h-14 items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 font-black text-xl">
            404
        </div>
        <div class="space-y-2">
            <h1 class="text-2xl font-black tracking-tight">Contenido no encontrado</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                La ruta solicitada no existe, fue movida o no está disponible públicamente.
            </p>
        </div>
        <div class="flex justify-center">
            <a href="{{ route('inicio') }}" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs transition">
                Ir a la portada
            </a>
        </div>
    </div>
</body>
</html>
