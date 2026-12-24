<div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-6">
    @php $conteoTotal = $totalComentarios ?? $comentarios->count(); @endphp
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-base font-black text-slate-900 dark:text-white">Comentarios y Preguntas ({{ $conteoTotal }})</h3>
            @if(! $comentariosActivos)
                <x-ui.badge color="rose">Desactivados</x-ui.badge>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($conteoTotal > $comentarios->count())
                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Mostrando los {{ $comentarios->count() }} más recientes</span>
            @endif
            @if($puedeModerar)
                <button type="button"
                        wire:click="alternarComentariosRecurso"
                        wire:loading.attr="disabled"
                        wire:target="alternarComentariosRecurso"
                        class="px-2.5 py-1 rounded-lg border text-[11px] font-bold cursor-pointer transition disabled:opacity-60 {{ $comentariosRecursoActivos ? 'border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-500/10 text-amber-800 dark:text-amber-300 hover:bg-amber-100' : 'border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 hover:bg-emerald-100' }}">
                    {{ $comentariosRecursoActivos ? 'Desactivar comentarios aquí' : 'Activar comentarios aquí' }}
                </button>
            @endif
        </div>
    </div>

    @if($comentariosActivos)
        <form wire:submit="publicarComentario" class="space-y-3 text-xs">
            @auth
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-600 dark:text-slate-300">
                        Publicando como <strong class="text-slate-900 dark:text-white">{{ auth()->user()->nombre }}</strong>
                    </span>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</span>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="comentario-nombre-{{ $modeloId }}" class="block font-bold text-slate-700 dark:text-slate-300">Tu nombre *</label>
                        <input id="comentario-nombre-{{ $modeloId }}" type="text" wire:model="autor_nombre" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('autor_nombre') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label for="comentario-correo-{{ $modeloId }}" class="block font-bold text-slate-700 dark:text-slate-300">Correo (opcional)</label>
                        <input id="comentario-correo-{{ $modeloId }}" type="email" wire:model="autor_correo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('autor_correo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endauth
            <div class="space-y-1">
                <label for="comentario-contenido-{{ $modeloId }}" class="block font-bold text-slate-700 dark:text-slate-300">Comentario o consulta *</label>
                <textarea id="comentario-contenido-{{ $modeloId }}" rows="3" wire:model="contenido" required placeholder="Comparte tu duda o aporte..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                @error('contenido') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="publicarComentario" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                <span wire:loading.remove wire:target="publicarComentario">Publicar comentario</span>
                <span wire:loading wire:target="publicarComentario">Publicando...</span>
            </button>
        </form>
    @else
        <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 text-xs text-slate-600 dark:text-slate-400">
            @if(! $comentariosGlobalActivos)
                Los comentarios están desactivados globalmente por el administrador de la plataforma.
            @else
                Los comentarios están desactivados en esta publicación por el administrador.
            @endif
        </div>
    @endif

    <div class="space-y-3 pt-4 border-t border-slate-100 dark:border-slate-800">
        @forelse($comentarios as $com)
            <div wire:key="comentario-{{ $com->id }}" class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-slate-900 dark:text-white">{{ $com->autor_nombre }}</span>
                        <span class="text-slate-500 dark:text-slate-400">{{ $com->created_at?->diffForHumans() }}</span>
                    </div>
                    @if($puedeModerar)
                        <div class="flex items-center gap-1.5 text-[11px]">
                            <button type="button"
                                    wire:click="desactivarComentario({{ $com->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="desactivarComentario({{ $com->id }})"
                                    class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 font-bold hover:bg-amber-200 disabled:opacity-60 cursor-pointer transition">
                                Desactivar
                            </button>
                            <button type="button"
                                    wire:click="eliminarComentario({{ $com->id }})"
                                    wire:confirm="¿Eliminar permanentemente este comentario?"
                                    class="px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 font-bold hover:bg-rose-200 cursor-pointer transition">
                                Eliminar
                            </button>
                        </div>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed">{{ $com->contenido }}</p>
            </div>
        @empty
            <p class="text-xs text-slate-500 dark:text-slate-400">
                {{ $comentariosActivos ? 'Sé el primero en dejar una pregunta o comentario.' : 'No hay comentarios visibles en esta publicación.' }}
            </p>
        @endforelse
    </div>
</div>
