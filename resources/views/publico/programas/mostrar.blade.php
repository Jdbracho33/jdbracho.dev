<x-layouts.publico :titulo="$programa->nombre" :descripcion="$programa->resumen">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        <a href="{{ route('programas.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
            ← Volver al Hub de Programas
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- Ficha Principal y Changelog --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :color="$programa->tipo_acceso_id->color()">{{ $programa->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                        <x-ui.badge color="slate">{{ $programa->categoria }}</x-ui.badge>
                        @if($programa->es_producto_estrella) <x-ui.badge color="amber">Producto Estrella</x-ui.badge> @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">{{ $programa->nombre }}</h1>
                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">{{ $programa->resumen }}</p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        @if((float) $programa->precio_usd > 0)
                            <div>
                                <span class="text-2xl font-black text-slate-900 dark:text-white">${{ number_format((float) $programa->precio_usd, 2) }} USD</span>
                                @if($config->mostrar_referencia_bs)
                                    <span class="block text-xs text-slate-500">Ref: Bs. {{ number_format($config->convertirUsdABs((float) $programa->precio_usd), 2, ',', '.') }}</span>
                                @endif
                            </div>
                        @else
                            <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400">Gratuito</span>
                        @endif

                        @if($programa->versionActual)
                            @if($puedeDescargar)
                                <a href="{{ route('programas.descargar', ['slug' => $programa->slug]) }}"
                                   class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs sm:text-sm font-extrabold shadow-lg shadow-emerald-600/25 transition">
                                    Descargar {{ $programa->versionActual->numero_version }} ({{ $programa->versionActual->tamanoFormateado() }})
                                </a>
                            @elseif(auth()->check())
                                <a href="#solicitar-licencia"
                                   class="px-5 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                                    Solicitar licencia para descargar ↓
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                   class="px-5 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                                    Inicia sesión o solicita licencia para descargar
                                </a>
                            @endif
                        @endif
                    </div>

                    @if($programa->versionActual?->hash_sha256)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-[11px] font-mono text-slate-600 dark:text-slate-400 break-all">
                            <strong>SHA-256 ({{ $programa->versionActual->numero_version }}):</strong> {{ $programa->versionActual->hash_sha256 }}
                        </div>
                    @endif
                </div>

                @if($programa->imagen_portada && \App\Models\Leccion::resolverUrlPublica($programa->imagen_portada))
                    <figure class="rounded-3xl overflow-hidden bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg">
                        <img src="{{ \App\Models\Leccion::resolverUrlPublica($programa->imagen_portada) }}" alt="{{ $programa->nombre }}" loading="lazy" class="w-full max-h-[380px] object-cover">
                    </figure>
                @endif

                @if($programa->descripcion_markdown)
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 contenido-prose">
                        {!! $sanitizador->markdownSeguro($programa->descripcion_markdown) !!}
                    </div>
                @endif

                <x-publico.visor-etapas-multimedia
                    :etapas="$programa->etapasNormalizadas()"
                    titulo-seccion="Capturas, Videos y Guías del Programa"
                    :tipo-modelo="\App\Models\Programa::class"
                    :modelo-id="$programa->id" />

                {{-- Historial de Versiones --}}
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Historial de Versiones ({{ $programa->versiones->count() }})</h2>
                    <div class="space-y-3">
                        @forelse($programa->versiones as $ver)
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-black text-sm text-indigo-600 dark:text-indigo-400">{{ $ver->numero_version }}</span>
                                        @if($ver->es_actual) <x-ui.badge color="emerald">Actual</x-ui.badge> @endif
                                        @if($ver->titulo_lanzamiento) <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $ver->titulo_lanzamiento }}</span> @endif
                                    </div>
                                    @if($puedeDescargar)
                                        <a href="{{ route('programas.descargar', ['slug' => $programa->slug, 'versionId' => $ver->id]) }}"
                                           class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:underline">
                                            Descargar ({{ $ver->tamanoFormateado() }})
                                        </a>
                                    @endif
                                </div>
                                @if($ver->changelog)
                                    <p class="text-xs text-slate-600 dark:text-slate-400 whitespace-pre-line">{{ $ver->changelog }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Sin versiones publicadas todavía.</p>
                        @endforelse
                    </div>
                </div>
                {{-- Comentarios y Consultas del Programa --}}
                <livewire:publico.caja-comentarios
                    :tipoModelo="\App\Models\Programa::class"
                    :modeloId="$programa->id" />
            </div>

            {{-- Columna Derecha: Requisitos + Solicitud de Licencia --}}
            <div class="lg:col-span-5 space-y-6">
                @if($programa->requisitos_sistema)
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-2">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Requisitos del sistema</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $programa->requisitos_sistema }}</p>
                    </div>
                @endif

                <div id="solicitar-licencia" class="scroll-mt-24">
                    <livewire:publico.formulario-solicitud-licencia :programaId="$programa->id" />
                </div>
            </div>
        </div>
    </section>
</x-layouts.publico>
