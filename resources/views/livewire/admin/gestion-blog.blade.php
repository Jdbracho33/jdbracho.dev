<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="inline-flex p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-fit">
            <button type="button" wire:click="cambiarPestana('articulos')"
                    class="px-4 py-2 rounded-lg text-xs font-bold cursor-pointer {{ $pestana === 'articulos' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                Artículos ({{ $articulos->total() }})
            </button>
            <button type="button" wire:click="cambiarPestana('comentarios')"
                    class="px-4 py-2 rounded-lg text-xs font-bold cursor-pointer {{ $pestana === 'comentarios' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                Comentarios ({{ $comentarios->total() }})
            </button>
        </div>

        <div class="flex gap-2">
            <input type="search" wire:model.live.debounce.300ms="busqueda"
                   aria-label="{{ $pestana === 'comentarios' ? 'Buscar comentario por autor o contenido' : 'Buscar artículo' }}"
                   placeholder="{{ $pestana === 'comentarios' ? 'Buscar por autor o comentario...' : 'Buscar artículo...' }}"
                   class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
            @if($puedeGestionar && $pestana === 'articulos')
                <button type="button" wire:click="abrirModalCrear" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer transition">+ Nuevo artículo</button>
            @endif
        </div>
    </div>

    @if($pestana === 'articulos')
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <x-th-ordenable columna="titulo" pagina="pag_articulos" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Artículo</x-th-ordenable>
                            <th class="px-4 py-3">Categoría / Etiquetas</th>
                            <x-th-ordenable columna="vistas" pagina="pag_articulos" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" align="center" class="px-4 py-3">Lectura / Vistas</x-th-ordenable>
                            <x-th-ordenable columna="estado_id" pagina="pag_articulos" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($articulos as $art)
                            <tr wire:key="art-admin-{{ $art->id }}">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $art->titulo }}</p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span class="text-[11px] font-mono text-slate-500">/blog/{{ $art->slug }}</span>
                                        @if(! empty($art->etapas_json))
                                            <x-ui.badge color="violet">{{ count($art->etapas_json) }} bloque(s) multimedia</x-ui.badge>
                                        @endif
                                        @if(! ($art->comentarios_habilitados ?? true))
                                            <x-ui.badge color="rose">Comentarios desactivados</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $art->categoria?->nombre ?? 'General' }}</p>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach($art->etiquetas as $et)
                                            <span wire:key="art-{{ $art->id }}-et-{{ $et->id }}"><x-ui.badge color="slate">#{{ $et->nombre }}</x-ui.badge></span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center text-slate-700 dark:text-slate-300">{{ $art->tiempo_lectura_min }} min · {{ number_format($art->vistas) }}</td>
                                <td class="px-4 py-3"><x-ui.badge :color="$art->estado_id->color()">{{ $art->estado_id->etiqueta() }}</x-ui.badge></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('blog.mostrar', ['slug' => $art->slug]) }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Leer ↗</a>
                                    @if($puedeGestionar)
                                        <button type="button" wire:click="alternarComentariosArticulo({{ $art->id }})" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold cursor-pointer" title="Activar o desactivar comentarios en este artículo">
                                            {{ ($art->comentarios_habilitados ?? true) ? '💬 Activos' : '🔇 Desactivados' }}
                                        </button>
                                        <button type="button" wire:click="abrirModalEditar({{ $art->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold cursor-pointer">Editar</button>
                                        <button type="button" wire:click="eliminarArticulo({{ $art->id }})" wire:confirm="¿Eliminar artículo?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">Eliminar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">No hay artículos publicados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($articulos->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $articulos->links() }}</div>
            @endif
        </div>
    @else
        <div class="space-y-4">
            {{-- Panel de Control Rápido de Comentarios (Global + Filtros) --}}
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-xs">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-extrabold text-slate-800 dark:text-slate-200">Control de comentarios:</span>
                    @if($puedeConfigurarGlobal)
                        <button type="button" wire:click="alternarComentariosGlobal"
                                wire:confirm="{{ $comentariosGlobalActivos ? '¿Desactivar los comentarios en TODA la plataforma?' : '¿Activar los comentarios en toda la plataforma?' }}"
                                wire:loading.attr="disabled"
                                wire:target="alternarComentariosGlobal"
                                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer transition disabled:opacity-60 {{ $comentariosGlobalActivos ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-rose-600 hover:bg-rose-500 text-white' }}">
                            {{ $comentariosGlobalActivos ? '✓ Comentarios activos en el sitio' : '✕ Comentarios desactivados globalmente' }}
                        </button>
                        <button type="button" wire:click="alternarAutoAprobacionComentarios"
                                wire:loading.attr="disabled"
                                wire:target="alternarAutoAprobacionComentarios"
                                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer transition disabled:opacity-60 {{ $comentariosAutoAprobados ? 'bg-indigo-600 hover:bg-indigo-500 text-white' : 'bg-amber-500 hover:bg-amber-400 text-white' }}">
                            {{ $comentariosAutoAprobados ? 'Auto-aprobados por defecto' : 'Moderación manual previa' }}
                        </button>
                    @else
                        <x-ui.badge :color="$comentariosGlobalActivos ? 'emerald' : 'rose'">
                            {{ $comentariosGlobalActivos ? 'Comentarios activos' : 'Comentarios desactivados' }}
                        </x-ui.badge>
                        <x-ui.badge :color="$comentariosAutoAprobados ? 'indigo' : 'amber'">
                            {{ $comentariosAutoAprobados ? 'Auto-aprobados por defecto' : 'Moderación manual' }}
                        </x-ui.badge>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="filtroEstadoComentario"
                            aria-label="Filtrar comentarios por estado"
                            class="px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200">
                        <option value="">Todos los estados</option>
                        @foreach($estadosComentario as $idEst => $etEst)
                            <option wire:key="opt-est-com-{{ $idEst }}" value="{{ $idEst }}">{{ $etEst }}</option>
                        @endforeach
                    </select>
                    @if($puedeGestionar && $pendientesCount > 0)
                        <button type="button" wire:click="aprobarTodosPendientes"
                                wire:confirm="¿Aprobar masivamente los {{ $pendientesCount }} comentario(s) pendiente(s)?"
                                wire:loading.attr="disabled"
                                wire:target="aprobarTodosPendientes"
                                class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            ✓ Aprobar pendientes ({{ $pendientesCount }})
                        </button>
                    @endif
                </div>
            </div>

            <div class="space-y-3">
                @forelse($comentarios as $com)
                    @php
                        $etiquetaModuloCom = match ($com->comentable_type) {
                            \App\Models\Articulo::class => 'Blog',
                            \App\Models\Leccion::class => 'Academia',
                            \App\Models\ProyectoPortafolio::class => 'Portafolio',
                            \App\Models\Programa::class => 'Programa',
                            \App\Models\PublicacionCanal::class => 'Canal',
                            default => 'Contenido',
                        };
                        $tituloRecursoCom = $com->comentable?->titulo ?? $com->comentable?->nombre ?? null;
                    @endphp
                    <div wire:key="comentario-admin-{{ $com->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-extrabold text-slate-900 dark:text-white">{{ $com->autor_nombre }}</span>
                                @if($com->autor_correo)
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">({{ $com->autor_correo }})</span>
                                @endif
                                <x-ui.badge :color="$com->estado_comentario_id->color()">{{ $com->estado_comentario_id->etiqueta() }}</x-ui.badge>
                                <span class="text-slate-500 dark:text-slate-400">{{ $com->created_at?->diffForHumans() }}</span>
                            </div>
                            @if($tituloRecursoCom)
                                <p class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ $etiquetaModuloCom }}: {{ $tituloRecursoCom }}
                                </p>
                            @endif
                            <p class="text-xs text-slate-700 dark:text-slate-300">{{ $com->contenido }}</p>
                        </div>
                        @if($puedeGestionar)
                            <div class="flex flex-wrap gap-1.5 shrink-0 text-xs">
                                @if($com->estado_comentario_id !== \App\Enums\EstadoComentarioEnum::APROBADO)
                                    <button type="button" wire:click="moderarComentario({{ $com->id }}, 2)" wire:loading.attr="disabled" wire:target="moderarComentario({{ $com->id }}, 2)" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-bold cursor-pointer">Aprobar</button>
                                @endif
                                @if($com->estado_comentario_id !== \App\Enums\EstadoComentarioEnum::RECHAZADO)
                                    <button type="button" wire:click="moderarComentario({{ $com->id }}, 3)" wire:loading.attr="disabled" wire:target="moderarComentario({{ $com->id }}, 3)" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-white font-bold cursor-pointer">Desactivar / Ocultar</button>
                                @endif
                                <button type="button" wire:click="eliminarComentario({{ $com->id }})" wire:confirm="¿Eliminar permanentemente este comentario?" wire:loading.attr="disabled" wire:target="eliminarComentario({{ $com->id }})" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-500 disabled:opacity-60 text-white font-bold cursor-pointer">Eliminar</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">Sin comentarios registrados para este filtro.</div>
                @endforelse
                @if($comentarios->hasPages())
                    <div class="pt-1">{{ $comentarios->links() }}</div>
                @endif
            </div>
        </div>
    @endif

    @if($mostrarModalArticulo)
        <div role="dialog" aria-modal="true" aria-label="{{ $articuloIdEdicion ? 'Editar artículo' : 'Nuevo artículo técnico' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalArticulo', false)"
             @keydown.escape.window="$wire.set('mostrarModalArticulo', false)">
            <div class="w-full {{ count($etapasMultimedia) > 0 ? 'max-w-3xl' : 'max-w-2xl' }} rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transition-all">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $articuloIdEdicion ? 'Editar artículo' : 'Nuevo artículo técnico' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalArticulo', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarArticulo" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Título del artículo *</label>
                            <input type="text" wire:model="titulo" required placeholder="Título del artículo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Slug (URL)</label>
                            <input type="text" wire:model="slug" placeholder="slug-del-articulo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono">
                            @error('slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Categoría</label>
                            <select wire:model="categoria_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                <option value="">Sin categoría</option>
                                @foreach($categorias as $cat) <option value="{{ $cat->id }}">{{ $cat->nombre }}</option> @endforeach
                            </select>
                            @error('categoria_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Extracto *</label>
                            <textarea rows="2" wire:model="extracto" required placeholder="Extracto breve..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                            @error('extracto') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Contenido principal (Markdown) {{ count($etapasMultimedia) > 0 ? '(opcional si usas bloques multimedia)' : '*' }}</label>
                            <textarea rows="6" wire:model="contenido_markdown" @if(count($etapasMultimedia) === 0) required @endif placeholder="Contenido en Markdown..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                            @error('contenido_markdown') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Etiquetas (separadas por coma)</label>
                            <input type="text" wire:model="etiquetas_texto" placeholder="Etiquetas separadas por coma" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('etiquetas_texto') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Estado</label>
                            <select wire:model="estado_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($estados as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Visibilidad</label>
                            <select wire:model="visibilidad_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($visibilidades as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('visibilidad_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="destacado" class="rounded text-indigo-600">
                            <span>Artículo destacado</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="comentarios_habilitados" class="rounded text-emerald-600">
                            <span>Permitir comentarios</span>
                        </label>
                    </div>

                    <x-admin.constructor-multimedia
                        :etapas="$etapasMultimedia"
                        :archivos-imagen="$archivosEtapaImagen"
                        :archivos-video="$archivosEtapaVideo"
                        titulo="Temario Multimedia del Artículo (Foto, Video, Texto, Enlace)"
                        descripcion="Agrega fotos, videos subidos o de YouTube/Vimeo, bloques de texto y enlaces por etapas." />

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('mostrarModalArticulo', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarArticulo,archivosEtapaImagen,archivosEtapaVideo" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarArticulo,archivosEtapaImagen,archivosEtapaVideo">Guardar artículo</span>
                            <span wire:loading wire:target="guardarArticulo,archivosEtapaImagen,archivosEtapaVideo">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
