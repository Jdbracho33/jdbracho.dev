<x-layouts.publico titulo="Academia de Cursos LMS">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-3 max-w-2xl">
                <x-ui.badge color="violet">Academia LMS · Estilo CodersFree & Platzi</x-ui.badge>
                <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight">
                    Aprende desarrollo real con rutas y certificados verificables
                </h1>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400">
                    Cursos estructurados por módulos, seguimiento de progreso en vivo y diplomas con código único UUID.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('rutas.index') }}" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 text-white text-xs font-bold hover:bg-indigo-600 transition">
                    Ver Rutas de Aprendizaje →
                </a>
            </div>
        </div>

        {{-- Filtros --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cursos.index') }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $categoriaActiva === '' && ! $nivelActivo ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                Todos
            </a>
            @foreach($categorias as $cat)
                <a href="{{ route('cursos.index', array_filter(['categoria' => $categoriaActiva === $cat->slug ? null : $cat->slug, 'nivel' => $nivelActivo])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $categoriaActiva === $cat->slug ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                    {{ $cat->nombre }}
                </a>
            @endforeach
            @foreach($niveles as $id => $etiqueta)
                <a href="{{ route('cursos.index', array_filter(['nivel' => (string) $nivelActivo === (string) $id ? null : $id, 'categoria' => $categoriaActiva])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ (string) $nivelActivo === (string) $id ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-emerald-400' }}">
                    {{ $etiqueta }}
                </a>
            @endforeach
        </div>

        {{-- Catálogo --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($cursos as $curso)
                <article class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 flex flex-col justify-between gap-5 hover:border-indigo-400 hover:shadow-xl transition">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-ui.badge :color="$curso->nivel_id->color()">{{ $curso->nivel_id->etiqueta() }}</x-ui.badge>
                            <x-ui.badge :color="$curso->tipo_acceso_id->color()">{{ $curso->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                        </div>
                        <h2 class="text-xl font-black text-slate-900 dark:text-white">
                            <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $curso->titulo }}</a>
                        </h2>
                        @if($curso->subtitulo)
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">{{ $curso->subtitulo }}</p>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">{{ $curso->modulos_count }} módulos · {{ $curso->lecciones_count }} clases</p>
                            <p class="text-slate-500">{{ (float) $curso->precio_usd > 0 ? '$'.number_format((float) $curso->precio_usd, 2).' USD' : 'Acceso gratuito' }}</p>
                        </div>
                        <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold">
                            Ver curso →
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    Aún no hay cursos publicados para este filtro.
                </div>
            @endforelse
        </div>

        @if(method_exists($cursos, 'hasPages') && $cursos->hasPages())
            <div>{{ $cursos->links() }}</div>
        @endif
    </section>
</x-layouts.publico>
