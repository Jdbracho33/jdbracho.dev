<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="space-y-3 max-w-2xl">
            <x-ui.badge color="sky">Blog Técnico · Laravel, Arquitectura & Código</x-ui.badge>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight">Artículos técnicos y guías prácticas</h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400">
                Lectura limpia con bloques de código copiables, tabla de contenidos y ejemplos reales de producción.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <input type="search"
                   wire:model.live.debounce.300ms="busqueda"
                   aria-label="Buscar artículos técnicos"
                   placeholder="Buscar artículos por título o tema..."
                   class="lg:w-80 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <span wire:loading wire:target="busqueda,filtrarCategoria,filtrarEtiqueta" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">Filtrando...</span>
        </div>
    </div>

    {{-- Filtros Categoría y Etiquetas --}}
    <div class="space-y-2.5">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="filtrarCategoria('')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $categoriaSlug === '' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                Todas las categorías
            </button>
            @foreach($categorias as $cat)
                <button type="button" wire:key="cat-blog-{{ $cat->id }}" wire:click="filtrarCategoria('{{ $cat->slug }}')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $categoriaSlug === $cat->slug ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                    {{ $cat->nombre }}
                </button>
            @endforeach
        </div>

        @if($etiquetas->isNotEmpty())
            <div class="flex flex-wrap gap-1.5">
                @foreach($etiquetas as $et)
                    <button type="button" wire:key="tag-blog-{{ $et->id }}" wire:click="filtrarEtiqueta('{{ $et->slug }}')"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer transition {{ $etiquetaSlug === $et->slug ? 'bg-emerald-600 text-white' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                        #{{ $et->nombre }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($articulos as $art)
            <article wire:key="articulo-{{ $art->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 flex flex-col justify-between gap-4 hover:border-indigo-400 hover:shadow-xl transition">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <x-ui.badge color="sky">{{ $art->categoria?->nombre ?? 'Técnico' }}</x-ui.badge>
                        <span class="text-slate-500 dark:text-slate-400">{{ $art->tiempo_lectura_min }} min de lectura</span>
                    </div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white leading-snug">
                        <a href="{{ route('blog.mostrar', ['slug' => $art->slug]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $art->titulo }}</a>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 line-clamp-3">{{ $art->extracto }}</p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($art->etiquetas as $et)
                            <span wire:key="art-{{ $art->id }}-tag-{{ $et->id }}" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-semibold text-slate-600 dark:text-slate-400">#{{ $et->nombre }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>{{ $art->publicado_en?->format('d/m/Y') }} · {{ number_format($art->vistas) }} vistas</span>
                    <a href="{{ route('blog.mostrar', ['slug' => $art->slug]) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Leer →</a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                No se encontraron artículos técnicos con los filtros actuales.
            </div>
        @endforelse
    </div>

    @if($articulos->hasPages())
        <div>{{ $articulos->links() }}</div>
    @endif
</section>
