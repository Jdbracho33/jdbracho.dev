<div class="space-y-6">
    @php
        $pestanasCursos = [
            'cursos' => 'Cursos ('.$cursos->count().')',
            'temario' => 'Temario / Lecciones',
            'rutas' => 'Rutas ('.$rutas->count().')',
            'categorias' => 'Categorías',
        ];
        if ($esSuperAdmin) {
            $pestanasCursos['certificados'] = 'Certificados ('.$certificados->count().')';
        }
    @endphp
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="inline-flex flex-wrap p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 gap-1 w-fit">
            @foreach($pestanasCursos as $clave => $etiqueta)
                <button type="button" wire:key="tab-cursos-{{ $clave }}" wire:click="cambiarPestana('{{ $clave }}')"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === $clave ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                    {{ $etiqueta }}
                </button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="search" wire:model.live.debounce.300ms="busqueda" aria-label="Buscar curso" placeholder="Buscar curso..."
                   class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
            @if($puedeGestionar && $pestana === 'cursos')
                <button type="button" wire:click="abrirModalCrearCurso" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer transition">+ Nuevo curso</button>
            @elseif($puedeGestionar && $pestana === 'rutas')
                <button type="button" wire:click="abrirModalCrearRuta" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer transition">+ Nueva ruta</button>
            @endif
        </div>
    </div>

    @if($pestana === 'cursos')
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <x-th-ordenable columna="titulo" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Curso</x-th-ordenable>
                            <th class="px-4 py-3">Nivel / Acceso</th>
                            <th class="px-4 py-3 text-center">Módulos / Lecciones</th>
                            <th class="px-4 py-3 text-center">Inscritos / Cert.</th>
                            <x-th-ordenable columna="estado_id" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($cursos as $curso)
                            <tr wire:key="curso-admin-{{ $curso->id }}">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $curso->titulo }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">/cursos/{{ $curso->slug }} · {{ $curso->categoria?->nombre ?? 'General' }}</p>
                                </td>
                                <td class="px-4 py-3 space-x-1">
                                    <x-ui.badge :color="$curso->nivel_id->color()">{{ $curso->nivel_id->etiqueta() }}</x-ui.badge>
                                    <x-ui.badge :color="$curso->tipo_acceso_id->color()">{{ $curso->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-slate-800 dark:text-slate-200">{{ $curso->modulos_count }} / {{ $curso->lecciones_count }}</td>
                                <td class="px-4 py-3 text-center text-slate-700 dark:text-slate-300">{{ $curso->inscripciones_count }} / {{ $curso->certificados_count }}</td>
                                <td class="px-4 py-3"><x-ui.badge :color="$curso->estado_id->color()">{{ $curso->estado_id->etiqueta() }}</x-ui.badge></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Ver ↗</a>
                                    <button type="button" wire:click="gestionarTemario({{ $curso->id }})" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold cursor-pointer">Temario</button>
                                    @if($puedeGestionar)
                                        <button type="button" wire:click="abrirModalEditarCurso({{ $curso->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold cursor-pointer">Editar</button>
                                        <button type="button" wire:click="eliminarCurso({{ $curso->id }})" wire:confirm="¿Eliminar el curso '{{ $curso->titulo }}' y todo su temario?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white font-semibold cursor-pointer">Eliminar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">No hay cursos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($pestana === 'temario')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-2 h-fit">
                <h3 class="text-xs font-black uppercase text-slate-500 dark:text-slate-400">Cursos</h3>
                @foreach(($todosCursosSelect ?? $cursos) as $curso)
                    <button type="button" wire:key="sel-curso-{{ $curso->id }}" wire:click="gestionarTemario({{ $curso->id }})"
                            class="w-full text-left px-3 py-2.5 rounded-xl text-xs font-bold cursor-pointer transition {{ $cursoTemarioId === $curso->id ? 'bg-indigo-600 text-white' : 'bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        {{ $curso->titulo }}
                    </button>
                @endforeach
            </div>

            <div class="lg:col-span-8 space-y-4">
                @if($cursoTemario)
                    @php
                        $totalQuizzesModulo = $cursoTemario->modulos->sum(fn ($m) => $m->evaluaciones->filter(fn ($e) => $e->activa && ($e->preguntas_count ?? 0) > 0)->count());
                        $totalQuizzesEtapa = $cursoTemario->modulos->sum(function ($m) {
                            return $m->lecciones->sum(function ($l) {
                                return is_array($l->etapas_json)
                                    ? count(array_filter($l->etapas_json, static fn ($e) => is_array($e) && ($e['tipo'] ?? '') === 'quiz' && ! empty($e['quiz_preguntas'])))
                                    : 0;
                            });
                        });
                        $totalQuizzesCursoAdmin = $totalQuizzesModulo + $totalQuizzesEtapa;
                        $ptsPorQuizAdmin = $totalQuizzesCursoAdmin > 0 ? round(100 / $totalQuizzesCursoAdmin, 1) : 0;
                    @endphp
                    @if($totalQuizzesCursoAdmin > 0)
                        <div class="rounded-2xl bg-fuchsia-50 dark:bg-fuchsia-950/30 border border-fuchsia-200 dark:border-fuchsia-900/60 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="space-y-0.5 text-fuchsia-950 dark:text-fuchsia-200">
                                <p class="font-black">Apartado de Quizzes del Temario ({{ $totalQuizzesCursoAdmin }} {{ $totalQuizzesCursoAdmin === 1 ? 'quiz integrado' : 'quizzes integrados' }} · sin límite)</p>
                                <p class="text-[11px] opacity-90">
                                    Suma total: <strong>100 puntos</strong> (~{{ number_format($ptsPorQuizAdmin, 1) }} pts c/u) · Puntaje mínimo aprobatorio acumulado: <strong>50 / 100 pts</strong>.
                                </p>
                            </div>
                            <x-ui.badge color="violet">Mínimo 50 / 100 pts</x-ui.badge>
                        </div>
                    @endif
                    @if($puedeGestionar)
                        <form wire:submit="agregarModulo" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" wire:model="nuevoModuloTitulo" required placeholder="Título del nuevo módulo (ej. Módulo 1: Fundamentos)"
                                       class="flex-1 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                                <button type="submit" wire:loading.attr="disabled" wire:target="agregarModulo" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                                    <span wire:loading.remove wire:target="agregarModulo">+ Añadir módulo</span>
                                    <span wire:loading wire:target="agregarModulo">Añadiendo...</span>
                                </button>
                            </div>
                            @error('nuevoModuloTitulo') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </form>
                    @endif

                    @forelse($cursoTemario->modulos as $modulo)
                        <div wire:key="modulo-admin-{{ $modulo->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-3">
                            @if($moduloIdEdicion === $modulo->id && $puedeGestionar)
                                <form wire:submit="guardarEdicionModulo" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-indigo-200 dark:border-indigo-900/60 space-y-2 text-xs">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <input type="text" wire:model="modulo_titulo_edicion" required placeholder="Título del módulo" class="px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                        <input type="text" wire:model="modulo_descripcion_edicion" placeholder="Descripción breve (opcional)" class="px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                    </div>
                                    @error('modulo_titulo_edicion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" wire:click="cancelarEdicionModulo" class="px-3 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold cursor-pointer">Cancelar</button>
                                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarEdicionModulo" class="px-3 py-1 rounded-lg bg-indigo-600 disabled:opacity-60 text-white font-bold cursor-pointer">
                                            <span wire:loading.remove wire:target="guardarEdicionModulo">Guardar módulo</span>
                                            <span wire:loading wire:target="guardarEdicionModulo">Guardando...</span>
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-black text-slate-900 dark:text-white">{{ $modulo->orden }}. {{ $modulo->titulo }}</h4>
                                            @if($modulo->evaluaciones->isNotEmpty())
                                                <x-ui.badge color="violet">
                                                    {{ $modulo->evaluaciones->count() }} {{ $modulo->evaluaciones->count() === 1 ? 'Quiz' : 'Quizzes' }}
                                                </x-ui.badge>
                                            @endif
                                        </div>
                                        @if($modulo->descripcion)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $modulo->descripcion }}</p>
                                        @endif
                                    </div>
                                    @if($puedeGestionar)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button type="button" wire:click="abrirModalEvaluacion({{ $modulo->id }})" class="px-2.5 py-1.5 rounded-xl bg-fuchsia-50 dark:bg-fuchsia-500/15 text-fuchsia-700 dark:text-fuchsia-300 hover:bg-fuchsia-600 hover:text-white text-xs font-bold transition cursor-pointer">
                                                + Agregar Quiz
                                            </button>
                                            <button type="button" wire:click="abrirEditarModulo({{ $modulo->id }})" class="px-2.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-600 hover:text-white text-xs font-semibold transition cursor-pointer">
                                                Editar
                                            </button>
                                            <button type="button" wire:click="eliminarModulo({{ $modulo->id }})" wire:confirm="¿Eliminar el módulo '{{ $modulo->titulo }}' y todas sus lecciones?" class="px-2.5 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white text-xs font-semibold transition cursor-pointer">
                                                Eliminar
                                            </button>
                                            {{-- Menú desplegable con símbolo + para elegir Escrito, Imagen, Video o Archivo por etapas --}}
                                            <div class="relative" x-data="{ menuAbierto: false }" @keydown.escape.window="menuAbierto = false">
                                        <button type="button"
                                                @click="menuAbierto = !menuAbierto"
                                                aria-haspopup="true"
                                                :aria-expanded="menuAbierto.toString()"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                            <span class="w-4 h-4 rounded-full bg-white/20 flex items-center justify-center text-sm leading-none font-black">+</span>
                                            <span>Agregar al temario</span>
                                            <svg class="w-3.5 h-3.5 transition-transform" :class="menuAbierto ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>

                                        <div x-show="menuAbierto"
                                             x-cloak
                                             x-transition
                                             @click.outside="menuAbierto = false"
                                             class="absolute left-0 sm:left-auto sm:right-0 mt-2 w-[min(18rem,calc(100vw-2.5rem))] rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl p-1.5 z-30 space-y-1">
                                            <button type="button"
                                                    @click="menuAbierto = false"
                                                    wire:click="abrirModalLeccion({{ $modulo->id }}, 1)"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-sky-50 dark:hover:bg-sky-500/10 transition flex items-start gap-2.5 cursor-pointer">
                                                <span class="w-7 h-7 rounded-lg bg-sky-100 dark:bg-sky-500/20 text-sky-700 dark:text-sky-300 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Subir Escrito</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Texto Markdown o archivo .md / .txt</span>
                                                </span>
                                            </button>

                                            <button type="button"
                                                    @click="menuAbierto = false"
                                                    wire:click="abrirModalLeccion({{ $modulo->id }}, 2)"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-amber-50 dark:hover:bg-amber-500/10 transition flex items-start gap-2.5 cursor-pointer">
                                                <span class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Subir Foto / Imagen</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">JPG, PNG, WEBP, GIF o pegar link de foto</span>
                                                </span>
                                            </button>

                                            <button type="button"
                                                    @click="menuAbierto = false"
                                                    wire:click="abrirModalLeccion({{ $modulo->id }}, 3)"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-500/10 transition flex items-start gap-2.5 cursor-pointer">
                                                <span class="w-7 h-7 rounded-lg bg-rose-100 dark:bg-rose-500/20 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Subir Video o Link de Video</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">MP4/WEBM o link YouTube, Vimeo, Loom, Drive...</span>
                                                </span>
                                            </button>

                                            <button type="button"
                                                    @click="menuAbierto = false"
                                                    wire:click="abrirModalLeccion({{ $modulo->id }}, 5)"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition flex items-start gap-2.5 cursor-pointer">
                                                <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Agregar Enlace / Link</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Link a sitio web, recurso, repo o video externo</span>
                                                </span>
                                            </button>

                                            <div class="border-t border-slate-100 dark:border-slate-800 my-1"></div>

                                            <button type="button"
                                                    @click="menuAbierto = false"
                                                    wire:click="abrirModalLeccion({{ $modulo->id }}, 4)"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-violet-50 dark:hover:bg-violet-500/10 transition flex items-start gap-2.5 cursor-pointer">
                                                <span class="w-7 h-7 rounded-lg bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Crear archivo completo por etapas</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Vincula escrito, foto, video, enlaces y quiz paso a paso</span>
                                                </span>
                                            </button>

                                            <button type="button"
                                                    @click="menuAbierto = false"
                                                    wire:click="abrirModalEvaluacion({{ $modulo->id }})"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-fuchsia-50 dark:hover:bg-fuchsia-500/10 transition flex items-start gap-2.5 cursor-pointer">
                                                <span class="w-7 h-7 rounded-lg bg-fuchsia-100 dark:bg-fuchsia-500/20 text-fuchsia-700 dark:text-fuchsia-300 flex items-center justify-center shrink-0 font-black text-xs">
                                                    Q
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Apartado Quiz del Módulo</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Suma al puntaje acumulado (mín. 50 / 100 pts)</span>
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                    </div>
                                @endif
                            </div>
                            @endif
                            <ul class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                @forelse($modulo->lecciones as $lec)
                                    @php
                                        $tipoLec = $lec->tipoContenido();
                                        $totalEtapas = is_array($lec->etapas_json) ? count($lec->etapas_json) : 0;
                                    @endphp
                                    <li wire:key="lec-admin-{{ $lec->id }}" class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-slate-800 dark:text-slate-200">
                                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                                            <span>{{ $lec->orden }}. <strong>{{ $lec->titulo }}</strong> <span class="text-slate-500 dark:text-slate-400">({{ $lec->duracion_minutos }} min)</span></span>
                                            <x-ui.badge :color="$tipoLec->color()">
                                                {{ $tipoLec->etiqueta() }}@if($totalEtapas > 0) · {{ $totalEtapas }}@endif
                                            </x-ui.badge>
                                            @if($lec->es_gratuita) <x-ui.badge color="emerald">Gratis</x-ui.badge> @endif
                                            @if(! $lec->publicada) <x-ui.badge color="amber">Borrador</x-ui.badge> @endif
                                        </div>
                                        @if($puedeGestionar)
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button" wire:click="abrirModalEditarLeccion({{ $lec->id }})" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white text-slate-700 dark:text-slate-200 font-semibold transition cursor-pointer">Editar</button>
                                                <button type="button" wire:click="eliminarLeccion({{ $lec->id }})" wire:confirm="¿Eliminar la lección '{{ $lec->titulo }}' del temario?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white font-semibold transition cursor-pointer">Eliminar</button>
                                            </div>
                                        @endif
                                    </li>
                                @empty
                                    <li class="py-3 text-slate-500 dark:text-slate-400">Sin contenido todavía. Pulsa <strong>+ Agregar al temario</strong> para subir un escrito, imagen, video o crear un archivo por etapas.</li>
                                @endforelse
                            </ul>

                            @if($modulo->evaluaciones->isNotEmpty())
                                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
                                    <p class="text-[11px] font-black uppercase tracking-wider text-fuchsia-700 dark:text-fuchsia-300">
                                        Quizzes del Módulo ({{ $modulo->evaluaciones->count() }})
                                    </p>
                                    @foreach($modulo->evaluaciones as $evMod)
                                        <div wire:key="eval-mod-admin-{{ $evMod->id }}" class="px-3 py-2 rounded-xl bg-fuchsia-50/50 dark:bg-fuchsia-950/20 border border-fuchsia-200/70 dark:border-fuchsia-900/50 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                                <span class="font-bold text-slate-900 dark:text-white truncate">{{ $evMod->titulo }}</span>
                                                <x-ui.badge color="violet">{{ $evMod->preguntas_count ?? 0 }} preg.</x-ui.badge>
                                                @if(! $evMod->activa)
                                                    <x-ui.badge color="amber">Inactivo</x-ui.badge>
                                                @endif
                                            </div>
                                            @if($puedeGestionar)
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <button type="button" wire:click="abrirModalEvaluacion({{ $modulo->id }}, {{ $evMod->id }})" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:bg-indigo-600 hover:text-white text-slate-700 dark:text-slate-200 font-semibold transition cursor-pointer">Editar</button>
                                                    <button type="button" wire:click="eliminarEvaluacion({{ $evMod->id }})" wire:confirm="¿Eliminar el quiz '{{ $evMod->titulo }}'?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white font-semibold transition cursor-pointer">Eliminar</button>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                            Agrega el primer módulo arriba para estructurar el temario.
                        </div>
                    @endforelse
                @endif
            </div>
        </div>
    @elseif($pestana === 'rutas')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($rutas as $ruta)
                <div wire:key="ruta-admin-{{ $ruta->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <x-ui.badge :color="$ruta->nivel_id->color()">{{ $ruta->nivel_id->etiqueta() }}</x-ui.badge>
                            <span class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $ruta->cursos_count }} cursos</span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $ruta->nombre }}</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-400">{{ $ruta->descripcion }}</p>
                    </div>
                    @if($puedeGestionar)
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                            <button type="button" wire:click="abrirModalEditarRuta({{ $ruta->id }})" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">Editar</button>
                            <button type="button" wire:click="eliminarRuta({{ $ruta->id }})" wire:confirm="¿Eliminar la ruta '{{ $ruta->nombre }}'?" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white font-semibold transition cursor-pointer">Eliminar</button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="col-span-full rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">No hay rutas de aprendizaje aún.</div>
            @endforelse
        </div>
    @elseif($pestana === 'certificados' && $esSuperAdmin)
        {{-- Área Exclusiva de Super Administrador: Vista Previa de Certificados y Emitidos --}}
        <div class="space-y-6">
            <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                    <div class="space-y-1">
                        <x-ui.badge color="violet">Área de Super Administrador</x-ui.badge>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white">Vista Previa del Certificado Oficial</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Comprueba en tiempo real cómo se ve el diploma con el logo, color de marca y datos del curso antes o después de emitirlo.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full lg:w-auto">
                        <div class="space-y-1">
                            <label for="cert_curso_preview" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300">Curso de muestra</label>
                            <select id="cert_curso_preview" wire:model.live="certificadoCursoPreviewId" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                @forelse(($todosCursosSelect ?? $cursos) as $c)
                                    <option wire:key="opt-cert-curso-{{ $c->id }}" value="{{ $c->id }}">{{ $c->titulo }}</option>
                                @empty
                                    <option value="">Curso de demostración</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="cert_est_preview" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300">Nombre de estudiante (prueba)</label>
                            <input id="cert_est_preview" type="text" wire:model.live.debounce.250ms="certificadoEstudiantePreview" placeholder="Ej. Ana María González" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                        </div>
                    </div>
                </div>

                <div class="max-w-4xl mx-auto">
                    <x-ui.diploma-certificado
                        :config="$configSitio"
                        :nombreEstudiante="trim($certificadoEstudiantePreview) !== '' ? $certificadoEstudiantePreview : 'Estudiante de Ejemplo'"
                        :tituloCurso="$cursoPreviewCertificado?->titulo ?? 'Curso Profesional Full-Stack'"
                        :nombreInstructor="$cursoPreviewCertificado?->instructor?->nombre ?? auth()->user()?->nombre"
                        :nivelCurso="$cursoPreviewCertificado?->nivel_id?->etiqueta() ?? 'Intermedio'"
                        :duracionMinutos="$cursoPreviewCertificado?->duracion_estimada_min ?? 360"
                        :fechaEmision="now()->format('d/m/Y')"
                        codigoVerificacion="00000000-0000-4000-8000-VISTA-PREVIA"
                        :esVistaPrevia="true"
                        tagNombre="h3" />
                </div>
            </div>

            {{-- Certificados Oficiales Emitidos --}}
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Certificados Oficiales Emitidos ({{ $certificados->count() }})</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pulsa “Vista previa” para inspeccionar cualquier certificado emitido sin salir del panel.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">Estudiante</th>
                                <th class="px-4 py-3">Curso</th>
                                <th class="px-4 py-3">Fecha emisión</th>
                                <th class="px-4 py-3">Código UUID</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($certificados as $cert)
                                <tr wire:key="cert-admin-{{ $cert->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $cert->usuario?->nombre ?? 'Usuario eliminado' }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $cert->usuario?->email }}</p>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-200">{{ $cert->curso?->titulo ?? 'Curso' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ $cert->emitido_en?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $cert->codigo_verificacion }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                        <button type="button" wire:click="abrirVistaPreviaCertificado({{ $cert->id }})" class="px-3 py-1 rounded-lg bg-violet-600 hover:bg-violet-500 text-white font-bold cursor-pointer">Vista previa</button>
                                        <a href="{{ route('certificados.pdf', ['codigo' => $cert->codigo_verificacion]) }}" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/30 font-semibold">PDF ↓</a>
                                        <a href="{{ route('certificados.verificar', ['codigo' => $cert->codigo_verificacion]) }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Verificar ↗</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                        Aún no se han emitido certificados oficiales a estudiantes. Usa el simulador de arriba para previsualizar el diploma.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="space-y-4">
            @if($puedeGestionar)
                <form wire:submit="crearCategoria" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" wire:model="nuevaCategoriaNombre" required placeholder="Nombre nueva categoría" class="flex-1 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                        <select wire:model="nuevaCategoriaTipo" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            <option value="cursos">Cursos</option>
                            <option value="blog">Blog</option>
                            <option value="general">General</option>
                        </select>
                        <button type="submit" wire:loading.attr="disabled" wire:target="crearCategoria" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="crearCategoria">Guardar</span>
                            <span wire:loading wire:target="crearCategoria">Guardando...</span>
                        </button>
                    </div>
                    @error('nuevaCategoriaNombre') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    @error('nuevaCategoriaTipo') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </form>
            @endif
            <div class="flex flex-wrap gap-2">
                @forelse($categorias as $cat)
                    <span wire:key="cat-admin-{{ $cat->id }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200">
                        <span>{{ $cat->nombre }} <span class="text-slate-400">({{ $cat->tipo }})</span></span>
                        @if($puedeGestionar)
                            <button type="button" wire:click="eliminarCategoria({{ $cat->id }})" wire:confirm="¿Eliminar la categoría '{{ $cat->nombre }}'?" class="text-rose-500 hover:text-rose-700 font-black cursor-pointer" title="Eliminar categoría" aria-label="Eliminar categoría">&times;</button>
                        @endif
                    </span>
                @empty
                    <p class="text-xs text-slate-500 dark:text-slate-400">No hay categorías registradas todavía.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Modal Curso --}}
    @if($mostrarModalCurso)
        <div role="dialog" aria-modal="true" aria-label="{{ $cursoIdEdicion ? 'Editar curso' : 'Crear curso' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalCurso', false)"
             @keydown.escape.window="$wire.set('mostrarModalCurso', false)">
            <div class="w-full max-w-xl rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $cursoIdEdicion ? 'Editar curso' : 'Crear curso' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalCurso', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarCurso" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Título del curso *</label>
                            <input type="text" wire:model="titulo" required placeholder="Título del curso" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Slug (URL)</label>
                            <input type="text" wire:model="slug" placeholder="slug-del-curso" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono">
                            @error('slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Categoría</label>
                            <select wire:model="categoria_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                <option value="">Sin categoría</option>
                                @foreach($categorias as $cat) <option value="{{ $cat->id }}">{{ $cat->nombre }}</option> @endforeach
                            </select>
                            @error('categoria_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Subtítulo breve</label>
                            <input type="text" wire:model="subtitulo" placeholder="Subtítulo breve" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('subtitulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Nivel</label>
                            <select wire:model="nivel_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($niveles as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('nivel_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Tipo de acceso</label>
                            <select wire:model="tipo_acceso_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($tiposAcceso as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('tipo_acceso_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Estado</label>
                            <select wire:model="estado_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($estados as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                            </select>
                            @error('estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Precio (USD)</label>
                            <input type="number" step="0.01" wire:model="precio_usd" placeholder="Precio USD" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('precio_usd') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Descripción (Markdown)</label>
                            <textarea rows="3" wire:model="descripcion_markdown" placeholder="Descripción Markdown..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                            @error('descripcion_markdown') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="destacado" class="rounded text-indigo-600">
                            <span>Destacar en portada</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="comentarios_habilitados" class="rounded text-emerald-600">
                            <span>Permitir comentarios en este curso</span>
                        </label>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('mostrarModalCurso', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarCurso" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarCurso">Guardar curso</span>
                            <span wire:loading wire:target="guardarCurso">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Lección Multimedia / Por Etapas --}}
    @if($mostrarModalLeccion)
        <div role="dialog" aria-modal="true" aria-label="{{ $leccionIdEdicion ? 'Editar contenido del temario' : 'Nuevo contenido del temario' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalLeccion', false)"
             @keydown.escape.window="$wire.set('mostrarModalLeccion', false)">
            <div class="w-full {{ $leccion_tipo_contenido_id === 4 ? 'max-w-3xl' : 'max-w-xl' }} rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transition-all">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">
                            {{ $leccionIdEdicion ? 'Editar contenido del temario' : 'Nuevo contenido del temario' }}
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Elige subir un escrito, una imagen, un video o construir un archivo completo por etapas vinculadas.
                        </p>
                    </div>
                    <button type="button" wire:click="$set('mostrarModalLeccion', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>

                {{-- Selector rápido de tipo de contenido --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    @foreach($tiposContenidoLeccion as $tipoOp)
                        <button type="button"
                                wire:key="tipo-leccion-btn-{{ $tipoOp->value }}"
                                wire:click="cambiarTipoContenidoLeccion({{ $tipoOp->value }})"
                                class="px-3 py-2 rounded-xl border text-left transition cursor-pointer {{ $leccion_tipo_contenido_id === $tipoOp->value ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                            <span class="block text-xs font-extrabold">{{ $tipoOp->etiqueta() }}</span>
                            <span class="block text-[10px] opacity-80 truncate">
                                @if($tipoOp->value === 1) Markdown / .txt
                                @elseif($tipoOp->value === 2) Subir foto / URL
                                @elseif($tipoOp->value === 3) MP4 / YouTube / más
                                @elseif($tipoOp->value === 5) Link web / recurso
                                @else Paso a paso
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>

                <form wire:submit="guardarLeccion" class="space-y-4 text-xs">
                    {{-- Metadatos básicos de la lección --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-9 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Título de la lección *</label>
                            <input type="text" wire:model="leccion_titulo" required placeholder="Ej. Arquitectura práctica paso a paso" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('leccion_titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-3 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Duración (min)</label>
                            <input type="number" wire:model="leccion_duracion_minutos" min="1" max="600" placeholder="12" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('leccion_duracion_minutos') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-12 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Resumen breve (opcional)</label>
                            <input type="text" wire:model="leccion_resumen" placeholder="Qué aprenderá el estudiante en esta entrega..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                            @error('leccion_resumen') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Panel específico según el tipo elegido --}}
                    @if($leccion_tipo_contenido_id === 1)
                        {{-- MODO 1: ESCRITO --}}
                        <div class="rounded-2xl bg-sky-50/50 dark:bg-sky-950/20 border border-sky-200/80 dark:border-sky-900/50 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-extrabold text-sky-900 dark:text-sky-200">Contenido Escrito (Markdown / Texto)</span>
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-sky-300 dark:border-sky-800 text-sky-700 dark:text-sky-300 font-bold cursor-pointer hover:bg-sky-100 dark:hover:bg-sky-900/40 transition">
                                    <span>Importar archivo .md / .txt</span>
                                    <input type="file" wire:model="archivoEscritoLeccion" accept=".md,.txt,text/plain,text/markdown" class="hidden">
                                </label>
                            </div>
                            @error('archivoEscritoLeccion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            <textarea rows="8" wire:model="leccion_contenido_markdown" placeholder="Redacta aquí el contenido escrito, guías, ejercicios o bloques de código en Markdown..." class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                            @error('leccion_contenido_markdown') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    @elseif($leccion_tipo_contenido_id === 2)
                        {{-- MODO 2: IMAGEN --}}
                        <div class="rounded-2xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-900/50 p-4 space-y-3">
                            <span class="block font-extrabold text-amber-900 dark:text-amber-200">Imagen o Infografía</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Subir desde tu equipo (JPG, PNG, WEBP, GIF — máx. 5 MB)</label>
                                    <input type="file" wire:model="archivoImagenLeccion" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-100 dark:file:bg-amber-500/20 file:text-amber-800 dark:file:text-amber-200">
                                    @error('archivoImagenLeccion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                                <div class="space-y-1">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300">O enlace URL de imagen (opcional)</label>
                                    <input type="url" wire:model="leccion_imagen_url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                    @error('leccion_imagen_url') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            @if($archivoImagenLeccion && method_exists($archivoImagenLeccion, 'isPreviewable') && $archivoImagenLeccion->isPreviewable())
                                <div class="rounded-xl overflow-hidden border border-amber-200 dark:border-amber-800 bg-white dark:bg-slate-950 p-2">
                                    <img src="{{ $archivoImagenLeccion->temporaryUrl() }}" alt="Vista previa" class="max-h-48 mx-auto rounded-lg object-contain">
                                </div>
                            @elseif($leccion_ruta_imagen_actual)
                                <div class="rounded-xl overflow-hidden border border-amber-200 dark:border-amber-800 bg-white dark:bg-slate-950 p-2">
                                    <img src="{{ \App\Models\Leccion::resolverUrlPublica($leccion_ruta_imagen_actual) }}" alt="Imagen actual" class="max-h-48 mx-auto rounded-lg object-contain">
                                </div>
                            @endif
                            <div class="space-y-1">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Explicación / pie de imagen (opcional)</label>
                                <textarea rows="3" wire:model="leccion_contenido_markdown" placeholder="Notas o contexto que acompaña a la imagen..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                            </div>
                        </div>
                    @elseif($leccion_tipo_contenido_id === 3)
                        {{-- MODO 3: VIDEO --}}
                        <div class="rounded-2xl bg-rose-50/50 dark:bg-rose-950/20 border border-rose-200/80 dark:border-rose-900/50 p-4 space-y-3">
                            <span class="block font-extrabold text-rose-900 dark:text-rose-200">Video de la Lección</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Subir archivo de video (MP4, WEBM, OGG, MOV — máx. 50 MB)</label>
                                    <input type="file" wire:model="archivoVideoLeccion" accept="video/mp4,video/webm,video/ogg,video/quicktime" class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rose-100 dark:file:bg-rose-500/20 file:text-rose-800 dark:file:text-rose-200">
                                    <p wire:loading wire:target="archivoVideoLeccion" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Cargando archivo de video...</p>
                                    @if($leccion_ruta_video_actual && ! $archivoVideoLeccion)
                                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">✓ Video local guardado actualmente</p>
                                    @endif
                                    @error('archivoVideoLeccion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                                <div class="space-y-1">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300">O link de YouTube, Vimeo, Loom, Dailymotion, Drive u otra página de videos</label>
                                    <input type="url" wire:model="leccion_url_video" placeholder="https://www.youtube.com/watch?v=... o https://vimeo.com/..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                    @error('leccion_url_video') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div class="space-y-1">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Apuntes y código del video (opcional, Markdown)</label>
                                <textarea rows="4" wire:model="leccion_contenido_markdown" placeholder="Notas, comandos o enlaces complementarios..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                            </div>
                        </div>
                    @elseif($leccion_tipo_contenido_id === 5)
                        {{-- MODO 5: ENLACE / LINK --}}
                        <div class="rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200/80 dark:border-emerald-900/50 p-4 space-y-3">
                            <span class="block font-extrabold text-emerald-900 dark:text-emerald-200">Enlace Externo / Link de Recurso o Video</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300">URL del enlace (http / https) *</label>
                                    <input type="url" wire:model="leccion_enlace_url" required placeholder="https://youtube.com/... o https://docs.ejemplo.com/..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                    @error('leccion_enlace_url') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                                <div class="space-y-1">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Texto del botón / título del enlace</label>
                                    <input type="text" wire:model="leccion_enlace_titulo" placeholder="Ej. Ver documentación oficial / Abrir video" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                    @error('leccion_enlace_titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <p class="text-[11px] text-emerald-800/80 dark:text-emerald-300/80">
                                Si el enlace corresponde a YouTube, Vimeo, Dailymotion, Loom, Google Drive, Streamable, Wistia o Rumble, se incrustará automáticamente en el Aula Virtual junto con el botón de acceso directo.
                            </p>
                            <div class="space-y-1">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Instrucciones o notas adicionales (opcional, Markdown)</label>
                                <textarea rows="4" wire:model="leccion_contenido_markdown" placeholder="Contexto o guía sobre lo que el estudiante debe revisar en el enlace..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                            </div>
                        </div>
                    @else
                        {{-- MODO 4: ARCHIVO COMPLETO POR ETAPAS (VINCULACIÓN + QUIZ) --}}
                        @php $resumenQuizLeccionAdmin = app(\App\Services\ServicioBloquesMultimedia::class)->calcularResumenQuizzes($leccion_etapas); @endphp
                        <div class="rounded-2xl bg-violet-50/50 dark:bg-violet-950/20 border border-violet-200/80 dark:border-violet-900/50 p-4 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="block font-extrabold text-violet-900 dark:text-violet-200">Constructor de Archivo Completo por Etapas ({{ count($leccion_etapas) }})</span>
                                    <span class="block text-[11px] text-slate-600 dark:text-slate-400">Ordena las etapas y combina escritos, imágenes, videos, enlaces y quizzes (acumulado 50/100 pts).</span>
                                </div>
                            </div>

                            @if($resumenQuizLeccionAdmin['total_quizzes'] > 0)
                                <div class="rounded-xl bg-fuchsia-50 dark:bg-fuchsia-950/30 border border-fuchsia-200 dark:border-fuchsia-800/70 p-2.5 text-[11px] text-fuchsia-900 dark:text-fuchsia-200 flex flex-wrap items-center justify-between gap-2">
                                    <span><strong>Quizzes integrados:</strong> {{ $resumenQuizLeccionAdmin['total_quizzes'] }} · Escala total <strong>100 pts</strong> · Mínimo aprobatorio: <strong>50 / 100 pts</strong>.</span>
                                    <span class="px-2 py-0.5 rounded-md bg-fuchsia-600 text-white font-black">Mín. 50/100</span>
                                </div>
                            @endif

                            @error('leccion_etapas') <p class="text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p> @enderror

                            <div class="space-y-3">
                                @forelse($leccion_etapas as $idx => $etapa)
                                    @php $etapaId = $etapa['id']; $tipoEtapa = $etapa['tipo'] ?? 'escrito'; @endphp
                                    <div wire:key="etapa-builder-{{ $etapaId }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-4 space-y-3 shadow-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-lg bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300 font-black text-[11px]">
                                                    Etapa {{ $idx + 1 }}
                                                </span>
                                                <select wire:model.live="leccion_etapas.{{ $idx }}.tipo" class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-900 dark:text-white">
                                                    <option value="escrito">Solo Escrito</option>
                                                    <option value="imagen">Solo Foto / Imagen</option>
                                                    <option value="video">Solo Video / Link Video</option>
                                                    <option value="enlace">Solo Enlace / Link</option>
                                                    <option value="vinculado">Vinculado (Escrito + Foto / Video / Link)</option>
                                                    <option value="quiz">Quiz / Evaluación (Acumulado 50/100)</option>
                                                </select>
                                            </div>
                                            <div class="flex items-center gap-1">
                                                <button type="button" wire:click="moverEtapa({{ $idx }}, 'arriba')" @disabled($idx === 0) class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 disabled:opacity-40 text-slate-700 dark:text-slate-200 font-bold cursor-pointer" title="Subir etapa" aria-label="Subir etapa {{ $idx + 1 }}">↑</button>
                                                <button type="button" wire:click="moverEtapa({{ $idx }}, 'abajo')" @disabled($idx === count($leccion_etapas) - 1) class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 disabled:opacity-40 text-slate-700 dark:text-slate-200 font-bold cursor-pointer" title="Bajar etapa" aria-label="Bajar etapa {{ $idx + 1 }}">↓</button>
                                                <button type="button" wire:click="quitarEtapa({{ $idx }})" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-bold cursor-pointer" title="Quitar etapa" aria-label="Quitar etapa {{ $idx + 1 }}">✕</button>
                                            </div>
                                        </div>

                                        <div class="space-y-1">
                                            <input type="text" wire:model="leccion_etapas.{{ $idx }}.titulo" placeholder="Título de la etapa {{ $idx + 1 }}" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-semibold">
                                            @error("leccion_etapas.{$idx}.titulo") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                        </div>

                                        @if(in_array($tipoEtapa, ['escrito', 'vinculado'], true))
                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <label class="font-bold text-slate-700 dark:text-slate-300">Escrito de la etapa (Markdown)</label>
                                                    <label class="px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 font-bold cursor-pointer">
                                                        <span>Cargar .md / .txt</span>
                                                        <input type="file" wire:model="archivosEtapaEscrito.{{ $etapaId }}" accept=".md,.txt,text/plain,text/markdown" class="hidden">
                                                    </label>
                                                </div>
                                                @error("archivosEtapaEscrito.{$etapaId}") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                <textarea rows="4" wire:model="leccion_etapas.{{ $idx }}.contenido" placeholder="Escribe la explicación, pasos o código de esta etapa..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono"></textarea>
                                            </div>
                                        @endif

                                        @if(in_array($tipoEtapa, ['imagen', 'vinculado'], true))
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-amber-50/40 dark:bg-amber-950/15 border border-amber-200/60 dark:border-amber-900/40">
                                                <div class="space-y-1">
                                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Subir imagen (JPG, PNG, WEBP, GIF)</label>
                                                    <input type="file" wire:model="archivosEtapaImagen.{{ $etapaId }}" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-[11px] text-slate-600 dark:text-slate-300">
                                                    @error("archivosEtapaImagen.{$etapaId}") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                </div>
                                                <div class="space-y-1">
                                                    <label class="block font-bold text-slate-700 dark:text-slate-300">O URL de imagen</label>
                                                    <input type="text" wire:model="leccion_etapas.{{ $idx }}.imagen" placeholder="https://... o ruta cargada" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                                    @error("leccion_etapas.{$idx}.imagen") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <input type="text" wire:model="leccion_etapas.{{ $idx }}.imagen_leyenda" placeholder="Pie de foto / descripción breve de la imagen (opcional)" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                                </div>
                                                @if(isset($archivosEtapaImagen[$etapaId]) && method_exists($archivosEtapaImagen[$etapaId], 'isPreviewable') && $archivosEtapaImagen[$etapaId]->isPreviewable())
                                                    <div class="sm:col-span-2">
                                                        <img src="{{ $archivosEtapaImagen[$etapaId]->temporaryUrl() }}" alt="Vista previa etapa" class="max-h-32 rounded-lg border border-amber-200 dark:border-amber-800 object-contain">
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
                                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Subir video (MP4, WEBM, OGG, MOV)</label>
                                                    <input type="file" wire:model="archivosEtapaVideo.{{ $etapaId }}" accept="video/mp4,video/webm,video/ogg,video/quicktime" class="block w-full text-[11px] text-slate-600 dark:text-slate-300">
                                                    @if(! empty($etapa['video_archivo']) && ! isset($archivosEtapaVideo[$etapaId]))
                                                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">✓ Video local cargado</p>
                                                    @endif
                                                    @error("archivosEtapaVideo.{$etapaId}") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                </div>
                                                <div class="space-y-1">
                                                    <label class="block font-bold text-slate-700 dark:text-slate-300">O Link YouTube / Vimeo / Loom / Drive / otra web</label>
                                                    <input type="url" wire:model="leccion_etapas.{{ $idx }}.video_url" placeholder="https://www.youtube.com/watch?v=..." class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                                    @error("leccion_etapas.{$idx}.video_url") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                </div>
                                            </div>
                                        @endif

                                        @if(in_array($tipoEtapa, ['enlace', 'vinculado'], true))
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-emerald-50/40 dark:bg-emerald-950/15 border border-emerald-200/60 dark:border-emerald-900/40">
                                                <div class="space-y-1">
                                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Enlace externo / Link (http / https)</label>
                                                    <input type="url" wire:model="leccion_etapas.{{ $idx }}.enlace_url" placeholder="https://..." class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                                    @error("leccion_etapas.{$idx}.enlace_url") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                </div>
                                                <div class="space-y-1">
                                                    <label class="block font-bold text-slate-700 dark:text-slate-300">Texto del enlace (opcional)</label>
                                                    <input type="text" wire:model="leccion_etapas.{{ $idx }}.enlace_titulo" placeholder="Ej. Abrir recurso / repositorio" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                                                    @error("leccion_etapas.{$idx}.enlace_titulo") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                </div>
                                            </div>
                                        @endif
                                        @if($tipoEtapa === 'quiz')
                                            @php
                                                $pesoQuizLec = $resumenQuizLeccionAdmin['detalle'][$etapaId]['peso_puntos'] ?? 100;
                                                $pregsQuizLec = is_array($etapa['quiz_preguntas'] ?? null) ? $etapa['quiz_preguntas'] : [];
                                            @endphp
                                            <div class="p-3 rounded-xl bg-fuchsia-50/50 dark:bg-fuchsia-950/20 border border-fuchsia-200/80 dark:border-fuchsia-900/60 space-y-3">
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                                    <div class="sm:col-span-7 space-y-1">
                                                        <label class="block font-bold text-slate-700 dark:text-slate-300">Indicaciones del Quiz (opcional)</label>
                                                        <input type="text" wire:model="leccion_etapas.{{ $idx }}.contenido" placeholder="Ej. Responde para sumar hacia el mínimo de 50/100 pts..." class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                                    </div>
                                                    <div class="sm:col-span-5 space-y-1">
                                                        <div class="flex items-center justify-between gap-1">
                                                            <label class="block font-bold text-slate-700 dark:text-slate-300">Peso pts (0 = auto)</label>
                                                            <span class="text-[10px] font-black text-fuchsia-700 dark:text-fuchsia-300">Vale {{ number_format((float) $pesoQuizLec, 1) }}/100</span>
                                                        </div>
                                                        <input type="number" min="0" max="100" wire:model.live="leccion_etapas.{{ $idx }}.quiz_puntos" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                                    </div>
                                                </div>

                                                <div class="space-y-2">
                                                    @foreach($pregsQuizLec as $pIdx => $preg)
                                                        <div wire:key="lec-quiz-preg-{{ $etapaId }}-{{ $preg['id'] ?? $pIdx }}" class="rounded-xl bg-white dark:bg-slate-900 border border-fuchsia-200/70 dark:border-slate-800 p-3 space-y-2">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="text-[11px] font-black text-fuchsia-700 dark:text-fuchsia-300">Pregunta {{ $pIdx + 1 }}</span>
                                                                @if(count($pregsQuizLec) > 1)
                                                                    <button type="button" wire:click="quitarPreguntaLeccionQuiz({{ $idx }}, {{ $pIdx }})" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 cursor-pointer">Quitar</button>
                                                                @endif
                                                            </div>
                                                            <input type="text" wire:model="leccion_etapas.{{ $idx }}.quiz_preguntas.{{ $pIdx }}.enunciado" placeholder="Enunciado de la pregunta..." class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-semibold">
                                                            @error("leccion_etapas.{$idx}.quiz_preguntas.{$pIdx}.enunciado") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                                @foreach(($preg['opciones'] ?? ['', '', '', '']) as $oIdx => $opTexto)
                                                                    <div wire:key="lec-quiz-op-{{ $etapaId }}-{{ $preg['id'] ?? $pIdx }}-{{ $oIdx }}" class="flex items-center gap-2">
                                                                        <input type="radio" wire:model="leccion_etapas.{{ $idx }}.quiz_preguntas.{{ $pIdx }}.indice_correcto" value="{{ $oIdx }}" name="lec_quiz_ok_{{ $etapaId }}_{{ $preg['id'] ?? $pIdx }}" aria-label="Marcar opción {{ $oIdx + 1 }} como correcta en pregunta {{ $pIdx + 1 }}" title="Marcar como respuesta correcta" class="text-emerald-600 shrink-0">
                                                                        <input type="text" wire:model="leccion_etapas.{{ $idx }}.quiz_preguntas.{{ $pIdx }}.opciones.{{ $oIdx }}" placeholder="Opción {{ $oIdx + 1 }}{{ $oIdx < 2 ? ' *' : ' (opcional)' }}" class="flex-1 px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                            @error("leccion_etapas.{$idx}.quiz_preguntas.{$pIdx}.indice_correcto") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                        </div>
                                                    @endforeach
                                                    <button type="button" wire:click="agregarPreguntaLeccionQuiz({{ $idx }})" class="px-3 py-1.5 rounded-lg bg-fuchsia-600 hover:bg-fuchsia-500 text-white text-[11px] font-bold cursor-pointer">+ Agregar pregunta</button>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-xl bg-white dark:bg-slate-900 border border-dashed border-violet-300 dark:border-violet-800 p-6 text-center text-slate-500 dark:text-slate-400">
                                        Usa los botones <strong>+</strong> de abajo para añadir las etapas del archivo completo.
                                    </div>
                                @endforelse
                            </div>

                            {{-- Barra + para añadir nuevas etapas al archivo completo --}}
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span class="text-[11px] font-extrabold text-violet-800 dark:text-violet-300 mr-1">Añadir etapa:</span>
                                <button type="button" wire:click="agregarEtapa('escrito')" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-bold transition cursor-pointer">+ Escrito</button>
                                <button type="button" wire:click="agregarEtapa('imagen')" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold transition cursor-pointer">+ Foto / Imagen</button>
                                <button type="button" wire:click="agregarEtapa('video')" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold transition cursor-pointer">+ Video</button>
                                <button type="button" wire:click="agregarEtapa('enlace')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition cursor-pointer">+ Enlace / Link</button>
                                <button type="button" wire:click="agregarEtapa('vinculado')" class="px-3 py-1.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold transition cursor-pointer">+ Vinculado</button>
                                <button type="button" wire:click="agregarEtapa('quiz')" class="px-3 py-1.5 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-500 text-white font-bold transition cursor-pointer">+ Quiz (50/100)</button>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-5">
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="leccion_es_gratuita" class="rounded text-indigo-600">
                            <span>Lección de vista previa gratuita</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="leccion_publicada" class="rounded text-emerald-600">
                            <span>Publicada (visible para estudiantes)</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="leccion_comentarios_habilitados" class="rounded text-sky-600">
                            <span>Permitir comentarios en esta lección</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" wire:click="$set('mostrarModalLeccion', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarLeccion,archivoImagenLeccion,archivoVideoLeccion,archivosEtapaImagen,archivosEtapaVideo" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarLeccion,archivoImagenLeccion,archivoVideoLeccion,archivosEtapaImagen,archivosEtapaVideo">
                                {{ $leccionIdEdicion ? 'Actualizar contenido' : 'Guardar en el temario' }}
                            </span>
                            <span wire:loading wire:target="guardarLeccion,archivoImagenLeccion,archivoVideoLeccion,archivosEtapaImagen,archivosEtapaVideo">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Ruta --}}
    @if($mostrarModalRuta)
        <div role="dialog" aria-modal="true" aria-label="{{ $rutaIdEdicion ? 'Editar ruta de aprendizaje' : 'Nueva ruta de aprendizaje' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalRuta', false)"
             @keydown.escape.window="$wire.set('mostrarModalRuta', false)">
            <div class="w-full max-w-lg rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $rutaIdEdicion ? 'Editar ruta de aprendizaje' : 'Nueva ruta de aprendizaje' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalRuta', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarRuta" class="space-y-3 text-xs">
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Nombre de la ruta *</label>
                        <input type="text" wire:model="ruta_nombre" required placeholder="Nombre de la ruta" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400">
                        @error('ruta_nombre') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        @error('ruta_slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Descripción</label>
                        <textarea rows="2" wire:model="ruta_descripcion" placeholder="Descripción" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400"></textarea>
                        @error('ruta_descripcion') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Nivel</label>
                        <select wire:model="ruta_nivel_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @foreach($niveles as $id => $et) <option value="{{ $id }}">{{ $et }}</option> @endforeach
                        </select>
                        @error('ruta_nivel_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1.5 text-slate-700 dark:text-slate-300">
                        <label class="block font-bold">Cursos incluidos:</label>
                        @foreach(($todosCursosSelect ?? $cursos) as $curso)
                            <label wire:key="ruta-curso-chk-{{ $curso->id }}" class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" value="{{ $curso->id }}" wire:model="ruta_cursos_ids" class="rounded text-indigo-600">
                                <span>{{ $curso->titulo }}</span>
                            </label>
                        @endforeach
                        @error('ruta_cursos_ids') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        @error('ruta_cursos_ids.*') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('mostrarModalRuta', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarRuta" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarRuta">{{ $rutaIdEdicion ? 'Guardar ruta' : 'Crear ruta' }}</span>
                            <span wire:loading wire:target="guardarRuta">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Evaluación / Quiz por Módulo --}}
    @if($mostrarModalEvaluacion)
        <div role="dialog" aria-modal="true" aria-label="Evaluación de módulo"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalEvaluacion', false)"
             @keydown.escape.window="$wire.set('mostrarModalEvaluacion', false)">
            <div class="w-full max-w-3xl rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Evaluación / Quiz del Módulo</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Configura preguntas de selección múltiple. Al sumar varios quizzes en el curso, el mínimo aprobatorio acumulado es 50 de 100 puntos.</p>
                    </div>
                    <button type="button" wire:click="$set('mostrarModalEvaluacion', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>

                <form wire:submit="guardarEvaluacion" class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-8 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Título de la evaluación *</label>
                            <input type="text" wire:model="evaluacion_titulo" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('evaluacion_titulo') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-4 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Puntaje mínimo (%)</label>
                            <input type="number" wire:model="evaluacion_puntaje_minimo" min="10" max="100" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        </div>
                        <div class="sm:col-span-12 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Descripción / indicaciones</label>
                            <input type="text" wire:model="evaluacion_descripcion" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-5 text-slate-700 dark:text-slate-300">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="evaluacion_obligatoria" class="rounded text-violet-600">
                            <span>Obligatoria para emitir certificado</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="evaluacion_activa" class="rounded text-emerald-600">
                            <span>Activa en el Aula Virtual</span>
                        </label>
                    </div>

                    <div class="space-y-3">
                        @foreach($evaluacion_preguntas as $pIdx => $preg)
                            <div wire:key="eval-preg-{{ $preg['ui_key'] ?? $preg['id'] ?? $pIdx }}" class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-black text-violet-600 dark:text-violet-400">Pregunta {{ $pIdx + 1 }}</span>
                                    @if(count($evaluacion_preguntas) > 1)
                                        <button type="button" wire:click="quitarPreguntaEvaluacion({{ $pIdx }})" class="text-rose-600 dark:text-rose-400 font-bold cursor-pointer">Quitar</button>
                                    @endif
                                </div>
                                <input type="text" wire:model="evaluacion_preguntas.{{ $pIdx }}.enunciado" required placeholder="Enunciado de la pregunta..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-semibold">
                                @error("evaluacion_preguntas.{$pIdx}.enunciado") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach($preg['opciones'] as $oIdx => $opTexto)
                                        <div wire:key="eval-op-{{ $preg['ui_key'] ?? $preg['id'] ?? $pIdx }}-{{ $oIdx }}" class="flex items-center gap-2">
                                            <input type="radio" wire:model="evaluacion_preguntas.{{ $pIdx }}.indice_correcto" value="{{ $oIdx }}" name="correcta_{{ $preg['ui_key'] ?? $preg['id'] ?? $pIdx }}" aria-label="Marcar opción {{ $oIdx + 1 }} como correcta en pregunta {{ $pIdx + 1 }}" class="text-emerald-600 shrink-0" title="Marcar como respuesta correcta">
                                            <input type="text" wire:model="evaluacion_preguntas.{{ $pIdx }}.opciones.{{ $oIdx }}" placeholder="Opción {{ $oIdx + 1 }}{{ $oIdx < 2 ? ' *' : ' (opcional)' }}" class="flex-1 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                        </div>
                                    @endforeach
                                </div>
                                @error("evaluacion_preguntas.{$pIdx}.indice_correcto") <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <button type="button" wire:click="agregarPreguntaEvaluacion" class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold cursor-pointer">+ Agregar pregunta</button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            @if($evaluacionIdEdicion)
                                <button type="button" wire:click="eliminarEvaluacion({{ $evaluacionIdEdicion }})" wire:confirm="¿Eliminar este quiz del módulo?" class="px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-bold cursor-pointer">
                                    Eliminar quiz
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="$set('mostrarModalEvaluacion', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 font-bold cursor-pointer">Cancelar</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="guardarEvaluacion" class="px-5 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 disabled:opacity-60 text-white font-bold cursor-pointer">
                                <span wire:loading.remove wire:target="guardarEvaluacion">Guardar evaluación</span>
                                <span wire:loading wire:target="guardarEvaluacion">Guardando...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Vista Previa de Certificado Emitido (Super Administrador) --}}
    @if($mostrarModalCertificado && $certificadoModal && $esSuperAdmin)
        <div role="dialog" aria-modal="true" aria-label="Vista previa de certificado emitido"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
             @click.self="$wire.cerrarVistaPreviaCertificado()"
             @keydown.escape.window="$wire.cerrarVistaPreviaCertificado()">
            <div class="w-full max-w-4xl max-h-[92vh] overflow-y-auto space-y-3">
                <div class="flex justify-end">
                    <button type="button"
                            wire:click="cerrarVistaPreviaCertificado"
                            class="px-3.5 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-200 shadow-lg cursor-pointer">
                        Cerrar vista previa &times;
                    </button>
                </div>
                <x-ui.diploma-certificado
                    :config="$configSitio"
                    :nombreEstudiante="$certificadoModal->usuario?->nombre ?? 'Estudiante'"
                    :tituloCurso="$certificadoModal->curso?->titulo ?? 'Curso'"
                    :nombreInstructor="$certificadoModal->curso?->instructor?->nombre"
                    :nivelCurso="$certificadoModal->curso?->nivel_id?->etiqueta()"
                    :duracionMinutos="$certificadoModal->curso?->duracion_estimada_min"
                    :fechaEmision="$certificadoModal->emitido_en?->format('d/m/Y') ?? now()->format('d/m/Y')"
                    :codigoVerificacion="$certificadoModal->codigo_verificacion"
                    tagNombre="h3" />
            </div>
        </div>
    @endif
</div>
