<x-layouts.publico :titulo="$carpeta->nombre" :descripcion="$carpeta->descripcion">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        {{-- Breadcrumbs --}}
        <nav aria-label="Migas de pan" class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('inicio') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-semibold">Inicio</a>
            @foreach($migas as $miga)
                <span>/</span>
                @if($loop->last)
                    <span class="font-bold text-slate-900 dark:text-white">{{ $miga->nombre }}</span>
                @else
                    <a href="{{ url('/'.$miga->ruta_completa) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-semibold">{{ $miga->nombre }}</a>
                @endif
            @endforeach
        </nav>

        {{-- Encabezado de Carpeta --}}
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 sm:p-10 space-y-3 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :color="$carpeta->color ?: 'indigo'">Índice de carpeta</x-ui.badge>
                <x-ui.badge :color="$carpeta->visibilidad_id->color()">{{ $carpeta->visibilidad_id->etiqueta() }}</x-ui.badge>
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">{{ $carpeta->nombre }}</h1>
            @if($carpeta->descripcion)
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 max-w-3xl leading-relaxed">{{ $carpeta->descripcion }}</p>
            @endif
        </div>

        {{-- Subcarpetas --}}
        @if($subcarpetas->isNotEmpty())
            <div class="space-y-4">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Subcarpetas</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($subcarpetas as $sub)
                        <a href="{{ url('/'.$sub->ruta_completa) }}"
                           class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-indigo-400 hover:shadow-lg transition space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">{{ $sub->nombre }}</h3>
                                <x-ui.badge color="slate">{{ $sub->paginas_count }} pág.</x-ui.badge>
                            </div>
                            @if($sub->descripcion)
                                <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2">{{ $sub->descripcion }}</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Páginas Hijas --}}
        <div class="space-y-4">
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Páginas y Guías</h2>
            @if($paginas->isEmpty())
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-sm text-slate-500">
                    Aún no hay páginas publicadas en esta carpeta.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($paginas as $pag)
                        <a href="{{ url('/'.$pag->ruta_completa) }}"
                           class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 hover:border-indigo-400 hover:shadow-xl transition flex flex-col justify-between gap-4">
                            <div class="space-y-2.5">
                                <x-ui.badge :color="$pag->visibilidad_id->color()">{{ $pag->visibilidad_id->etiqueta() }}</x-ui.badge>
                                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition">
                                    {{ $pag->titulo }}
                                </h3>
                                @if($pag->extracto)
                                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-3">{{ $pag->extracto }}</p>
                                @endif
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <span>{{ number_format($pag->vistas) }} vistas</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">Leer →</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.publico>
