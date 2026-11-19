<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 3500);
        }
     }"
     @alerta.window="mostrarAlerta($event.detail.mensaje, $event.detail.tipo)">

    <!-- Notificación Flotante -->
    <div x-show="notificacion" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-xl shadow-2xl text-white font-medium flex items-center space-x-3 border"
         :class="{
            'bg-emerald-600 border-emerald-500': tipoNotificacion === 'success',
            'bg-rose-600 border-rose-500': tipoNotificacion === 'error',
            'bg-amber-500 border-amber-400': tipoNotificacion === 'warning',
            'bg-blue-600 border-blue-500': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span>⚡</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral de Navegación -->
    <x-barra-lateral moduloActivo="usuarios" />

    <!-- Contenido Principal: Módulo de Usuarios -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        
        <!-- Encabezado del Módulo -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>👥</span>
                    <span>Gestión de Usuarios y Control de Accesos</span>
                </h1>
                <p class="text-xs text-slate-400">Creación de cuentas, asignación de roles y activación en el ERP</p>
            </div>

            <div class="flex items-center space-x-3">
                <!-- ¿Qué significa cada término? (Glosario Usuarios & Roles) -->
                <x-boton-glosario modulo="usuarios" />

                @if($puedeCrearMas)
                    <button type="button" 
                            wire:click="abrirModalCrear"
                            class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                        <span>+</span>
                        <span>CREAR NUEVO USUARIO</span>
                    </button>
                @else
                    <button type="button" 
                            disabled
                            title="Cupo de usuarios completado por licencia. Contacte a su distribuidor."
                            class="px-4 py-2 bg-slate-800 text-slate-500 font-bold rounded-xl text-xs flex items-center space-x-2 border border-slate-700 cursor-not-allowed opacity-75">
                        <span>🔒</span>
                        <span>CUPO LLENO (MÁX {{ $limiteUsuarios }})</span>
                    </button>
                @endif
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">

            <!-- Tarjeta Informativa de Capacidad y Licencia de Usuarios (Master Distribuidor) -->
            <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-slate-950 border {{ !$puedeCrearMas ? 'border-rose-500/50 ring-1 ring-rose-500/30' : ($porcentajeUso >= 80 ? 'border-amber-500/40' : 'border-slate-800') }} rounded-2xl p-4 shadow-xl">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start sm:items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl {{ !$puedeCrearMas ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-indigo-500/20 text-indigo-400 border border-indigo-500/30' }} flex items-center justify-center font-bold text-lg flex-shrink-0">
                            {{ !$puedeCrearMas ? '🚫' : '💼' }}
                        </div>
                        <div>
                            <div class="flex items-center space-x-2 flex-wrap">
                                <span class="text-xs font-bold text-white uppercase tracking-wider">Cupo de Usuarios Activos de la Licencia</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase border {{ strtolower($configLicencia->tipo_licencia ?? $configLicencia->plan_licencia ?? '') === 'ilimitado' || $limiteUsuarios === 0 ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 'bg-indigo-950 text-indigo-300 border-indigo-800' }}">
                                    Plan {{ ucfirst(strtolower($configLicencia->tipo_licencia ?? $configLicencia->plan_licencia ?? 'Profesional')) }}
                                </span>
                                @if(!$puedeCrearMas)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-950 text-rose-300 border border-rose-800 animate-pulse">
                                        ¡Cupo Máximo de Activos Alcanzado!
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                @if($limiteUsuarios === 0)
                                    Su instalación cuenta con <strong class="text-emerald-400">usuarios activos ilimitados</strong> autorizados por el distribuidor.
                                @else
                                    Usuarios Activos: <strong class="text-white">{{ $totalUsuariosActivos }}</strong> / <strong class="text-indigo-300">{{ $limiteUsuarios }}</strong> permitidos por el plan.
                                @endif
                                <span class="mx-1.5 text-slate-600">|</span>
                                Inactivos: <strong class="text-slate-300">{{ $totalUsuariosInactivos }}</strong>
                                @if($totalUsuariosEnfriamiento > 0)
                                    <span class="mx-1.5 text-slate-600">|</span>
                                    <span class="text-sky-300 font-semibold">❄️ En Enfriamiento (10 días): <strong>{{ $totalUsuariosEnfriamiento }}</strong></span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <!-- Métricas y Barra de Progreso de Activos -->
                    <div class="flex items-center space-x-4 min-w-[240px] justify-between md:justify-end">
                        <div class="text-right">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Ocupación Cupo Activo</span>
                            <span class="text-sm font-mono font-black {{ !$puedeCrearMas ? 'text-rose-400' : ($porcentajeUso >= 80 ? 'text-amber-400' : 'text-emerald-400') }}">
                                {{ $limiteUsuarios === 0 ? 'Sin Límite' : $totalUsuariosActivos . ' / ' . $limiteUsuarios . ' (' . $porcentajeUso . '%)' }}
                            </span>
                        </div>
                        @if($limiteUsuarios > 0)
                            <div class="w-24 bg-slate-800 rounded-full h-2 overflow-hidden border border-slate-700">
                                <div class="h-2 rounded-full transition-all duration-500 {{ !$puedeCrearMas ? 'bg-rose-500' : ($porcentajeUso >= 80 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                     style="width: {{ min(100, $porcentajeUso) }}%"></div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Detalle de Política de Licenciamiento y Enfriamiento -->
                <div class="mt-3 pt-2.5 border-t border-slate-800 flex flex-wrap items-center justify-between text-[10px] text-slate-400 gap-2">
                    <div class="flex items-center space-x-1.5">
                        <span class="text-sky-400">🛡️</span>
                        <span><strong>Regla Anti-Fraude:</strong> Al desactivar un usuario, inicia un período de enfriamiento de <strong>10 días continuos</strong> antes de poder reactivarse.</span>
                    </div>
                    <div class="flex items-center space-x-1 text-slate-500">
                        <span>Planes: Mono (5) | Básico (10) | Pyme (20) | Comercial (30) | Corporativo (50) | Ilimitado</span>
                    </div>
                </div>

                @if(!$puedeCrearMas)
                    <div class="mt-3 pt-3 border-t border-rose-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs bg-rose-950/20 -mx-4 -mb-4 p-3 rounded-b-2xl">
                        <div class="flex items-center space-x-2 text-rose-300">
                            <span>⚠️</span>
                            <span>Para activar más usuarios, solicite un aumento de cupo o cambio de plan a su distribuidor:</span>
                        </div>
                        <div class="flex items-center space-x-2 text-[11px] text-slate-300 font-medium">
                            <strong class="text-white">{{ $configLicencia->distribuidor_nombre ?? 'Distribuidor Master' }}</strong>
                            @if(!empty($configLicencia->distribuidor_telefono))
                                <span class="text-emerald-400">
                                    📞 {{ $configLicencia->distribuidor_telefono }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
            
            <!-- Barra de Filtros y Búsqueda -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 shadow-sm">
                <div class="relative w-full max-w-md">
                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por nombre o correo electrónico..."
                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="text-xs text-slate-400">
                    Total Usuarios Registrados: <strong class="text-white">{{ $usuarios->total() }}</strong>
                </div>
            </div>

            <!-- Tabla de Usuarios Registrados -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                <table class="w-full min-w-[750px] text-left border-collapse text-xs">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="py-3 px-4">Usuario</th>
                            <th class="py-3 px-4">Cédula</th>
                            <th class="py-3 px-4">Correo Electrónico</th>
                            <th class="py-3 px-4">Teléfono</th>
                            <th class="py-3 px-4">Rol Asignado</th>
                            <th class="py-3 px-4">Atención y Ventas (Vendedor / Caja)</th>
                            <th class="py-3 px-4 text-center">Estado</th>
                            <th class="py-3 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($usuarios as $u)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-white flex-shrink-0">
                                            {{ substr($u->nombre, 0, 1) }}
                                        </div>
                                        <div>
                                            <strong class="text-white block">{{ $u->nombre }}</strong>
                                            @if($u->email === 'Usuario0@usuario0.com')
                                                <span class="text-[9px] text-amber-400 font-bold uppercase font-mono">👑 Super Administrador</span>
                                            @endif
                                            @if($u->direccion)
                                                <span class="text-[10px] text-slate-500 block truncate max-w-xs">📍 {{ $u->direccion }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-emerald-400 font-mono font-bold">
                                    {{ $u->cedula ?: '—' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300 font-mono">{{ $u->email }}</td>
                                <td class="py-3 px-4 text-slate-300 font-mono">
                                    {{ $u->telefono ?: '—' }}
                                </td>
                                <td class="py-3 px-4">
                                    @php $rol = $u->roles->first(); @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $rol?->nombre === 'Administrador' ? 'bg-amber-950 text-amber-300 border-amber-800' : ($rol?->nombre === 'Super Administrador' ? 'bg-rose-950 text-rose-300 border-rose-800' : 'bg-indigo-950 text-indigo-300 border-indigo-800') }}">
                                        {{ $rol->nombre ?? 'Sin Rol' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-col space-y-1">
                                        @if($u->vendedor)
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-950/80 text-amber-300 border border-amber-800 w-fit" title="Vendedor Registrado">
                                                <span>🏷️</span>
                                                <span>{{ $u->vendedor->codigo }} ({{ number_format($u->vendedor->comision_porcentaje, 1) }}%)</span>
                                            </span>
                                        @endif
                                        @if($u->caja)
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-950/80 text-sky-300 border border-sky-800 w-fit" title="Caja Asignada">
                                                <span>🖥️</span>
                                                <span>{{ $u->caja->nombre }}</span>
                                            </span>
                                        @elseif($u->cajas && $u->cajas->count() > 0)
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-950/80 text-sky-300 border border-sky-800 w-fit" title="Cajas Asignadas">
                                                <span>🖥️</span>
                                                <span>{{ $u->cajas->pluck('nombre')->join(', ') }}</span>
                                            </span>
                                        @endif
                                        @if(!$u->vendedor && !$u->caja && (!$u->cajas || $u->cajas->count() === 0))
                                            <span class="text-slate-600 text-[10px] italic">Sin perfil comercial</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($u->activo)
                                        <button type="button" 
                                                wire:click="alternarEstado({{ $u->id }})"
                                                title="Haga clic para desactivar usuario (iniciará congelamiento de 10 días)"
                                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border transition bg-emerald-950 text-emerald-300 border-emerald-800 hover:border-emerald-500">
                                            ACTIVO
                                        </button>
                                    @elseif($u->estaEnPeriodoDeEnfriamiento())
                                        <button type="button" 
                                                wire:click="alternarEstado({{ $u->id }})"
                                                title="En enfriamiento obligatorio de 10 días. Restan {{ $u->diasRestantesParaReactivar() }} días. Reactivación permitida el {{ $u->fechaDisponibleReactivacion()?->format('d/m/Y h:i A') }}"
                                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border transition bg-sky-950/90 text-sky-300 border-sky-700 hover:border-sky-400 inline-flex items-center space-x-1 shadow-sm">
                                            <span>❄️</span>
                                            <span>CONGELADO ({{ $u->diasRestantesParaReactivar() }}d)</span>
                                        </button>
                                    @else
                                        <button type="button" 
                                                wire:click="alternarEstado({{ $u->id }})"
                                                title="Haga clic para reactivar usuario y asignarle cupo de licencia"
                                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border transition bg-rose-950 text-rose-300 border-rose-800 hover:border-rose-500">
                                            INACTIVO
                                        </button>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center space-x-1.5">
                                        <button type="button" 
                                                wire:click="abrirModalEditar({{ $u->id }})"
                                                class="px-2.5 py-1 bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white rounded-lg text-xs font-semibold border border-slate-700 transition cursor-pointer">
                                            Editar
                                        </button>
                                        <button type="button" 
                                                wire:click="abrirModalPermisos({{ $u->id }})"
                                                title="Configurar excepciones y permisos granulares"
                                                class="px-2 py-1 bg-slate-800 hover:bg-amber-600 text-amber-300 hover:text-slate-950 rounded-lg text-xs font-bold border border-amber-500/30 transition cursor-pointer flex items-center space-x-1">
                                            <span>🛡️</span>
                                            <span>Permisos</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    No se encontraron usuarios coincidentes con la búsqueda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                    {{ $usuarios->links() }}
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL DE CREACIÓN / EDICIÓN DE USUARIO -->
    @if($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>👤</span>
                        <span>{{ $usuarioIdEdicion ? 'Editar Usuario' : 'Crear Nuevo Usuario' }}</span>
                    </h3>
                    <button wire:click="$set('mostrarModal', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarUsuario" class="p-6 space-y-4 text-xs overflow-y-auto">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Cédula de Identidad -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Cédula de Identidad:</label>
                            <input type="text" 
                                   wire:model="cedula" 
                                   wire:blur="buscarPorCedula"
                                   placeholder="Ej: V-28123456"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-emerald-400 font-mono font-bold focus:ring-2 focus:ring-indigo-500">
                            @error('cedula') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>

                        <!-- Nombre Completo -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Nombre Completo: <span class="text-rose-500">*</span></label>
                            <input type="text" 
                                   wire:model="nombre" 
                                   placeholder="Ej: Juan Pérez"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            @error('nombre') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Correo Electrónico -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Correo Electrónico: <span class="text-rose-500">*</span></label>
                            <input type="email" 
                                   wire:model="email" 
                                   placeholder="juan.perez@empresa.com"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            @error('email') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>

                        <!-- Teléfono / WhatsApp -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Teléfono / WhatsApp:</label>
                            <input type="text" 
                                   wire:model="telefono" 
                                   placeholder="Ej: 0414-1234567"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white font-mono focus:ring-2 focus:ring-indigo-500">
                            @error('telefono') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Dirección -->
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Dirección:</label>
                        <textarea wire:model="direccion" 
                                  rows="2"
                                  placeholder="Ej: Calle Principal, Casa #12, Ciudad..."
                                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500"></textarea>
                        @error('direccion') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <!-- Contraseña -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">
                                Contraseña {{ $usuarioIdEdicion ? '(opcional)' : '*' }}:
                            </label>
                            <input type="password" 
                                   wire:model="password" 
                                   placeholder="••••••••"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            @error('password') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>

                        <!-- PIN de Autorización Supervisor -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">
                                PIN Supervisor {{ $usuarioIdEdicion ? '(opcional)' : '' }}:
                            </label>
                            <input type="password" 
                                   wire:model="pin_autorizacion" 
                                   maxlength="6"
                                   placeholder="4-6 dígitos (ej: 1234)"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-amber-300 font-mono tracking-wider focus:ring-2 focus:ring-amber-500">
                            @error('pin_autorizacion') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>

                        <!-- Rol / Cargo -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Rol / Cargo: <span class="text-rose-500">*</span></label>
                            <select wire:model="rol_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                @foreach($roles as $rol)
                                    <option value="{{ $rol->id }}">{{ $rol->nombre }} ({{ $rol->descripcion }})</option>
                                @endforeach
                            </select>
                            @error('rol_id') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>
                    </div>

                    @php
                        $usuarioEdicionModel = $usuarioIdEdicion ? \App\Models\Usuario::find($usuarioIdEdicion) : null;
                        $estaEnfriandoEdicion = $usuarioEdicionModel && $usuarioEdicionModel->estaEnPeriodoDeEnfriamiento();
                    @endphp

                    @if($estaEnfriandoEdicion)
                        <div class="p-3 bg-sky-950/70 border border-sky-800/80 rounded-xl space-y-1">
                            <div class="flex items-center space-x-2 text-sky-300 font-bold text-xs">
                                <span>❄️</span>
                                <span>Período Obligatorio de Enfriamiento Activo (10 Días)</span>
                            </div>
                            <p class="text-[11px] text-sky-200/80">
                                Este usuario fue desactivado el <strong>{{ $usuarioEdicionModel->desactivado_en?->format('d/m/Y h:i A') }}</strong>.
                                Por reglas de control de licencias anti-fraude, <strong>no puede ser reactivado</strong> durante los primeros 10 días continuos (restan <strong>{{ $usuarioEdicionModel->diasRestantesParaReactivar() }} días</strong>, disponible el {{ $usuarioEdicionModel->fechaDisponibleReactivacion()?->format('d/m/Y h:i A') }}).
                            </p>
                        </div>
                    @endif

                    <div class="flex items-center space-x-2 pt-2">
                        <label class="flex items-center space-x-2 {{ $estaEnfriandoEdicion ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }} text-slate-300">
                            <input type="checkbox" 
                                   wire:model="activo" 
                                   {{ $estaEnfriandoEdicion ? 'disabled' : '' }}
                                   class="rounded bg-slate-950 border-slate-800 text-indigo-600 focus:ring-indigo-500">
                            <span>Usuario Activo en el Sistema (Consume Cupo de Licencia)</span>
                        </label>
                    </div>

                    <!-- SECCIÓN: REGISTRO SIMULTÁNEO DE VENDEDOR Y ASIGNACIÓN DE CAJA -->
                    <div class="mt-4 pt-4 border-t border-slate-800 space-y-4">
                        <div class="bg-gradient-to-r from-indigo-950/60 to-slate-900 border border-indigo-900/40 rounded-2xl p-4">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="text-xs font-bold text-indigo-300 uppercase tracking-wider flex items-center space-x-1.5">
                                    <span>💼</span>
                                    <span>Vinculación Comercial al Ingresar a la Empresa</span>
                                </h4>
                                <span class="text-[10px] text-indigo-400/80 bg-indigo-950/80 px-2 py-0.5 rounded-full border border-indigo-800/50">Simultáneo con Usuario</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mb-3">
                                Registre al empleado como vendedor y asígnele su terminal de caja para que tenga su usuario y herramientas activas en el mismo momento de ingresar a la empresa.
                            </p>

                            <!-- Checkbox 1: Registrar como Vendedor -->
                            <div class="p-3 bg-slate-950/70 border border-slate-800/80 rounded-xl space-y-3 mb-3">
                                <label class="flex items-center space-x-2.5 cursor-pointer">
                                    <input type="checkbox" wire:model.live="registrarComoVendedor" class="rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-500">
                                    <span class="font-bold text-amber-400 text-xs">Registrar simultáneamente como Vendedor / Asesor</span>
                                </label>

                                @if($registrarComoVendedor)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800/60 animate-in fade-in duration-150">
                                        <div>
                                            <label class="block font-semibold text-slate-300 mb-1">Código de Vendedor:</label>
                                            <input type="text" wire:model="vendedorCodigo" placeholder="VEN-001" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-amber-400 font-mono font-bold uppercase focus:ring-2 focus:ring-amber-500">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-300 mb-1">% de Comisión por Ventas:</label>
                                            <input type="number" step="0.01" min="0" max="100" wire:model="vendedorComision" placeholder="0.00" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white font-mono focus:ring-2 focus:ring-amber-500">
                                        </div>
                                        <div class="sm:col-span-2 text-[10px] text-slate-400">
                                            ℹ️ El vendedor se vinculará a este usuario y heredará automáticamente su nombre, cédula, teléfono y correo electrónico.
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Checkbox 2: Asignar Caja de Facturación -->
                            <div class="p-3 bg-slate-950/70 border border-slate-800/80 rounded-xl space-y-3">
                                <label class="flex items-center space-x-2.5 cursor-pointer">
                                    <input type="checkbox" wire:model.live="asignarCaja" class="rounded bg-slate-900 border-slate-700 text-sky-500 focus:ring-sky-500">
                                    <span class="font-bold text-sky-400 text-xs">Asignar Caja de Facturación (Terminal de Cobro)</span>
                                </label>

                                @if($asignarCaja)
                                    <div class="space-y-3 pt-2 border-t border-slate-800/60 animate-in fade-in duration-150">
                                        <!-- Selector de Modo: Existente vs Nueva -->
                                        <div class="flex items-center space-x-4 text-[11px]">
                                            <label class="flex items-center space-x-1.5 cursor-pointer text-slate-300">
                                                <input type="radio" wire:model.live="modoCaja" value="existente" class="text-sky-500 focus:ring-sky-500">
                                                <span>Asignar Caja Existente</span>
                                            </label>
                                            <label class="flex items-center space-x-1.5 cursor-pointer text-slate-300">
                                                <input type="radio" wire:model.live="modoCaja" value="nueva" class="text-sky-500 focus:ring-sky-500">
                                                <span>+ Crear Nueva Caja para este Usuario</span>
                                            </label>
                                        </div>

                                        @if($modoCaja === 'existente')
                                            <div>
                                                <label class="block font-semibold text-slate-300 mb-1">Seleccionar Caja de Atención:</label>
                                                <select wire:model="cajaIdAsignada" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500 font-medium">
                                                    @forelse($cajasDisponibles as $cd)
                                                        <option value="{{ $cd->id }}">
                                                            {{ $cd->codigo }} - {{ $cd->nombre }} 
                                                            {{ $cd->usuario ? '(Actual: ' . $cd->usuario->nombre . ')' : '(Libre / Rotativa)' }}
                                                        </option>
                                                    @empty
                                                        <option value="">No hay cajas registradas actualmente</option>
                                                    @endforelse
                                                </select>
                                                <span class="text-[10px] text-slate-500 mt-1 block">Esta caja quedará asignada específicamente a este usuario (modificable en cualquier momento).</span>
                                            </div>
                                        @else
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block font-semibold text-slate-300 mb-1">Código de la Nueva Caja:</label>
                                                    <input type="text" wire:model="nuevaCajaCodigo" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-sky-400 font-mono font-bold uppercase focus:ring-2 focus:ring-sky-500">
                                                </div>
                                                <div>
                                                    <label class="block font-semibold text-slate-300 mb-1">Depósito / Sucursal:</label>
                                                    <select wire:model="nuevaCajaDepositoId" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500">
                                                        @foreach($depositos as $dep)
                                                            <option value="{{ $dep->id }}">{{ $dep->codigo }} - {{ $dep->nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label class="block font-semibold text-slate-300 mb-1">Nombre de la Nueva Caja:</label>
                                                    <input type="text" wire:model="nuevaCajaNombre" placeholder="Ej: Caja 02 - Pasillo Norte" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-sky-500 font-bold">
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex justify-end space-x-3">
                        <button type="button" 
                                wire:click="$set('mostrarModal', false)"
                                class="px-4 py-2 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold">
                            Cancelar
                        </button>

                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/30">
                            {{ $usuarioIdEdicion ? 'Actualizar Usuario' : 'Crear Usuario' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL DE GESTIÓN DE PERMISOS GRANULARES Y EXCEPCIONES -->
    @if($mostrarModalPermisos && $usuarioPermisos)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             x-data
             @keydown.window.escape="$wire.cerrarModalPermisos()">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                <!-- Header -->
                <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border-b border-slate-800 flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center space-x-3">
                        <span class="p-2.5 bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 rounded-2xl text-xl">🛡️</span>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                    Permisos Granulares: {{ $usuarioPermisos->nombre }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 font-mono">
                                    Rol: {{ $usuarioPermisos->roles->first()?->nombre ?? 'Sin Rol' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">
                                Active o revoque permisos específicos por excepción sin modificar el rol base del operador.
                            </p>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="cerrarModalPermisos" 
                            class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">
                        &times;
                    </button>
                </div>

                <!-- Sub-barra de acciones rápidas y leyenda -->
                <div class="px-6 py-3 bg-slate-950/90 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 flex-shrink-0 text-xs">
                    <div class="flex flex-wrap items-center gap-3 text-[11px]">
                        <span class="flex items-center space-x-1.5 text-slate-400">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-600 inline-block"></span>
                            <span>Heredado del Rol</span>
                        </span>
                        <span class="flex items-center space-x-1.5 text-emerald-400 font-bold">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
                            <span>Excepción Concedida</span>
                        </span>
                        <span class="flex items-center space-x-1.5 text-rose-400 font-bold">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
                            <span>Excepción Revocada</span>
                        </span>
                    </div>

                    <button type="button" 
                            wire:click="restablecerPermisosARol"
                            @click="confirm('¿Desea eliminar todas las excepciones individuales y restablecer los permisos al rol base?') || $event.stopImmediatePropagation()"
                            class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-bold rounded-xl border border-slate-700 transition cursor-pointer flex items-center space-x-1.5">
                        <span>↺</span>
                        <span>Restablecer todo a Rol</span>
                    </button>
                </div>

                <!-- Lista de Permisos Agrupados por Módulo -->
                <div class="p-6 overflow-y-auto flex-1 space-y-6">
                    @foreach($permisosAgrupados as $modulo => $permisos)
                        <div class="bg-slate-950/60 border border-slate-800 rounded-2xl p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                <h4 class="text-xs font-black uppercase tracking-wider text-indigo-400 flex items-center space-x-2">
                                    <span>📁</span>
                                    <span>Módulo: {{ $modulo }}</span>
                                </h4>
                                <span class="text-[10px] text-slate-500 font-mono">{{ count($permisos) }} permisos</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach($permisos as $p)
                                    @php
                                        $estado = $permisosExcepciones[$p->id] ?? 'heredado_inactivo';
                                    @endphp
                                    <div class="bg-slate-900 border {{ str_contains($estado, 'concedido') ? 'border-emerald-500/50 bg-emerald-950/10' : (str_contains($estado, 'revocado') ? 'border-rose-500/50 bg-rose-950/10' : 'border-slate-800') }} rounded-xl p-3 flex items-start justify-between gap-3 transition">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-xs font-bold text-white leading-snug">{{ $p->nombre }}</span>
                                                @if($estado === 'concedido')
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                                        + Forzado
                                                    </span>
                                                @elseif($estado === 'revocado')
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                                        - Bloqueado
                                                    </span>
                                                @elseif($estado === 'heredado_activo')
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-slate-800 text-slate-400 border border-slate-700">
                                                        Rol (Activo)
                                                    </span>
                                                @else
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-slate-950 text-slate-500 border border-slate-800">
                                                        Rol (Inactivo)
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-[10px] text-slate-400 mt-0.5 line-clamp-2">{{ $p->descripcion }}</p>
                                            <span class="text-[9px] text-slate-500 font-mono block mt-1">{{ $p->clave }}</span>
                                        </div>

                                        <!-- Botones de Acción de Excepción -->
                                        <div class="flex flex-col space-y-1 flex-shrink-0">
                                            @if($estado !== 'concedido')
                                                <button type="button" 
                                                        wire:click="cambiarExcepcionPermiso({{ $p->id }}, 'conceder')"
                                                        title="Forzar concesión de este permiso por excepción"
                                                        class="px-2 py-1 bg-emerald-950/60 hover:bg-emerald-600 text-emerald-300 hover:text-white rounded text-[10px] font-bold border border-emerald-800/60 transition cursor-pointer">
                                                    Conceder
                                                </button>
                                            @endif
                                            @if($estado !== 'revocado')
                                                <button type="button" 
                                                        wire:click="cambiarExcepcionPermiso({{ $p->id }}, 'revocar')"
                                                        title="Forzar revocación de este permiso para este usuario"
                                                        class="px-2 py-1 bg-rose-950/60 hover:bg-rose-600 text-rose-300 hover:text-white rounded text-[10px] font-bold border border-rose-800/60 transition cursor-pointer">
                                                    Revocar
                                                </button>
                                            @endif
                                            @if(str_contains($estado, 'concedido') || str_contains($estado, 'revocado'))
                                                <button type="button" 
                                                        wire:click="cambiarExcepcionPermiso({{ $p->id }}, 'heredado')"
                                                        title="Restablecer para que herede del rol"
                                                        class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded text-[9px] font-semibold border border-slate-700 transition cursor-pointer">
                                                    Rol
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Footer -->
                <div class="px-6 py-3.5 bg-slate-950 border-t border-slate-800 flex justify-end flex-shrink-0">
                    <button type="button" 
                            wire:click="cerrarModalPermisos" 
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs shadow transition cursor-pointer">
                        Listo / Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
