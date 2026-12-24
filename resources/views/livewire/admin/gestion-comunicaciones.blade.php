<div class="space-y-6">
    {{-- Barra Superior: Estado del Correo de Envío + Pestañas --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge color="violet">Exclusivo Super Administrador</x-ui.badge>
                <x-ui.badge :color="$driverEfectivo === 'smtp' ? 'emerald' : ($driverEfectivo === 'log' ? 'amber' : 'indigo')">
                    Transporte activo: {{ strtoupper($driverEfectivo) }}
                </x-ui.badge>
                @if($trabajosPendientes > 0)
                    <x-ui.badge color="indigo">{{ $trabajosPendientes }} en cola</x-ui.badge>
                @endif
                @if($trabajosFallidos > 0)
                    <x-ui.badge color="rose">{{ $trabajosFallidos }} fallido(s)</x-ui.badge>
                @endif
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-400">
                Remitente activo: <strong class="text-slate-900 dark:text-white">{{ $remitente->name }} &lt;{{ $remitente->address }}&gt;</strong> ·
                <a href="{{ route('admin.configuracion') }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Cambiar correo / SMTP →</a>
            </p>
        </div>

        <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 w-fit gap-1">
            <button type="button" wire:click="cambiarPestana('redactar')"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'redactar' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                Redactar Comunicado
            </button>
            <button type="button" wire:click="cambiarPestana('historial')"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'historial' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                Historial y Cola ({{ $campanas->total() }})
            </button>
        </div>
    </div>

    @if($driverEfectivo === 'log')
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 p-4 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-200">
            <p>
                <strong>Modo simulación (LOG) activo:</strong> los mensajes no saldrán a bandejas reales hasta que actives tu servidor SMTP en Configuración.
            </p>
            <a href="{{ route('admin.configuracion') }}" class="px-3.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-extrabold">Ir a Configuración SMTP</a>
        </div>
    @endif

    @if($resumenUltimoEnvio)
        <div class="rounded-2xl p-4 text-xs font-semibold border {{ $tipoUltimoEnvio === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200' }}">
            {{ $resumenUltimoEnvio }}
        </div>
    @endif

    @if($pestana === 'redactar')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            {{-- Columna Izquierda: Selector de Audiencia, Buscador y Checklist --}}
            <div class="xl:col-span-5 space-y-4">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">1. Audiencia / Destinatarios</h2>
                        <span class="px-3 py-1 rounded-full text-xs font-black {{ $conteoDestinatarios > 0 ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                            {{ $conteoDestinatarios }} destinatario(s)
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        @foreach([
                            'todos' => ['Todos los usuarios', 'Envío general'],
                            'seleccion_manual' => ['Checklist manual', 'Elegir uno a uno'],
                            'rol' => ['Por Rol', 'Grupo por perfil'],
                            'curso' => ['Por Curso LMS', 'Alumnos inscritos'],
                            'premium' => ['Clientes Premium', 'Con licencia'],
                            'sin_verificar' => ['Sin verificar', 'Recordatorio'],
                            'verificados' => ['Solo verificados', 'Correos confirmados'],
                        ] as $clave => [$tituloSeg, $subSeg])
                            <button type="button"
                                    wire:key="seg-btn-{{ $clave }}"
                                    wire:click="$set('segmento', '{{ $clave }}')"
                                    class="p-2.5 rounded-xl border text-left transition cursor-pointer {{ $segmento === $clave ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                                <span class="block font-extrabold">{{ $tituloSeg }}</span>
                                <span class="block text-[10px] opacity-80">{{ $subSeg }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if($segmento === 'rol')
                        <div class="space-y-1">
                            <label for="filtro_rol_seg" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Selecciona el rol destino</label>
                            <select id="filtro_rol_seg" wire:model.live="filtroRolSegmento" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                <option value="">— Selecciona un rol —</option>
                                @foreach($roles as $rol)
                                    <option value="{{ $rol->id }}">{{ $rol->nombre }} ({{ $rol->usuarios_count }} usuarios)</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($segmento === 'curso')
                        <div class="space-y-1">
                            <label for="filtro_curso_seg" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Selecciona el curso (envía a sus inscritos)</label>
                            <select id="filtro_curso_seg" wire:model.live="filtroCursoId" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                <option value="">— Selecciona un curso —</option>
                                @foreach($cursos as $curso)
                                    <option value="{{ $curso->id }}">{{ $curso->titulo }} ({{ $curso->inscripciones_count }} inscritos)</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($segmento !== 'seleccion_manual' && $segmento !== 'sin_verificar' && $segmento !== 'verificados')
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input type="checkbox" wire:model.live="soloVerificados" class="rounded text-indigo-600">
                            <span>Enviar únicamente a usuarios con correo verificado</span>
                        </label>
                    @endif

                    @error('segmento') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p> @enderror

                    {{-- Checklist interactivo + Buscador en tiempo real --}}
                    @if($segmento === 'seleccion_manual')
                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-200">
                                    Buscador y Checklist ({{ $totalSeleccionados }} seleccionados)
                                </span>
                                <div class="flex items-center gap-1.5 text-[11px]">
                                    <button type="button" wire:click="seleccionarTodosFiltrados" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 font-bold cursor-pointer">
                                        + Marcar filtrados
                                    </button>
                                    @if($totalSeleccionados > 0)
                                        <button type="button" wire:click="deseleccionarTodos" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-bold cursor-pointer">
                                            Limpiar
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <input type="search"
                                   wire:model.live.debounce.250ms="busquedaUsuario"
                                   aria-label="Buscar usuario por nombre, correo o título"
                                   placeholder="Buscar usuario por nombre, correo o título..."
                                   class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">

                            <div class="grid grid-cols-2 gap-2">
                                <select wire:model.live="filtroRolChecklist" aria-label="Filtrar destinatarios por rol" class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                    <option value="">Todos los roles</option>
                                    @foreach($roles as $rol)
                                        <option value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                                    @endforeach
                                </select>
                                <select wire:model.live="filtroVerificacionChecklist" aria-label="Filtrar destinatarios por verificación de correo" class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                    <option value="">Verificación: Todas</option>
                                    <option value="verificados">Solo verificados</option>
                                    <option value="sin_verificar">Sin verificar</option>
                                </select>
                            </div>

                            {{-- Chips rápidos de seleccionados --}}
                            @if($chipsSeleccionados->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto p-2 rounded-xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-200/70 dark:border-indigo-900/50">
                                    @foreach($chipsSeleccionados as $chip)
                                        <span wire:key="chip-dest-{{ $chip->id }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-800 text-[11px] font-semibold text-slate-800 dark:text-slate-200">
                                            <span class="truncate max-w-[140px]">{{ $chip->nombre }}</span>
                                            <button type="button" wire:click="quitarSeleccionado({{ $chip->id }})" class="text-rose-500 hover:text-rose-700 font-black cursor-pointer" aria-label="Quitar {{ $chip->nombre }}">&times;</button>
                                        </span>
                                    @endforeach
                                    @if($totalSeleccionados > $chipsSeleccionados->count())
                                        <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 self-center">
                                            +{{ $totalSeleccionados - $chipsSeleccionados->count() }} más
                                        </span>
                                    @endif
                                </div>
                            @endif

                            {{-- Lista Checklist Paginada --}}
                            <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden max-h-[340px] overflow-y-auto">
                                @forelse($usuariosChecklist as $u)
                                    <label wire:key="chk-user-{{ $u->id }}" class="flex items-start gap-3 px-3 py-2.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition cursor-pointer">
                                        <input type="checkbox"
                                               value="{{ $u->id }}"
                                               wire:model.live="usuariosSeleccionadosIds"
                                               class="mt-0.5 rounded border-slate-300 dark:border-slate-700 text-indigo-600 focus:ring-indigo-500">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $u->nombre }}</span>
                                                @if($u->tieneEmailVerificado())
                                                    <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">✓</span>
                                                @else
                                                    <span class="text-[10px] font-semibold text-amber-600 dark:text-amber-400">Sin verificar</span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                                {{ $u->email }} · {{ $u->roles->pluck('nombre')->implode(', ') ?: 'Usuario' }}
                                            </p>
                                        </div>
                                    </label>
                                @empty
                                    <p class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                        No se encontraron usuarios con ese criterio de búsqueda.
                                    </p>
                                @endforelse
                            </div>

                            @if($usuariosChecklist && $usuariosChecklist->hasPages())
                                <div class="pt-1">{{ $usuariosChecklist->links() }}</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Columna Derecha: Redactor de Comunicado + Plantillas + Vista Previa --}}
            <form wire:submit="enviarComunicado"
                  wire:confirm="¿Confirmas el envío de este correo a {{ $conteoDestinatarios }} destinatario(s)?"
                  class="xl:col-span-7 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4 h-fit">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">2. Redactar Mensaje</h2>
                    <button type="button"
                            wire:click="$toggle('mostrarVistaPrevia')"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-indigo-400 cursor-pointer">
                        {{ $mostrarVistaPrevia ? 'Ocultar vista previa' : 'Ver vista previa' }}
                    </button>
                </div>

                {{-- Plantillas rápidas 1 clic --}}
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="font-bold text-slate-500 dark:text-slate-400 mr-1">Plantillas:</span>
                    <button type="button" wire:click="aplicarPlantillaMensaje('novedad_portafolio')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">Novedad Portafolio</button>
                    <button type="button" wire:click="aplicarPlantillaMensaje('nuevo_curso')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">Nuevo Curso</button>
                    <button type="button" wire:click="aplicarPlantillaMensaje('nueva_version')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">Nueva Versión</button>
                    <button type="button" wire:click="aplicarPlantillaMensaje('recordatorio_verificacion')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">Recordar Verificación</button>
                    <button type="button" wire:click="aplicarPlantillaMensaje('anuncio_general')" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-semibold transition cursor-pointer">Anuncio General</button>
                </div>

                <div class="space-y-1">
                    <label for="com_asunto" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Asunto del correo *</label>
                    <input id="com_asunto" type="text" wire:model="asunto" required placeholder="Ej. Hola {nombre}, conoce las novedades de {marca}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                    @error('asunto') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="com_cuerpo" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Contenido del mensaje (Markdown seguro) *</label>
                        <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">Variables: {nombre} · {email} · {marca}</span>
                    </div>
                    <textarea id="com_cuerpo" rows="8" wire:model="contenido_markdown" required placeholder="Hola **{nombre}**,&#10;&#10;Te escribimos desde **{marca}** para compartirte..."
                              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono"></textarea>
                    @error('contenido_markdown') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="com_cta_texto" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Texto del botón CTA (opcional)</label>
                        <input id="com_cta_texto" type="text" wire:model="cta_texto" placeholder="Ej. Ver nuevo proyecto"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                        @error('cta_texto') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label for="com_cta_url" class="block text-xs font-bold text-slate-700 dark:text-slate-300">URL del botón CTA (https://... o /ruta)</label>
                        <input id="com_cta_url" type="text" wire:model="cta_url" placeholder="/portafolio o https://..."
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                        @error('cta_url') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if($mostrarVistaPrevia)
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50 dark:bg-slate-950">
                        <div class="px-5 py-4 text-white" style="background-color: {{ $config->colorPrimarioSeguro() }}">
                            <p class="text-[10px] uppercase tracking-widest opacity-80">{{ $config->nombre_marca }} · Vista Previa</p>
                            <p class="text-base font-black mt-0.5">{{ $asunto ?: 'Asunto de ejemplo' }}</p>
                        </div>
                        <div class="p-5 bg-white dark:bg-slate-900 space-y-4">
                            <div class="contenido-prose text-xs text-slate-800 dark:text-slate-200">{!! $htmlPreview !!}</div>
                            @if(trim($cta_texto) !== '' && trim($cta_url) !== '')
                                <div>
                                    <span class="inline-block px-4 py-2 rounded-xl text-white text-xs font-bold" style="background-color: {{ $config->colorPrimarioSeguro() }}">{{ $cta_texto }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700 dark:text-slate-300">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" wire:model="modoEnvio" value="cola" class="text-indigo-600">
                            <span>En cola (segundo plano)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" wire:model="modoEnvio" value="inmediato" class="text-emerald-600">
                            <span>Inmediato (≤ 25 usuarios)</span>
                        </label>
                    </div>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="enviarComunicado"
                            @disabled($conteoDestinatarios === 0)
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                        <span wire:loading.remove wire:target="enviarComunicado">Enviar a {{ $conteoDestinatarios }} usuario(s) →</span>
                        <span wire:loading wire:target="enviarComunicado">Despachando correos...</span>
                    </button>
                </div>
            </form>
        </div>
    @else
        {{-- Pestaña 2: Historial de Campañas + Monitor de Cola --}}
        <div class="space-y-4">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-4">
                    <span>Correos en cola pendientes: <strong class="text-indigo-600 dark:text-indigo-400">{{ $trabajosPendientes }}</strong></span>
                    <span>Trabajos fallidos: <strong class="text-rose-600 dark:text-rose-400">{{ $trabajosFallidos }}</strong></span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($trabajosFallidos > 0)
                        <button type="button" wire:click="reintentarFallidos" wire:confirm="¿Reencolar todos los trabajos fallidos?" wire:loading.attr="disabled" wire:target="reintentarFallidos" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-white font-bold cursor-pointer">
                            Reintentar fallidos
                        </button>
                    @endif
                    <button type="button" wire:click="procesarColaAhora" wire:loading.attr="disabled" wire:target="procesarColaAhora"
                            class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-bold cursor-pointer">
                        <span wire:loading.remove wire:target="procesarColaAhora">Procesar cola ahora</span>
                        <span wire:loading wire:target="procesarColaAhora">Procesando...</span>
                    </button>
                </div>
            </div>

            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <x-th-ordenable columna="enviado_en" pagina="pag_campanas" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Fecha</x-th-ordenable>
                                <x-th-ordenable columna="asunto" pagina="pag_campanas" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Asunto / Segmento</x-th-ordenable>
                                <x-th-ordenable columna="total_destinatarios" pagina="pag_campanas" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" align="center" class="px-4 py-3">Destinatarios</x-th-ordenable>
                                <x-th-ordenable columna="estado" pagina="pag_campanas" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                                <th class="px-4 py-3 text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($campanas as $camp)
                                <tr wire:key="camp-row-{{ $camp->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-400">
                                        {{ $camp->enviado_en?->format('d/m/Y H:i') ?? $camp->created_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $camp->asunto }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $camp->etiquetaSegmento() }} · por {{ $camp->autor?->nombre ?? 'Super Admin' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="font-bold text-slate-900 dark:text-white">{{ $camp->enviados_count }}/{{ $camp->total_destinatarios }}</span>
                                        @if($camp->fallidos_count > 0)
                                            <span class="block text-[10px] text-rose-600 dark:text-rose-400">{{ $camp->fallidos_count }} fallido(s)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.badge :color="$camp->colorEstado()">{{ ucfirst($camp->estado) }}</x-ui.badge>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" wire:click="cargarCampanaEnRedactor({{ $camp->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 font-bold cursor-pointer">
                                            Reutilizar
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                        Aún no se han enviado comunicados masivos desde el Centro de Comunicaciones.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($campanas->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $campanas->links() }}</div>
                @endif
            </div>
        </div>
    @endif
</div>
