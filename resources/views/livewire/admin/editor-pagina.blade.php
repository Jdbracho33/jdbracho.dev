<div class="space-y-6">
    {{-- Barra Superior del Editor --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.explorador') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">← Explorador CMS</a>
                <span class="text-slate-400">/</span>
                <x-ui.badge :color="$pagina->estado_id->color()">{{ $pagina->estado_id->etiqueta() }}</x-ui.badge>
            </div>
            <h2 class="text-xl font-black text-slate-900 dark:text-white">{{ $pagina->titulo }}</h2>
            <p class="text-xs font-mono text-slate-500">URL: /{{ $pagina->ruta_completa }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ url('/'.$pagina->ruta_completa) }}" target="_blank" rel="noopener noreferrer"
               class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs font-bold hover:border-indigo-400 transition">
                Previsualizar ↗
            </a>
            <button type="button" wire:click="duplicarPaginaActual" wire:loading.attr="disabled" wire:target="duplicarPaginaActual"
                    class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                <span wire:loading.remove wire:target="duplicarPaginaActual">Duplicar página</span>
                <span wire:loading wire:target="duplicarPaginaActual">Duplicando...</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Columna Principal: Constructor Modular de Bloques --}}
        <div class="lg:col-span-8 space-y-5">
            {{-- Selector para añadir cualquiera de los 10 bloques --}}
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
                <select wire:model="tipoNuevoBloque" aria-label="Tipo de bloque a añadir" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-900 dark:text-white">
                    @foreach($tiposBloque as $tipo)
                        <option value="{{ $tipo->value }}">{{ $tipo->value }}. {{ $tipo->etiqueta() }} — {{ $tipo->descripcion() }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="agregarBloque" wire:loading.attr="disabled" wire:target="agregarBloque"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold shadow-xs shrink-0 cursor-pointer transition">
                    <span wire:loading.remove wire:target="agregarBloque">+ Añadir bloque</span>
                    <span wire:loading wire:target="agregarBloque">Añadiendo...</span>
                </button>
            </div>

            {{-- Lista de Bloques de la Página --}}
            <div class="space-y-3">
                @forelse($bloques as $bloque)
                    <div wire:key="bloque-{{ $bloque->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border {{ $bloqueEditandoId === $bloque->id ? 'border-indigo-500 ring-2 ring-indigo-500/20' : 'border-slate-200 dark:border-slate-800' }} p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-mono font-bold text-slate-500">#{{ $bloque->orden }}</span>
                                <x-ui.badge color="indigo">{{ $bloque->tipo_bloque_id->etiqueta() }}</x-ui.badge>
                                <span class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $bloque->titulo }}</span>
                                @if(! $bloque->visible)
                                    <x-ui.badge color="amber">Oculto</x-ui.badge>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1 text-[11px]">
                                <button type="button" wire:click="moverBloque({{ $bloque->id }}, 'arriba')" wire:loading.attr="disabled" wire:target="moverBloque" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold cursor-pointer disabled:opacity-60" title="Subir" aria-label="Subir bloque {{ $bloque->orden }}">↑</button>
                                <button type="button" wire:click="moverBloque({{ $bloque->id }}, 'abajo')" wire:loading.attr="disabled" wire:target="moverBloque" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold cursor-pointer disabled:opacity-60" title="Bajar" aria-label="Bajar bloque {{ $bloque->orden }}">↓</button>
                                <button type="button" wire:click="alternarVisibilidadBloque({{ $bloque->id }})" wire:loading.attr="disabled" wire:target="alternarVisibilidadBloque({{ $bloque->id }})" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold cursor-pointer disabled:opacity-60">
                                    {{ $bloque->visible ? 'Ocultar' : 'Mostrar' }}
                                </button>
                                <button type="button" wire:click="duplicarBloque({{ $bloque->id }})" wire:loading.attr="disabled" wire:target="duplicarBloque({{ $bloque->id }})" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold cursor-pointer disabled:opacity-60">Duplicar</button>
                                <button type="button" wire:click="editarBloque({{ $bloque->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold cursor-pointer">Editar</button>
                                <button type="button" wire:click="eliminarBloque({{ $bloque->id }})" wire:confirm="¿Eliminar este bloque?" wire:loading.attr="disabled" wire:target="eliminarBloque({{ $bloque->id }})" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer disabled:opacity-60">Eliminar</button>
                            </div>
                        </div>

                        {{-- Editor Inline del Bloque Seleccionado --}}
                        @if($bloqueEditando && $bloqueEditando->id === $bloque->id)
                            <form wire:submit="guardarBloque" class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2 space-y-1">
                                        <label for="bloque_titulo_{{ $bloque->id }}" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Título interno / encabezado del bloque</label>
                                        <input id="bloque_titulo_{{ $bloque->id }}" type="text" wire:model="bloqueTitulo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                        @error('bloqueTitulo') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex items-end pb-2">
                                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" wire:model="bloqueVisible" class="rounded text-indigo-600">
                                            <span>Bloque visible</span>
                                        </label>
                                    </div>
                                </div>

                                @switch($bloque->tipo_bloque_id->value)
                                    @case(1) {{-- HERO --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <input type="text" aria-label="Insignia superior" wire:model="bloqueContenido.insignia" placeholder="Insignia superior" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <div class="flex gap-1.5">
                                                <input type="text" aria-label="URL imagen lateral" wire:model="bloqueContenido.imagen_url" placeholder="URL imagen lateral (opcional)" class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                <button type="button" wire:click="abrirPickerMedia('hero')" class="px-2.5 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold shrink-0 cursor-pointer">Media</button>
                                            </div>
                                            <input type="text" aria-label="Título principal" wire:model="bloqueContenido.titulo" placeholder="Título principal" class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <textarea rows="2" aria-label="Subtítulo" wire:model="bloqueContenido.subtitulo" placeholder="Subtítulo" class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                                            <input type="text" aria-label="Texto botón primario" wire:model="bloqueContenido.boton_primario_texto" placeholder="Texto botón primario" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" aria-label="URL botón primario" wire:model="bloqueContenido.boton_primario_url" placeholder="URL botón primario" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" aria-label="Texto botón secundario" wire:model="bloqueContenido.boton_secundario_texto" placeholder="Texto botón secundario" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" aria-label="URL botón secundario" wire:model="bloqueContenido.boton_secundario_url" placeholder="URL botón secundario" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                        </div>
                                        @break

                                    @case(2) {{-- TEXTO_MARKDOWN --}}
                                        <div class="space-y-2">
                                            <div class="flex justify-end">
                                                <button type="button" wire:click="abrirPickerMedia('markdown')" class="px-3 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold cursor-pointer">
                                                    + Insertar imagen de Biblioteca Media
                                                </button>
                                            </div>
                                            <textarea rows="8" wire:model="bloqueContenido.markdown" placeholder="Escribe contenido en Markdown..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                                        </div>
                                        @break

                                    @case(3) {{-- CODIGO --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <input type="text" wire:model="bloqueContenido.lenguaje" placeholder="Lenguaje (php, blade, js, bash...)" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" wire:model="bloqueContenido.archivo" placeholder="Archivo (ej. app/Services/Ejemplo.php)" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <textarea rows="8" wire:model="bloqueContenido.codigo" placeholder="Código fuente..." class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-950 text-emerald-300 border border-slate-800 text-xs font-mono placeholder-slate-500"></textarea>
                                        </div>
                                        @break

                                    @case(4) {{-- VIDEO --}}
                                        <div class="space-y-3">
                                            <input type="url" wire:model="bloqueContenido.url" placeholder="URL de YouTube, Vimeo o MP4" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <textarea rows="2" wire:model="bloqueContenido.descripcion" placeholder="Descripción del video" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                                        </div>
                                        @break

                                    @case(5) {{-- DESCARGA_PROGRAMA --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <input type="text" wire:model="bloqueContenido.nombre_programa" placeholder="Nombre programa" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" wire:model="bloqueContenido.version" placeholder="Versión (ej. v2.4.0)" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" wire:model="bloqueContenido.tamano" placeholder="Tamaño (ej. 48 MB)" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <textarea rows="2" wire:model="bloqueContenido.descripcion" placeholder="Resumen del programa" class="sm:col-span-3 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                                            <input type="text" wire:model="bloqueContenido.boton_texto" placeholder="Texto botón" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" wire:model="bloqueContenido.url_descarga" placeholder="URL de descarga o ficha" class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                        </div>
                                        @break

                                    @case(6) {{-- GALERIA --}}
                                        <div class="space-y-2">
                                            @foreach(($bloqueContenido['imagenes'] ?? []) as $idx => $img)
                                                <div wire:key="img-{{ $bloque->id }}-{{ $idx }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                                    <div class="sm:col-span-5 flex gap-1">
                                                        <input type="text" wire:model="bloqueContenido.imagenes.{{ $idx }}.url" placeholder="URL imagen" class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                        <button type="button" wire:click="abrirPickerMedia('galeria:{{ $idx }}')" class="px-2 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold shrink-0 cursor-pointer">Media</button>
                                                    </div>
                                                    <input type="text" wire:model="bloqueContenido.imagenes.{{ $idx }}.leyenda" placeholder="Leyenda" class="sm:col-span-5 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                    <button type="button" wire:click="quitarItemLista('imagenes', {{ $idx }})" class="sm:col-span-2 px-2 py-2 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 text-xs font-bold cursor-pointer">Quitar</button>
                                                </div>
                                            @endforeach
                                            <button type="button" wire:click="agregarItemLista('imagenes')" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 cursor-pointer">+ Añadir imagen</button>
                                        </div>
                                        @break

                                    @case(7) {{-- FAQ --}}
                                        <div class="space-y-3">
                                            @foreach(($bloqueContenido['preguntas'] ?? []) as $idx => $faq)
                                                <div wire:key="faq-{{ $bloque->id }}-{{ $idx }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                                    <div class="flex gap-2">
                                                        <input type="text" wire:model="bloqueContenido.preguntas.{{ $idx }}.pregunta" placeholder="Pregunta" class="flex-1 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400 font-bold">
                                                        <button type="button" wire:click="quitarItemLista('preguntas', {{ $idx }})" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 text-xs font-bold cursor-pointer">Quitar</button>
                                                    </div>
                                                    <textarea rows="2" wire:model="bloqueContenido.preguntas.{{ $idx }}.respuesta" placeholder="Respuesta" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                                                </div>
                                            @endforeach
                                            <button type="button" wire:click="agregarItemLista('preguntas')" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 cursor-pointer">+ Añadir pregunta FAQ</button>
                                        </div>
                                        @break

                                    @case(8) {{-- TARJETAS_PLANES --}}
                                        <div class="space-y-3">
                                            @foreach(($bloqueContenido['planes'] ?? []) as $idx => $plan)
                                                <div wire:key="plan-{{ $bloque->id }}-{{ $idx }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                                                        <input type="text" wire:model="bloqueContenido.planes.{{ $idx }}.nombre" placeholder="Nombre plan" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                        <input type="number" step="0.01" wire:model="bloqueContenido.planes.{{ $idx }}.precio_usd" placeholder="Precio USD" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                        <input type="text" wire:model="bloqueContenido.planes.{{ $idx }}.periodo" placeholder="mes / único" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                        <button type="button" wire:click="quitarItemLista('planes', {{ $idx }})" class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 text-xs font-bold cursor-pointer">Quitar</button>
                                                    </div>
                                                    <textarea rows="3" wire:model="bloqueContenido.planes.{{ $idx }}.caracteristicas" placeholder="Una característica por línea" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-center">
                                                        <input type="text" wire:model="bloqueContenido.planes.{{ $idx }}.boton_texto" placeholder="Texto botón" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                        <input type="text" wire:model="bloqueContenido.planes.{{ $idx }}.boton_url" placeholder="URL botón" class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                                            <input type="checkbox" wire:model="bloqueContenido.planes.{{ $idx }}.destacado" class="rounded text-indigo-600">
                                                            <span>Plan destacado</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                            <button type="button" wire:click="agregarItemLista('planes')" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 cursor-pointer">+ Añadir tarjeta de plan</button>
                                        </div>
                                        @break

                                    @case(9) {{-- CTA_CONTACTO --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <input type="text" wire:model="bloqueContenido.titulo" placeholder="Título CTA" class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <textarea rows="2" wire:model="bloqueContenido.descripcion" placeholder="Descripción CTA" class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                                            <input type="text" wire:model="bloqueContenido.boton_texto" placeholder="Texto del botón" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                            <input type="text" wire:model="bloqueContenido.boton_url" placeholder="URL del botón" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                        </div>
                                        @break

                                    @case(10) {{-- HTML_SEGURO --}}
                                        <div class="space-y-1.5">
                                            <p class="text-[11px] text-amber-600 dark:text-amber-400">El HTML será sanitizado estrictamente contra XSS al guardar y al renderizar.</p>
                                            <textarea rows="6" wire:model="bloqueContenido.html" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                                        </div>
                                        @break
                                @endswitch

                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="cerrarEditorBloque" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">Cancelar</button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="guardarBloque" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                                        <span wire:loading.remove wire:target="guardarBloque">Guardar bloque</span>
                                        <span wire:loading wire:target="guardarBloque">Guardando...</span>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center space-y-2">
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-200">Esta página aún no tiene bloques</p>
                        <p class="text-xs text-slate-500">Selecciona uno de los 10 tipos de bloques arriba y pulsa “+ Añadir bloque”.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Columna Derecha: Propiedades y SEO de la Página --}}
        <form wire:submit="guardarMetadatos" class="lg:col-span-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-4 h-fit">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Propiedades y SEO</h3>
                <button type="submit" wire:loading.attr="disabled" wire:target="guardarMetadatos" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                    <span wire:loading.remove wire:target="guardarMetadatos">Guardar</span>
                    <span wire:loading wire:target="guardarMetadatos">Guardando...</span>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div class="space-y-1">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">Título</label>
                    <input type="text" wire:model="titulo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    @error('titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">Slug</label>
                    <input type="text" wire:model="slug" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                    @error('slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">Carpeta contenedora</label>
                    <select wire:model="carpeta_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        <option value="">— Raíz del sitio —</option>
                        @foreach($carpetasOpciones as $nodo)
                            <option value="{{ $nodo['carpeta']->id }}">{{ str_repeat('— ', $nodo['nivel']) }}{{ $nodo['carpeta']->nombre }}</option>
                        @endforeach
                    </select>
                    @error('carpeta_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Estado</label>
                        <select wire:model="estado_id" class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @foreach($estados as $id => $etiqueta)
                                <option value="{{ $id }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Visibilidad</label>
                        <select wire:model="visibilidad_id" class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @foreach($visibilidades as $id => $etiqueta)
                                <option value="{{ $id }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('visibilidad_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">Plantilla visual</label>
                    <select wire:model="plantilla" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        @foreach($plantillas as $clave => $etiqueta)
                            <option value="{{ $clave }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('plantilla') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">Extracto</label>
                    <textarea rows="2" wire:model="extracto" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                    @error('extracto') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Imagen portada (URL)</label>
                        <button type="button" wire:click="abrirPickerMedia('portada')" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                            Elegir de Biblioteca Media
                        </button>
                    </div>
                    <input type="text" wire:model="imagen_portada" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    @error('imagen_portada') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 border-t border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">SEO Título</label>
                    <input type="text" wire:model="seo_titulo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    @error('seo_titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    <label class="block font-bold text-slate-700 dark:text-slate-300">SEO Descripción</label>
                    <textarea rows="2" wire:model="seo_descripcion" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                    @error('seo_descripcion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-2 pt-1 text-slate-700 dark:text-slate-300">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="mostrar_en_menu" class="rounded text-indigo-600">
                        <span>Mostrar en navegación</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="es_pagina_inicio" class="rounded text-indigo-600">
                        <span>Usar como portada principal (/)</span>
                    </label>
                </div>
            </div>
        </form>
    </div>

    {{-- Modal Selector Visual de Biblioteca Media --}}
    @if($mostrarPickerMedia)
        <div role="dialog" aria-modal="true" aria-label="Seleccionar imagen de Biblioteca Media"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
             @click.self="$wire.set('mostrarPickerMedia', false)"
             @keydown.escape.window="$wire.set('mostrarPickerMedia', false)">
            <div class="w-full max-w-3xl rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[85vh] flex flex-col">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Biblioteca Media · Seleccionar Imagen</h3>
                    <button type="button" wire:click="$set('mostrarPickerMedia', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar selector">&times;</button>
                </div>
                <input type="search" wire:model.live.debounce.250ms="busquedaMedia" aria-label="Buscar imagen en Biblioteca Media" placeholder="Buscar imagen por nombre o texto alternativo..."
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 overflow-y-auto pr-1">
                    @forelse($archivosMediaPicker as $mediaItem)
                        <button type="button"
                                wire:key="picker-media-{{ $mediaItem->id }}"
                                wire:click="seleccionarMedia({{ $mediaItem->id }})"
                                class="group rounded-2xl border border-slate-200 dark:border-slate-800 hover:border-indigo-500 overflow-hidden bg-slate-50 dark:bg-slate-950 text-left transition cursor-pointer">
                            <div class="h-24 bg-slate-200/70 dark:bg-slate-900 overflow-hidden">
                                <img src="{{ $mediaItem->url() }}" alt="{{ $mediaItem->alt_texto ?: $mediaItem->nombre_original }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition">
                            </div>
                            <p class="p-2 text-[11px] font-bold text-slate-800 dark:text-slate-200 truncate">{{ $mediaItem->nombre_original }}</p>
                        </button>
                    @empty
                        <p class="col-span-full py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            No hay imágenes disponibles en la Biblioteca Media. Súbelas desde el Explorador CMS → Biblioteca Media.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
