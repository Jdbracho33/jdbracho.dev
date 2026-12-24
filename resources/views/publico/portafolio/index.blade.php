<x-layouts.publico titulo="Portafolio y Servicios">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-16">
        {{-- Encabezado --}}
        <div class="max-w-3xl space-y-3">
            <x-ui.badge color="indigo">Portafolio Técnico & Servicios</x-ui.badge>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight">
                Proyectos reales y servicios de ingeniería de software
            </h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">
                Arquitectura web moderna, sistemas empresariales ERP/POS, plataformas educativas y consultoría a medida.
            </p>
        </div>

        {{-- Filtro de Categorías + Proyectos --}}
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-xl font-black text-slate-900 dark:text-white">Proyectos Publicados</h2>
                @if($categorias->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('portafolio.index') }}"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $categoriaActiva === '' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                            Todos
                        </a>
                        @foreach($categorias as $cat)
                            <a href="{{ route('portafolio.index', ['categoria' => $cat]) }}"
                               class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $categoriaActiva === $cat ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                                {{ $cat }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($proyectos as $proyecto)
                    <article class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden hover:border-indigo-400 hover:shadow-xl transition flex flex-col justify-between">
                        @if($proyecto->urlImagenPortada())
                            <a href="{{ route('portafolio.mostrar', ['slug' => $proyecto->slug]) }}" class="block h-44 bg-slate-100 dark:bg-slate-950 overflow-hidden border-b border-slate-100 dark:border-slate-800">
                                <img src="{{ $proyecto->urlImagenPortada() }}" alt="{{ $proyecto->titulo }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </a>
                        @endif
                        <div class="p-6 flex-1 flex flex-col justify-between gap-5">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.badge color="indigo">{{ $proyecto->categoria }}</x-ui.badge>
                                    <div class="flex items-center gap-1.5">
                                        @if(! empty($proyecto->etapas_json))
                                            <x-ui.badge color="violet">{{ count($proyecto->etapas_json) }} multimedia</x-ui.badge>
                                        @endif
                                        @if($proyecto->destacado) <x-ui.badge color="amber">Destacado</x-ui.badge> @endif
                                    </div>
                                </div>
                                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition">
                                    <a href="{{ route('portafolio.mostrar', ['slug' => $proyecto->slug]) }}">{{ $proyecto->titulo }}</a>
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">{{ $proyecto->resumen }}</p>
                                @if(!empty($proyecto->tecnologias_json))
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        @foreach($proyecto->tecnologias_json as $tech)
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ $tech }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                                <span class="text-slate-500">{{ $proyecto->cliente ?: 'Proyecto propio' }}</span>
                                <a href="{{ route('portafolio.mostrar', ['slug' => $proyecto->slug]) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Ver caso →</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        Aún no hay proyectos publicados en esta categoría.
                    </div>
                @endforelse
            </div>
            @if(method_exists($proyectos, 'hasPages') && $proyectos->hasPages())
                <div class="pt-2">{{ $proyectos->links() }}</div>
            @endif
        </div>

        {{-- Servicios de Agencia --}}
        @if($servicios->isNotEmpty())
            <div class="space-y-6 pt-4 border-t border-slate-200 dark:border-slate-800">
                <div class="space-y-2">
                    <x-ui.badge color="emerald">Servicios Profesionales</x-ui.badge>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Cómo puedo ayudarte a escalar</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($servicios as $serv)
                        @php $etapasServicio = $serv->etapasNormalizadas(); @endphp
                        <div x-data="{ verMultimedia: false }" class="rounded-2xl bg-white dark:bg-slate-900 border {{ $serv->destacado ? 'border-indigo-400 ring-1 ring-indigo-500/20' : 'border-slate-200 dark:border-slate-800' }} p-6 flex flex-col justify-between gap-5">
                            <div class="space-y-3">
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $serv->nombre }}</h3>
                                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $serv->descripcion_corta }}</p>
                                @if(!empty($serv->caracteristicas_json))
                                    <ul class="space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                                        @foreach($serv->caracteristicas_json as $car)
                                            <li class="flex items-start gap-1.5"><span class="text-emerald-500 font-black">✓</span><span>{{ $car }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                                @if($serv->precio_desde_usd !== null)
                                    <p class="text-lg font-black text-slate-900 dark:text-white">
                                        Desde ${{ number_format((float) $serv->precio_desde_usd, 2) }}
                                        @if($serv->periodo_facturacion)
                                            <span class="text-xs font-medium text-slate-500">/ {{ $serv->periodo_facturacion }}</span>
                                        @endif
                                    </p>
                                    @if($config->mostrar_referencia_bs && (float) $serv->precio_desde_usd > 0)
                                        <p class="text-[11px] text-slate-500">Ref: Bs. {{ number_format($config->convertirUsdABs((float) $serv->precio_desde_usd), 2, ',', '.') }}</p>
                                    @endif
                                @endif
                                @if($etapasServicio !== [])
                                    <button type="button" @click="verMultimedia = true"
                                            class="block w-full text-center py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold transition cursor-pointer">
                                        Ver detalles multimedia ({{ count($etapasServicio) }})
                                    </button>
                                @endif
                                @if($config->urlWhatsapp())
                                    <a href="{{ $config->urlWhatsapp('Hola, deseo cotizar el servicio: '.$serv->nombre) }}" target="_blank" rel="noopener noreferrer"
                                       class="block w-full text-center py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                                        Cotizar por WhatsApp
                                    </a>
                                @endif
                            </div>

                            @if($etapasServicio !== [])
                                <div x-show="verMultimedia" x-cloak
                                     role="dialog" aria-modal="true" aria-label="Detalles multimedia de {{ $serv->nombre }}"
                                     @click.self="verMultimedia = false"
                                     @keydown.escape.window="verMultimedia = false"
                                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
                                    <div class="w-full max-w-3xl rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                                        <div class="flex items-center justify-between gap-3">
                                            <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ $serv->nombre }}</h3>
                                            <button type="button" @click="verMultimedia = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl cursor-pointer" aria-label="Cerrar">&times;</button>
                                        </div>
                                        <x-publico.visor-etapas-multimedia
                                            :etapas="$etapasServicio"
                                            titulo-seccion="Presentación Multimedia del Servicio"
                                            :tipo-modelo="\App\Models\ServicioAgencia::class"
                                            :modelo-id="$serv->id" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</x-layouts.publico>
