<div class="space-y-6">
    @php
        $bordeColor = [
            'slate' => 'border-l-slate-400 dark:border-l-slate-600',
            'indigo' => 'border-l-indigo-500',
            'emerald' => 'border-l-emerald-500',
            'amber' => 'border-l-amber-500',
            'rose' => 'border-l-rose-500',
            'violet' => 'border-l-violet-500',
        ];
    @endphp

    {{-- Cabecera --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Bloc de Notas Privado</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Cifrado AES-256-CBC · Solo visible para tu cuenta
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                El título, contenido, categoría y etiquetas se cifran individualmente con clave HKDF derivada para tu usuario antes de guardarse en la base de datos.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    wire:click="alternarModoPrivacidad"
                    class="px-3.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer {{ $modoPrivacidad ? 'bg-amber-500/15 border-amber-400 text-amber-700 dark:text-amber-300' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-indigo-400' }}">
                {{ $modoPrivacidad ? 'Mostrar contenido' : 'Ocultar en pantalla' }}
            </button>

            <button type="button"
                    wire:click="nuevaNota"
                    wire:loading.attr="disabled"
                    wire:target="nuevaNota"
                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold shadow-md shadow-indigo-600/20 transition cursor-pointer">
                + Nueva nota privada
            </button>
        </div>
    </div>

    {{-- Formulario de Creación / Edición --}}
    @if($mostrarFormulario)
        <form wire:submit="guardarNota"
              class="rounded-2xl bg-white dark:bg-slate-900 border border-indigo-300 dark:border-indigo-500/40 p-5 sm:p-6 shadow-lg space-y-4">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
                <h2 class="text-sm font-black text-slate-900 dark:text-white">
                    {{ $notaIdEdicion ? 'Editar nota privada (se volverá a cifrar al guardar)' : 'Nueva nota privada cifrada' }}
                </h2>
                <button type="button" wire:click="cancelarFormulario" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar formulario">&times;</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 text-xs">
                <div class="sm:col-span-6 space-y-1">
                    <label for="nota_titulo" class="block font-bold text-slate-700 dark:text-slate-300">Título *</label>
                    <input id="nota_titulo"
                           type="text"
                           wire:model="titulo"
                           maxlength="180"
                           required
                           placeholder="Ej. Claves de servidor, recordatorios o ideas"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    @error('titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-3 space-y-1">
                    <label for="nota_categoria" class="block font-bold text-slate-700 dark:text-slate-300">Categoría (opcional)</label>
                    <input id="nota_categoria"
                           type="text"
                           wire:model="categoria"
                           maxlength="80"
                           placeholder="Ej. Personal, Servidores"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    @error('categoria') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-3 space-y-1">
                    <label for="nota_color" class="block font-bold text-slate-700 dark:text-slate-300">Color de tarjeta</label>
                    <select id="nota_color"
                            wire:model="color"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        @foreach($coloresDisponibles as $claveColor => $etiquetaColor)
                            <option value="{{ $claveColor }}">{{ $etiquetaColor }}</option>
                        @endforeach
                    </select>
                    @error('color') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-12 space-y-1">
                    <label for="nota_contenido" class="block font-bold text-slate-700 dark:text-slate-300">Contenido privado *</label>
                    <textarea id="nota_contenido"
                              rows="8"
                              wire:model="contenido"
                              maxlength="65535"
                              required
                              placeholder="Escribe aquí tus notas privadas. Todo este texto se almacena cifrado en la base de datos..."
                              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono leading-relaxed"></textarea>
                    @error('contenido') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-8 space-y-1">
                    <label for="nota_etiquetas" class="block font-bold text-slate-700 dark:text-slate-300">Etiquetas (separadas por coma, opcional)</label>
                    <input id="nota_etiquetas"
                           type="text"
                           wire:model="etiquetasTexto"
                           maxlength="250"
                           placeholder="Ej. urgente, finanzas, pendiente"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    @error('etiquetasTexto') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-4 flex items-end pb-2">
                    <label for="nota_fijada" class="inline-flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input id="nota_fijada" type="checkbox" wire:model="fijada" class="rounded text-indigo-600">
                        <span>Fijar esta nota al inicio</span>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button"
                        wire:click="cancelarFormulario"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="guardarNota"
                        class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                    <span wire:loading.remove wire:target="guardarNota">{{ $notaIdEdicion ? 'Actualizar y cifrar' : 'Guardar nota cifrada' }}</span>
                    <span wire:loading wire:target="guardarNota">Cifrando y guardando...</span>
                </button>
            </div>
        </form>
    @endif

    {{-- Pestañas y Filtros --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button"
                    wire:click="cambiarVista('activas')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $vista === 'activas' ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                Activas ({{ $totalActivas }})
            </button>
            <button type="button"
                    wire:click="cambiarVista('archivadas')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $vista === 'archivadas' ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                Archivadas ({{ $totalArchivadas }})
            </button>
        </div>

        <div class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto text-xs">
            <input type="search"
                   aria-label="Buscar en notas descifradas"
                   wire:model.live.debounce.250ms="busqueda"
                   placeholder="Buscar en memoria (no se consulta texto plano en BD)..."
                   class="w-full sm:w-72 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">

            @if($categoriasDisponibles->isNotEmpty())
                <select aria-label="Filtrar por categoría"
                        wire:model.live="filtroCategoria"
                        class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    <option value="">Todas las categorías</option>
                    @foreach($categoriasDisponibles as $cat)
                        <option wire:key="nota-cat-{{ md5($cat) }}" value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>

    {{-- Grid de Notas Privadas --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($notas as $nota)
            <article wire:key="nota-privada-{{ $nota['id'] }}"
                     x-data="{ copiado: false, timer: null }"
                     class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 {{ $bordeColor[$nota['color']] ?? $bordeColor['slate'] }} p-5 flex flex-col justify-between gap-4 shadow-xs">
                <div class="space-y-3 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white break-words {{ $modoPrivacidad ? 'blur-xs select-none' : '' }}">
                            {{ $nota['titulo'] }}
                        </h3>
                        @if($nota['fijada'])
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300">
                                Fijada
                            </span>
                        @endif
                    </div>

                    @if($nota['error_descifrado'])
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-[11px] font-semibold text-rose-700 dark:text-rose-300">
                            No se pudo descifrar el contenido. Es posible que APP_KEY haya cambiado.
                        </div>
                    @else
                        <div x-ref="contenidoNota"
                             class="text-xs text-slate-700 dark:text-slate-300 whitespace-pre-wrap break-words font-mono leading-relaxed max-h-60 overflow-y-auto pr-1 {{ $modoPrivacidad ? 'blur-sm select-none' : '' }}">{{ $nota['contenido'] }}</div>
                    @endif

                    @if($nota['categoria'] !== '' || $nota['etiquetas'] !== [])
                        <div class="flex flex-wrap gap-1.5 {{ $modoPrivacidad ? 'blur-xs select-none' : '' }}">
                            @if($nota['categoria'] !== '')
                                <x-ui.badge color="indigo">{{ $nota['categoria'] }}</x-ui.badge>
                            @endif
                            @foreach($nota['etiquetas'] as $et)
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[10px] font-semibold text-slate-600 dark:text-slate-300">#{{ $et }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                    <div class="flex items-center justify-between text-[10px] text-slate-400">
                        <span>Actualizada {{ $nota['updated_at']?->diffForHumans() }}</span>
                        <span>AES-256</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        @if(! $nota['error_descifrado'])
                            <button type="button"
                                    @click="
                                        const ok = window.copiarAlPortapapeles ? await window.copiarAlPortapapeles($refs.contenidoNota.innerText) : false;
                                        if (ok) {
                                            copiado = true;
                                            if (timer) clearTimeout(timer);
                                            timer = setTimeout(() => { copiado = false; }, 1800);
                                        }
                                    "
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">
                                <span x-show="!copiado">Copiar</span>
                                <span x-show="copiado" x-cloak>Copiado ✓</span>
                            </button>
                            <button type="button"
                                    wire:click="editarNota({{ $nota['id'] }})"
                                    wire:loading.attr="disabled"
                                    wire:target="editarNota({{ $nota['id'] }})"
                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-600 hover:text-white font-bold transition cursor-pointer disabled:opacity-60">
                                Editar
                            </button>
                        @endif

                        @if(! $nota['archivada'])
                            <button type="button"
                                    wire:click="alternarFijada({{ $nota['id'] }})"
                                    wire:loading.attr="disabled"
                                    wire:target="alternarFijada({{ $nota['id'] }})"
                                    class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white font-semibold transition cursor-pointer disabled:opacity-60">
                                {{ $nota['fijada'] ? 'Desfijar' : 'Fijar' }}
                            </button>
                        @endif

                        

                        <button type="button"
                                wire:click="eliminarNota({{ $nota['id'] }})"
                                wire:confirm="¿Eliminar permanentemente esta nota cifrada? Esta acción no se puede deshacer."
                                wire:loading.attr="disabled"
                                wire:target="eliminarNota({{ $nota['id'] }})"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white font-semibold transition cursor-pointer disabled:opacity-60">
                            Eliminar
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-12 text-center space-y-2">
                <p class="text-sm font-bold text-slate-700 dark:text-slate-300">
                    {{ $vista === 'archivadas' ? 'No tienes notas archivadas.' : 'Aún no tienes notas privadas en este bloc.' }}
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Todo lo que guardes aquí se cifra automáticamente con AES-256-CBC antes de almacenarse en la base de datos.
                </p>
            </div>
        @endforelse
    </div>
</div>
