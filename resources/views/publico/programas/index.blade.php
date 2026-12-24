<x-layouts.publico titulo="Hub de Programas y Software">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-3 max-w-2xl">
                <x-ui.badge color="emerald">Hub de Distribución & Licencias</x-ui.badge>
                <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight">
                    Programas profesionales verificados con SHA-256
                </h1>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400">
                    Descarga utilidades gratuitas, versiones freemium o solicita licencia comercial de nuestros sistemas empresariales.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('programas.index', array_filter(['categoria' => $categoriaActiva])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $accesoActivo === null || $accesoActivo === '' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                    Todos
                </a>
                @foreach($tiposAcceso as $id => $etiqueta)
                    <a href="{{ route('programas.index', array_filter(['acceso' => (string) $accesoActivo === (string) $id ? null : $id, 'categoria' => $categoriaActiva])) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ (string) $accesoActivo === (string) $id ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                        {{ $etiqueta }}
                    </a>
                @endforeach
            </div>
        </div>

        @if(isset($categorias) && $categorias->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('programas.index', array_filter(['acceso' => $accesoActivo])) }}"
                   class="px-3 py-1 rounded-xl text-xs font-bold border transition {{ $categoriaActiva === '' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-emerald-400' }}">
                    Todas las categorías
                </a>
                @foreach($categorias as $cat)
                    <a href="{{ route('programas.index', array_filter(['categoria' => $categoriaActiva === $cat ? null : $cat, 'acceso' => $accesoActivo])) }}"
                       class="px-3 py-1 rounded-xl text-xs font-bold border transition {{ $categoriaActiva === $cat ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-emerald-400' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($programas as $prog)
                <article class="rounded-2xl bg-white dark:bg-slate-900 border {{ $prog->es_producto_estrella ? 'border-indigo-500 ring-2 ring-indigo-500/20' : 'border-slate-200 dark:border-slate-800' }} p-6 flex flex-col justify-between gap-5 hover:shadow-xl transition">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.badge :color="$prog->tipo_acceso_id->color()">{{ $prog->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                            @if($prog->es_producto_estrella) <x-ui.badge color="amber">Producto Estrella</x-ui.badge> @endif
                        </div>

                        <h2 class="text-xl font-black text-slate-900 dark:text-white">
                            <a href="{{ route('programas.mostrar', ['slug' => $prog->slug]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                {{ $prog->nombre }}
                            </a>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">{{ $prog->resumen }}</p>

                        @if(!empty($prog->plataformas_json))
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($prog->plataformas_json as $plat)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-semibold">{{ $plat }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                {{ $prog->versionActual?->numero_version ?? 'Próximamente' }}
                            </p>
                            <p class="text-[11px] text-slate-500">{{ number_format($prog->descargas_totales) }} descargas</p>
                        </div>

                        <a href="{{ route('programas.mostrar', ['slug' => $prog->slug]) }}"
                           class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                            Ver programa →
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    No hay programas publicados para el filtro seleccionado.
                </div>
            @endforelse
        </div>

        @if(method_exists($programas, 'hasPages') && $programas->hasPages())
            <div>{{ $programas->links() }}</div>
        @endif
    </section>
</x-layouts.publico>
