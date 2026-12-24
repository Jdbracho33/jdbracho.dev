<div>
    @if($quizzes !== [])
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-fuchsia-200 dark:border-fuchsia-900/70 overflow-hidden shadow-xs space-y-5 p-5 sm:p-6">
            {{-- Encabezado + Marcador Acumulado sobre 100 pts (Mínimo aprobatorio 50/100) --}}
            <div class="rounded-2xl bg-gradient-to-r from-fuchsia-950 via-violet-950 to-slate-900 text-white p-5 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-fuchsia-500/25 border border-fuchsia-400/40 text-fuchsia-200 text-[11px] font-bold">
                            Apartado de Quizzes · {{ $resumen['total_quizzes'] }} {{ $resumen['total_quizzes'] === 1 ? 'evaluación' : 'evaluaciones' }} integradas
                        </span>
                        <h3 class="text-lg sm:text-xl font-black">Evaluación Acumulada del Temario</h3>
                        <p class="text-xs text-fuchsia-100/85">
                            La suma de todos los quizzes vale <strong>100 puntos</strong>. Necesitas al menos <strong>50 / 100 pts</strong> acumulados para aprobar.
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="block text-2xl sm:text-3xl font-black {{ $resumen['aprobado'] ? 'text-emerald-300' : 'text-amber-300' }}">
                            {{ number_format((float) $resumen['puntos_acumulados'], 1) }} <span class="text-sm font-bold text-white/75">/ 100 pts</span>
                        </span>
                        <span class="inline-flex mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $resumen['aprobado'] ? 'bg-emerald-500/25 text-emerald-200 border border-emerald-400/40' : 'bg-amber-500/25 text-amber-200 border border-amber-400/40' }}">
                            @if($resumen['aprobado'])
                                ✓ Aprobado (≥ 50 / 100 pts)
                            @else
                                Faltan {{ number_format((float) $resumen['puntos_faltantes'], 1) }} pts para aprobar
                            @endif
                        </span>
                    </div>
                </div>

                {{-- Barra de progreso 0..100 con marca visual en 50 pts --}}
                <div class="space-y-1.5">
                    <div class="relative w-full h-3 rounded-full bg-white/15 overflow-hidden">
                        <div class="h-3 rounded-full transition-all duration-300 {{ $resumen['aprobado'] ? 'bg-gradient-to-r from-emerald-400 to-teal-400' : 'bg-gradient-to-r from-fuchsia-400 to-amber-400' }}"
                             style="width: {{ min(100, max(0, (float) $resumen['puntos_acumulados'])) }}%"></div>
                        <div class="absolute top-0 bottom-0 left-1/2 w-0.5 bg-white/85" title="Mínimo aprobatorio: 50 / 100 pts"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-fuchsia-100/80 font-semibold">
                        <span>0 pts · {{ $resumen['quizzes_completados'] }} de {{ $resumen['total_quizzes'] }} completados</span>
                        <span class="text-white font-black">▲ Mínimo: 50 pts</span>
                        <span>100 pts</span>
                    </div>
                </div>
            </div>

            {{-- Lista de Quizzes individuales integrados en el temario --}}
            <div class="space-y-4">
                @foreach($quizzes as $qIdx => $quiz)
                    @php
                        $etapaId = (string) $quiz['id'];
                        $info = $resumen['detalle'][$etapaId] ?? ['peso_puntos' => 0, 'mejor_porcentaje' => null, 'puntos_obtenidos' => 0, 'completado' => false];
                        $resUltimo = $ultimoResultado[$etapaId] ?? null;
                    @endphp
                    <div wire:key="quiz-publico-{{ $etapaId }}" class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-200/80 dark:border-slate-800">
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-lg bg-fuchsia-100 dark:bg-fuchsia-500/20 text-fuchsia-700 dark:text-fuchsia-300 text-[11px] font-black">
                                        Quiz {{ $qIdx + 1 }}
                                    </span>
                                    <h4 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">{{ $quiz['titulo'] ?: 'Evaluación' }}</h4>
                                </div>
                                @if(! empty($quiz['contenido']))
                                    <p class="text-xs text-slate-600 dark:text-slate-400">{{ $quiz['contenido'] }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                <x-ui.badge color="violet">Vale {{ number_format((float) $info['peso_puntos'], 1) }} / 100 pts</x-ui.badge>
                                @if($info['completado'])
                                    <x-ui.badge color="emerald">
                                        Mejor: {{ $info['mejor_porcentaje'] }}% (+{{ number_format((float) $info['puntos_obtenidos'], 1) }} pts)
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge color="slate">Pendiente</x-ui.badge>
                                @endif
                            </div>
                        </div>

                        @if($resUltimo)
                            <div class="rounded-xl p-3 text-xs border {{ $resUltimo['porcentaje'] >= 50 ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200' }}">
                                Resultado del intento: <strong>{{ $resUltimo['correctas'] }} de {{ $resUltimo['total'] }} correctas ({{ $resUltimo['porcentaje'] }}%)</strong>
                                · Aportó <strong>+{{ number_format((float) $resUltimo['puntos_aporte'], 1) }}</strong> de {{ number_format((float) $resUltimo['peso_puntos'], 1) }} pts posibles.
                            </div>
                        @endif

                        <form wire:submit="calificarQuiz('{{ $etapaId }}')" class="space-y-3">
                            @foreach($quiz['quiz_preguntas'] as $pIdx => $preg)
                                @php $pregId = (string) $preg['id']; @endphp
                                <div wire:key="quiz-preg-{{ $etapaId }}-{{ $pregId }}" class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3.5 space-y-2">
                                    <p class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">
                                        {{ $pIdx + 1 }}. {{ $preg['enunciado'] }}
                                    </p>
                                    <div class="space-y-1.5">
                                        @foreach($preg['opciones'] as $oIdx => $opcionTexto)
                                            <label wire:key="quiz-op-{{ $etapaId }}-{{ $pregId }}-{{ $oIdx }}"
                                                   class="flex items-center gap-2.5 p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 hover:border-fuchsia-400 text-xs text-slate-800 dark:text-slate-200 cursor-pointer transition">
                                                <input type="radio"
                                                       name="quiz_{{ $etapaId }}_{{ $pregId }}"
                                                       value="{{ $oIdx }}"
                                                       wire:model="respuestas.{{ $etapaId }}.{{ $pregId }}"
                                                       class="text-fuchsia-600">
                                                <span>{{ $opcionTexto }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="flex justify-end">
                                <button type="submit"
                                        wire:loading.attr="disabled"
                                        wire:target="calificarQuiz('{{ $etapaId }}')"
                                        class="px-5 py-2 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-500 disabled:opacity-60 text-white text-xs font-extrabold cursor-pointer transition">
                                    <span wire:loading.remove wire:target="calificarQuiz('{{ $etapaId }}')">
                                        {{ $info['completado'] ? 'Volver a intentar Quiz' : 'Calificar Quiz' }}
                                    </span>
                                    <span wire:loading wire:target="calificarQuiz('{{ $etapaId }}')">Calificando...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
