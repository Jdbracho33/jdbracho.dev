<section class="max-w-md mx-auto px-4 sm:px-6 py-14 sm:py-20">
    <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 sm:p-9 shadow-xl space-y-6">
        <div class="space-y-1.5 text-center">
            <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Crear cuenta</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Únete como estudiante o cliente para acceder a cursos y descargas autorizadas.
            </p>
        </div>

        @if(! $registroHabilitado)
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-4 text-xs text-amber-800 dark:text-amber-300 text-center">
                El registro público de nuevas cuentas está deshabilitado temporalmente por el administrador.
            </div>
        @else
            <form wire:submit="registrar" class="space-y-4">
                <div class="space-y-1.5">
                    <label for="nombre" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nombre completo</label>
                    <input id="nombre" type="text" wire:model="nombre" required placeholder="Ej. Ana Pérez"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('nombre') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Correo electrónico</label>
                    <input id="email" type="email" wire:model="email" required placeholder="tu@correo.com"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('email') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Contraseña (mín. 8 caracteres)</label>
                    <input id="password" type="password" wire:model="password" required placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('password') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Confirmar contraseña</label>
                    <input id="password_confirmation" type="password" wire:model="password_confirmation" required placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-sm font-bold shadow-md shadow-indigo-600/25 transition cursor-pointer">
                    <span wire:loading.remove wire:target="registrar">Crear mi cuenta</span>
                    <span wire:loading wire:target="registrar">Registrando...</span>
                </button>
            </form>
        @endif

        <p class="text-center text-xs text-slate-500 dark:text-slate-400">
            ¿Ya tienes una cuenta?
            <a href="{{ route('login') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Inicia sesión</a>
        </p>
    </div>
</section>
