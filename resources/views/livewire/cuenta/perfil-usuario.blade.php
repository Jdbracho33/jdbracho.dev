<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
    @if(session('estado'))
        <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-xs font-bold text-emerald-800 dark:text-emerald-200">
            {{ session('estado') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 to-emerald-500 text-white font-black text-lg flex items-center justify-center shadow-lg">
                {{ $usuario->iniciales() }}
            </div>
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">{{ $usuario->nombre }}</h1>
                <div class="flex flex-wrap items-center gap-2 mt-1">
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $usuario->email }}</span>
                    @foreach($usuario->roles as $rol)
                        <span wire:key="rol-{{ $rol->id }}"><x-ui.badge color="indigo">{{ $rol->nombre }}</x-ui.badge></span>
                    @endforeach
                    @if($usuario->tieneEmailVerificado())
                        <x-ui.badge color="emerald">Correo verificado ✓</x-ui.badge>
                    @else
                        <x-ui.badge color="amber">Correo sin verificar</x-ui.badge>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(! $usuario->tieneEmailVerificado())
                <button type="button"
                        wire:click="reenviarVerificacionCorreo"
                        wire:loading.attr="disabled"
                        wire:target="reenviarVerificacionCorreo"
                        class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-white text-xs font-bold transition cursor-pointer">
                    <span wire:loading.remove wire:target="reenviarVerificacionCorreo">Reenviar verificación</span>
                    <span wire:loading wire:target="reenviarVerificacionCorreo">Enviando...</span>
                </button>
            @endif
            @if($usuario->puedeAccederAdmin())
                <a href="{{ route('admin.dashboard') }}"
                   class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition text-center">
                    Abrir Panel Administrativo
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Datos personales --}}
        <form wire:submit="guardarPerfil" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Información del perfil</h2>

            <div class="space-y-1.5">
                <label for="perfil-nombre" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nombre completo</label>
                <input id="perfil-nombre" type="text" wire:model="nombre" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('nombre') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label for="perfil-telefono" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Teléfono / WhatsApp</label>
                <input id="perfil-telefono" type="text" wire:model="telefono" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('telefono') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label for="perfil-titulo" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Título profesional</label>
                <input id="perfil-titulo" type="text" wire:model="titulo_profesional" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('titulo_profesional') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label for="perfil-biografia" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Biografía</label>
                <textarea id="perfil-biografia" rows="3" wire:model="biografia" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                @error('biografia') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="guardarPerfil" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                <span wire:loading.remove wire:target="guardarPerfil">Guardar cambios</span>
                <span wire:loading wire:target="guardarPerfil">Guardando...</span>
            </button>
        </form>

        {{-- Cambio de contraseña --}}
        <form wire:submit="actualizarContrasena" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Seguridad y contraseña</h2>

            <div class="space-y-1.5">
                <label for="perfil-pass-actual" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Contraseña actual</label>
                <input id="perfil-pass-actual" type="password" wire:model="password_actual" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('password_actual') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label for="perfil-pass-nueva" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nueva contraseña</label>
                <input id="perfil-pass-nueva" type="password" wire:model="password_nueva" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('password_nueva') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label for="perfil-pass-conf" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Confirmar nueva contraseña</label>
                <input id="perfil-pass-conf" type="password" wire:model="password_nueva_confirmation" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="actualizarContrasena" class="px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                <span wire:loading.remove wire:target="actualizarContrasena">Actualizar contraseña</span>
                <span wire:loading wire:target="actualizarContrasena">Actualizando...</span>
            </button>
        </form>
    </div>
</section>
