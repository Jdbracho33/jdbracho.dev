<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    {{-- Encabezado Aula Virtual con Progreso en Vivo --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">← Ficha del curso</a>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">{{ $curso->titulo }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <div class="w-48 space-y-1">
                <div class="flex justify-between text-xs font-bold">
                    <span>Progreso del curso</span>
                    <span class="text-emerald-600 dark:text-emerald-400">{{ $progresoPorcentaje }}%</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div class="h-2.5 bg-gradient-to-r from-indigo-600 to-emerald-500 rounded-full transition-all duration-300" style="width: {{ $progresoPorcentaje }}%"></div>
                </div>
            </div>

            @if(($resumenQuizzesCurso['total_quizzes'] ?? 0) > 0)
                <div class="w-52 space-y-1">
                    <div class="flex justify-between text-xs font-bold">
                        <span>Quizzes (mín. 50/100)</span>
                        <span class="{{ $resumenQuizzesCurso['aprobado'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-fuchsia-600 dark:text-fuchsia-400' }}">
                            {{ number_format((float) $resumenQuizzesCurso['puntos_acumulados'], 1) }} / 100 pts
                        </span>
                    </div>
                    <div class="relative w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                        <div class="h-2.5 rounded-full transition-all duration-300 {{ $resumenQuizzesCurso['aprobado'] ? 'bg-emerald-500' : 'bg-gradient-to-r from-fuchsia-600 to-amber-500' }}"
                             style="width: {{ min(100, max(0, (float) $resumenQuizzesCurso['puntos_acumulados'])) }}%"></div>
                        <div class="absolute top-0 bottom-0 left-1/2 w-0.5 bg-slate-900/60 dark:bg-white/75" title="Mínimo aprobatorio: 50 / 100 pts"></div>
                    </div>
                </div>
            @endif

            @if($codigoCertificado)
                <a href="{{ route('certificados.verificar', ['codigo' => $codigoCertificado]) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold transition">
                    Ver Certificado UUID ✓
                </a>
            @elseif($progresoPorcentaje >= 100 && $evaluacionesPendientes > 0)
                <span class="px-3.5 py-2 rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 text-amber-700 dark:text-amber-300 text-xs font-bold">
                    {{ $evaluacionesPendientes }} evaluación(es) pendiente(s) para certificado
                </span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Reproductor Principal + Apuntes + Preguntas --}}
        <div class="lg:col-span-8 space-y-6">
            @if($evaluacionActiva)
                {{-- Panel Interactivo de Evaluación / Quiz del Módulo --}}
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-violet-200 dark:border-violet-800/70 overflow-hidden shadow-xs">
                    <div class="p-6 bg-gradient-to-r from-violet-950 via-indigo-950 to-slate-900 text-white flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-violet-500/25 border border-violet-400/30 text-violet-200 text-[11px] font-bold">
                                Evaluación de Módulo · Mínimo {{ $evaluacionActiva->puntaje_minimo }}% {{ $evaluacionActiva->obligatoria ? '· Obligatoria' : '' }}
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black">{{ $evaluacionActiva->titulo }}</h2>
                            @if($evaluacionActiva->descripcion)
                                <p class="text-xs text-indigo-100/90">{{ $evaluacionActiva->descripcion }}</p>
                            @endif
                        </div>
                        <button type="button" wire:click="cerrarEvaluacion" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold cursor-pointer">
                            ← Volver a la lección
                        </button>
                    </div>

                    <div class="p-6 space-y-5">
                        @if($resultadoEvaluacion)
                            <div class="rounded-2xl p-4 border {{ $resultadoEvaluacion['aprobado'] ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200' }}">
                                <p class="text-sm font-black">
                                    {{ $resultadoEvaluacion['aprobado'] ? '✓ ¡Evaluación aprobada!' : 'Puntaje insuficiente — puedes volver a intentarlo' }}
                                </p>
                                <p class="text-xs mt-1">
                                    Resultado: <strong>{{ $resultadoEvaluacion['puntaje'] }}%</strong> ({{ $resultadoEvaluacion['correctas'] }} de {{ $resultadoEvaluacion['total'] }} respuestas correctas · mínimo requerido: {{ $resultadoEvaluacion['minimo'] }}%).
                                </p>
                            </div>
                        @endif

                        <form wire:submit="enviarEvaluacion" class="space-y-4">
                            @foreach($evaluacionActiva->preguntas as $pIdx => $pregunta)
                                <div wire:key="aula-preg-{{ $pregunta->id }}" class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">
                                        {{ $pIdx + 1 }}. {{ $pregunta->enunciado }}
                                    </p>
                                    <div class="space-y-1.5">
                                        @foreach(($pregunta->opciones_json ?? []) as $oIdx => $opcion)
                                            <label wire:key="aula-op-{{ $pregunta->id }}-{{ $oIdx }}" class="flex items-center gap-2.5 p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-violet-400 text-xs text-slate-800 dark:text-slate-200 cursor-pointer transition">
                                                <input type="radio"
                                                       name="preg_{{ $pregunta->id }}"
                                                       value="{{ $oIdx }}"
                                                       wire:model="respuestasEvaluacion.{{ $pregunta->id }}"
                                                       class="text-violet-600">
                                                <span>{{ $opcion }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" wire:click="cerrarEvaluacion" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold cursor-pointer">Cancelar</button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="enviarEvaluacion" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-extrabold cursor-pointer transition">
                                    <span wire:loading.remove wire:target="enviarEvaluacion">Calificar evaluación</span>
                                    <span wire:loading wire:target="enviarEvaluacion">Evaluando...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @elseif($leccionActiva)
                @php
                    $tipoActivo = $leccionActiva->tipoContenido();
                    $etapasActivas = $leccionActiva->etapasNormalizadas();
                    $etapasContenidoActivas = array_values(array_filter($etapasActivas, static fn (array $e): bool => ($e['tipo'] ?? '') !== 'quiz'));
                    $etapasQuizActivas = array_values(array_filter($etapasActivas, static fn (array $e): bool => ($e['tipo'] ?? '') === 'quiz' && ! empty($e['quiz_preguntas'])));
                    $videoEmbedActivo = $leccionActiva->urlVideoEmbed();
                    $videoArchivoActivo = $leccionActiva->urlVideoArchivo();
                    $videoDirectoActivo = $leccionActiva->urlVideoDirecto();
                    $videoExternoActivo = $leccionActiva->urlVideoExternoNoEmbed();
                    $enlaceExternoActivo = $leccionActiva->urlEnlaceExterno();
                    $imagenPublicaActiva = $leccionActiva->urlImagenPublica();
                    $tituloEnCabecera = $etapasActivas !== []
                        || (! $videoEmbedActivo && ! $videoArchivoActivo && ! $videoDirectoActivo && ($videoExternoActivo || ! $imagenPublicaActiva));
                @endphp
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
                    {{-- Cabecera visual / reproductor según el tipo de contenido --}}
                    @if($etapasActivas !== [])
                        <div class="p-6 sm:p-7 bg-gradient-to-r from-indigo-950 via-violet-950 to-slate-900 text-white space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-500/25 border border-violet-400/30 text-violet-200 text-[11px] font-bold">
                                    Archivo por etapas · {{ count($etapasActivas) }} {{ count($etapasActivas) === 1 ? 'etapa' : 'etapas' }}
                                </span>
                                <span class="text-xs font-semibold text-indigo-200">{{ $leccionActiva->modulo?->titulo }}</span>
                            </div>
                            <h2 class="text-2xl font-black">{{ $leccionActiva->titulo }}</h2>
                            @if($leccionActiva->resumen)
                                <p class="text-xs sm:text-sm text-indigo-100/90">{{ $leccionActiva->resumen }}</p>
                            @endif
                        </div>
                    @elseif($videoEmbedActivo)
                        <div class="aspect-video bg-slate-950" wire:key="video-embed-{{ $leccionActiva->id }}">
                            <iframe src="{{ $videoEmbedActivo }}" title="{{ $leccionActiva->titulo }}" class="w-full h-full" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        </div>
                    @elseif($videoArchivoActivo)
                        <video controls class="w-full aspect-video bg-black" preload="metadata" wire:key="video-local-{{ $leccionActiva->id }}">
                            <source src="{{ $videoArchivoActivo }}">
                        </video>
                    @elseif($videoDirectoActivo)
                        <video controls class="w-full aspect-video bg-black" preload="metadata" wire:key="video-file-{{ $leccionActiva->id }}">
                            <source src="{{ $videoDirectoActivo }}">
                        </video>
                    @elseif($videoExternoActivo)
                        <div class="p-7 sm:p-9 bg-gradient-to-r from-slate-900 via-rose-950 to-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4" wire:key="video-externo-{{ $leccionActiva->id }}">
                            <div class="space-y-1.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full bg-rose-500/20 border border-rose-400/30 text-rose-200 text-[11px] font-bold">
                                    Video externo · {{ parse_url($videoExternoActivo, PHP_URL_HOST) }}
                                </span>
                                <h2 class="text-xl sm:text-2xl font-black">{{ $leccionActiva->titulo }}</h2>
                                <p class="text-xs text-slate-300">Este video está alojado en una plataforma externa y se abre directamente en una pestaña nueva.</p>
                            </div>
                            <a href="{{ $videoExternoActivo }}" target="_blank" rel="noopener noreferrer"
                               class="px-5 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold shrink-0 text-center transition">
                                Ver video en {{ parse_url($videoExternoActivo, PHP_URL_HOST) }} ↗
                            </a>
                        </div>
                    @elseif($imagenPublicaActiva)
                        <div class="bg-slate-100 dark:bg-slate-950 p-4 sm:p-6 flex items-center justify-center border-b border-slate-200 dark:border-slate-800" wire:key="img-leccion-{{ $leccionActiva->id }}">
                            <img src="{{ $imagenPublicaActiva }}" alt="{{ $leccionActiva->titulo }}" loading="lazy" class="max-h-[520px] w-auto rounded-xl shadow-lg object-contain">
                        </div>
                    @else
                        <div class="p-8 bg-gradient-to-r from-slate-900 to-indigo-950 text-white">
                            <span class="text-xs font-bold text-indigo-300 uppercase">{{ $leccionActiva->modulo?->titulo }}</span>
                            <h2 class="text-2xl font-black mt-1">{{ $leccionActiva->titulo }}</h2>
                            @if($leccionActiva->resumen)
                                <p class="text-xs sm:text-sm text-indigo-100/90 mt-2">{{ $leccionActiva->resumen }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="p-6 space-y-5">
                        @if($enlaceExternoActivo)
                            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-0.5">
                                    <p class="text-xs font-extrabold text-emerald-900 dark:text-emerald-200">{{ $leccionActiva->tituloEnlaceExterno() }}</p>
                                    <p class="text-[11px] font-mono text-emerald-700/80 dark:text-emerald-400/80 truncate">{{ $enlaceExternoActivo }}</p>
                                </div>
                                <a href="{{ $enlaceExternoActivo }}" target="_blank" rel="noopener noreferrer"
                                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shrink-0 text-center transition">
                                    Abrir enlace ↗
                                </a>
                            </div>
                        @endif
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                    <x-ui.badge :color="$tipoActivo->color()">{{ $tipoActivo->etiqueta() }}</x-ui.badge>
                                    @if(! $leccionActiva->publicada)
                                        <x-ui.badge color="amber">Borrador (vista previa)</x-ui.badge>
                                    @endif
                                    <span>{{ $leccionActiva->modulo?->titulo }} · {{ $leccionActiva->duracion_minutos }} min</span>
                                </div>
                                @if(! $tituloEnCabecera)
                                    <h2 class="text-xl font-black text-slate-900 dark:text-white">{{ $leccionActiva->titulo }}</h2>
                                @endif
                            </div>

                            @if($leccionActiva->publicada)
                                <button type="button"
                                        wire:click="alternarCompletada"
                                        wire:loading.attr="disabled"
                                        wire:target="alternarCompletada"
                                        class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer disabled:opacity-60 {{ $estaCompletada ? 'bg-emerald-600 text-white hover:bg-emerald-500' : 'bg-indigo-600 text-white hover:bg-indigo-500' }}">
                                    <span wire:loading.remove wire:target="alternarCompletada">
                                        {{ $estaCompletada ? '✓ Lección completada' : 'Marcar como completada' }}
                                    </span>
                                    <span wire:loading wire:target="alternarCompletada">Actualizando...</span>
                                </button>
                            @else
                                <span class="px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                                    Publica esta lección para habilitar el progreso
                                </span>
                            @endif
                        </div>

                        {{-- Visor interactivo por etapas (paso a paso o vista completa) --}}
                        @if($etapasContenidoActivas !== [])
                            <div wire:key="etapas-leccion-{{ $leccionActiva->id }}"
                                 x-data="{ etapaActual: 0, total: {{ count($etapasContenidoActivas) }}, verTodo: false }"
                                 class="space-y-5 pt-4 border-t border-slate-200 dark:border-slate-800">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach($etapasContenidoActivas as $idxEt => $et)
                                            <button type="button"
                                                    wire:key="aula-etapa-tab-{{ $et['id'] }}"
                                                    @click="verTodo = false; etapaActual = {{ $idxEt }}"
                                                    :class="!verTodo && etapaActual === {{ $idxEt }} ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-indigo-400'"
                                                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer">
                                                {{ $idxEt + 1 }}. {{ \Illuminate\Support\Str::limit($et['titulo'] ?: 'Etapa '.($idxEt + 1), 24) }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <button type="button"
                                            @click="verTodo = !verTodo"
                                            class="px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-indigo-400 transition cursor-pointer">
                                        <span x-show="!verTodo">Ver todo junto</span>
                                        <span x-show="verTodo" x-cloak>Ver paso a paso</span>
                                    </button>
                                </div>

                                <div class="space-y-5">
                                    @foreach($etapasContenidoActivas as $idxEt => $et)
                                        <div wire:key="aula-etapa-body-{{ $et['id'] }}"
                                             x-show="verTodo || etapaActual === {{ $idxEt }}"
                                             x-cloak
                                             class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="text-base font-black text-slate-900 dark:text-white">
                                                    <span class="text-indigo-600 dark:text-indigo-400 mr-1">Etapa {{ $idxEt + 1 }}:</span>
                                                    {{ $et['titulo'] ?: 'Contenido' }}
                                                </h3>
                                                <x-ui.badge color="{{ $et['tipo'] === 'imagen' ? 'amber' : ($et['tipo'] === 'video' ? 'rose' : ($et['tipo'] === 'enlace' ? 'emerald' : ($et['tipo'] === 'vinculado' ? 'violet' : 'sky'))) }}">
                                                    {{ $et['tipo'] === 'vinculado' ? 'Escrito + Multimedia / Link' : ($et['tipo'] === 'enlace' ? 'Enlace / Link' : ucfirst($et['tipo'])) }}
                                                </x-ui.badge>
                                            </div>

                                            @if($et['video_embed'])
                                                <div class="aspect-video rounded-xl overflow-hidden bg-slate-950">
                                                    <iframe src="{{ $et['video_embed'] }}" title="{{ $et['titulo'] }}" class="w-full h-full" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                                </div>
                                            @elseif($et['video_archivo'])
                                                <video controls class="w-full aspect-video rounded-xl bg-black" preload="metadata">
                                                    <source src="{{ $et['video_archivo'] }}">
                                                </video>
                                            @elseif($et['video_directo'])
                                                <video controls class="w-full aspect-video rounded-xl bg-black" preload="metadata">
                                                    <source src="{{ $et['video_directo'] }}">
                                                </video>
                                            @elseif($et['video_externo'])
                                                <div class="rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 p-4 flex flex-wrap items-center justify-between gap-3">
                                                    <span class="text-xs font-bold text-rose-900 dark:text-rose-200">
                                                        Video externo en {{ parse_url($et['video_externo'], PHP_URL_HOST) }}
                                                    </span>
                                                    <a href="{{ $et['video_externo'] }}" target="_blank" rel="noopener noreferrer"
                                                       class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold transition">
                                                        Ver video ↗
                                                    </a>
                                                </div>
                                            @endif

                                            @if($et['imagen_url'])
                                                <figure class="space-y-2">
                                                    <img src="{{ $et['imagen_url'] }}" alt="{{ $et['imagen_leyenda'] ?: $et['titulo'] }}" loading="lazy" class="w-full max-h-[460px] object-contain rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                                                    @if($et['imagen_leyenda'] !== '')
                                                        <figcaption class="text-xs text-slate-500 dark:text-slate-400 text-center">{{ $et['imagen_leyenda'] }}</figcaption>
                                                    @endif
                                                </figure>
                                            @endif

                                            @if($et['enlace_url'])
                                                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 p-3.5 flex flex-wrap items-center justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <p class="text-xs font-extrabold text-emerald-900 dark:text-emerald-200">{{ $et['enlace_titulo'] }}</p>
                                                        <p class="text-[11px] font-mono text-emerald-700/80 dark:text-emerald-400/80 truncate">{{ $et['enlace_url'] }}</p>
                                                    </div>
                                                    @php
                                                        $enlaceEsExterno = (bool) preg_match('/^https?:\/\//i', (string) $et['enlace_url']);
                                                    @endphp
                                                    <a href="{{ $et['enlace_url'] }}" @if($enlaceEsExterno) target="_blank" rel="noopener noreferrer" @endif
                                                       class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shrink-0 transition">
                                                        Abrir enlace {{ $enlaceEsExterno ? '↗' : '→' }}
                                                    </a>
                                                </div>
                                            @endif

                                            @if($et['contenido'] !== '')
                                                <div class="contenido-prose text-sm text-slate-800 dark:text-slate-200">
                                                    {!! $sanitizador->markdownSeguro($et['contenido']) !!}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                @if(count($etapasContenidoActivas) > 1)
                                    <div x-show="!verTodo" class="flex items-center justify-between pt-2">
                                        <button type="button"
                                                @click="if (etapaActual > 0) etapaActual--"
                                                :disabled="etapaActual === 0"
                                                class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 disabled:opacity-40 cursor-pointer">
                                            ← Etapa anterior
                                        </button>
                                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400" x-text="`Etapa ${etapaActual + 1} de ${total}`"></span>
                                        <button type="button"
                                                @click="if (etapaActual < total - 1) etapaActual++"
                                                :disabled="etapaActual >= total - 1"
                                                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold disabled:opacity-40 cursor-pointer">
                                            Siguiente etapa →
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Apartado interactivo de Quizzes de la lección (50 / 100 pts) --}}
                        @if($etapasQuizActivas !== [])
                            <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
                                <livewire:publico.evaluador-quizzes-temario
                                    :tipo-modelo="\App\Models\Leccion::class"
                                    :modelo-id="$leccionActiva->id"
                                    :key="'quiz-leccion-'.$leccionActiva->id" />
                            </div>
                        @endif

                        @if($leccionActiva->contenido_markdown)
                            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 contenido-prose text-sm text-slate-800 dark:text-slate-200">
                                {!! $sanitizador->markdownSeguro($leccionActiva->contenido_markdown) !!}
                            </div>
                        @endif

                        {{-- Navegación Secuencial Anterior / Siguiente + Auto-avanzar --}}
                        <div class="pt-5 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                            <button type="button"
                                    wire:click="irLeccionAnterior"
                                    wire:loading.attr="disabled"
                                    wire:target="irLeccionAnterior"
                                    @disabled(! $leccionAnteriorId)
                                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-indigo-400 disabled:opacity-40 transition cursor-pointer">
                                ← Lección anterior
                            </button>

                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400 cursor-pointer">
                                <input type="checkbox" wire:model="autoAvanzar" class="rounded text-indigo-600">
                                <span>Auto-avanzar al completar</span>
                            </label>

                            <button type="button"
                                    wire:click="irLeccionSiguiente"
                                    wire:loading.attr="disabled"
                                    wire:target="irLeccionSiguiente"
                                    @disabled(! $leccionSiguienteId)
                                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold disabled:opacity-40 transition cursor-pointer">
                                Siguiente lección →
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Preguntas y Comentarios de la Lección --}}
                <livewire:publico.caja-comentarios
                    :tipoModelo="\App\Models\Leccion::class"
                    :modeloId="$leccionActiva->id"
                    :key="'comentarios-leccion-'.$leccionActiva->id" />
            @else
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-10 text-center text-sm text-slate-500">
                    Este curso aún no tiene lecciones publicadas.
                </div>
            @endif
        </div>

        {{-- Sidebar de Módulos y Lecciones --}}
        @php $esEditorial = $esEditorial ?? (auth()->user()?->esEquipoEditorialActivo() ?? false); @endphp
        <aside class="lg:col-span-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-4 h-fit lg:sticky lg:top-20">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 px-2">Contenido del Curso</h3>
            <div class="space-y-4 max-h-[600px] overflow-y-auto pr-1">
                @forelse($curso->modulos as $modulo)
                    @php
                        $leccionesVisibles = $esEditorial
                            ? $modulo->lecciones
                            : $modulo->lecciones->where('publicada', true);
                        $totalMod = $leccionesVisibles->count();
                        $hechasMod = $leccionesVisibles->filter(fn ($l) => in_array($l->id, $leccionesCompletadasIds, true))->count();
                        $pctMod = $totalMod > 0 ? (int) round(($hechasMod / $totalMod) * 100) : 0;
                        $evalsModActivas = $modulo->evaluaciones->filter(fn ($e) => $e->activa && $e->preguntas->isNotEmpty());
                    @endphp
                    <div class="space-y-1.5" wire:key="modulo-{{ $modulo->id }}">
                        <div class="px-2 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $modulo->orden }}. {{ $modulo->titulo }}</p>
                                <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 shrink-0">{{ $hechasMod }}/{{ $totalMod }}</span>
                            </div>
                            @if($totalMod > 0)
                                <div class="w-full h-1 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                    <div class="h-1 bg-emerald-500 rounded-full transition-all duration-300" style="width: {{ $pctMod }}%"></div>
                                </div>
                            @endif
                        </div>
                        @forelse($leccionesVisibles as $lec)
                            @php
                                $activa = ! $evaluacionActiva && $leccionActiva && $leccionActiva->id === $lec->id;
                                $hecha = in_array($lec->id, $leccionesCompletadasIds, true);
                            @endphp
                            <button type="button"
                                    wire:key="leccion-{{ $lec->id }}"
                                    wire:click="seleccionarLeccion({{ $lec->id }})"
                                    class="w-full text-left px-3 py-2 rounded-xl text-xs flex items-center justify-between gap-2 transition cursor-pointer {{ $activa ? 'bg-indigo-600 text-white font-bold' : 'hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                                <span class="truncate flex items-center gap-2">
                                    <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] shrink-0 {{ $hecha ? 'bg-emerald-500 text-white' : ($activa ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-800') }}">
                                        {{ $hecha ? '✓' : $lec->orden }}
                                    </span>
                                    <span class="truncate">{{ $lec->titulo }}</span>
                                </span>
                                <span class="text-[10px] opacity-75 shrink-0">{{ $lec->tipoContenido()->etiqueta() }} · {{ $lec->duracion_minutos }}m</span>
                            </button>
                        @empty
                            <p class="px-3 py-1 text-[11px] text-slate-500 dark:text-slate-400">Sin lecciones publicadas.</p>
                        @endforelse

                        @foreach($evalsModActivas as $evalMod)
                            @php
                                $evalAprobada = in_array($evalMod->id, $evaluacionesAprobadasIds, true);
                                $infoModQuiz = $resumenQuizzesCurso['por_modulo'][$evalMod->id] ?? null;
                            @endphp
                            <button type="button"
                                    wire:key="eval-mod-btn-{{ $evalMod->id }}"
                                    wire:click="abrirEvaluacion({{ $evalMod->id }})"
                                    class="w-full text-left px-3 py-2 rounded-xl text-xs flex items-center justify-between gap-2 border transition cursor-pointer {{ $evaluacionActiva && $evaluacionActiva->id === $evalMod->id ? 'bg-violet-600 text-white border-violet-600 font-bold' : ($evalAprobada ? 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 font-bold' : 'bg-violet-50/70 dark:bg-violet-500/10 border-violet-200 dark:border-violet-800/60 text-violet-800 dark:text-violet-300 font-bold hover:border-violet-400') }}">
                                <span class="truncate">{{ $evalAprobada ? '✓ ' : '' }}{{ $evalMod->titulo }}</span>
                                <span class="text-[10px] opacity-85 shrink-0">
                                    @if($infoModQuiz)
                                        {{ number_format((float) $infoModQuiz['puntos_obtenidos'], 1) }}/{{ number_format((float) $infoModQuiz['peso_puntos'], 1) }} pts
                                    @else
                                        {{ $evalMod->preguntas->count() }} preg.
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                @empty
                    <p class="px-2 text-xs text-slate-500 dark:text-slate-400">Sin módulos cargados todavía.</p>
                @endforelse
            </div>
        </aside>
    </div>
</section>
