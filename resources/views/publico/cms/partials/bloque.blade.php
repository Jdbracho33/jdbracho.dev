@php
    $datos = is_array($bloque->contenido_json) ? $bloque->contenido_json : [];
@endphp

@switch($bloque->tipo_bloque_id->value)
    @case(1) {{-- HERO --}}
        @php
            $urlImagenHero = trim((string) ($datos['imagen_url'] ?? ''));
            $imagenHeroValida = $urlImagenHero !== '' && ! str_starts_with($urlImagenHero, '#') && $sanitizador->esUrlHttpORelativa($urlImagenHero, true);
        @endphp
        <section class="rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white p-8 sm:p-12 shadow-xl">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="{{ $imagenHeroValida ? 'lg:col-span-7' : 'lg:col-span-12 text-center max-w-3xl mx-auto' }} space-y-5">
                    @if(!empty($datos['insignia']))
                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-white/15 border border-white/25">{{ $datos['insignia'] }}</span>
                    @endif
                    @if($esH1 ?? false)
                        <h1 class="text-3xl sm:text-5xl font-black tracking-tight leading-tight">{{ $datos['titulo'] ?? $bloque->titulo }}</h1>
                    @else
                        <h2 class="text-3xl sm:text-5xl font-black tracking-tight leading-tight">{{ $datos['titulo'] ?? $bloque->titulo }}</h2>
                    @endif
                    @if(!empty($datos['subtitulo']))
                        <p class="text-sm sm:text-base text-indigo-100 leading-relaxed">{{ $datos['subtitulo'] }}</p>
                    @endif
                    <div class="flex flex-wrap gap-3 {{ ! $imagenHeroValida ? 'justify-center' : '' }}">
                        @if(!empty($datos['boton_primario_texto']) && $sanitizador->esUrlHttpORelativa((string) ($datos['boton_primario_url'] ?? '')))
                            <a href="{{ $datos['boton_primario_url'] }}" class="px-5 py-3 rounded-xl bg-white text-indigo-700 hover:bg-indigo-50 text-xs sm:text-sm font-extrabold transition">
                                {{ $datos['boton_primario_texto'] }}
                            </a>
                        @endif
                        @if(!empty($datos['boton_secundario_texto']) && $sanitizador->esUrlHttpORelativa((string) ($datos['boton_secundario_url'] ?? '')))
                            <a href="{{ $datos['boton_secundario_url'] }}" class="px-5 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs sm:text-sm font-bold transition">
                                {{ $datos['boton_secundario_texto'] }}
                            </a>
                        @endif
                    </div>
                </div>
                @if($imagenHeroValida)
                    <div class="lg:col-span-5">
                        <img src="{{ $urlImagenHero }}" alt="{{ $datos['titulo'] ?? '' }}" loading="lazy" class="w-full rounded-2xl shadow-2xl border border-white/20 object-cover">
                    </div>
                @endif
            </div>
        </section>
        @break

    @case(2) {{-- TEXTO_MARKDOWN --}}
        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 contenido-prose text-slate-800 dark:text-slate-200">
            {!! $sanitizador->markdownSeguro($datos['markdown'] ?? '') !!}
        </section>
        @break

    @case(3) {{-- CODIGO --}}
        <section x-data="{
                     copiado: false,
                     timerCopia: null,
                     async copiarCodigo() {
                         const texto = this.$refs.codigoBloque?.innerText || '';
                         const ok = window.copiarAlPortapapeles
                             ? await window.copiarAlPortapapeles(texto)
                             : false;
                         if (!ok) return;
                         this.copiado = true;
                         if (this.timerCopia) clearTimeout(this.timerCopia);
                         this.timerCopia = setTimeout(() => { this.copiado = false; }, 2000);
                     }
                 }"
                 class="rounded-2xl overflow-hidden border border-slate-800 bg-slate-950 text-slate-100 shadow-lg">
            <div class="px-4 py-2.5 bg-slate-900 border-b border-slate-800 flex items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 font-mono text-[10px] uppercase">{{ $datos['lenguaje'] ?? 'code' }}</span>
                    <span class="font-mono text-slate-400 truncate">{{ $datos['archivo'] ?? $bloque->titulo }}</span>
                </div>
                <button type="button"
                        @click="copiarCodigo()"
                        class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-indigo-600 text-[11px] font-bold transition cursor-pointer">
                    <span x-show="!copiado">Copiar</span>
                    <span x-show="copiado" x-cloak class="text-emerald-300">Copiado ✓</span>
                </button>
            </div>
            <pre class="p-4 sm:p-5 overflow-x-auto text-xs sm:text-sm font-mono leading-relaxed"><code x-ref="codigoBloque">{{ $datos['codigo'] ?? '' }}</code></pre>
        </section>
        @break

    @case(4) {{-- VIDEO --}}
        @php
            $urlVideo = trim((string) ($datos['url'] ?? ''));
            $embedUrl = \App\Services\ServicioSanitizadorHtml::urlVideoEmbed($urlVideo);
            $videoDirectoSeguro = ! $embedUrl && \App\Services\ServicioSanitizadorHtml::esVideoDirecto($urlVideo);
            $videoExternoSeguro = ! $embedUrl && ! $videoDirectoSeguro && $sanitizador->esUrlHttpORelativa($urlVideo, false);
        @endphp
        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-3">
            @if($bloque->titulo)
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $bloque->titulo }}</h3>
            @endif
            @if($embedUrl)
                <div class="aspect-video w-full rounded-xl overflow-hidden bg-slate-950">
                    <iframe src="{{ $embedUrl }}" title="{{ $bloque->titulo }}" class="w-full h-full" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            @elseif($videoDirectoSeguro)
                <video controls class="w-full rounded-xl bg-black" preload="metadata">
                    <source src="{{ $urlVideo }}">
                </video>
            @elseif($videoExternoSeguro)
                <div class="rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 p-4 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs font-bold text-rose-900 dark:text-rose-200">
                        Video externo en {{ parse_url($urlVideo, PHP_URL_HOST) ?: 'plataforma externa' }}
                    </span>
                    <a href="{{ $urlVideo }}" target="_blank" rel="noopener noreferrer"
                       class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold transition">
                        Ver video ↗
                    </a>
                </div>
            @endif
            @if(!empty($datos['descripcion']))
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">{{ $datos['descripcion'] }}</p>
            @endif
        </section>
        @break

    @case(5) {{-- DESCARGA_PROGRAMA --}}
        @php
            $urlDescarga = trim((string) ($datos['url_descarga'] ?? ''));
            $urlDescargaValida = $urlDescarga !== '' && ! str_starts_with($urlDescarga, '#') && $sanitizador->esUrlHttpORelativa($urlDescarga, true);
        @endphp
        <section class="rounded-2xl bg-gradient-to-r from-slate-900 to-indigo-950 border border-slate-800 p-6 sm:p-8 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold">{{ $datos['version'] ?? 'v1.0' }}</span>
                    @if(!empty($datos['tamano']))
                        <span class="text-xs text-slate-400">{{ $datos['tamano'] }}</span>
                    @endif
                </div>
                <h3 class="text-xl font-black">{{ $datos['nombre_programa'] ?? $bloque->titulo }}</h3>
                @if(!empty($datos['descripcion']))
                    <p class="text-sm text-slate-300 max-w-2xl">{{ $datos['descripcion'] }}</p>
                @endif
            </div>
            @if($urlDescargaValida)
                <a href="{{ $urlDescarga }}" class="px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs sm:text-sm shrink-0 text-center transition">
                    {{ $datos['boton_texto'] ?? 'Descargar programa' }}
                </a>
            @endif
        </section>
        @break

    @case(6) {{-- GALERIA --}}
        <section class="space-y-4">
            @if($bloque->titulo)
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $bloque->titulo }}</h3>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach(($datos['imagenes'] ?? []) as $img)
                    @php
                        $urlImg = trim((string) ($img['url'] ?? ''));
                        $imgValida = $urlImg !== '' && ! str_starts_with($urlImg, '#') && $sanitizador->esUrlHttpORelativa($urlImg, true);
                    @endphp
                    @if($imgValida)
                        <figure class="rounded-2xl overflow-hidden bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <img src="{{ $urlImg }}" alt="{{ $img['leyenda'] ?? '' }}" loading="lazy" class="w-full h-52 object-cover">
                            @if(!empty($img['leyenda']))
                                <figcaption class="p-3 text-xs text-slate-600 dark:text-slate-400">{{ $img['leyenda'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                @endforeach
            </div>
        </section>
        @break

    @case(7) {{-- FAQ --}}
        <section class="space-y-3">
            @if($bloque->titulo)
                <h3 class="text-xl font-black text-slate-900 dark:text-white">{{ $bloque->titulo }}</h3>
            @endif
            <div class="space-y-2.5">
                @foreach(($datos['preguntas'] ?? []) as $faq)
                    <div x-data="{ abierto: false }" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <button type="button" @click="abierto = !abierto" :aria-expanded="abierto.toString()" class="w-full px-5 py-4 text-left flex items-center justify-between gap-3 cursor-pointer">
                            <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $faq['pregunta'] ?? '' }}</span>
                            <span class="text-indigo-600 dark:text-indigo-400 font-black" aria-hidden="true" x-text="abierto ? '−' : '+'"></span>
                        </button>
                        <div x-show="abierto" x-cloak class="px-5 pb-4 text-sm text-slate-600 dark:text-slate-400 leading-relaxed border-t border-slate-100 dark:border-slate-800 pt-3">
                            {{ $faq['respuesta'] ?? '' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        @break

    @case(8) {{-- TARJETAS_PLANES --}}
        <section class="space-y-5">
            @if($bloque->titulo)
                <h3 class="text-2xl font-black text-slate-900 dark:text-white text-center">{{ $bloque->titulo }}</h3>
            @endif
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach(($datos['planes'] ?? []) as $plan)
                    @php
                        $precioUsd = (float) ($plan['precio_usd'] ?? 0);
                        $destacado = !empty($plan['destacado']);
                        $lineas = array_filter(array_map('trim', explode("\n", (string) ($plan['caracteristicas'] ?? ''))));
                    @endphp
                    <div class="rounded-3xl p-6 flex flex-col justify-between gap-6 border {{ $destacado ? 'bg-indigo-600 text-white border-indigo-500 shadow-2xl shadow-indigo-600/25' : 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 border-slate-200 dark:border-slate-800' }}">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <h4 class="text-lg font-extrabold">{{ $plan['nombre'] ?? 'Plan' }}</h4>
                                @if($destacado)
                                    <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-[11px] font-bold">Recomendado</span>
                                @endif
                            </div>
                            <div>
                                <p class="text-3xl font-black">
                                    ${{ number_format($precioUsd, 2) }}
                                    @if(!empty($plan['periodo']))
                                        <span class="text-xs font-medium opacity-80">/ {{ $plan['periodo'] }}</span>
                                    @endif
                                </p>
                                @if($config->mostrar_referencia_bs && $precioUsd > 0)
                                    <p class="text-xs opacity-80 mt-1">Ref: Bs. {{ number_format($config->convertirUsdABs($precioUsd), 2, ',', '.') }}</p>
                                @endif
                            </div>
                            <ul class="space-y-2 text-xs sm:text-sm">
                                @foreach($lineas as $linea)
                                    <li class="flex items-start gap-2">
                                        <span class="{{ $destacado ? 'text-emerald-300' : 'text-emerald-600 dark:text-emerald-400' }} font-black">✓</span>
                                        <span>{{ $linea }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @if(!empty($plan['boton_texto']) && $sanitizador->esUrlHttpORelativa((string) ($plan['boton_url'] ?? '')))
                            <a href="{{ $plan['boton_url'] }}"
                               class="w-full py-2.5 px-4 rounded-xl text-center text-xs font-extrabold transition {{ $destacado ? 'bg-white text-indigo-700 hover:bg-indigo-50' : 'bg-indigo-600 hover:bg-indigo-500 text-white' }}">
                                {{ $plan['boton_texto'] }}
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
        @break

    @case(9) {{-- CTA_CONTACTO --}}
        <section class="rounded-3xl bg-slate-900 dark:bg-indigo-950/60 border border-slate-800 dark:border-indigo-500/30 p-7 sm:p-10 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <h3 class="text-xl sm:text-2xl font-black">{{ $datos['titulo'] ?? $bloque->titulo }}</h3>
                @if(!empty($datos['descripcion']))
                    <p class="text-sm text-slate-300 max-w-2xl">{{ $datos['descripcion'] }}</p>
                @endif
            </div>
            @if(!empty($datos['boton_texto']) && $sanitizador->esUrlHttpORelativa((string) ($datos['boton_url'] ?? '')))
                <a href="{{ $datos['boton_url'] }}" class="px-6 py-3 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white text-xs sm:text-sm font-extrabold shrink-0 text-center transition">
                    {{ $datos['boton_texto'] }}
                </a>
            @endif
        </section>
        @break

    @case(10) {{-- HTML_SEGURO --}}
        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6">
            {!! $sanitizador->sanitizarHtml($datos['html'] ?? '') !!}
        </section>
        @break
@endswitch
