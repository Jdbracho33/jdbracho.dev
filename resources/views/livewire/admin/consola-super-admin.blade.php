<div class="h-screen flex bg-slate-950 font-sans text-slate-100 overflow-hidden selection:bg-emerald-500 selection:text-black"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 3500);
        },
        copiarLlave(llave) {
            navigator.clipboard.writeText(llave);
            this.mostrarAlerta('Llave de licencia copiada al portapapeles', 'success');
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

    <!-- Barra Lateral de Navegación ERP -->
    <x-barra-lateral moduloActivo="carpetas" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">

        <!-- Barra Superior de la Consola Maestra -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-30 shadow-2xl">
        <div class="flex items-center space-x-3">
            <span class="p-2.5 bg-emerald-500/10 border border-emerald-500/30 rounded-xl text-emerald-400 font-mono text-xl font-black">
                MASTER
            </span>
            <div>
                <h1 class="text-base font-black text-white flex items-center space-x-2">
                    <span>Consola Master del Distribuidor y Super Administrador</span>
                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-amber-500/10 text-amber-400 border border-amber-500/20">Control Supremo de Licencias</span>
                </h1>
                <p class="text-xs text-slate-400">Gestión de cupos de usuarios, vigencia, feature flags de módulos, kill-switch y marca blanca</p>
            </div>
        </div>

        <div class="flex items-center space-x-3">
            <x-boton-glosario modulo="superadmin" />

            <button type="button" 
                    wire:click="ejecutarAuditoriaIntegridad"
                    wire:loading.attr="disabled"
                    class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl border border-indigo-500 transition flex items-center space-x-1.5 shadow-sm cursor-pointer">
                <span wire:loading.remove wire:target="ejecutarAuditoriaIntegridad">🔍</span>
                <span wire:loading wire:target="ejecutarAuditoriaIntegridad">⏳</span>
                <span>Auditar Integridad ERP</span>
            </button>

            <button type="button" 
                    wire:click="limpiarCacheSistema"
                    class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold rounded-xl border border-slate-700 transition flex items-center space-x-1.5 shadow-sm">
                <span>🧹</span>
                <span>Limpiar Caché</span>
            </button>

            <a href="{{ route('admin.carpetas') }}" 
               class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition flex items-center space-x-1.5 shadow-lg shadow-indigo-600/30">
                <span>📂</span>
                <span>Ir al ERP Normal</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" 
                        class="px-3.5 py-2 bg-rose-950 hover:bg-rose-900 text-rose-300 text-xs font-bold rounded-xl border border-rose-800 transition flex items-center space-x-1.5">
                    <span>🚪</span>
                    <span>Cerrar Sesión</span>
                </button>
            </form>
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="p-6 space-y-6">
        
        <!-- ======================================================== -->
        <!-- 1. INTERRUPTOR MAESTRO (KILL-SWITCH): SUSPENSIÓN INMEDIATA -->
        <!-- ======================================================== -->
        <div class="rounded-3xl p-6 border shadow-2xl transition-all duration-300 {{ $sistemaActivo ? 'bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950/40 border-emerald-500/40' : 'bg-gradient-to-br from-slate-900 via-slate-900 to-rose-950/60 border-rose-500/60' }}">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1.5 max-w-2xl">
                    <div class="flex items-center space-x-2">
                        <span class="w-3 h-3 rounded-full {{ $sistemaActivo ? 'bg-emerald-400 animate-ping' : 'bg-rose-500 animate-pulse' }}"></span>
                        <span class="text-xs font-black uppercase tracking-widest font-mono {{ $sistemaActivo ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $sistemaActivo ? 'ESTADO: LICENCIA Y SOFTWARE OPERATIVO' : 'ESTADO: SOFTWARE SUSPENDIDO / BLOQUEADO POR EL DISTRIBUIDOR' }}
                        </span>
                    </div>
                    <h2 class="text-xl font-black text-white">
                        {{ $sistemaActivo ? 'El programa se encuentra habilitado para el cliente y sus usuarios' : 'El acceso al programa está completamente restringido para el cliente' }}
                    </h2>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        {{ $sistemaActivo 
                            ? 'Los cajeros, administradores comerciales y usuarios operan con normalidad. Ante falta de pago o fin de contrato, puede suspender el servicio con un clic.' 
                            : 'Ningún usuario comercial puede iniciar sesión ni facturar. Se despliega la pantalla de suspensión con sus datos de contacto como distribuidor.' }}
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <button type="button" 
                            wire:click="alternarEstadoSistema" 
                            wire:confirm="{{ $sistemaActivo ? '¿Seguro que desea SUSPENDER el software? Los usuarios no podrán facturar ni ingresar.' : '¿Desea ACTIVAR nuevamente el software para el cliente?' }}"
                            class="px-6 py-3.5 rounded-2xl text-xs font-black tracking-wider transition shadow-2xl flex items-center space-x-2 {{ $sistemaActivo ? 'bg-rose-600 hover:bg-rose-500 active:bg-rose-700 text-white shadow-rose-600/40' : 'bg-emerald-500 hover:bg-emerald-400 active:bg-emerald-600 text-slate-950 shadow-emerald-500/40' }}">
                        <span class="text-base">{{ $sistemaActivo ? '⛔' : '🟢' }}</span>
                        <span>{{ $sistemaActivo ? 'SUSPENDER / BLOQUEAR SOFTWARE' : 'ACTIVAR SOFTWARE PARA EL CLIENTE' }}</span>
                    </button>

                    <button type="button" 
                            wire:click="desconectarTodasLasSesiones" 
                            wire:confirm="¿Desea cerrar forzosamente todas las sesiones abiertas de cajeros y administradores?"
                            class="px-4 py-3 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-2xl border border-slate-700 transition flex items-center space-x-1.5">
                        <span>⚡</span>
                        <span>Expulsar Sesiones</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- 2. TELEMETRÍA DE LICENCIA Y MÉTRICAS DE CUPOS EN TIEMPO REAL -->
        <!-- ======================================================== -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Cupo de Usuarios -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-400 font-medium">
                    <span>Cupo de Usuarios Activos</span>
                    <span class="text-base">👥</span>
                </div>
                <div class="flex items-baseline space-x-2">
                    <span class="text-2xl font-black text-white font-mono">{{ $usuariosActivos }}</span>
                    <span class="text-xs text-slate-400 font-mono">/ {{ $limiteUsuarios > 0 ? $limiteUsuarios : 'Ilimitados' }}</span>
                </div>
                <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden border border-slate-800">
                    <div class="h-full rounded-full transition-all duration-500 {{ $porcentajeUsuarios >= 100 ? 'bg-rose-500' : ($porcentajeUsuarios >= 80 ? 'bg-amber-400' : 'bg-emerald-500') }}" 
                         style="width: {{ $limiteUsuarios > 0 ? $porcentajeUsuarios : 100 }}%"></div>
                </div>
                <div class="text-[10px] text-slate-400 flex justify-between font-mono">
                    <span>{{ $porcentajeUsuarios }}% Activos</span>
                    <span class="{{ $limiteUsuarios > 0 && $usuariosActivos >= $limiteUsuarios ? 'text-rose-400 font-bold' : 'text-emerald-400' }}">
                        {{ $limiteUsuarios > 0 ? max(0, $limiteUsuarios - $usuariosActivos) . ' cupos libres' : 'Sin restricción' }}
                    </span>
                </div>
                <div class="text-[10px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-800/60 font-mono">
                    <span>Inactivos: <strong class="text-slate-400">{{ $usuariosInactivos }}</strong></span>
                    @if($usuariosEnfriamiento > 0)
                        <span class="text-sky-300 font-semibold">❄️ Enfriamiento: <strong>{{ $usuariosEnfriamiento }}</strong></span>
                    @else
                        <span>Total reg.: <strong class="text-slate-400">{{ $usuariosComerciales }}</strong></span>
                    @endif
                </div>
            </div>

            <!-- Vigencia de la Licencia -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-400 font-medium">
                    <span>Vigencia de Licencia</span>
                    <span class="text-base">⏳</span>
                </div>
                <div class="flex items-baseline space-x-2">
                    @if($diasRestantes === null)
                        <span class="text-2xl font-black text-purple-400 font-mono">Vitalicia</span>
                    @else
                        <span class="text-2xl font-black font-mono {{ $diasRestantes <= 0 ? 'text-rose-500' : ($diasRestantes <= 15 ? 'text-amber-400' : 'text-emerald-400') }}">
                            {{ $diasRestantes > 0 ? $diasRestantes : 0 }}
                        </span>
                        <span class="text-xs text-slate-400 font-mono">días restantes</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-400">
                    @if(!empty($fechaVencimientoLicencia))
                        Vence: <strong class="text-white font-mono">{{ $fechaVencimientoLicencia }}</strong>
                    @else
                        <span class="text-purple-300">Sin caducidad programada</span>
                    @endif
                </p>
                <div class="text-[10px] font-mono {{ $diasRestantes !== null && $diasRestantes <= 0 ? 'text-rose-400 font-bold' : 'text-slate-400' }}">
                    Estado: <strong class="text-white">{{ $tipoLicencia }}</strong>
                </div>
            </div>

            <!-- Cajas / Terminales Activas -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-400 font-medium">
                    <span>Cajas / Terminales POS</span>
                    <span class="text-base">🖥️</span>
                </div>
                <div class="flex items-baseline space-x-2">
                    <span class="text-2xl font-black text-white font-mono">{{ $totalCajas }}</span>
                    <span class="text-xs text-slate-400 font-mono">/ {{ $limiteCajas > 0 ? $limiteCajas : '∞' }} permitidas</span>
                </div>
                <p class="text-[11px] text-slate-400">
                    Sucursales activas: <strong class="text-white font-mono">{{ $totalDepositos }} / {{ $limiteSucursales > 0 ? $limiteSucursales : '∞' }}</strong>
                </p>
                <div class="text-[10px] text-slate-400 font-mono">
                    Multi-Caja: <strong class="text-emerald-400">Habilitado</strong>
                </div>
            </div>

            <!-- Almacenamiento de Datos -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-400 font-medium">
                    <span>Hosting y Base de Datos</span>
                    <span class="text-base">💾</span>
                </div>
                <div class="flex items-baseline space-x-2">
                    <span class="text-xl font-black text-white font-mono">{{ $infoBD['tamano_mb'] ?? $infoBD['mb'] ?? '0.00' }} MB</span>
                    <span class="text-xs text-slate-400 font-mono">/ {{ $almacenamientoMaximoMb }} MB</span>
                </div>
                <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden border border-slate-800">
                    <div class="h-full rounded-full bg-indigo-500 transition-all duration-500" 
                         style="width: {{ min(100, (float) ($infoBD['porcentaje'] ?? $infoBD['porcentaje_uso'] ?? 0)) }}%"></div>
                </div>
                <div class="text-[10px] text-slate-400 flex justify-between font-mono">
                    <span>{{ $infoBD['porcentaje'] ?? $infoBD['porcentaje_uso'] ?? '0' }}% Ocupado</span>
                    <span>Total Facturas: <strong class="text-white">{{ $totalFacturas }}</strong></span>
                </div>
            </div>

        </div>

        <!-- ======================================================== -->
        <!-- FORMULARIO PRINCIPAL DE CONTROL DEL DISTRIBUIDOR         -->
        <!-- ======================================================== -->
        <form wire:submit="guardarConfiguracionDistribuidor" class="space-y-6">
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- COLUMNA IZQUIERDA: LÍMITES DE USUARIOS Y VIGENCIA (7 Cols) -->
                <div class="lg:col-span-7 space-y-6">
                    
                    <!-- 1. GESTIÓN DE CUPOS DE USUARIOS Y LÍMITES COMERCIALES -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>👥</span>
                                <span>Límite de Usuarios y Capacidad de Licencia</span>
                            </h3>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-mono">
                                Control de Asientos (Seats)
                            </span>
                        </div>

                        <div class="space-y-4 text-xs">
                            
                            <!-- Límite de Usuarios -->
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">
                                    Cantidad Máxima de Usuarios que se Pueden Crear: <span class="text-rose-400">*</span>
                                </label>
                                <div class="flex items-center space-x-3">
                                    <input type="number" 
                                           min="0" 
                                           max="10000" 
                                           wire:model="limiteUsuarios" 
                                           class="w-36 bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-base font-bold font-mono text-emerald-400 focus:ring-2 focus:ring-emerald-500">
                                    <span class="text-slate-400 text-xs">
                                        (Coloque <strong>0</strong> para permitir usuarios <strong>ilimitados</strong>)
                                    </span>
                                </div>
                                @error('limiteUsuarios') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror

                                <!-- Atajos Rápidos de Usuarios (Planes Oficiales) -->
                                <div class="space-y-1.5 pt-2">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Planes Predefinidos de Licencia:</span>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button" 
                                                wire:click="seleccionarPlan('MONO')" 
                                                title="Plan Mono: 5 usuarios activos"
                                                class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono {{ strtoupper($tipoLicencia) === 'MONO' ? 'border-emerald-500 text-emerald-400 font-bold' : 'text-slate-300' }}">
                                            Mono (5)
                                        </button>
                                        <button type="button" 
                                                wire:click="seleccionarPlan('BASICO')" 
                                                title="Plan Básico: 10 usuarios activos"
                                                class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono {{ strtoupper($tipoLicencia) === 'BASICO' ? 'border-emerald-500 text-emerald-400 font-bold' : 'text-slate-300' }}">
                                            Básico (10)
                                        </button>
                                        <button type="button" 
                                                wire:click="seleccionarPlan('PYME')" 
                                                title="Plan Pyme: 20 usuarios activos"
                                                class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono {{ strtoupper($tipoLicencia) === 'PYME' ? 'border-emerald-500 text-emerald-400 font-bold' : 'text-emerald-400 font-bold' }}">
                                            Pyme (20)
                                        </button>
                                        <button type="button" 
                                                wire:click="seleccionarPlan('COMERCIAL')" 
                                                title="Plan Comercial: 30 usuarios activos"
                                                class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono {{ strtoupper($tipoLicencia) === 'COMERCIAL' ? 'border-emerald-500 text-emerald-400 font-bold' : 'text-slate-300' }}">
                                            Comercial (30)
                                        </button>
                                        <button type="button" 
                                                wire:click="seleccionarPlan('CORPORATIVO')" 
                                                title="Plan Corporativo: 50 usuarios activos"
                                                class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono {{ strtoupper($tipoLicencia) === 'CORPORATIVO' ? 'border-emerald-500 text-emerald-400 font-bold' : 'text-slate-300' }}">
                                            Corporativo (50)
                                        </button>
                                        <button type="button" 
                                                wire:click="seleccionarPlan('ILIMITADO')" 
                                                title="Plan Ilimitado: Sin límite de usuarios activos"
                                                class="px-2.5 py-1 bg-purple-950/60 hover:bg-purple-900 rounded-lg border border-purple-800 text-[10px] font-mono text-purple-300 font-bold">
                                            Ilimitado (0)
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Otros Límites Operativos -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-800/80">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Límite Cajas POS:</label>
                                    <input type="number" min="0" wire:model="limiteCajas" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-white">
                                    <span class="text-[9px] text-slate-400">0 = Ilimitadas</span>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Límite Sucursales:</label>
                                    <input type="number" min="0" wire:model="limiteSucursales" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-white">
                                    <span class="text-[9px] text-slate-400">0 = Ilimitadas</span>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Facturas / Mes:</label>
                                    <input type="number" min="0" wire:model="limiteFacturasMes" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-white">
                                    <span class="text-[9px] text-slate-400">0 = Ilimitadas</span>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- 2. VIGENCIA DE LA LICENCIA Y LLAVE DE ACTIVACIÓN -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>🔑</span>
                                <span>Vigencia de la Licencia y Llave Criptográfica</span>
                            </h3>
                            <button type="button" 
                                    wire:click="generarNuevaLlave" 
                                    class="text-[10px] px-2.5 py-1 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-lg transition flex items-center space-x-1">
                                <span>⚡</span>
                                <span>Generar Nueva Llave</span>
                            </button>
                        </div>

                        <div class="space-y-4 text-xs">
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Tipo de Plan / Licencia:</label>
                                    <select wire:model="tipoLicencia" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-white">
                                        <option value="MONO">MONO (5 Usuarios Activos)</option>
                                        <option value="BASICO">BÁSICO (10 Usuarios Activos)</option>
                                        <option value="PYME">PYME (20 Usuarios Activos)</option>
                                        <option value="COMERCIAL">COMERCIAL (30 Usuarios Activos)</option>
                                        <option value="CORPORATIVO">CORPORATIVO (50 Usuarios Activos)</option>
                                        <option value="ILIMITADO">ILIMITADO (Usuarios Ilimitados)</option>
                                        <option value="DEMO">DEMOSTRACIÓN (Trial 30 Días)</option>
                                        <option value="VITALICIA">LICENCIA VITALICIA (Perpetua)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Fecha de Vencimiento:</label>
                                    <input type="date" wire:model="fechaVencimientoLicencia" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono text-emerald-400">
                                </div>
                            </div>

                            <!-- Atajos Rápidos de Vigencia -->
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[10px] text-slate-400 font-bold uppercase mr-1">Extender Por:</span>
                                <button type="button" wire:click="extenderLicencia(30)" class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono text-slate-300">+30 Días</button>
                                <button type="button" wire:click="extenderLicencia(90)" class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono text-slate-300">+90 Días</button>
                                <button type="button" wire:click="extenderLicencia(365)" class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 rounded-lg border border-slate-700 text-[10px] font-mono text-emerald-400 font-bold">+1 Año (365 Días)</button>
                                <button type="button" wire:click="extenderLicencia(0)" class="px-2.5 py-1 bg-purple-950/60 hover:bg-purple-900 rounded-lg border border-purple-800 text-[10px] font-mono text-purple-300 font-bold">Vitalicia</button>
                            </div>

                            <!-- Llave Criptográfica -->
                            <div class="pt-2">
                                <label class="block font-semibold text-slate-300 mb-1">Llave Criptográfica de Licenciamiento (Token SHA-256):</label>
                                <div class="flex items-center space-x-2">
                                    <input type="text" 
                                           readonly 
                                           wire:model="llaveLicencia" 
                                           class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-amber-400">
                                    <button type="button" 
                                            @click="copiarLlave($wire.llaveLicencia)" 
                                            class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl border border-slate-700 text-xs">
                                        Copiar
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- 3. FEATURE FLAGS: MÓDULOS HABILITADOS POR PLAN -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                        <div class="border-b border-slate-800 pb-3">
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>🎛️</span>
                                <span>Módulos del Sistema Habilitados en la Licencia</span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Active o desactive funciones según el paquete adquirido por el cliente</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            
                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>💳</span>
                                        <span>Punto de Venta (POS)</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Caja rápida y Split Payment</p>
                                </div>
                                <input type="checkbox" wire:model="moduloPosActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>🧾</span>
                                        <span>Facturación Fiscal SENIAT</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Imprenta digital y libros</p>
                                </div>
                                <input type="checkbox" wire:model="moduloFacturacionFiscalActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>📦</span>
                                        <span>Inventario Multialmacén</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Lotes FEFO, seriales y combos</p>
                                </div>
                                <input type="checkbox" wire:model="moduloInventarioActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>📊</span>
                                        <span>Contabilidad VEN-NIF</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Asientos automáticos y balance</p>
                                </div>
                                <input type="checkbox" wire:model="moduloContabilidadActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>👥</span>
                                        <span>Nómina y RRHH</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Retenciones ley venezolana</p>
                                </div>
                                <input type="checkbox" wire:model="moduloNominaActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>🏦</span>
                                        <span>Bancos y Tesorería</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Cuentas y conciliación</p>
                                </div>
                                <input type="checkbox" wire:model="moduloBancosActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>📈</span>
                                        <span>Cuentas por Cobrar/Pagar</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Créditos, límites y mora</p>
                                </div>
                                <input type="checkbox" wire:model="moduloCreditoActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                            <label class="flex items-center justify-between p-3 rounded-2xl bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-white flex items-center space-x-1.5">
                                        <span>✈️</span>
                                        <span>Boletos Aéreos / Transporte</span>
                                    </span>
                                    <p class="text-[10px] text-slate-400">Documento especial SENIAT</p>
                                </div>
                                <input type="checkbox" wire:model="moduloBoletosActivo" class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                            </label>

                        </div>
                    </div>

                </div>

                <!-- COLUMNA DERECHA: DATOS DEL DISTRIBUIDOR, WHIETLABEL Y HOSTING (5 Cols) -->
                <div class="lg:col-span-5 space-y-6">
                    
                    <!-- 4. DATOS DE LA EMPRESA DISTRIBUIDORA (MARCA BLANCA / SOPORTE) -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                        <div class="border-b border-slate-800 pb-3">
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>🏢</span>
                                <span>Datos de su Empresa Distribuidora (Marca Blanca)</span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Esta información se muestra en el bloqueo de pantalla, facturas y soporte</p>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Nombre Comercial del Distribuidor: <span class="text-rose-400">*</span></label>
                                <input type="text" wire:model="distribuidorNombre" placeholder="Ej: Soluciones Tecnológicas C.A." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white font-bold">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">RIF del Distribuidor:</label>
                                    <input type="text" wire:model="distribuidorRif" placeholder="J-12345678-9" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Teléfono Fijo / Master:</label>
                                    <input type="text" wire:model="distribuidorTelefono" placeholder="0212-1234567" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white font-mono">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">WhatsApp de Soporte:</label>
                                    <input type="text" wire:model="distribuidorWhatsapp" placeholder="+584141234567" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-emerald-400 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Correo de Soporte:</label>
                                    <input type="email" wire:model="distribuidorEmail" placeholder="soporte@partner.com" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Sitio Web / Portal de Renovación:</label>
                                <input type="text" wire:model="distribuidorWeb" placeholder="https://distribuidor.com" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-white">
                            </div>
                        </div>
                    </div>

                    <!-- 5. ACCESO SECRETO Y MENSAJE DE SUSPENSIÓN -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                        <h3 class="text-sm font-bold text-white flex items-center space-x-2 border-b border-slate-800 pb-3">
                            <span>🛡️</span>
                            <span>Acceso Secreto y Mensaje de Bloqueo</span>
                        </h3>

                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">URL Secreta de Acceso de Emergencia:</label>
                                <div class="flex items-center space-x-2">
                                    <span class="bg-slate-950 border border-slate-700 px-3 py-2 rounded-xl text-slate-400 font-mono text-[11px]">{{ url('/') }}/</span>
                                    <input type="text" wire:model="codigoSecretoAcceso" class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 font-mono font-bold text-emerald-400">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Mensaje en Pantalla de Suspensión:</label>
                                <textarea wire:model="mensajeBloqueo" rows="3" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Mensaje visible para el cliente cuando la licencia vence..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 6. CUOTA DE ALMACENAMIENTO MANUAL DE HOSTING -->
                    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-4">
                        <h3 class="text-sm font-bold text-white flex items-center space-x-2 border-b border-slate-800 pb-3">
                            <span>💾</span>
                            <span>Cuota de Hosting Asignada (MB)</span>
                        </h3>

                        <div class="space-y-3 text-xs">
                            <div>
                                <input type="number" min="10" wire:model="almacenamientoMaximoMb" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 font-mono font-bold text-base text-emerald-400">
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="$wire.set('almacenamientoMaximoMb', 250)" class="px-2 py-1 bg-slate-950 hover:bg-slate-800 rounded border border-slate-700 text-[10px] font-mono text-slate-300">250 MB</button>
                                <button type="button" @click="$wire.set('almacenamientoMaximoMb', 500)" class="px-2 py-1 bg-slate-950 hover:bg-slate-800 rounded border border-slate-700 text-[10px] font-mono text-slate-300">500 MB</button>
                                <button type="button" @click="$wire.set('almacenamientoMaximoMb', 1024)" class="px-2 py-1 bg-slate-950 hover:bg-slate-800 rounded border border-slate-700 text-[10px] font-mono text-emerald-400 font-bold">1 GB (1024 MB)</button>
                                <button type="button" @click="$wire.set('almacenamientoMaximoMb', 2048)" class="px-2 py-1 bg-slate-950 hover:bg-slate-800 rounded border border-slate-700 text-[10px] font-mono text-slate-300">2 GB (2048 MB)</button>
                                <button type="button" @click="$wire.set('almacenamientoMaximoMb', 5120)" class="px-2 py-1 bg-slate-950 hover:bg-slate-800 rounded border border-slate-700 text-[10px] font-mono text-slate-300">5 GB (5120 MB)</button>
                            </div>
                        </div>
                    </div>

                    <!-- BOTÓN PRINCIPAL DE GUARDAR CONFIGURACIÓN DEL DISTRIBUIDOR -->
                    <button type="submit" 
                            class="w-full py-4 bg-emerald-500 hover:bg-emerald-400 active:bg-emerald-600 text-slate-950 font-black text-sm tracking-wide rounded-2xl shadow-xl shadow-emerald-500/20 transition flex items-center justify-center space-x-2">
                        <span>💾</span>
                        <span>GUARDAR CONFIGURACIÓN MASTER Y LICENCIA</span>
                    </button>

                </div>

            </div>

        </form>

        <!-- ======================================================== -->
        <!-- 7. GESTIÓN DE CREDENCIALES MAESTRAS DE USUARIO0          -->
        <!-- ======================================================== -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-xl">
            <h3 class="text-sm font-bold text-white flex items-center space-x-2 border-b border-slate-800 pb-3 mb-4">
                <span>🔐</span>
                <span>Actualización de Credenciales Maestras de Usuario0 (Super Administrador)</span>
            </h3>

            <form wire:submit="actualizarCredencialesUsuario0" class="grid grid-cols-1 sm:grid-cols-12 gap-4 text-xs items-end">
                <div class="sm:col-span-5">
                    <label class="block font-semibold text-slate-300 mb-1">Correo Electrónico Maestro:</label>
                    <input type="email" wire:model="emailUsuario0" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white font-mono">
                    @error('emailUsuario0') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-4">
                    <label class="block font-semibold text-slate-300 mb-1">Nueva Contraseña Maestra (Opcional):</label>
                    <input type="password" wire:model="nuevoPasswordUsuario0" placeholder="Dejar en blanco para mantener" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-white">
                    @error('nuevoPasswordUsuario0') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-3">
                    <button type="submit" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold rounded-xl border border-slate-700 transition">
                        Actualizar Credenciales
                    </button>
                </div>
            </form>
        </div>

    </main>

    <!-- MODAL DE REPORTE DE AUDITORÍA DE INTEGRIDAD ERP -->
    @if($mostrarReporteAuditoria)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             x-data
             @keydown.window.escape="$wire.cerrarReporteAuditoria()">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl w-full max-w-3xl overflow-hidden text-white animate-in fade-in zoom-in-95 duration-150">
                <!-- Header -->
                <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="p-2.5 bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 rounded-2xl text-xl">🛡️</span>
                        <div>
                            <h3 class="text-sm font-black uppercase tracking-wide text-white">
                                Diagnóstico de Integridad y Blindaje ERP
                            </h3>
                            <p class="text-[11px] text-slate-400">Ejecutado: {{ $reporteAuditoria['fecha'] ?? now()->format('d/m/Y H:i:s') }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarReporteAuditoria" class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">&times;</button>
                </div>

                <!-- Resumen de Contadores -->
                <div class="px-6 py-4 bg-slate-950/70 border-b border-slate-800 grid grid-cols-2 gap-4 text-center">
                    <div class="p-3 rounded-2xl bg-slate-900 border border-slate-800">
                        <span class="text-xs text-slate-400 font-bold block mb-1">Errores Críticos</span>
                        <span class="text-2xl font-mono font-black {{ ($reporteAuditoria['errores'] ?? 0) > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                            {{ $reporteAuditoria['errores'] ?? 0 }}
                        </span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-900 border border-slate-800">
                        <span class="text-xs text-slate-400 font-bold block mb-1">Advertencias</span>
                        <span class="text-2xl font-mono font-black {{ ($reporteAuditoria['advertencias'] ?? 0) > 0 ? 'text-amber-400' : 'text-slate-400' }}">
                            {{ $reporteAuditoria['advertencias'] ?? 0 }}
                        </span>
                    </div>
                </div>

                <!-- Lista de Hallazgos -->
                <div class="p-6 space-y-3 max-h-[60vh] overflow-y-auto">
                    @forelse($reporteAuditoria['detalles'] ?? [] as $item)
                        <div class="p-3.5 rounded-xl border flex items-start space-x-3 text-xs {{ $item['tipo'] === 'success' ? 'bg-emerald-950/20 border-emerald-500/30 text-emerald-200' : ($item['tipo'] === 'error' ? 'bg-rose-950/20 border-rose-500/30 text-rose-200' : 'bg-amber-950/20 border-amber-500/30 text-amber-200') }}">
                            <span class="text-base flex-shrink-0">
                                {{ $item['tipo'] === 'success' ? '✓' : ($item['tipo'] === 'error' ? '✕' : '⚠️') }}
                            </span>
                            <div class="space-y-0.5 flex-1">
                                <span class="font-bold uppercase tracking-wider block text-[11px] {{ $item['tipo'] === 'success' ? 'text-emerald-400' : ($item['tipo'] === 'error' ? 'text-rose-400' : 'text-amber-400') }}">
                                    {{ $item['titulo'] }}
                                </span>
                                <p class="text-slate-300 leading-relaxed">{{ $item['mensaje'] }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-500 text-xs">
                            No hay resultados de auditoría disponibles.
                        </div>
                    @endforelse
                </div>

                <!-- Footer -->
                <div class="px-6 py-3.5 bg-slate-950 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarReporteAuditoria" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                        Cerrar Diagnóstico
                    </button>
                </div>
            </div>
        </div>
    @endif

    </div>
</div>
