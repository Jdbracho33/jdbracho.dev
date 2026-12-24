<section class="max-w-md mx-auto px-4 sm:px-6 py-14 sm:py-20">
    <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 sm:p-9 shadow-xl space-y-6">
        <div class="space-y-1.5 text-center">
            <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Recuperar contraseña</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Te enviaremos un enlace temporal seguro para restablecer el acceso a tu cuenta.
            </p>
        </div>

        @if($enviado)
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 p-4 text-xs text-emerald-800 dark:text-emerald-200 space-y-2">
                <p class="font-extrabold">Revisa tu bandeja de entrada</p>
                <p>Si existe una cuenta activa asociada a <strong>{{ $email }}</strong>, recibirás un correo con el enlace de restablecimiento en unos instantes.</p>
            </div>
        @else
            <form wire:submit="enviarEnlace" class="space-y-4">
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

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-sm font-bold shadow-md shadow-indigo-600/25 transition cursor-pointer">
                    <span wire:loading.remove wire:target="enviarEnlace">Enviar enlace de recuperación</span>
                    <span wire:loading wire:target="enviarEnlace">Enviando solicitud...</span>
                </button>
            </form>
        @endif

        <p class="text-center text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('login') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">← Volver a iniciar sesión</a>
        </p>
    </div>
</section>
