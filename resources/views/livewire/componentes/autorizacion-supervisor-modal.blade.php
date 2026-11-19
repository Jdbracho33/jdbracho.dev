<div>
    @if($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             x-data
             @keydown.window.escape="$wire.cerrarModal()">
            
            <div class="bg-slate-900 border border-slate-700/80 rounded-3xl shadow-2xl w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150 text-white flex flex-col">
                
                <!-- Encabezado del Modal de Seguridad -->
                <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="p-2.5 bg-amber-500/20 text-amber-300 border border-amber-500/30 rounded-2xl text-xl flex-shrink-0">
                            🛡️
                        </div>
                        <div>
                            <h3 class="text-sm font-black uppercase tracking-wider text-white">
                                {{ $tituloAccion }}
                            </h3>
                            <p class="text-[11px] text-slate-400">
                                Aprobación de rango administrativo en caliente
                            </p>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="cerrarModal" 
                            class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">
                        &times;
                    </button>
                </div>

                <!-- Cuerpo del Modal -->
                <div class="p-6 space-y-4">
                    
                    <!-- Ficha de la Acción a Autorizar -->
                    <div class="bg-slate-950/80 border border-slate-800 rounded-2xl p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-400 font-medium">Operación Restringida:</span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-black uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                {{ $accion }}
                            </span>
                        </div>
                        @if($motivo)
                            <p class="text-xs text-slate-300 italic border-t border-slate-800/80 pt-1.5">
                                "{{ $motivo }}"
                            </p>
                        @endif
                    </div>

                    <!-- Mensaje de Error si la credencial falla -->
                    @if($errorMensaje)
                        <div class="p-3 bg-rose-950/80 border border-rose-800/80 text-rose-300 rounded-xl text-xs flex items-center space-x-2 animate-shake">
                            <span class="text-base flex-shrink-0">⚠️</span>
                            <span>{{ $errorMensaje }}</span>
                        </div>
                    @endif

                    <!-- Selector de Supervisor -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">
                            Supervisor que Autoriza:
                        </label>
                        <select wire:model.live="supervisorId" 
                                class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-bold text-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-500 cursor-pointer">
                            @forelse($this->supervisoresDisponibles as $sup)
                                <option value="{{ $sup->id }}" class="bg-slate-900 text-white">
                                    {{ $sup->nombre }} ({{ $sup->roles->first()?->nombre ?? 'Supervisor' }})
                                </option>
                            @empty
                                <option value="" class="bg-slate-900 text-slate-400">Sin supervisores registrados</option>
                            @endforelse
                        </select>
                    </div>

                    @if(!$usarPassword)
                        <!-- Entrada de PIN Numérico con Pantalla Visual de Dígitos -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">
                                    PIN de Supervisor (4 - 6 Dígitos):
                                </label>
                                <button type="button" 
                                        wire:click="toggleModoCredencial" 
                                        class="text-[11px] text-indigo-400 hover:text-indigo-300 underline font-semibold cursor-pointer">
                                    Usar Contraseña
                                </button>
                            </div>

                            <!-- Display del PIN -->
                            <div class="bg-slate-950 border-2 border-slate-700 rounded-2xl py-3 px-4 flex items-center justify-center space-x-3 text-2xl font-mono tracking-widest min-h-[52px]">
                                @for($i = 0; $i < 6; $i++)
                                    @if(isset($pinIngresado[$i]))
                                        <span class="w-4 h-4 bg-amber-400 rounded-full inline-block shadow-lg shadow-amber-400/50"></span>
                                    @else
                                        <span class="w-3 h-3 bg-slate-800 rounded-full inline-block border border-slate-700"></span>
                                    @endif
                                @endfor
                            </div>

                            <!-- Teclado Numérico Táctil en Pantalla -->
                            <div class="grid grid-cols-3 gap-2 pt-2">
                                @foreach(['1','2','3','4','5','6','7','8','9'] as $num)
                                    <button type="button" 
                                            wire:click="presionarDigitoPin('{{ $num }}')"
                                            class="py-3 bg-slate-800/80 hover:bg-slate-700 text-white text-base font-black rounded-xl border border-slate-700 transition active:scale-95 shadow cursor-pointer">
                                        {{ $num }}
                                    </button>
                                @endforeach
                                <button type="button" 
                                        wire:click="limpiarPin"
                                        title="Limpiar PIN"
                                        class="py-3 bg-slate-850 hover:bg-rose-950/60 text-rose-400 text-xs font-bold rounded-xl border border-slate-700/60 transition active:scale-95 cursor-pointer">
                                    C
                                </button>
                                <button type="button" 
                                        wire:click="presionarDigitoPin('0')"
                                        class="py-3 bg-slate-800/80 hover:bg-slate-700 text-white text-base font-black rounded-xl border border-slate-700 transition active:scale-95 shadow cursor-pointer">
                                    0
                                </button>
                                <button type="button" 
                                        wire:click="borrarDigitoPin"
                                        title="Borrar último dígito"
                                        class="py-3 bg-slate-850 hover:bg-slate-750 text-amber-400 text-sm font-bold rounded-xl border border-slate-700/60 transition active:scale-95 cursor-pointer">
                                    ⌫
                                </button>
                            </div>
                        </div>
                    @else
                        <!-- Entrada de Contraseña Tradicional -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">
                                    Contraseña del Supervisor:
                                </label>
                                <button type="button" 
                                        wire:click="toggleModoCredencial" 
                                        class="text-[11px] text-amber-400 hover:text-amber-300 underline font-semibold cursor-pointer">
                                    Usar PIN Numérico
                                </button>
                            </div>
                            <input type="password" 
                                   wire:model="passwordIngresada" 
                                   wire:keydown.enter="confirmarAutorizacion"
                                   placeholder="Ingrese la contraseña del supervisor..."
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    @endif
                </div>

                <!-- Acciones del Modal -->
                <div class="px-6 py-4 bg-slate-950/90 border-t border-slate-800 flex items-center justify-end space-x-3">
                    <button type="button" 
                            wire:click="cerrarModal" 
                            class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl border border-slate-700 transition cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" 
                            wire:click="confirmarAutorizacion" 
                            class="px-5 py-2.5 bg-gradient-to-r from-amber-600 to-amber-500 hover:from-amber-500 hover:to-amber-400 text-slate-950 text-xs font-black rounded-xl shadow-lg shadow-amber-500/20 transition active:scale-95 cursor-pointer flex items-center space-x-2">
                        <span>🛡️</span>
                        <span>Aprobar Operación</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
