<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="inline-flex flex-wrap p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-fit gap-1">
            @foreach([
                'programas' => 'Programas ('.$programas->count().')',
                'versiones' => 'Versiones',
                'solicitudes' => 'Solicitudes Licencia ('.$solicitudes->total().')',
                'descargas' => 'Auditoría Descargas',
            ] as $clave => $etiqueta)
                <button type="button" wire:key="tab-prog-{{ $clave }}" wire:click="cambiarPestana('{{ $clave }}')"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === $clave ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                    {{ $etiqueta }}
                </button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="search" wire:model.live.debounce.300ms="busqueda" aria-label="Buscar programa o cliente" placeholder="Buscar programa o cliente..."
                   class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
            @if($puedeGestionar && $pestana === 'programas')
                <button type="button" wire:click="abrirModalCrearPrograma" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">
                    + Nuevo programa
                </button>
            @elseif($puedeGestionar && $pestana === 'versiones' && $programaActivo)
                <button type="button" wire:click="abrirModalCrearVersion" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                    + Publicar versión
                </button>
            @endif
        </div>
    </div>

    @if($pestana === 'programas')
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <x-th-ordenable columna="nombre" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Programa</x-th-ordenable>
                            <x-th-ordenable columna="precio_usd" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Acceso / Precio</x-th-ordenable>
                            <th class="px-4 py-3">Versión Actual</th>
                            <x-th-ordenable columna="descargas_totales" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" align="center" class="px-4 py-3">Descargas</x-th-ordenable>
                            <x-th-ordenable columna="estado_id" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($programas as $prog)
                            <tr wire:key="prog-admin-{{ $prog->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $prog->nombre }}</p>
                                        @if($prog->es_producto_estrella) <x-ui.badge color="amber">Estrella</x-ui.badge> @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500">/programas/{{ $prog->slug }} · {{ $prog->categoria }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$prog->tipo_acceso_id->color()">{{ $prog->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                                    @if((float) $prog->precio_usd > 0)
                                        <span class="ml-1 font-bold">${{ number_format((float) $prog->precio_usd, 2) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono">
                                    {{ $prog->versionActual?->numero_version ?? 'Sin versiones' }}
                                    <span class="text-slate-400">({{ $prog->versiones_count }})</span>
                                </td>
                                <td class="px-4 py-3 text-center font-bold">{{ number_format($prog->descargas_totales) }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$prog->estado_id->color()">{{ $prog->estado_id->etiqueta() }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('programas.mostrar', ['slug' => $prog->slug]) }}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold">Ficha ↗</a>
                                    <button type="button" wire:click="verVersionesDe({{ $prog->id }})" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer">Versiones</button>
                                    @if($puedeGestionar)
                                        <button type="button" wire:click="abrirModalEditarPrograma({{ $prog->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold cursor-pointer">Editar</button>
                                        <button type="button" wire:click="eliminarPrograma({{ $prog->id }})" wire:loading.attr="disabled" wire:target="eliminarPrograma({{ $prog->id }})" wire:confirm="¿Eliminar el programa '{{ $prog->nombre }}' y todas sus versiones?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer disabled:opacity-60">Eliminar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No hay programas registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($pestana === 'versiones')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-2 h-fit">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-500">Seleccionar Programa</h3>
                @foreach($programas as $prog)
                    <button type="button" wire:key="sel-prog-{{ $prog->id }}" wire:click="verVersionesDe({{ $prog->id }})"
                            class="w-full text-left px-3 py-2.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $programaActivo?->id === $prog->id ? 'bg-indigo-600 text-white' : 'bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span class="block">{{ $prog->nombre }}</span>
                        <span class="text-[10px] opacity-75">{{ $prog->versiones_count }} versiones</span>
                    </button>
                @endforeach
            </div>

            <div class="lg:col-span-8 space-y-3">
                @if($programaActivo)
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $programaActivo->nombre }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Almacenamiento seguro en disco privado local + verificación SHA-256</p>
                        </div>
                        @if($puedeGestionar)
                            <button type="button" wire:click="abrirModalCrearVersion" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">+ Nueva versión</button>
                        @endif
                    </div>

                    @forelse($versiones as $ver)
                        <div wire:key="ver-admin-{{ $ver->id }}" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-black font-mono text-indigo-600 dark:text-indigo-400">{{ $ver->numero_version }}</span>
                                    @if($ver->es_actual) <x-ui.badge color="emerald">Versión Actual</x-ui.badge> @endif
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $ver->titulo_lanzamiento }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="text-slate-500 dark:text-slate-400">{{ $ver->tamanoFormateado() }} · {{ $ver->descargas }} descargas</span>
                                    @if($puedeGestionar && ! $ver->es_actual)
                                        <button type="button" wire:click="marcarVersionActual({{ $ver->id }})" wire:loading.attr="disabled" wire:target="marcarVersionActual({{ $ver->id }})" class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 font-bold cursor-pointer disabled:opacity-60">Hacer actual</button>
                                    @endif
                                    @if($puedeGestionar)
                                        <button type="button" wire:click="abrirModalEditarVersion({{ $ver->id }})" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Editar</button>
                                        <button type="button" wire:click="eliminarVersion({{ $ver->id }})" wire:loading.attr="disabled" wire:target="eliminarVersion({{ $ver->id }})" wire:confirm="¿Eliminar la versión {{ $ver->numero_version }}?" class="px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 font-semibold cursor-pointer disabled:opacity-60">Eliminar</button>
                                    @endif
                                </div>
                            </div>
                            @if($ver->changelog)
                                <p class="text-xs text-slate-600 dark:text-slate-400 whitespace-pre-line">{{ $ver->changelog }}</p>
                            @endif
                            @if($ver->hash_sha256)
                                <p class="text-[11px] font-mono text-slate-500 break-all">SHA-256: {{ $ver->hash_sha256 }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500">
                            Este programa aún no tiene versiones publicadas.
                        </div>
                    @endforelse
                @endif
            </div>
        </div>
    @elseif($pestana === 'solicitudes')
        <div class="space-y-4">
            <div class="flex justify-end">
                <select wire:model.live="filtroEstadoSolicitud" aria-label="Filtrar solicitudes por estado" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                    <option value="">Todos los estados</option>
                    @foreach($estadosSolicitud as $id => $etiqueta)
                        <option value="{{ $id }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">Solicitante / Empresa</th>
                                <th class="px-4 py-3">Contacto</th>
                                <th class="px-4 py-3">Programa / Plan</th>
                                <x-th-ordenable columna="sol_estado" pagina="pag_solicitudes" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                                <x-th-ordenable columna="sol_fecha" pagina="pag_solicitudes" :orden-columna="$ordenColumna" :orden-direccion="$ordenDireccion" align="right" class="px-4 py-3">Fecha / Gestión</x-th-ordenable>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($solicitudes as $sol)
                                <tr wire:key="sol-admin-{{ $sol->id }}">
                                    <td class="px-4 py-3">
                                        <p class="font-bold">{{ $sol->nombre }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $sol->empresa ?: 'Particular' }} {{ $sol->rif ? '· '.$sol->rif : '' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p>{{ $sol->correo }}</p>
                                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400">{{ $sol->whatsapp }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold">{{ $sol->programa?->nombre }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $sol->plan_solicitado }}</p>
                                        @if($sol->mensaje)
                                            <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400 line-clamp-2">{{ $sol->mensaje }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.badge :color="$sol->estado_solicitud_id->color()">{{ $sol->estado_solicitud_id->etiqueta() }}</x-ui.badge>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                        @if($puedeGestionar)
                                            <button type="button" wire:click="abrirGestionSolicitud({{ $sol->id }})" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-bold cursor-pointer">Atender</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No hay solicitudes de licencia registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($solicitudes->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $solicitudes->links() }}</div>
                @endif
            </div>
        </div>
    @else
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Programa / Versión</th>
                            <th class="px-4 py-3">Usuario</th>
                            <th class="px-4 py-3">Dirección IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($descargas as $desc)
                            <tr wire:key="desc-admin-{{ $desc->id }}">
                                <td class="px-4 py-3 whitespace-nowrap">{{ $desc->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-bold">{{ $desc->programa?->nombre }} <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ $desc->version?->numero_version }}</span></td>
                                <td class="px-4 py-3">{{ $desc->usuario?->nombre ?? 'Visitante público' }}</td>
                                <td class="px-4 py-3 font-mono text-slate-500">{{ $desc->direccion_ip }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">Aún no se registran descargas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($descargas->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $descargas->links() }}</div>
            @endif
        </div>
    @endif

    {{-- Modal Crear / Editar Programa --}}
    @if($mostrarModalPrograma)
        <div role="dialog" aria-modal="true" aria-label="{{ $programaIdEdicion ? 'Editar programa' : 'Nuevo programa distribuible' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalPrograma', false)"
             @keydown.escape.window="$wire.set('mostrarModalPrograma', false)">
            <div class="w-full {{ count($etapasMultimedia) > 0 ? 'max-w-3xl' : 'max-w-2xl' }} rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transition-all">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $programaIdEdicion ? 'Editar programa' : 'Nuevo programa distribuible' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalPrograma', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarPrograma" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Nombre</label>
                            <input type="text" wire:model.live="nombre" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('nombre') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Slug</label>
                            <input type="text" wire:model="slug" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                            @error('slug') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Categoría</label>
                            <input type="text" wire:model="categoria" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('categoria') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Precio licencia (USD)</label>
                            <input type="number" step="0.01" wire:model="precio_usd" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('precio_usd') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Tipo de acceso</label>
                            <select wire:model="tipo_acceso_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                @foreach($tiposAcceso as $id => $etiqueta) <option value="{{ $id }}">{{ $etiqueta }}</option> @endforeach
                            </select>
                            @error('tipo_acceso_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Estado / Visibilidad</label>
                            <div class="flex gap-2">
                                <select wire:model="estado_id" class="w-1/2 px-2 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                    @foreach($estados as $id => $etiqueta) <option value="{{ $id }}">{{ $etiqueta }}</option> @endforeach
                                </select>
                                <select wire:model="visibilidad_id" class="w-1/2 px-2 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                    @foreach($visibilidades as $id => $etiqueta) <option value="{{ $id }}">{{ $etiqueta }}</option> @endforeach
                                </select>
                            </div>
                            @error('estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            @error('visibilidad_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Resumen</label>
                            <textarea rows="2" wire:model="resumen" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                            @error('resumen') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Descripción completa (Markdown)</label>
                            <textarea rows="4" wire:model="descripcion_markdown" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono"></textarea>
                            @error('descripcion_markdown') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Plataformas (coma)</label>
                            <input type="text" wire:model="plataformas_texto" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Requisitos del sistema</label>
                            <input type="text" wire:model="requisitos_sistema" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('requisitos_sistema') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-4 text-slate-700 dark:text-slate-300">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="es_producto_estrella" class="rounded text-indigo-600">
                            <span>Producto estrella en portada (ERP/POS)</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="destacado" class="rounded text-indigo-600">
                            <span>Destacado</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="comentarios_habilitados" class="rounded text-emerald-600">
                            <span>Permitir comentarios</span>
                        </label>
                    </div>

                    <x-admin.constructor-multimedia
                        :etapas="$etapasMultimedia"
                        :archivos-imagen="$archivosEtapaImagen"
                        :archivos-video="$archivosEtapaVideo"
                        titulo="Temario Multimedia del Programa (Capturas, Videos, Guías, Enlaces)"
                        descripcion="Muestra capturas de pantalla, demos en video, manuales escritos o enlaces por etapas." />

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalPrograma', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarPrograma,archivosEtapaImagen,archivosEtapaVideo" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarPrograma,archivosEtapaImagen,archivosEtapaVideo">Guardar programa</span>
                            <span wire:loading wire:target="guardarPrograma,archivosEtapaImagen,archivosEtapaVideo">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Publicar Versión --}}
    @if($mostrarModalVersion)
        <div role="dialog" aria-modal="true" aria-label="Publicar nueva versión"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalVersion', false)"
             @keydown.escape.window="$wire.set('mostrarModalVersion', false)">
            <div class="w-full max-w-lg rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $versionIdEdicion ? 'Editar versión' : 'Publicar nueva versión' }}</h3>
                    <button type="button" wire:click="$set('mostrarModalVersion', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                <form wire:submit="guardarVersion" class="space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Versión (ej. v3.3.0)</label>
                            <input type="text" wire:model="numero_version" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                            @error('numero_version') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label class="block font-bold text-slate-700 dark:text-slate-300">Título lanzamiento</label>
                            <input type="text" wire:model="titulo_lanzamiento" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @error('titulo_lanzamiento') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Changelog / Notas de versión</label>
                        <textarea rows="3" wire:model="changelog" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                        @error('changelog') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">Archivo privado en disco local (SHA-256 automático)</label>
                        <input type="file" wire:model="archivoPaquete" class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 dark:file:bg-emerald-500/20 file:text-emerald-700 dark:file:text-emerald-300">
                        @error('archivoPaquete') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label class="block font-bold text-slate-700 dark:text-slate-300">O URL externa de descarga</label>
                        <input type="url" wire:model="url_externa" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                        @error('url_externa') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <label class="inline-flex items-center gap-2 text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="version_es_actual" class="rounded text-indigo-600">
                        <span>Marcar como versión actual</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalVersion', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarVersion,archivoPaquete" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarVersion,archivoPaquete">{{ $versionIdEdicion ? 'Guardar cambios' : 'Publicar versión' }}</span>
                            <span wire:loading wire:target="guardarVersion,archivoPaquete">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Atender Solicitud de Licencia --}}
    @if($solicitudEditandoId)
        <div role="dialog"
             aria-modal="true"
             aria-label="Gestionar solicitud de licencia"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.cerrarGestionSolicitud()"
             @keydown.escape.window="$wire.cerrarGestionSolicitud()">
            <div class="w-full max-w-md rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Gestionar solicitud de licencia</h3>
                    <button type="button" wire:click="cerrarGestionSolicitud" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>
                @if($solicitudEditando)
                    <div class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-3.5 text-xs space-y-1">
                        <p class="font-bold text-slate-900 dark:text-white">{{ $solicitudEditando->nombre }} @if($solicitudEditando->empresa) · {{ $solicitudEditando->empresa }} @endif</p>
                        <p class="text-slate-500 dark:text-slate-400">{{ $solicitudEditando->correo }} · {{ $solicitudEditando->whatsapp }}</p>
                        <p class="text-indigo-600 dark:text-indigo-400 font-semibold">{{ $solicitudEditando->programa?->nombre }} ({{ $solicitudEditando->plan_solicitado }})</p>
                        @if($solicitudEditando->mensaje)
                            <p class="pt-1.5 mt-1.5 border-t border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $solicitudEditando->mensaje }}</p>
                        @endif
                    </div>
                @endif
                <form wire:submit="guardarSolicitud" class="space-y-3 text-xs">
                    <div class="space-y-1">
                        <label for="solicitud_estado_id" class="block font-bold text-slate-700 dark:text-slate-300">Estado</label>
                        <select id="solicitud_estado_id" wire:model="solicitud_estado_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            @foreach($estadosSolicitud as $id => $etiqueta) <option value="{{ $id }}">{{ $etiqueta }}</option> @endforeach
                        </select>
                        @error('solicitud_estado_id') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label for="solicitud_notas" class="block font-bold text-slate-700 dark:text-slate-300">Notas internas</label>
                        <textarea id="solicitud_notas" rows="3" wire:model="solicitud_notas" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                        @error('solicitud_notas') <p class="text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="cerrarGestionSolicitud" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarSolicitud" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarSolicitud">Guardar</span>
                            <span wire:loading wire:target="guardarSolicitud">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
