@props([
    'etapas' => [],
    'archivosImagen' => [],
    'archivosVideo' => [],
    'titulo' => 'Temario Multimedia (Foto, Video, Texto, Enlace y Quiz)',
    'descripcion' => 'Agrega y ordena libremente bloques de texto, fotos, videos, enlaces o quizzes acumulados sobre 100 puntos (mínimo aprobatorio: 50/100).',
])

@php
    $resumenQuizzesAdmin = app(\App\Services\ServicioBloquesMultimedia::class)->calcularResumenQuizzes($etapas);
@endphp

<div class="rounded-2xl bg-violet-50/50 dark:bg-violet-950/20 border border-violet-200/80 dark:border-violet-900/50 p-4 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <span class="block text-xs font-extrabold text-violet-900 dark:text-violet-200">
                {{ $titulo }} ({{ count($etapas) }})
            </span>
            <span class="block text-[11px] text-slate-600 dark:text-slate-400">
                {{ $descripcion }}
            </span>
        </div>
    </div>

    @if($resumenQuizzesAdmin['total_quizzes'] > 0)
        <div class="rounded-xl bg-fuchsia-50 dark:bg-fuchsia-950/30 border border-fuchsia-200 dark:border-fuchsia-800/70 p-3 text-[11px] text-fuchsia-900 dark:text-fuchsia-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="font-black">Apartado Quiz integrado:</span>
                {{ $resumenQuizzesAdmin['total_quizzes'] }} {{ $resumenQuizzesAdmin['total_quizzes'] === 1 ? 'quiz' : 'quizzes' }} sumados sobre <strong>100 puntos</strong>
                · Puntaje mínimo aprobatorio acumulado: <strong>50 / 100 pts</strong>.
                @if($resumenQuizzesAdmin['suma_pesos_manuales'] > 0 && $resumenQuizzesAdmin['suma_pesos_manuales'] !== 100)
                    <span class="block text-[10px] opacity-85 mt-0.5">
                        Pesos manuales ingresados suman {{ $resumenQuizzesAdmin['suma_pesos_manuales'] }} pts — el sistema reescala automáticamente a 100 pts exactos.
                    </span>
                @endif
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-fuchsia-600 text-white font-black">Mín. 50 / 100 pts</span>
        </div>
    @endif

    @error('etapasMultimedia')
        <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p>
    @enderror

    <div class="space-y-3">
        @forelse($etapas as $idx => $etapa)
            @php
                $etapaId = (string) ($etapa['id'] ?? 'etapa_'.$idx);
                $tipoEtapa = (string) ($etapa['tipo'] ?? 'escrito');
            @endphp
            <div wire:key="etapa-multi-{{ $etapaId }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-4 space-y-3 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-lg bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300 font-black text-[11px]">
                            Etapa {{ $idx + 1 }}
                        </span>
                        <select wire:model.live="etapasMultimedia.{{ $idx }}.tipo"
                                class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-900 dark:text-white">
                            <option value="escrito">Solo Escrito</option>
                            <option value="imagen">Solo Foto / Imagen</option>
                            <option value="video">Solo Video / Link Video</option>
                            <option value="enlace">Solo Enlace / Link</option>
                            <option value="vinculado">Vinculado (Escrito + Foto / Video / Link)</option>
                            <option value="quiz">Quiz / Evaluación (Acumulado 50/100)</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="moverEtapaMultimedia({{ $idx }}, 'arriba')" @disabled($idx === 0)
                                class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 disabled:opacity-40 text-slate-700 dark:text-slate-200 font-bold cursor-pointer" title="Subir bloque" aria-label="Subir bloque {{ $idx + 1 }}">↑</button>
                        <button type="button" wire:click="moverEtapaMultimedia({{ $idx }}, 'abajo')" @disabled($idx === count($etapas) - 1)
                                class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 disabled:opacity-40 text-slate-700 dark:text-slate-200 font-bold cursor-pointer" title="Bajar bloque" aria-label="Bajar bloque {{ $idx + 1 }}">↓</button>
                        <button type="button" wire:click="quitarEtapaMultimedia({{ $idx }})"
                                class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-bold cursor-pointer" title="Quitar bloque" aria-label="Quitar bloque {{ $idx + 1 }}">✕</button>
                    </div>
                </div>

                <div class="space-y-1">
                    <input type="text"
                           wire:model="etapasMultimedia.{{ $idx }}.titulo"
                           placeholder="Título del bloque {{ $idx + 1 }}"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-semibold">
                    @error("etapasMultimedia.{$idx}.titulo") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                @if(in_array($tipoEtapa, ['escrito', 'vinculado'], true))
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="etapa-contenido-{{ $etapaId }}" class="font-bold text-slate-700 dark:text-slate-300">Contenido escrito (Markdown / Texto)</label>
                            <label class="px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 font-bold cursor-pointer hover:bg-sky-100 dark:hover:bg-sky-500/25 transition">
                                <span>Importar .md / .txt</span>
                                <input type="file" wire:model="archivosEtapaEscrito.{{ $etapaId }}" accept=".md,.txt,text/plain,text/markdown" class="hidden">
                            </label>
                        </div>
                        @error("archivosEtapaEscrito.{$etapaId}") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        <textarea id="etapa-contenido-{{ $etapaId }}" rows="4"
                                  wire:model="etapasMultimedia.{{ $idx }}.contenido"
                                  placeholder="Escribe la explicación, pasos, detalles técnicos o bloques de código..."
                                  class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                    </div>
                @endif

                @if(in_array($tipoEtapa, ['imagen', 'vinculado'], true))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-amber-50/40 dark:bg-amber-950/15 border border-amber-200/60 dark:border-amber-900/40">
                        <div class="space-y-1">
                            <label for="etapa-img-file-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">Subir foto / imagen (JPG, PNG, WEBP, GIF — máx. 5 MB)</label>
                            <input id="etapa-img-file-{{ $etapaId }}" type="file" wire:model="archivosEtapaImagen.{{ $etapaId }}" accept="image/jpeg,image/png,image/webp,image/gif"
                                   class="block w-full text-[11px] text-slate-600 dark:text-slate-300 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-amber-100 dark:file:bg-amber-500/20 file:text-amber-800 dark:file:text-amber-200">
                            @error("archivosEtapaImagen.{$etapaId}") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="etapa-img-url-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">O URL / ruta de imagen</label>
                            <input id="etapa-img-url-{{ $etapaId }}" type="text" wire:model="etapasMultimedia.{{ $idx }}.imagen" placeholder="https://... o /storage/..."
                                   class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error("etapasMultimedia.{$idx}.imagen") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <input type="text" wire:model="etapasMultimedia.{{ $idx }}.imagen_leyenda" placeholder="Pie de foto / descripción breve de la imagen (opcional)"
                                   class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                        </div>
                        @if(isset($archivosImagen[$etapaId]) && method_exists($archivosImagen[$etapaId], 'isPreviewable') && $archivosImagen[$etapaId]->isPreviewable())
                            <div class="sm:col-span-2">
                                <img src="{{ $archivosImagen[$etapaId]->temporaryUrl() }}" alt="Vista previa" class="max-h-32 rounded-lg border border-amber-200 dark:border-amber-800 object-contain">
                            </div>
                        @elseif(! empty($etapa['imagen']))
                            <div class="sm:col-span-2">
                                <img src="{{ \App\Models\Leccion::resolverUrlPublica($etapa['imagen']) }}" alt="Imagen guardada" class="max-h-32 rounded-lg border border-amber-200 dark:border-amber-800 object-contain">
                            </div>
                        @endif
                    </div>
                @endif

                @if(in_array($tipoEtapa, ['video', 'vinculado'], true))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-rose-50/40 dark:bg-rose-950/15 border border-rose-200/60 dark:border-rose-900/40">
                        <div class="space-y-1">
                            <label for="etapa-vid-file-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">Subir video (MP4, WEBM, OGG, MOV — máx. 50 MB)</label>
                            <input id="etapa-vid-file-{{ $etapaId }}" type="file" wire:model="archivosEtapaVideo.{{ $etapaId }}" accept="video/mp4,video/webm,video/ogg,video/quicktime"
                                   class="block w-full text-[11px] text-slate-600 dark:text-slate-300 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-rose-100 dark:file:bg-rose-500/20 file:text-rose-800 dark:file:text-rose-200">
                            <p wire:loading wire:target="archivosEtapaVideo.{{ $etapaId }}" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Cargando video...</p>
                            @if(! empty($etapa['video_archivo']) && ! isset($archivosVideo[$etapaId]))
                                <p class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">✓ Video local guardado</p>
                            @endif
                            @error("archivosEtapaVideo.{$etapaId}") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="etapa-vid-url-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">O Link YouTube / Vimeo / Loom / Drive / otra web</label>
                            <input id="etapa-vid-url-{{ $etapaId }}" type="url" wire:model="etapasMultimedia.{{ $idx }}.video_url" placeholder="https://www.youtube.com/watch?v=..."
                                   class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error("etapasMultimedia.{$idx}.video_url") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                @if(in_array($tipoEtapa, ['enlace', 'vinculado'], true))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-emerald-50/40 dark:bg-emerald-950/15 border border-emerald-200/60 dark:border-emerald-900/40">
                        <div class="space-y-1">
                            <label for="etapa-enlace-url-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">Enlace externo o ruta interna</label>
                            <input id="etapa-enlace-url-{{ $etapaId }}" type="text" wire:model="etapasMultimedia.{{ $idx }}.enlace_url" placeholder="https://... o /documentacion/..."
                                   class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error("etapasMultimedia.{$idx}.enlace_url") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="etapa-enlace-txt-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">Texto del botón / enlace (opcional)</label>
                            <input id="etapa-enlace-txt-{{ $etapaId }}" type="text" wire:model="etapasMultimedia.{{ $idx }}.enlace_titulo" placeholder="Ej. Ver documentación / repositorio"
                                   class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error("etapasMultimedia.{$idx}.enlace_titulo") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
                @if($tipoEtapa === 'quiz')
                    @php
                        $pesoQuizActual = $resumenQuizzesAdmin['detalle'][$etapaId]['peso_puntos'] ?? 100;
                        $preguntasQuiz = is_array($etapa['quiz_preguntas'] ?? null) ? $etapa['quiz_preguntas'] : [];
                    @endphp
                    <div class="p-3.5 rounded-xl bg-fuchsia-50/50 dark:bg-fuchsia-950/20 border border-fuchsia-200/80 dark:border-fuchsia-900/60 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-7 space-y-1">
                                <label for="etapa-quiz-ind-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">Indicaciones del Quiz (opcional)</label>
                                <input id="etapa-quiz-ind-{{ $etapaId }}" type="text" wire:model="etapasMultimedia.{{ $idx }}.contenido" placeholder="Ej. Responde correctamente para sumar puntos hacia el mínimo 50/100..."
                                       class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            </div>
                            <div class="sm:col-span-5 space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <label for="etapa-quiz-pts-{{ $etapaId }}" class="block font-bold text-slate-700 dark:text-slate-300">Peso pts (0 = auto)</label>
                                    <span class="text-[10px] font-black text-fuchsia-700 dark:text-fuchsia-300">Vale {{ number_format((float) $pesoQuizActual, 1) }} / 100 pts</span>
                                </div>
                                <input id="etapa-quiz-pts-{{ $etapaId }}" type="number" min="0" max="100" wire:model.live="etapasMultimedia.{{ $idx }}.quiz_puntos"
                                       class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($preguntasQuiz as $pIdx => $preg)
                                <div wire:key="multi-quiz-preg-{{ $etapaId }}-{{ $preg['id'] ?? $pIdx }}" class="rounded-xl bg-white dark:bg-slate-900 border border-fuchsia-200/70 dark:border-slate-800 p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-black text-fuchsia-700 dark:text-fuchsia-300">Pregunta {{ $pIdx + 1 }}</span>
                                        @if(count($preguntasQuiz) > 1)
                                            <button type="button" wire:click="quitarPreguntaEtapaQuiz({{ $idx }}, {{ $pIdx }})"
                                                    class="text-[11px] font-bold text-rose-600 dark:text-rose-400 cursor-pointer">Quitar</button>
                                        @endif
                                    </div>
                                    <input type="text"
                                           wire:model="etapasMultimedia.{{ $idx }}.quiz_preguntas.{{ $pIdx }}.enunciado"
                                           placeholder="Escribe el enunciado de la pregunta..."
                                           class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-semibold">
                                    @error("etapasMultimedia.{$idx}.quiz_preguntas.{$pIdx}.enunciado") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach(($preg['opciones'] ?? ['', '', '', '']) as $oIdx => $opTexto)
                                            <div wire:key="multi-quiz-op-{{ $etapaId }}-{{ $preg['id'] ?? $pIdx }}-{{ $oIdx }}" class="flex items-center gap-2">
                                                <input type="radio"
                                                       wire:model="etapasMultimedia.{{ $idx }}.quiz_preguntas.{{ $pIdx }}.indice_correcto"
                                                       value="{{ $oIdx }}"
                                                       name="quiz_correcta_{{ $etapaId }}_{{ $preg['id'] ?? $pIdx }}"
                                                       class="text-emerald-600 shrink-0"
                                                       aria-label="Marcar opción {{ $oIdx + 1 }} como correcta en pregunta {{ $pIdx + 1 }}"
                                                       title="Marcar como respuesta correcta">
                                                <input type="text"
                                                       wire:model="etapasMultimedia.{{ $idx }}.quiz_preguntas.{{ $pIdx }}.opciones.{{ $oIdx }}"
                                                       placeholder="Opción {{ $oIdx + 1 }}{{ $oIdx < 2 ? ' *' : ' (opcional)' }}"
                                                       class="flex-1 px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                            </div>
                                        @endforeach
                                    </div>
                                    @error("etapasMultimedia.{$idx}.quiz_preguntas.{$pIdx}.indice_correcto") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                            @endforeach

                            <button type="button" wire:click="agregarPreguntaEtapaQuiz({{ $idx }})"
                                    class="px-3 py-1.5 rounded-lg bg-fuchsia-600 hover:bg-fuchsia-500 text-white text-[11px] font-bold cursor-pointer transition">
                                + Agregar pregunta a este Quiz
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-xl bg-white dark:bg-slate-900 border border-dashed border-violet-300 dark:border-violet-800 p-4 text-center text-[11px] text-slate-500 dark:text-slate-400">
                Opcional: usa los botones de abajo para enriquecer esta publicación con <strong>fotos, videos, bloques de texto, enlaces o quizzes evaluables (50/100 pts)</strong>.
            </div>
        @endforelse
    </div>

    <div class="flex flex-wrap items-center gap-2 pt-1">
        <span class="text-[11px] font-extrabold text-violet-800 dark:text-violet-300 mr-1">Añadir bloque:</span>
        <button type="button" wire:click="agregarEtapaMultimedia('escrito')" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-bold transition cursor-pointer">+ Texto / Escrito</button>
        <button type="button" wire:click="agregarEtapaMultimedia('imagen')" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold transition cursor-pointer">+ Foto / Imagen</button>
        <button type="button" wire:click="agregarEtapaMultimedia('video')" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold transition cursor-pointer">+ Video</button>
        <button type="button" wire:click="agregarEtapaMultimedia('enlace')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition cursor-pointer">+ Enlace / Link</button>
        <button type="button" wire:click="agregarEtapaMultimedia('vinculado')" class="px-3 py-1.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold transition cursor-pointer">+ Vinculado (Todo)</button>
        <button type="button" wire:click="agregarEtapaMultimedia('quiz')" class="px-3 py-1.5 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-500 text-white font-bold transition cursor-pointer">+ Quiz (50/100)</button>
    </div>
</div>
