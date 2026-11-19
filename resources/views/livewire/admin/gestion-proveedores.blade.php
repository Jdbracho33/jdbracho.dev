<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 3500);
        }
     }"
     @alerta.window="mostrarAlerta($event.detail.mensaje, $event.detail.tipo)">

    <!-- Notificación Flotante -->
    <div x-show="notificacion" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-xl shadow-2xl text-white font-medium flex items-center space-x-3 border"
         :class="{
            'bg-emerald-600 border-emerald-500': tipoNotificacion === 'success',
            'bg-rose-600 border-rose-500': tipoNotificacion === 'error',
            'bg-amber-500 border-amber-400': tipoNotificacion === 'warning',
            'bg-blue-600 border-blue-500': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span>⚡</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral -->
    <x-barra-lateral moduloActivo="compras" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>🏢</span>
                    <span>Directorio de Proveedores y Suplidores</span>
                </h1>
                <p class="text-xs text-slate-400">Administración de razones sociales, RIF, condiciones de crédito y retenciones fiscales</p>
            </div>

            <div class="flex items-center space-x-3">
                <button type="button" 
                        wire:click="abrirModalCrear"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>➕</span>
                    <span>NUEVO PROVEEDOR</span>
                </button>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <!-- Barra de Búsqueda -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                <div class="w-full sm:w-96">
                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por RIF, razón social o persona de contacto..."
                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="text-xs text-slate-400">
                    Proveedores registrados: <strong class="text-white">{{ $proveedores->total() }}</strong>
                </div>
            </div>

            <!-- Tabla de Proveedores -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-xs border-collapse">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-4">Documento / RIF</th>
                                <th class="py-3 px-4">Razón Social</th>
                                <th class="py-3 px-4">Contacto / Teléfono</th>
                                <th class="py-3 px-4 text-center">Crédito</th>
                                <th class="py-3 px-4 text-center">Ret. IVA</th>
                                <th class="py-3 px-4 text-right">Saldo Deuda</th>
                                <th class="py-3 px-4 text-center">Estado</th>
                                <th class="py-3 px-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($proveedores as $prov)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-3 px-4 font-mono font-bold text-indigo-400">
                                        {{ $prov->tipo_documento }}-{{ $prov->numero_documento }}
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-white">
                                        {{ $prov->nombre_razon_social }}
                                        @if($prov->direccion)
                                            <div class="text-[10px] text-slate-500 truncate max-w-xs">{{ $prov->direccion }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-slate-300">
                                        <div>{{ $prov->contacto_nombre ?: '-' }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $prov->telefono ?: ($prov->email ?: '') }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-950 text-slate-300 border border-slate-800">
                                            {{ $prov->dias_credito }} días
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center font-bold text-amber-400">
                                        {{ number_format($prov->porcentaje_retencion_iva ?? 75, 0) }}%
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-rose-400">
                                        Bs. {{ number_format($prov->saldo_pendiente, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button type="button" 
                                                wire:click="alternarEstado({{ $prov->id }})"
                                                class="px-2 py-0.5 rounded text-[10px] font-bold border transition {{ $prov->activo ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 'bg-rose-950 text-rose-300 border-rose-800' }}">
                                            {{ $prov->activo ? 'Activo' : 'Inactivo' }}
                                        </button>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button type="button" 
                                                wire:click="abrirModalEditar({{ $prov->id }})"
                                                class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs rounded-lg transition font-medium">
                                            ✏️ Editar
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-slate-500">
                                        No se encontraron proveedores registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($proveedores->hasPages())
                    <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                        {{ $proveedores->links() }}
                    </div>
                @endif
            </div>

        </main>
    </div>

    <!-- Modal Formulario Proveedor -->
    @if($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>🏢</span>
                        <span>{{ $proveedorIdEdicion ? 'Editar Proveedor' : 'Registrar Nuevo Proveedor' }}</span>
                    </h3>
                    <button wire:click="$set('mostrarModal', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardar" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Tipo Doc:</label>
                            <select wire:model="tipo_documento" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                <option value="J">J (Jurídico)</option>
                                <option value="G">G (Gubernamental)</option>
                                <option value="V">V (Venezolano)</option>
                                <option value="E">E (Extranjero)</option>
                            </select>
                            @error('tipo_documento') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Número Documento / RIF:</label>
                            <input type="text" wire:model="numero_documento" placeholder="Ej: 12345678-9" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @error('numero_documento') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Nombre / Razón Social:</label>
                        <input type="text" wire:model="nombre_razon_social" placeholder="Ej: Distribuidora Los Andes C.A." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        @error('nombre_razon_social') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Persona de Contacto:</label>
                            <input type="text" wire:model="contacto_nombre" placeholder="Ej: Carlos Gómez" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Teléfono:</label>
                            <input type="text" wire:model="telefono" placeholder="Ej: 0414-1234567" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Correo Electrónico:</label>
                            <input type="email" wire:model="email" placeholder="ventas@proveedor.com" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @error('email') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Días Crédito:</label>
                                <input type="number" min="0" wire:model="dias_credito" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white text-center font-bold">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">% Ret. IVA:</label>
                                <input type="number" step="1" min="0" max="100" wire:model="porcentaje_retencion_iva" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-amber-300 text-center font-bold">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Dirección Fiscal / Despacho:</label>
                        <textarea wire:model="direccion" rows="2" placeholder="Zona industrial, calle, galpón..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white"></textarea>
                    </div>

                    <div class="flex items-center space-x-2 pt-2">
                        <input type="checkbox" id="check_activo" wire:model="activo" class="rounded border-slate-700 text-indigo-600 focus:ring-0">
                        <label for="check_activo" class="text-slate-300 font-medium cursor-pointer">Proveedor Activo para Nuevas Compras</label>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-slate-800">
                        <button type="button" wire:click="$set('mostrarModal', false)" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30">Guardar Proveedor</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
