<div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-7 space-y-5 shadow-xs">
    <div class="space-y-1">
        <h3 class="text-lg font-black text-slate-900 dark:text-white">Solicitar Licencia / Cotización</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400">Completa tus datos y recibe activación, demo guiada o presupuesto comercial.</p>
    </div>

    @if($enviado)
        <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 p-5 text-xs text-emerald-800 dark:text-emerald-200 space-y-2">
            <p class="font-extrabold text-sm">¡Solicitud registrada con éxito!</p>
            <p>Nuestro equipo comercial revisará tu requerimiento y te escribirá por WhatsApp o correo.</p>
        </div>
    @else
        <form wire:submit="enviarSolicitud" class="space-y-3.5 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label for="sol-nombre" class="block font-bold text-slate-700 dark:text-slate-300">Nombre completo *</label>
                    <input id="sol-nombre" type="text" wire:model="nombre" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('nombre') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="sol-empresa" class="block font-bold text-slate-700 dark:text-slate-300">Empresa / Negocio</label>
                    <input id="sol-empresa" type="text" wire:model="empresa" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('empresa') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="sol-rif" class="block font-bold text-slate-700 dark:text-slate-300">RIF / Identificación fiscal</label>
                    <input id="sol-rif" type="text" wire:model="rif" placeholder="J-12345678-0" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('rif') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="sol-whatsapp" class="block font-bold text-slate-700 dark:text-slate-300">WhatsApp *</label>
                    <input id="sol-whatsapp" type="text" wire:model="whatsapp" required placeholder="+58 412 000 0000" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('whatsapp') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="sol-correo" class="block font-bold text-slate-700 dark:text-slate-300">Correo electrónico *</label>
                    <input id="sol-correo" type="email" wire:model="correo" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('correo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="sol-plan" class="block font-bold text-slate-700 dark:text-slate-300">Plan de interés *</label>
                    <select id="sol-plan" wire:model="plan_solicitado" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="Plan 1 mes">Licencia 1 mes</option>
                        <option value="Plan 3 meses">Licencia 3 meses</option>
                        <option value="Plan 6 meses">Licencia 6 meses</option>
                        <option value="Plan 1 año (12 meses)">Licencia 1 año (12 meses)</option>
                        <option value="Licencia Comercial Estándar">Licencia Comercial Estándar</option>
                        <option value="Licencia Multisucursal / Empresa">Licencia Multisucursal / Empresa</option>
                        <option value="Implementación + Capacitación">Implementación + Capacitación</option>
                        <option value="Evaluación / Demo Guiada">Evaluación / Demo Guiada</option>
                    </select>
                    @error('plan_solicitado') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-1">
                <label for="sol-mensaje" class="block font-bold text-slate-700 dark:text-slate-300">Comentarios o número de equipos / sucursales</label>
                <textarea id="sol-mensaje" rows="3" wire:model="mensaje" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                @error('mensaje') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="enviarSolicitud"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                <span wire:loading.remove wire:target="enviarSolicitud">Enviar solicitud de licencia</span>
                <span wire:loading wire:target="enviarSolicitud">Enviando...</span>
            </button>
        </form>
    @endif
</div>
