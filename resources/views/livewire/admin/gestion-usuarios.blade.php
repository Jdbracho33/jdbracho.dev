<div class="space-y-6">
    {{-- Pestañas + Acción Principal --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="inline-flex p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-fit">
            <button type="button"
                    wire:click="cambiarPestana('usuarios')"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'usuarios' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                Usuarios ({{ $usuarios->total() }})
            </button>
            <button type="button"
                    wire:click="cambiarPestana('roles')"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $pestana === 'roles' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                Roles y Matriz de Permisos ({{ $roles->count() }})
            </button>
        </div>

        @if($pestana === 'usuarios' && $puedeGestionarUsuarios)
            <button type="button"
                    wire:click="abrirModalCrear"
                    class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                + Nuevo usuario
            </button>
        @endif
    </div>

    @if($pestana === 'usuarios')
        {{-- Filtros --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2">
                <input type="search"
                       wire:model.live.debounce.300ms="busqueda"
                       aria-label="Buscar usuarios por nombre, correo o título profesional"
                       placeholder="Buscar por nombre, correo o título profesional..."
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <select wire:model.live="filtroRol"
                        aria-label="Filtrar por rol"
                        class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                    <option value="">Todos los roles</option>
                    @foreach($roles as $rol)
                        <option wire:key="opt-filtro-rol-{{ $rol->id }}" value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select wire:model.live="filtroEstado"
                        aria-label="Filtrar por estado"
                        class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                    <option value="">Todos los estados</option>
                    <option value="activos">Solo activos</option>
                    <option value="inactivos">Solo inactivos</option>
                </select>
            </div>
        </div>

        {{-- Tabla de Usuarios --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <x-th-ordenable columna="nombre" :ordenColumna="$ordenColumna" :ordenDireccion="$ordenDireccion" class="px-4 py-3">Nombre</x-th-ordenable>
                            <x-th-ordenable columna="email" :ordenColumna="$ordenColumna" :ordenDireccion="$ordenDireccion" class="px-4 py-3">Correo</x-th-ordenable>
                            <th class="px-4 py-3 uppercase font-semibold tracking-wider">Rol</th>
                            <x-th-ordenable columna="activo" :ordenColumna="$ordenColumna" :ordenDireccion="$ordenDireccion" class="px-4 py-3">Estado</x-th-ordenable>
                            <th class="px-4 py-3 text-right uppercase font-semibold tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($usuarios as $item)
                            <tr wire:key="usuario-admin-{{ $item->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-lg bg-indigo-600/10 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 font-bold text-[11px] flex items-center justify-center shrink-0">
                                            {{ $item->iniciales() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-900 dark:text-white truncate">{{ $item->nombre }}</p>
                                            @if($item->titulo_profesional)
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $item->titulo_profesional }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $item->email }}</td>
                                <td class="px-4 py-3">
                                    @foreach($item->roles as $rol)
                                        <span wire:key="usr-{{ $item->id }}-rol-{{ $rol->id }}"><x-ui.badge color="indigo">{{ $rol->nombre }}</x-ui.badge></span>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$item->activo ? 'emerald' : 'rose'">
                                        {{ $item->activo ? 'Activo' : 'Inactivo' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    @if($puedeGestionarUsuarios)
                                        <button type="button"
                                                wire:click="abrirModalEditar({{ $item->id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-600 hover:text-white text-[11px] font-semibold transition cursor-pointer">
                                            Editar
                                        </button>
                                        @if($item->id !== auth()->id())
                                            <button type="button"
                                                    wire:click="alternarEstadoUsuario({{ $item->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="alternarEstadoUsuario({{ $item->id }})"
                                                    wire:confirm="{{ $item->activo ? '¿Suspender el acceso del usuario '.$item->nombre.'?' : '¿Reactivar el acceso del usuario '.$item->nombre.'?' }}"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition cursor-pointer disabled:opacity-60 {{ $item->activo ? 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white' : 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-600 hover:text-white' }}">
                                                {{ $item->activo ? 'Suspender' : 'Activar' }}
                                            </button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No se encontraron usuarios con los criterios aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($usuarios->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $usuarios->links() }}
                </div>
            @endif
        </div>
    @else
        {{-- Matriz de Roles y Permisos --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-3 h-fit">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Roles del Sistema</h3>
                @foreach($roles as $rol)
                    <button type="button"
                            wire:key="rol-item-{{ $rol->id }}"
                            wire:click="seleccionarRol({{ $rol->id }})"
                            class="w-full text-left p-3.5 rounded-xl border transition cursor-pointer {{ $rolSeleccionadoId === $rol->id ? 'bg-indigo-50 dark:bg-indigo-500/15 border-indigo-400 dark:border-indigo-500' : 'bg-slate-50 dark:bg-slate-950 border-slate-200 dark:border-slate-800 hover:border-indigo-300' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $rol->nombre }}</span>
                            <x-ui.badge color="slate">{{ $rol->usuarios_count }} usr</x-ui.badge>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">{{ $rol->descripcion }}</p>
                    </button>
                @endforeach
            </div>

            <div class="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-5">
                @if($rolActivo)
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Permisos de {{ $rolActivo->nombre }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $rolActivo->descripcion }}</p>
                        </div>
                        @if($puedeGestionarRoles && $rolActivo->clave !== \App\Models\Rol::CLAVE_SUPER_ADMIN)
                            <button type="button"
                                    wire:click="guardarPermisosRol"
                                    wire:loading.attr="disabled"
                                    wire:target="guardarPermisosRol"
                                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                                <span wire:loading.remove wire:target="guardarPermisosRol">Guardar permisos</span>
                                <span wire:loading wire:target="guardarPermisosRol">Guardando...</span>
                            </button>
                        @endif
                    </div>

                    @if($rolActivo->clave === \App\Models\Rol::CLAVE_SUPER_ADMIN)
                        <div class="rounded-xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 p-4 text-xs text-indigo-800 dark:text-indigo-200">
                            El rol <strong>Super Administrador</strong> posee acceso completo e irrevocable a todos los módulos del sistema.
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($permisosAgrupados as $modulo => $lista)
                            <div wire:key="mod-perm-{{ $modulo }}" class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-indigo-600 dark:text-indigo-400">{{ $modulo }}</h4>
                                @foreach($lista as $permiso)
                                    <label wire:key="perm-{{ $permiso->id }}" class="flex items-start gap-2.5 text-xs cursor-pointer">
                                        <input type="checkbox"
                                               value="{{ $permiso->id }}"
                                               wire:model="permisosRolSeleccionado"
                                               @disabled(! $puedeGestionarRoles || $rolActivo->clave === \App\Models\Rol::CLAVE_SUPER_ADMIN)
                                               class="mt-0.5 rounded border-slate-300 dark:border-slate-700 text-indigo-600 focus:ring-indigo-500">
                                        <span>
                                            <span class="block font-semibold text-slate-900 dark:text-slate-100">{{ $permiso->nombre }}</span>
                                            <span class="block text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ $permiso->clave }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Modal Crear / Editar Usuario --}}
    @if($mostrarModalUsuario)
        <div role="dialog" aria-modal="true" aria-label="{{ $usuarioIdEdicion ? 'Editar usuario' : 'Crear nuevo usuario' }}"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
             @click.self="$wire.set('mostrarModalUsuario', false)"
             @keydown.escape.window="$wire.set('mostrarModalUsuario', false)">
            <div class="w-full max-w-lg rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">
                        {{ $usuarioIdEdicion ? 'Editar usuario' : 'Crear nuevo usuario' }}
                    </h3>
                    <button type="button" wire:click="$set('mostrarModalUsuario', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-lg cursor-pointer" aria-label="Cerrar modal">&times;</button>
                </div>

                <form wire:submit="guardarUsuario" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2 space-y-1">
                            <label for="usr_nombre" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nombre completo</label>
                            <input id="usr_nombre" type="text" wire:model="nombre" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('nombre') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="usr_email" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Correo electrónico</label>
                            <input id="usr_email" type="email" wire:model="email" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('email') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="usr_rol_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Rol asignado</label>
                            <select id="usr_rol_id" wire:model="rol_id" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                @foreach($roles as $rol)
                                    <option wire:key="opt-modal-rol-{{ $rol->id }}" value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                                @endforeach
                            </select>
                            @error('rol_id') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="usr_telefono" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Teléfono</label>
                            <input id="usr_telefono" type="text" wire:model="telefono" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('telefono') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="usr_titulo_profesional" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Título profesional</label>
                            <input id="usr_titulo_profesional" type="text" wire:model="titulo_profesional" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('titulo_profesional') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 space-y-1">
                            <label for="usr_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $usuarioIdEdicion ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' }}
                            </label>
                            <input id="usr_password" type="password" wire:model="password" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('password') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" wire:model="activo" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Cuenta activa</span>
                        </label>
                        @if(! $usuarioIdEdicion)
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" wire:model="enviar_bienvenida" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>Enviar correo de bienvenida con enlace de acceso</span>
                            </label>
                        @endif
                    </div>
                    @error('activo') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('mostrarModalUsuario', false)" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarUsuario" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold cursor-pointer transition">
                            <span wire:loading.remove wire:target="guardarUsuario">Guardar usuario</span>
                            <span wire:loading wire:target="guardarUsuario">Guardando...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
