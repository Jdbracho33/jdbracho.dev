<x-layouts.publico>
    {{-- 1. Hero de Impacto (Halltec + MoureDev + CodersFree) --}}
    <section class="relative overflow-hidden border-b border-slate-200 dark:border-slate-800 bg-gradient-to-b from-white via-indigo-50/40 to-slate-50 dark:from-slate-950 dark:via-indigo-950/25 dark:to-slate-950">
        <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-[38rem] h-[20rem] bg-indigo-500/15 dark:bg-indigo-500/20 blur-3xl rounded-full pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
            <div class="max-w-3xl mx-auto text-center space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-500/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Software Empresarial · Portafolio · Academia LMS · CMS</span>
                </div>

                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight text-slate-900 dark:text-white leading-[1.1]">
                    {{ $config->eslogan }}
                </h1>

                <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl mx-auto">
                    {{ $config->descripcion_corta ?: 'Portafolio profesional, distribución de programas empresariales, academia LMS, blog técnico y documentación viva.' }}
                </p>

                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="{{ route('programas.index') }}"
                       class="px-6 py-3 rounded-xl text-sm font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow-lg shadow-indigo-600/25 transition">
                        Explorar Programas
                    </a>
                    <a href="{{ route('portafolio.index') }}"
                       class="px-6 py-3 rounded-xl text-sm font-bold bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 hover:border-indigo-400 transition">
                        Ver Portafolio y Servicios
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Producto Estrella (ERP / POS) --}}
    @if($productoEstrella)
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14">
            <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 border border-indigo-500/30 p-7 sm:p-11 text-white shadow-2xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-8 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-amber-400/20 text-amber-300 border border-amber-400/30">Producto Estrella</span>
                        @if($productoEstrella->versionActual)
                            <span class="px-3 py-1 rounded-full text-xs font-mono font-bold bg-emerald-500/20 text-emerald-300">{{ $productoEstrella->versionActual->numero_version }}</span>
                        @endif
                    </div>
                    <h2 class="text-2xl sm:text-4xl font-black tracking-tight">{{ $productoEstrella->nombre }}</h2>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-2xl">{{ $productoEstrella->resumen }}</p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <a href="{{ route('programas.mostrar', ['slug' => $productoEstrella->slug]) }}"
                           class="px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black transition">
                            Ver ficha y solicitar licencia →
                        </a>
                        <a href="{{ route('programas.index') }}"
                           class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-bold border border-white/15 transition">
                            Todos los programas
                        </a>
                    </div>
                </div>
                <div class="lg:col-span-4 rounded-2xl bg-white/5 border border-white/10 p-6 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-300">Licencia Comercial</p>
                    @if((float) $productoEstrella->precio_usd > 0)
                        <p class="text-3xl font-black">${{ number_format((float) $productoEstrella->precio_usd, 2) }} <span class="text-xs font-normal text-slate-400">USD</span></p>
                        @if($config->mostrar_referencia_bs)
                            <p class="text-xs text-emerald-300">Ref: Bs. {{ number_format($config->convertirUsdABs((float) $productoEstrella->precio_usd), 2, ',', '.') }}</p>
                        @endif
                    @endif
                    <p class="text-xs text-slate-300">{{ number_format($productoEstrella->descargas_totales) }} descargas registradas · SHA-256 verificado</p>
                </div>
            </div>
        </section>
    @endif

    {{-- 3. Servicios Profesionales --}}
    @if($servicios->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Servicios de Ingeniería</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Soluciones a medida para tu negocio</h2>
                </div>
                <a href="{{ route('portafolio.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Ver todos los servicios →</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($servicios as $serv)
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between gap-4 hover:border-indigo-400 transition">
                        <div class="space-y-2">
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $serv->nombre }}</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $serv->descripcion_corta }}</p>
                        </div>
                        @if($serv->precio_desde_usd !== null)
                            <p class="text-sm font-black text-indigo-600 dark:text-indigo-400">
                                Desde ${{ number_format((float) $serv->precio_desde_usd, 2) }}
                                @if($serv->periodo_facturacion) <span class="text-xs font-normal text-slate-500">/ {{ $serv->periodo_facturacion }}</span> @endif
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. Proyectos Destacados --}}
    @if($proyectosDestacados->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Portafolio</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Proyectos destacados</h2>
                </div>
                <a href="{{ route('portafolio.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Explorar portafolio completo →</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($proyectosDestacados as $proy)
                    <a href="{{ route('portafolio.mostrar', ['slug' => $proy->slug]) }}"
                       class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 hover:border-indigo-400 hover:shadow-xl transition flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <x-ui.badge color="indigo">{{ $proy->categoria }}</x-ui.badge>
                            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">{{ $proy->titulo }}</h3>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 line-clamp-3">{{ $proy->resumen }}</p>
                        </div>
                        <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">Ver detalles →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. Programas Destacados --}}
    @if($programasDestacados->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Hub de Software</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Programas y utilidades listas para usar</h2>
                </div>
                <a href="{{ route('programas.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Ir al Hub de Programas →</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($programasDestacados as $prog)
                    <a href="{{ route('programas.mostrar', ['slug' => $prog->slug]) }}"
                       class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 hover:border-emerald-400 hover:shadow-xl transition flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.badge :color="$prog->tipo_acceso_id->color()">{{ $prog->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                                <span class="text-xs font-mono text-slate-500">{{ $prog->versionActual?->numero_version }}</span>
                            </div>
                            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400">{{ $prog->nombre }}</h3>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 line-clamp-3">{{ $prog->resumen }}</p>
                        </div>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">Ver programa y descargas →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 6. Cursos Destacados de la Academia LMS --}}
    @if(isset($cursosDestacados) && $cursosDestacados->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Academia LMS</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Cursos destacados con certificado</h2>
                </div>
                <a href="{{ route('cursos.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Ver toda la academia →</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($cursosDestacados as $curso)
                    <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}"
                       class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 hover:border-violet-400 hover:shadow-xl transition flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.badge :color="$curso->nivel_id->color()">{{ $curso->nivel_id->etiqueta() }}</x-ui.badge>
                                <span class="text-xs text-slate-500">{{ $curso->lecciones_count }} clases</span>
                            </div>
                            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-violet-600 dark:group-hover:text-violet-400">{{ $curso->titulo }}</h3>
                            @if($curso->subtitulo)
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 line-clamp-2">{{ $curso->subtitulo }}</p>
                            @endif
                        </div>
                        <span class="text-xs font-bold text-violet-600 dark:text-violet-400">Explorar curso →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 7. Artículos Recientes del Blog Técnico --}}
    @if(isset($articulosRecientes) && $articulosRecientes->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">Blog Técnico</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Artículos recientes</h2>
                </div>
                <a href="{{ route('blog.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Ir al blog completo →</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($articulosRecientes as $art)
                    <a href="{{ route('blog.mostrar', ['slug' => $art->slug]) }}"
                       class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 hover:border-sky-400 hover:shadow-xl transition flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <x-ui.badge color="sky">{{ $art->categoria?->nombre ?? 'Artículo' }}</x-ui.badge>
                                <span class="text-slate-500">{{ $art->tiempo_lectura_min }} min</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-400">{{ $art->titulo }}</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2">{{ $art->extracto }}</p>
                        </div>
                        <span class="text-xs font-bold text-sky-600 dark:text-sky-400">Leer artículo →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 8. Carpetas Destacadas del CMS --}}
    @if($carpetasPortada->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-6">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">Documentación y Secciones CMS</span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Explora guías y carpetas destacadas</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($carpetasPortada as $carpeta)
                    <a href="{{ url('/'.$carpeta->ruta_completa) }}"
                       class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 hover:border-indigo-400 hover:shadow-xl transition flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.badge :color="$carpeta->color ?: 'indigo'">/{{ $carpeta->ruta_completa }}</x-ui.badge>
                                <span class="text-xs text-slate-500">{{ $carpeta->paginas_count }} páginas</span>
                            </div>
                            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">{{ $carpeta->nombre }}</h3>
                            @if($carpeta->descripcion)
                                <p class="text-sm text-slate-600 dark:text-slate-400 line-clamp-2">{{ $carpeta->descripcion }}</p>
                            @endif
                        </div>
                        <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">Abrir sección →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.publico>
