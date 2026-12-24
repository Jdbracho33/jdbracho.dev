<section class="max-w-md mx-auto px-4 sm:px-6 py-14 sm:py-20">
    <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 sm:p-9 shadow-xl space-y-6">
        <div class="space-y-1.5 text-center">
            <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Iniciar sesión</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Accede a tus cursos, descargas o al panel de administración.
            </p>
        </div>

        @if(session('estado'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('estado') }}
            </div>
        @endif

        <form wire:submit="iniciarSesion" class="space-y-4">
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Correo electrónico</label>
                <input id="email"
                       type="email"
                       wire:model="email"
                       autocomplete="email"
                       required
                       placeholder="tu@correo.com"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('email')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Contraseña</label>
                <input id="password"
                       type="password"
                       wire:model="password"
                       autocomplete="current-password"
                       required
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('password')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" wire:model="recordarme" class="rounded border-slate-300 dark:border-slate-700 text-indigo-600 focus:ring-indigo-500">
                    <span>Mantener sesión activa</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>

            <button type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-sm font-bold shadow-md shadow-indigo-600/25 transition cursor-pointer">
                <span wire:loading.remove wire:target="iniciarSesion">Ingresar a la plataforma</span>
                <span wire:loading wire:target="iniciarSesion">Verificando credenciales...</span>
            </button>
        </form>

        @if(\App\Models\ConfiguracionSitio::obtener()->registro_publico_habilitado)
            <p class="text-center text-xs text-slate-500 dark:text-slate-400">
                ¿Aún no tienes cuenta?
                <a href="{{ route('registro') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Regístrate gratis</a>
            </p>
        @endif
    </div>
</section>
