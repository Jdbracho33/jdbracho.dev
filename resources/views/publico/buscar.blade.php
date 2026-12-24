<x-layouts.publico titulo="Buscador global">
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-8">
        <div class="space-y-2 text-center">
            <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">Buscador global</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Encuentra carpetas, páginas, guías técnicas y recursos publicados en la plataforma.
            </p>
        </div>

        <form action="{{ route('buscar') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <input type="search"
                   name="q"
                   value="{{ $termino }}"
                   aria-label="Buscar contenido en la plataforma"
                   placeholder="Escribe una palabra clave..."
                   class="flex-1 px-4 py-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <button type="submit"
                    class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition cursor-pointer">
                Buscar
            </button>
        </form>

        @if($termino === '')
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 text-center text-sm text-slate-500">
                Ingresa un término para buscar en carpetas y páginas publicadas.
            </div>
        @else
            <div class="space-y-6">
                @if($carpetas->isNotEmpty())
                    <div class="space-y-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Carpetas ({{ $carpetas->count() }})</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($carpetas as $carpeta)
                                <a href="{{ url('/'.$carpeta->ruta_completa) }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-indigo-400 transition space-y-1">
                                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $carpeta->nombre }}</p>
                                    <p class="text-xs font-mono text-indigo-600 dark:text-indigo-400">/{{ $carpeta->ruta_completa }}</p>
                                    @if($carpeta->descripcion)
                                        <p class="text-xs text-slate-500 line-clamp-2">{{ $carpeta->descripcion }}</p>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($paginas->isNotEmpty())
                    <div class="space-y-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Páginas ({{ $paginas->count() }})</h2>
                        <div class="space-y-3">
                            @foreach($paginas as $pagina)
                                <a href="{{ url('/'.$pagina->ruta_completa) }}" class="block rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-indigo-400 transition space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-base font-extrabold text-slate-900 dark:text-white">{{ $pagina->titulo }}</p>
                                        <x-ui.badge color="indigo">{{ $pagina->carpeta?->nombre ?? 'Página' }}</x-ui.badge>
                                    </div>
                                    @if($pagina->extracto)
                                        <p class="text-xs text-slate-600 dark:text-slate-400">{{ $pagina->extracto }}</p>
                                    @endif
                                    <p class="text-[11px] font-mono text-slate-400">/{{ $pagina->ruta_completa }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(isset($programas) && $programas->isNotEmpty())
                    <div class="space-y-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Programas ({{ $programas->count() }})</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($programas as $prog)
                                <a href="{{ route('programas.mostrar', ['slug' => $prog->slug]) }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-emerald-400 transition space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $prog->nombre }}</p>
                                        <x-ui.badge :color="$prog->tipo_acceso_id->color()">{{ $prog->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-slate-500 line-clamp-2">{{ $prog->resumen }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(isset($proyectos) && $proyectos->isNotEmpty())
                    <div class="space-y-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Portafolio ({{ $proyectos->count() }})</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($proyectos as $proy)
                                <a href="{{ route('portafolio.mostrar', ['slug' => $proy->slug]) }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-indigo-400 transition space-y-1">
                                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $proy->titulo }}</p>
                                    <p class="text-xs text-slate-500 line-clamp-2">{{ $proy->resumen }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(isset($cursos) && $cursos->isNotEmpty())
                    <div class="space-y-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Cursos LMS ({{ $cursos->count() }})</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($cursos as $curso)
                                <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-violet-400 transition space-y-1">
                                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $curso->titulo }}</p>
                                    @if($curso->subtitulo)
                                        <p class="text-xs text-slate-500 line-clamp-2">{{ $curso->subtitulo }}</p>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(isset($articulos) && $articulos->isNotEmpty())
                    <div class="space-y-3">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Artículos del Blog ({{ $articulos->count() }})</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($articulos as $art)
                                <a href="{{ route('blog.mostrar', ['slug' => $art->slug]) }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-sky-400 transition space-y-1">
                                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $art->titulo }}</p>
                                    <p class="text-xs text-slate-500 line-clamp-2">{{ $art->extracto }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($carpetas->isEmpty() && $paginas->isEmpty() && ($programas ?? collect())->isEmpty() && ($proyectos ?? collect())->isEmpty() && ($cursos ?? collect())->isEmpty() && ($articulos ?? collect())->isEmpty())
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 text-center text-sm text-slate-500">
                        No se encontraron resultados públicos para <strong>“{{ $termino }}”</strong>.
                    </div>
                @endif
            </div>
        @endif
    </section>
</x-layouts.publico>
