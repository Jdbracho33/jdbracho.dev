<section class="max-w-md mx-auto px-4 sm:px-6 py-14 sm:py-20">
    <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 sm:p-9 shadow-xl space-y-6">
        <div class="space-y-1.5 text-center">
            <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Definir nueva contraseña</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Elige una contraseña segura de al menos 8 caracteres para tu cuenta.
            </p>
        </div>

        <form wire:submit="restablecer" class="space-y-4">
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Correo electrónico</label>
                <input id="email"
                       type="email"
                       wire:model="email"
                       autocomplete="email"
                       required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('email')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nueva contraseña</label>
                <input id="password"
                       type="password"
                       wire:model="password"
                       autocomplete="new-password"
                       required
                       placeholder="Mínimo 8 caracteres"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('password')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Confirmar nueva contraseña</label>
                <input id="password_confirmation"
                       type="password"
                       wire:model="password_confirmation"
                       autocomplete="new-password"
                       required
                       placeholder="Repite la contraseña"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-sm font-bold shadow-md shadow-indigo-600/25 transition cursor-pointer">
                <span wire:loading.remove wire:target="restablecer">Guardar nueva contraseña</span>
                <span wire:loading wire:target="restablecer">Actualizando...</span>
            </button>
        </form>
    </div>
</section>
