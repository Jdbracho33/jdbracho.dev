<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <input type="search" wire:model.live.debounce.300ms="busqueda" aria-label="Buscar publicación del canal" placeholder="Buscar publicación del canal..."
               class="sm:w-80 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
        @if($puedeGestionar)
            <button type="button" wire:click="abrirModalCrear" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer transition">+ Nueva publicación</button>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($publicaciones as $pub)
            <div wire:key="pub-canal-admin-{{ $pub->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <x-ui.badge :color="$pub->tipo_publicacion_id->color()">{{ $pub->tipo_publicacion_id->etiqueta() }}</x-ui.badge>
                        <x-ui.badge :color="$pub->estado_id->color()">{{ $pub->estado_id->etiqueta() }}</x-ui.badge>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $pub->titulo }}</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400">{{ $pub->resumen }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        @if(! empty($pub->etapas_json))
                            <x-ui.badge color="violet">{{ count($pub->etapas_json) }} bloque(s) multimedia</x-ui.badge>
                        @endif
                        @if(! ($pub->comentarios_habilitados ?? true))
                            <x-ui.badge color="rose">Comentarios desactivados</x-ui.badge>
                        @endif
                    </div>
                </div>
                <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                    <a href="{{ route('canal.mostrar', ['slug' => $pub->slug]) }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Ver ↗</a>
                    @if($puedeGestionar)
                        <div class="flex gap-2">
                            <button type="button" wire:click="abrirModalEditar({{ $pub->id }})" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold cursor-pointer">Editar</button>
                            <button type="button" wire:click="eliminar({{ $pub->id }})" wire:confirm="¿Eliminar publicación?" class="px-3 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">Eliminar</button>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">Sin publicaciones en el canal.</div>
        @endforelse
    </div>

    @if($publicaciones->hasPages())
        <div>{{ $publicaciones->links() }}</div>
    @endif

    @if($mostrarModal)
        <div role="dialog" aria-modal="true" aria-label="{{ $publicacionIdEdicion ? 'Editar publicación' : 'Nueva publicación de canal' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModal', false)"
             @keydown.escape.window="$wire.set('mostrarModal', false)">
            <div class="w-full {{ count($etapasMultimedia) > 0 ? 'max-w-3xl' : 'max-w-xl' }} rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transition-all">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $publicacionIdEdicion ? 'Editar publicación' : 'Nueva publicación de canal' }}</h3>
                    <button type="button" wire:click="$set('mostrarModal', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardar" class="space-y-3 text-xs">
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Título *</label>
                        <input type="text" wire:model="titulo" required placeholder="Título" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                        @error('titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        @error('slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Tipo</label>
                            <select wire:model="tipo_publicacion_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($tipos as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('tipo_publicacion_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Estado</label>
                            <select wire:model="estado_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($estados as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Resumen *</label>
                        <textarea rows="2" wire:model="resumen" required placeholder="Resumen..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                        @error('resumen') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">URL Video (opcional)</label>
                        <input type="url" wire:model="url_video" placeholder="URL Video YouTube / Vimeo / MP4 (opcional)" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                        @error('url_video') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">URL Recurso (opcional)</label>
                            <input type="url" wire:model="url_recurso" placeholder="URL Recurso (opcional)" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('url_recurso') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Duración</label>
                            <input type="text" wire:model="duracion_texto" placeholder="Duración (ej. 14:20)" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('duracion_texto') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="destacada" class="rounded text-indigo-600">
                            <span>Publicación destacada en el canal</span>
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
                        titulo="Temario Multimedia de la Publicación (Foto, Video, Texto, Enlace)"
                        descripcion="Combina videos subidos, enlaces YouTube/Vimeo, fotos, apuntes Markdown o recursos por etapas." />

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('mostrarModal', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardar,archivosEtapaImagen,archivosEtapaVideo" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardar,archivosEtapaImagen,archivosEtapaVideo">Guardar</span>
                            <span wire:loading wire:target="guardar,archivosEtapaImagen,archivosEtapaVideo">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
