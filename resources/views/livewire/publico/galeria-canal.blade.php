<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="space-y-3 max-w-2xl">
            <x-ui.badge color="amber">Canal de Contenido & Comunidad</x-ui.badge>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight">Videos, directos y recursos rápidos</h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400">
                Tutoriales prácticos, transmisiones en vivo, lanzamientos y accesos directos a nuestra comunidad.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if(\App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($config->url_youtube, false))
                <a href="{{ $config->url_youtube }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold">YouTube ↗</a>
            @endif
            @if(\App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($config->url_comunidad, false))
                <a href="{{ $config->url_comunidad }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">Unirme a Comunidad ↗</a>
            @endif
        </div>
    </div>

    {{-- Reproductor Integrado Destacado --}}
    @if($videoActivo && ($videoActivo->urlVideoEmbed() || $videoActivo->urlVideoDirecto()))
        <div id="reproductor-canal" wire:key="video-canal-{{ $videoActivo->id }}" class="scroll-mt-24 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xl grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-8 aspect-video bg-slate-950">
                @if($videoActivo->urlVideoEmbed())
                    <iframe src="{{ $videoActivo->urlVideoEmbed() }}" title="{{ $videoActivo->titulo }}" class="w-full h-full" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                @else
                    <video controls class="w-full h-full bg-black" preload="metadata">
                        <source src="{{ $videoActivo->urlVideoDirecto() }}">
                    </video>
                @endif
            </div>
            <div class="lg:col-span-4 p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <x-ui.badge :color="$videoActivo->tipo_publicacion_id->color()">{{ $videoActivo->tipo_publicacion_id->etiqueta() }}</x-ui.badge>
                    <h2 class="text-xl font-black text-slate-900 dark:text-white">{{ $videoActivo->titulo }}</h2>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">{{ $videoActivo->resumen }}</p>
                </div>
                <div class="space-y-2">
                    <a href="{{ route('canal.mostrar', ['slug' => $videoActivo->slug]) }}"
                       class="block w-full text-center py-2.5 rounded-xl bg-slate-900 dark:bg-slate-800 hover:bg-indigo-600 text-white text-xs font-bold transition">
                        Abrir publicación y comentarios →
                    </a>
                    @if(\App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($videoActivo->url_recurso, false))
                        <a href="{{ $videoActivo->url_recurso }}" target="_blank" rel="noopener noreferrer"
                           class="block w-full text-center py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">
                            Abrir recurso asociado ↗
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Filtros por Tipo --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="filtrarTipo('')" wire:loading.attr="disabled" wire:target="filtrarTipo"
                class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer disabled:opacity-60 {{ $tipoFiltro === '' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
            Todo el canal
        </button>
        @foreach($tipos as $id => $etiqueta)
            <button type="button" wire:key="tipo-canal-{{ $id }}" wire:click="filtrarTipo('{{ $id }}')" wire:loading.attr="disabled" wire:target="filtrarTipo"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer disabled:opacity-60 {{ (string) $tipoFiltro === (string) $id ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                {{ $etiqueta }}
            </button>
        @endforeach
    </div>

    {{-- Galería --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($publicaciones as $pub)
            <article wire:key="pub-canal-{{ $pub->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between gap-4 hover:border-indigo-400 transition">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <x-ui.badge :color="$pub->tipo_publicacion_id->color()">{{ $pub->tipo_publicacion_id->etiqueta() }}</x-ui.badge>
                        @if($pub->duracion_texto) <span class="text-xs font-mono text-slate-500">{{ $pub->duracion_texto }}</span> @endif
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
                        <a href="{{ route('canal.mostrar', ['slug' => $pub->slug]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                            {{ $pub->titulo }}
                        </a>
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $pub->resumen }}</p>
                    @if(! empty($pub->etapas_json))
                        <x-ui.badge color="violet">{{ count($pub->etapas_json) }} bloque(s) multimedia</x-ui.badge>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                    @if($pub->urlVideoEmbed() || $pub->urlVideoDirecto())
                        <button type="button"
                                wire:click="reproducir({{ $pub->id }})"
                                wire:loading.attr="disabled"
                                wire:target="reproducir({{ $pub->id }})"
                                x-on:click="document.getElementById('reproductor-canal')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                                class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer disabled:opacity-60">
                            ▶ Reproducir aquí
                        </button>
                    @elseif($pub->urlVideoExternoNoEmbed())
                        <a href="{{ $pub->urlVideoExternoNoEmbed() }}" target="_blank" rel="noopener noreferrer" class="font-bold text-rose-600 dark:text-rose-400 hover:underline">
                            Ver video ↗
                        </a>
                    @else
                        <span class="text-slate-400">{{ $pub->publicado_en?->format('d/m/Y') }}</span>
                    @endif

                    <a href="{{ route('canal.mostrar', ['slug' => $pub->slug]) }}" class="font-bold text-emerald-600 dark:text-emerald-400 hover:underline">
                        Ver detalles →
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                No hay publicaciones para este filtro.
            </div>
        @endforelse
    </div>

    @if($publicaciones->hasPages())
        <div class="pt-4">
            {{ $publicaciones->links() }}
        </div>
    @endif
</section>
