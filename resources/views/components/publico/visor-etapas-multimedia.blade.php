@props([
    'etapas' => [],
    'tituloSeccion' => 'Contenido Multimedia y Recorrido',
    'verTodoInicial' => true,
    'tipoModelo' => null,
    'modeloId' => null,
])

@php
    $etapasContenido = array_values(array_filter($etapas, static fn (array $e): bool => ($e['tipo'] ?? '') !== 'quiz'));
    $etapasQuiz = array_values(array_filter($etapas, static fn (array $e): bool => ($e['tipo'] ?? '') === 'quiz' && ! empty($e['quiz_preguntas'])));
@endphp

@if($etapasContenido !== [])
    @php $sanitizador = app(\App\Services\ServicioSanitizadorHtml::class); @endphp
    <section x-data="{ etapaActual: 0, total: {{ count($etapasContenido) }}, verTodo: {{ $verTodoInicial ? 'true' : 'false' }} }"
             class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 sm:p-7 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div class="space-y-0.5">
                <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ $tituloSeccion }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ count($etapasContenido) }} {{ count($etapasContenido) === 1 ? 'bloque multimedia' : 'bloques multimedia' }}
                </p>
            </div>
            @if(count($etapasContenido) > 1)
                <button type="button"
                        @click="verTodo = !verTodo"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-indigo-400 transition cursor-pointer">
                    <span x-show="!verTodo" x-cloak>Ver todo junto</span>
                    <span x-show="verTodo">Ver paso a paso</span>
                </button>
            @endif
        </div>

        @if(count($etapasContenido) > 1)
            <div x-show="!verTodo" x-cloak class="flex flex-wrap items-center gap-1.5">
                @foreach($etapasContenido as $idxEt => $et)
                    <button type="button"
                            @click="etapaActual = {{ $idxEt }}"
                            :class="etapaActual === {{ $idxEt }} ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-indigo-400'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer">
                        {{ $idxEt + 1 }}. {{ \Illuminate\Support\Str::limit($et['titulo'] ?: 'Etapa '.($idxEt + 1), 26) }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="space-y-5">
            @foreach($etapasContenido as $idxEt => $et)
                <article x-show="verTodo || etapaActual === {{ $idxEt }}"
                         class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-black text-slate-900 dark:text-white">
                            @if(count($etapasContenido) > 1)
                                <span class="text-indigo-600 dark:text-indigo-400 mr-1">{{ $idxEt + 1 }}.</span>
                            @endif
                            {{ $et['titulo'] ?: 'Contenido multimedia' }}
                        </h3>
                        <x-ui.badge color="{{ $et['tipo'] === 'imagen' ? 'amber' : ($et['tipo'] === 'video' ? 'rose' : ($et['tipo'] === 'enlace' ? 'emerald' : ($et['tipo'] === 'vinculado' ? 'violet' : 'sky'))) }}">
                            {{ $et['tipo'] === 'vinculado' ? 'Escrito + Multimedia' : ($et['tipo'] === 'enlace' ? 'Enlace' : ($et['tipo'] === 'imagen' ? 'Foto / Imagen' : ucfirst($et['tipo']))) }}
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
                            <img src="{{ $et['imagen_url'] }}" alt="{{ $et['imagen_leyenda'] ?: $et['titulo'] }}" loading="lazy" class="w-full max-h-[520px] object-contain rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                            @if($et['imagen_leyenda'] !== '')
                                <figcaption class="text-xs text-slate-500 dark:text-slate-400 text-center">{{ $et['imagen_leyenda'] }}</figcaption>
                            @endif
                        </figure>
                    @endif

                    @if($et['enlace_url'])
                        @php $esExterno = preg_match('/^https?:\/\//i', $et['enlace_url']); @endphp
                        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 p-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-emerald-900 dark:text-emerald-200">{{ $et['enlace_titulo'] }}</p>
                                <p class="text-[11px] font-mono text-emerald-700/80 dark:text-emerald-400/80 truncate">{{ $et['enlace_url'] }}</p>
                            </div>
                            <a href="{{ $et['enlace_url'] }}" @if($esExterno) target="_blank" rel="noopener noreferrer" @endif
                               class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shrink-0 transition">
                                Abrir enlace {{ $esExterno ? '↗' : '→' }}
                            </a>
                        </div>
                    @endif

                    @if($et['contenido'] !== '')
                        <div class="contenido-prose text-sm text-slate-800 dark:text-slate-200">
                            {!! $sanitizador->markdownSeguro($et['contenido']) !!}
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        @if(count($etapasContenido) > 1)
            <div x-show="!verTodo" x-cloak class="flex items-center justify-between pt-2">
                <button type="button"
                        @click="if (etapaActual > 0) etapaActual--"
                        :disabled="etapaActual === 0"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 disabled:opacity-40 cursor-pointer">
                    ← Etapa anterior
                </button>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                    Etapa <span x-text="etapaActual + 1"></span> de {{ count($etapasContenido) }}
                </span>
                <button type="button"
                        @click="if (etapaActual < total - 1) etapaActual++"
                        :disabled="etapaActual >= total - 1"
                        class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold disabled:opacity-40 cursor-pointer transition">
                    Siguiente etapa →
                </button>
            </div>
        @endif
    </section>
@endif

@if($etapasQuiz !== [] && $tipoModelo && $modeloId)
    <livewire:publico.evaluador-quizzes-temario
        :tipo-modelo="$tipoModelo"
        :modelo-id="$modeloId"
        :key="'eval-quiz-'.md5($tipoModelo.'-'.$modeloId)" />
@endif
