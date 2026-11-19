<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Página no Encontrada | ERP</title>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full flex items-center justify-center p-6 font-sans">
    <div class="max-w-md w-full text-center space-y-6 bg-slate-900 border border-slate-800 p-8 rounded-3xl shadow-2xl">
        <div class="inline-flex p-4 bg-indigo-950/60 text-indigo-400 rounded-3xl border border-indigo-800 text-4xl shadow-inner">
            🔍
        </div>
        <div class="space-y-2">
            <h1 class="text-3xl font-black text-white tracking-tight">404 - Recurso no Encontrado</h1>
            <p class="text-xs text-slate-400">
                El enlace al que intentas acceder no existe, ha sido reubicado o el correlativo solicitado no se encuentra en el sistema.
            </p>
        </div>
        <div class="pt-4 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('pos') }}" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs transition shadow-lg shadow-indigo-600/30">
                Ir al Punto de Venta (POS)
            </a>
            <a href="{{ route('admin.dashboard') }}" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl text-xs transition border border-slate-700">
                Tablero / Dashboard
            </a>
        </div>
    </div>
</body>
</html>
