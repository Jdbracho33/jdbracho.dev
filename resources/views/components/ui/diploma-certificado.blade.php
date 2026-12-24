@props([
    'config',
    'nombreEstudiante',
    'tituloCurso',
    'nombreInstructor' => null,
    'fechaEmision',
    'codigoVerificacion',
    'nivelCurso' => null,
    'duracionMinutos' => null,
    'urlVerificacion' => null,
    'esVistaPrevia' => false,
    'mostrarBotonImprimir' => true,
    'tagNombre' => 'h1',
])

@php
    $colorMarca = $config->colorPrimarioSeguro();
    $duracionFormateada = null;
    if (is_numeric($duracionMinutos) && (int) $duracionMinutos > 0) {
        $horasDur = intdiv((int) $duracionMinutos, 60);
        $minsDur = (int) $duracionMinutos % 60;
        $duracionFormateada = match (true) {
            $horasDur > 0 && $minsDur > 0 => "{$horasDur} h {$minsDur} min",
            $horasDur > 0 => "{$horasDur} h",
            default => "{$minsDur} min",
        };
    }
    $enlaceVerificacion = $urlVerificacion ?: (! $esVistaPrevia ? route('certificados.verificar', ['codigo' => $codigoVerificacion]) : null);
@endphp

<div class="space-y-4">
    <div class="diploma-certificado-hoja relative rounded-3xl bg-gradient-to-br from-[#fffdf8] via-white to-[#f7f2e7] dark:from-slate-950 dark:via-slate-900 dark:to-slate-950 border-2 border-slate-300/80 dark:border-amber-400/25 overflow-hidden shadow-2xl">
        {{-- Franja superior institucional + filete dorado --}}
        <div class="h-2.5 w-full" style="background-color: {{ $colorMarca }}"></div>
        <div class="h-1 w-full bg-gradient-to-r from-amber-600/70 via-amber-400 to-amber-600/70"></div>

        {{-- Contenedor interior con doble marco y ornamentos --}}
        <div class="relative p-3 sm:p-5">
            <div class="relative rounded-2xl border p-6 sm:p-10 md:px-14 md:py-11 overflow-hidden"
                 style="border-color: {{ $colorMarca }}44;">
                {{-- Marco interior dorado --}}
                <div class="pointer-events-none absolute inset-2 sm:inset-3 rounded-xl border border-amber-500/45 dark:border-amber-400/30"></div>

                {{-- Marca de agua geométrica sutil --}}
                <svg aria-hidden="true" viewBox="0 0 200 200"
                     class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-80 h-80 opacity-[0.04] dark:opacity-[0.055]"
                     fill="none">
                    <circle cx="100" cy="100" r="88" stroke="currentColor" stroke-width="1.5"/>
                    <circle cx="100" cy="100" r="72" stroke="currentColor" stroke-width="1" stroke-dasharray="4 4"/>
                    <polygon points="100,18 118,68 171,68 128,100 144,152 100,120 56,152 72,100 29,68 82,68" stroke="currentColor" stroke-width="1.2"/>
                </svg>

                {{-- Ornamentos SVG en las 4 esquinas --}}
                <svg aria-hidden="true" viewBox="0 0 40 40" class="pointer-events-none absolute top-3.5 left-3.5 w-8 h-8 sm:w-10 sm:h-10 text-amber-600/70 dark:text-amber-400/60" fill="none">
                    <path d="M2 36V2H36" stroke="{{ $colorMarca }}" stroke-width="2.2"/>
                    <path d="M8 28V8H28" stroke="currentColor" stroke-width="1.2"/>
                    <polygon points="14,10 18,14 14,18 10,14" fill="currentColor"/>
                </svg>
                <svg aria-hidden="true" viewBox="0 0 40 40" class="pointer-events-none absolute top-3.5 right-3.5 w-8 h-8 sm:w-10 sm:h-10 -scale-x-100 text-amber-600/70 dark:text-amber-400/60" fill="none">
                    <path d="M2 36V2H36" stroke="{{ $colorMarca }}" stroke-width="2.2"/>
                    <path d="M8 28V8H28" stroke="currentColor" stroke-width="1.2"/>
                    <polygon points="14,10 18,14 14,18 10,14" fill="currentColor"/>
                </svg>
                <svg aria-hidden="true" viewBox="0 0 40 40" class="pointer-events-none absolute bottom-3.5 left-3.5 w-8 h-8 sm:w-10 sm:h-10 -scale-y-100 text-amber-600/70 dark:text-amber-400/60" fill="none">
                    <path d="M2 36V2H36" stroke="{{ $colorMarca }}" stroke-width="2.2"/>
                    <path d="M8 28V8H28" stroke="currentColor" stroke-width="1.2"/>
                    <polygon points="14,10 18,14 14,18 10,14" fill="currentColor"/>
                </svg>
                <svg aria-hidden="true" viewBox="0 0 40 40" class="pointer-events-none absolute bottom-3.5 right-3.5 w-8 h-8 sm:w-10 sm:h-10 -scale-x-100 -scale-y-100 text-amber-600/70 dark:text-amber-400/60" fill="none">
                    <path d="M2 36V2H36" stroke="{{ $colorMarca }}" stroke-width="2.2"/>
                    <path d="M8 28V8H28" stroke="currentColor" stroke-width="1.2"/>
                    <polygon points="14,10 18,14 14,18 10,14" fill="currentColor"/>
                </svg>

                {{-- Contenido principal del certificado --}}
                <div class="relative z-10 text-center space-y-6">
                    {{-- Cabecera: Logo, marca e insignia --}}
                    <div class="flex flex-col items-center justify-center gap-2.5">
                        @if($config->urlLogoClaro() || $config->urlLogoOscuro())
                            @php
                                $logoClaroDiploma = $config->urlLogoClaro() ?? $config->urlLogoOscuro();
                                $logoOscuroDiploma = $config->urlLogoOscuro() ?? $config->urlLogoClaro();
                            @endphp
                            <img src="{{ $logoClaroDiploma }}" alt="{{ $config->nombre_marca }}" class="h-12 w-auto dark:hidden object-contain">
                            <img src="{{ $logoOscuroDiploma }}" alt="{{ $config->nombre_marca }}" class="h-12 w-auto hidden dark:block object-contain">
                        @else
                            <span class="w-12 h-12 rounded-2xl text-white font-black text-base flex items-center justify-center shadow-md ring-2 ring-amber-400/50"
                                  style="background-color: {{ $colorMarca }}">
                                {{ mb_strtoupper(mb_substr($config->nombre_marca, 0, 2)) }}
                            </span>
                        @endif

                        <p class="text-[11px] font-extrabold uppercase tracking-[0.26em] text-slate-600 dark:text-amber-300/90">
                            {{ $config->nombre_marca }}
                        </p>

                        <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-[11px] font-bold border {{ $esVistaPrevia ? 'bg-violet-50 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 border-violet-200 dark:border-violet-500/30' : 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-500/30' }}">
                            {{ $esVistaPrevia ? 'Vista Previa Oficial · Super Administrador' : '✓ Certificado Oficial Verificado' }}
                        </div>
                    </div>

                    {{-- Título principal clásico --}}
                    <div class="space-y-2.5">
                        <p class="font-serif text-2xl sm:text-4xl font-bold tracking-wide text-slate-900 dark:text-white uppercase">
                            Certificado de Finalización
                        </p>
                        <div class="flex items-center justify-center gap-3" aria-hidden="true">
                            <span class="h-px w-16 sm:w-28 bg-gradient-to-r from-transparent to-amber-500/80"></span>
                            <span class="w-2.5 h-2.5 rotate-45 bg-amber-500 dark:bg-amber-400"></span>
                            <span class="h-px w-16 sm:w-28 bg-gradient-to-l from-transparent to-amber-500/80"></span>
                        </div>
                    </div>

                    {{-- Cuerpo académico --}}
                    <div class="space-y-3 py-1">
                        <p class="font-serif italic text-sm sm:text-base text-slate-600 dark:text-slate-300">
                            Se otorga el presente diploma acreditativo a
                        </p>

                        <div class="inline-block max-w-full px-3">
                            <{{ $tagNombre }} class="font-serif font-bold text-3xl sm:text-5xl text-slate-900 dark:text-white tracking-tight leading-tight break-words">
                                {{ $nombreEstudiante }}
                            </{{ $tagNombre }}>
                            <div class="mt-2 h-px w-full bg-gradient-to-r from-transparent via-amber-500/80 to-transparent"></div>
                        </div>

                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 max-w-xl mx-auto pt-1">
                            por haber completado y aprobado satisfactoriamente el <strong class="text-slate-900 dark:text-white">100 %</strong> del programa académico
                        </p>

                        <div class="pt-1 flex justify-center">
                            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white px-5 py-2 rounded-xl bg-slate-900/[0.03] dark:bg-white/[0.05] border-x-2"
                                style="border-color: {{ $colorMarca }};">
                                {{ $tituloCurso }}
                            </h2>
                        </div>

                        @if($nivelCurso || $duracionFormateada)
                            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                                @if($nivelCurso)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-500/10 text-amber-800 dark:text-amber-300 border border-amber-500/30">
                                        Nivel: {{ $nivelCurso }}
                                    </span>
                                @endif
                                @if($duracionFormateada)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-slate-500/10 text-slate-700 dark:text-slate-300 border border-slate-400/30">
                                        Duración estimada: {{ $duracionFormateada }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Bloque de firmas y medallón --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 items-end pt-4">
                        <div class="text-center space-y-1.5 px-2">
                            <p class="font-serif italic text-lg text-slate-800 dark:text-slate-100 leading-snug">
                                {{ $nombreInstructor ?: $config->nombre_marca }}
                            </p>
                            <div class="h-px w-4/5 mx-auto bg-slate-400/70 dark:bg-slate-600"></div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500 dark:text-slate-400">
                                Instructor del Programa
                            </p>
                        </div>

                        {{-- Medallón / rosetón vectorial --}}
                        <div class="flex justify-center order-first sm:order-none">
                            <svg aria-hidden="true" viewBox="0 0 110 124" class="w-20 h-22 sm:w-24 sm:h-26 drop-shadow-md">
                                <polygon points="39,68 24,116 38,107 49,117 53,72" fill="{{ $colorMarca }}"/>
                                <polygon points="71,68 86,116 72,107 61,117 57,72" fill="{{ $colorMarca }}"/>
                                <path d="M55,8 L63,16 L74,13 L79,24 L90,26 L90,38 L99,45 L94,55 L99,65 L90,72 L90,84 L79,86 L74,97 L63,94 L55,102 L47,94 L36,97 L31,86 L20,84 L20,72 L11,65 L16,55 L11,45 L20,38 L20,26 L31,24 L36,13 L47,16 Z"
                                      fill="#c39a3d" transform="translate(0, -1) scale(1, 0.96)"/>
                                <circle cx="55" cy="52" r="28" fill="{{ $colorMarca }}"/>
                                <circle cx="55" cy="52" r="23" fill="none" stroke="#f5d98e" stroke-width="1.5"/>
                                <text x="55" y="50" text-anchor="middle" fill="#ffffff" font-size="13" font-weight="800" font-family="ui-sans-serif, system-ui, sans-serif">100%</text>
                                <text x="55" y="61" text-anchor="middle" fill="#fde68a" font-size="6.5" font-weight="700" letter-spacing="1.2" font-family="ui-sans-serif, system-ui, sans-serif">APROBADO</text>
                            </svg>
                        </div>

                        <div class="text-center space-y-1.5 px-2">
                            <p class="font-serif italic text-lg text-slate-800 dark:text-slate-100 leading-snug">
                                {{ $config->nombre_marca }}
                            </p>
                            <div class="h-px w-4/5 mx-auto bg-slate-400/70 dark:bg-slate-600"></div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500 dark:text-slate-400">
                                Dirección Académica
                            </p>
                        </div>
                    </div>

                    {{-- Franja inferior de verificación y sello criptográfico --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 pt-6 border-t border-slate-200/90 dark:border-slate-800 text-xs text-left items-center">
                        <div class="sm:col-span-3 p-3 rounded-xl bg-white/80 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fecha de emisión</p>
                            <p class="font-bold text-sm text-slate-900 dark:text-white mt-0.5">{{ $fechaEmision }}</p>
                        </div>
                        <div class="sm:col-span-6 p-3 rounded-xl bg-white/80 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800 space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Código único de verificación (UUID)</p>
                            <p class="font-mono font-bold text-xs text-slate-900 dark:text-white break-all">{{ $codigoVerificacion }}</p>
                            @if($enlaceVerificacion)
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate" title="{{ $enlaceVerificacion }}">
                                    {{ $enlaceVerificacion }}
                                </p>
                            @endif
                        </div>
                        <div class="sm:col-span-3 flex flex-col items-center justify-center gap-1">
                            {!! app(\App\Services\ServicioDiplomaPdf::class)->generarSelloSvg((string) $codigoVerificacion, $colorMarca) !!}
                            <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500 dark:text-slate-400">Sello digital</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Franja inferior institucional --}}
        <div class="h-2 w-full" style="background-color: {{ $colorMarca }}"></div>
    </div>

    @if($mostrarBotonImprimir)
        <div class="flex flex-wrap justify-center gap-2.5 print:hidden">
            @if(! $esVistaPrevia)
                <a href="{{ route('certificados.pdf', ['codigo' => $codigoVerificacion]) }}"
                   class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition shadow-xs">
                    Descargar PDF Oficial ↓
                </a>
                @if($enlaceVerificacion)
                    <button type="button"
                            x-data="{ copiado: false }"
                            @click="navigator.clipboard?.writeText(@js($enlaceVerificacion)).then(() => { copiado = true; setTimeout(() => copiado = false, 2200); })"
                            class="px-5 py-2.5 rounded-xl bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700 text-xs font-bold transition cursor-pointer">
                        <span x-show="!copiado">Copiar enlace</span>
                        <span x-show="copiado" x-cloak class="text-emerald-600 dark:text-emerald-400">Enlace copiado ✓</span>
                    </button>
                @endif
            @endif
            <button type="button"
                    onclick="window.print()"
                    class="px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">
                Imprimir / Guardar PDF
            </button>
        </div>
    @endif
</div>
