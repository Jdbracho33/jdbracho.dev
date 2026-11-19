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

    <!-- Notificación Toast Flotante -->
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
        <span class="text-lg">⚡</span>
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral de Navegación -->
    <x-barra-lateral moduloActivo="carpetas" />

    <!-- Área de Trabajo Principal -->
    <div class="flex-1 flex flex-col overflow-y-auto">

    <!-- Barra de Navegación Superior -->
    <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-3.5 flex flex-wrap items-center justify-between gap-3 shadow-lg relative z-20">
        <div class="flex items-center space-x-4">
            <div class="flex items-center space-x-3">
                <span class="p-2.5 bg-indigo-600 rounded-xl text-white font-black text-xl shadow-lg shadow-indigo-600/30">
                    📂
                </span>
                <div>
                    <h1 class="text-base font-bold text-white leading-tight">Centro de Control de Carpetas y Permisos</h1>
                    <p class="text-xs text-slate-400">Panel Maestro de Administración • Auditoría y Seguridad</p>
                </div>
            </div>
        </div>

        <div class="flex items-center space-x-3 sm:space-x-4">
            <!-- ¿Qué significa cada término? (Glosario Carpetas & Seguridad) -->
            <x-boton-glosario modulo="carpetas" />

            <!-- Acceso Rápido al Tablero / Dashboard -->
            <a href="{{ route('admin.dashboard') }}" 
               class="px-3.5 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs flex items-center space-x-1.5 shadow-lg shadow-blue-600/20 transition">
                <span>📊</span>
                <span class="hidden sm:inline">DASHBOARD</span>
            </a>

            <!-- Acceso Rápido al Punto de Venta (POS) -->
            <a href="{{ route('pos') }}" 
               class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-emerald-600/20 transition">
                <span>🛒</span>
                <span>IR AL POS</span>
            </a>

            <!-- Badge de Administrador -->
            <div class="flex items-center space-x-3 pl-4 border-l border-slate-800">
                <div class="text-right hidden sm:block">
                    <span class="text-xs font-bold text-white block">{{ auth()->user()->nombre }}</span>
                    <span class="text-[10px] text-amber-400 font-bold uppercase tracking-wider">Administrador</span>
                </div>
                
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" 
                            title="Cerrar Sesión" 
                            class="p-2 bg-slate-800 hover:bg-rose-900/60 hover:text-rose-400 text-slate-400 rounded-xl border border-slate-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="flex-1 p-6 lg:p-8 max-w-7xl mx-auto w-full space-y-6">
        
        <!-- BARRA DE SELECCIÓN DE ROL Y USUARIOS ASIGNADOS -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl space-y-4">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">
                        Gestión de Permisos por Carpetas
                    </span>
                    <h2 class="text-lg font-extrabold text-white flex flex-wrap items-center gap-2">
                        <span>Configurando permisos para:</span>
                        <span class="text-amber-400 font-mono flex items-center space-x-1.5 bg-amber-400/10 px-2.5 py-0.5 rounded-lg border border-amber-400/20">
                            <span>
                                @if($rolActual?->nombre === 'Super Administrador') 🛡️
                                @elseif($rolActual?->nombre === 'Administrador') 👑
                                @elseif($rolActual?->nombre === 'Cajero') 💳
                                @elseif($rolActual?->nombre === 'Contador') 📊
                                @elseif($rolActual?->nombre === 'Almacenista') 📦
                                @else 👤 @endif
                            </span>
                            <span>{{ $rolActual->nombre ?? 'Rol' }}</span>
                        </span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Active o desactive los permisos para que los usuarios asignados a este rol puedan Revisar, Modificar o Auditar cada carpeta.
                    </p>
                    @if($rolActual?->nombre === 'Super Administrador')
                        <div class="mt-2 inline-flex items-center space-x-2 px-3 py-1 bg-amber-500/10 border border-amber-500/30 rounded-lg text-amber-300 text-xs">
                            <span>🛡️</span>
                            <span><strong>Rol Maestro Supremo (Usuario0):</strong> Posee acceso y control absoluto sobre todas las carpetas y módulos del sistema.</span>
                        </div>
                    @endif
                </div>

                <!-- Botones Selectores de Roles -->
                <div class="flex flex-wrap gap-2">
                    @foreach($roles as $r)
                        <button type="button" 
                                wire:click="$set('rolSeleccionadoId', {{ $r->id }})"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold border transition flex items-center space-x-2 cursor-pointer {{ $rolSeleccionadoId === $r->id ? 'bg-indigo-600 text-white border-indigo-500 shadow-lg shadow-indigo-600/30 ring-2 ring-indigo-400/40' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white hover:bg-slate-750' }}">
                            <span>
                                @if($r->nombre === 'Super Administrador') 🛡️
                                @elseif($r->nombre === 'Administrador') 👑
                                @elseif($r->nombre === 'Cajero') 💳 
                                @elseif($r->nombre === 'Contador') 📊 
                                @elseif($r->nombre === 'Almacenista') 📦 
                                @else 👤 @endif
                            </span>
                            <span>{{ $r->nombre }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $rolSeleccionadoId === $r->id ? 'bg-white/20 text-white' : 'bg-slate-900 text-slate-300 border border-slate-700' }}">
                                {{ $r->usuarios->count() }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- SECCIÓN: USUARIOS ASIGNADOS A ESTE ROL (Ej: Todos los Cajeros, Administradores, etc.) -->
            <div class="pt-4 border-t border-slate-800/80 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center space-x-2">
                        <span class="text-base">👥</span>
                        <h3 class="text-xs font-bold text-slate-200">
                            Usuarios asignados con el rol de <strong class="text-amber-400 font-mono">{{ $rolActual->nombre ?? 'este rol' }}</strong>:
                        </h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-950 text-indigo-300 border border-indigo-800">
                            {{ $usuariosDelRol->count() }} {{ $usuariosDelRol->count() === 1 ? 'usuario' : 'usuarios' }}
                        </span>
                    </div>

                    <a href="{{ route('admin.usuarios') }}" 
                       class="text-[11px] text-indigo-400 hover:text-indigo-300 font-semibold flex items-center space-x-1 transition">
                        <span>Gestionar o Agregar Usuarios</span>
                        <span>➔</span>
                    </a>
                </div>

                @if($usuariosDelRol->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        @foreach($usuariosDelRol as $usr)
                            <div class="bg-slate-950/80 border border-slate-800/80 hover:border-slate-700/80 rounded-xl p-3 flex items-center justify-between gap-2.5 shadow-sm transition">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-white text-xs flex-shrink-0">
                                        {{ strtoupper(substr($usr->nombre, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <strong class="text-xs font-bold text-white block truncate leading-tight">{{ $usr->nombre }}</strong>
                                        <span class="text-[10px] text-slate-400 font-mono block truncate">{{ $usr->email }}</span>
                                        @if($usr->cedula)
                                            <span class="text-[9px] text-emerald-400 font-mono font-bold block">{{ $usr->cedula }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-col items-end flex-shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $usr->activo ? 'bg-emerald-950/80 text-emerald-400 border-emerald-800/60' : 'bg-rose-950/80 text-rose-400 border-rose-800/60' }}">
                                        {{ $usr->activo ? 'ACTIVO' : 'INACTIVO' }}
                                    </span>
                                    @if($usr->caja)
                                        <span class="text-[9px] text-sky-400 font-mono mt-1" title="Caja Asignada">🖥️ {{ $usr->caja->nombre }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 bg-slate-950/50 rounded-xl border border-dashed border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                        <div class="flex items-center space-x-2 text-slate-400">
                            <span>ℹ️</span>
                            <span>No hay usuarios asignados al rol de <strong class="text-white">{{ $rolActual->nombre ?? 'este rol' }}</strong> actualmente.</span>
                        </div>
                        <a href="{{ route('admin.usuarios') }}" 
                           class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-bold shadow transition flex items-center space-x-1.5 flex-shrink-0">
                            <span>+</span>
                            <span>Asignar Usuarios en Gestión de Usuarios</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- CUADRÍCULA DE CARPETAS Y PERMISOS GRANULARES -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($this->carpetas as $carpeta)
                @php
                    $puedeRevisar = $this->rolTienePermiso($carpeta['clave'], 'revisar');
                    $puedeModificar = $this->rolTienePermiso($carpeta['clave'], 'modificar');
                    $puedeAuditar = $this->rolTienePermiso($carpeta['clave'], 'auditar');
                @endphp

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg flex flex-col justify-between hover:border-slate-700 transition space-y-4">
                    
                    <!-- Encabezado de la Carpeta -->
                    <div class="flex items-start justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="text-3xl p-2 bg-slate-800/80 rounded-2xl border border-slate-700">
                                {{ $carpeta['icono'] }}
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-white leading-snug">{{ $carpeta['nombre'] }}</h3>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $carpeta['conteo'] }}</span>
                            </div>
                        </div>

                        <!-- Botones de Acción: Ir al Módulo o Previsualizar -->
                        <div class="flex items-center space-x-1.5">
                            <a href="{{ $carpeta['ruta'] }}" 
                               title="Entrar al Módulo de {{ $carpeta['nombre'] }}"
                               class="px-2.5 py-1 bg-indigo-600/30 hover:bg-indigo-600 text-indigo-300 hover:text-white rounded-lg border border-indigo-500/40 text-[10px] font-bold transition flex items-center space-x-1">
                                <span>Entrar</span>
                                <span>➔</span>
                            </a>
                            <button type="button" 
                                    wire:click="abrirCarpeta('{{ $carpeta['clave'] }}')"
                                    title="Previsualizar"
                                    class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-lg border border-slate-700 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <p class="text-xs text-slate-400 line-clamp-2">
                        {{ $carpeta['descripcion'] }}
                    </p>

                    <!-- Interruptores de Permisos Granulares (Revisar, Modificar, Auditar) -->
                    <div class="pt-3 border-t border-slate-800 space-y-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">
                            Permisos para {{ $rolActual->nombre }}:
                        </span>

                        <div class="grid grid-cols-3 gap-1.5 text-xs">
                            
                            <!-- 1. Revisar / Ver -->
                            <button type="button" 
                                    wire:click="alternarPermiso('{{ $carpeta['clave'] }}', 'revisar')"
                                    class="py-1.5 px-2 rounded-lg font-semibold text-[11px] border text-center transition flex flex-col items-center space-y-0.5 {{ $puedeRevisar ? 'bg-emerald-500/15 border-emerald-500/50 text-emerald-300' : 'bg-slate-800 border-slate-700/60 text-slate-400 hover:bg-slate-750' }}">
                                <span>👁️ Revisar</span>
                                <span class="text-[9px] font-mono uppercase">{{ $puedeRevisar ? 'Activo' : 'Bloqueado' }}</span>
                            </button>

                            <!-- 2. Modificar / Editar -->
                            <button type="button" 
                                    wire:click="alternarPermiso('{{ $carpeta['clave'] }}', 'modificar')"
                                    class="py-1.5 px-2 rounded-lg font-semibold text-[11px] border text-center transition flex flex-col items-center space-y-0.5 {{ $puedeModificar ? 'bg-amber-500/15 border-amber-500/50 text-amber-300' : 'bg-slate-800 border-slate-700/60 text-slate-400 hover:bg-slate-750' }}">
                                <span>✏️ Modificar</span>
                                <span class="text-[9px] font-mono uppercase">{{ $puedeModificar ? 'Activo' : 'Bloqueado' }}</span>
                            </button>

                            <!-- 3. Auditar / Eliminar -->
                            <button type="button" 
                                    wire:click="alternarPermiso('{{ $carpeta['clave'] }}', 'auditar')"
                                    class="py-1.5 px-2 rounded-lg font-semibold text-[11px] border text-center transition flex flex-col items-center space-y-0.5 {{ $puedeAuditar ? 'bg-rose-500/15 border-rose-500/50 text-rose-300' : 'bg-slate-800 border-slate-700/60 text-slate-400 hover:bg-slate-750' }}">
                                <span>🔍 Auditar</span>
                                <span class="text-[9px] font-mono uppercase">{{ $puedeAuditar ? 'Activo' : 'Bloqueado' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </main>
    </div>

    <!-- MODAL / EXPLORADOR DE CARPETA SELECCIONADA -->
    @if($carpetaAbierta)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-3xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Explorador -->
                <div class="bg-slate-950 px-6 py-4 flex justify-between items-center border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <span class="text-2xl">📂</span>
                        <div>
                            <h3 class="text-base font-bold text-white uppercase tracking-wider">
                                Explorador: Carpeta de {{ ucfirst($carpetaAbierta) }}
                            </h3>
                            <p class="text-xs text-slate-400">Revisión y auditoría en tiempo real</p>
                        </div>
                    </div>
                    <button wire:click="cerrarCarpeta" class="text-slate-400 hover:text-white text-2xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto text-sm">
                    
                    <!-- CASO 1: MONEDAS Y TASAS DE CAMBIO -->
                    @if($carpetaAbierta === 'monedas')
                        <div class="space-y-4">
                            <div class="bg-slate-950 p-4 rounded-2xl border border-slate-800 space-y-3">
                                <h4 class="text-xs font-bold text-amber-400 uppercase tracking-wider">
                                    Ajuste Directo de Tasa Cambiaria (Dólar Oficial / Moneda Referencia)
                                </h4>
                                <div class="flex flex-wrap items-center space-x-3">
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="text-xs text-slate-400 block mb-1">Monto en Bolívares (VES por 1 USD):</label>
                                        <input type="number" step="0.0001" wire:model="nuevaTasaDolar" 
                                               class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-base font-bold text-emerald-400 focus:ring-2 focus:ring-indigo-500">
                                    </div>
                                    <button type="button" 
                                            wire:click="consultarTasaBcv"
                                            wire:loading.attr="disabled"
                                            class="mt-5 px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 active:bg-slate-900 text-indigo-300 font-bold rounded-xl text-xs border border-slate-700 transition flex items-center space-x-1.5 shadow"
                                            title="Consultar cotización oficial del BCV en tiempo real vía API">
                                        <span wire:loading.remove wire:target="consultarTasaBcv">🌐</span>
                                        <span wire:loading wire:target="consultarTasaBcv" class="inline-block animate-spin text-xs">⏳</span>
                                        <span>Traer BCV</span>
                                    </button>
                                    <button type="button" 
                                            wire:click="actualizarTasaCambio"
                                            class="mt-5 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs transition">
                                        Guardar Tasa
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <h5 class="text-xs font-bold text-slate-400 uppercase">Monedas Registradas:</h5>
                                <div class="grid grid-cols-3 gap-3">
                                    @foreach($ultimasMonedas as $m)
                                        <div class="p-3 bg-slate-950 rounded-xl border border-slate-800">
                                            <span class="text-xs font-bold text-white block">{{ $m->nombre }}</span>
                                            <span class="text-xs text-indigo-400 font-mono">{{ $m->codigo }} ({{ $m->simbolo }})</span>
                                            <span class="text-[10px] text-slate-500 block">{{ $m->es_moneda_base ? 'Moneda Base' : 'Referencia' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                    <!-- CASO 2: LISTA DE PRECIOS Y COSTOS -->
                    @elseif($carpetaAbierta === 'precios')
                        <div class="space-y-4">
                            <div class="flex items-center justify-between bg-slate-950 p-4 rounded-2xl border border-slate-800">
                                <div>
                                    <h4 class="text-xs font-bold text-rose-400 uppercase tracking-wider">
                                        Estructura de Márgenes y Costeo CPP
                                    </h4>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        Administre costos, márgenes de utilidad y precios fiscales con IVA en divisas y bolívares.
                                    </p>
                                </div>
                                <a href="{{ route('admin.precios') }}" 
                                   class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold rounded-xl text-xs flex items-center space-x-1 shadow-lg shadow-rose-600/30 transition">
                                    <span>💲 Abrir Módulo Completo ↗</span>
                                </a>
                            </div>

                            <div class="divide-y divide-slate-800 border border-slate-800 rounded-2xl overflow-hidden bg-slate-950">
                                @foreach($ultimosProductos as $p)
                                    @php
                                        $costo = (float) $p->costo_promedio;
                                        $precio = (float) $p->precio_venta_base;
                                        $margen = $costo > 0 ? round((($precio - $costo) / $costo) * 100, 1) : 100.0;
                                    @endphp
                                    <div class="p-3 flex justify-between items-center text-xs">
                                        <div>
                                            <strong class="text-white block">{{ $p->nombre }}</strong>
                                            <span class="text-slate-400 text-[10px]">Costo: ${{ number_format($costo, 2) }} &bull; Margen: <strong class="{{ $margen >= 30 ? 'text-emerald-400' : ($margen >= 15 ? 'text-amber-400' : 'text-rose-400') }}">{{ $margen }}%</strong></span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-white font-bold block">${{ number_format($precio, 2) }}</span>
                                            <span class="text-emerald-400 text-[10px] font-mono">{{ number_format($precio * $nuevaTasaDolar, 2) }} Bs.</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                    <!-- CASO 2: USUARIOS Y ACCESOS -->
                    @elseif($carpetaAbierta === 'usuarios')
                        <div class="space-y-3">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Últimos Usuarios Registrados</h4>
                            <div class="divide-y divide-slate-800 border border-slate-800 rounded-2xl overflow-hidden bg-slate-950">
                                @foreach($ultimosUsuarios as $u)
                                    <div class="p-3 flex justify-between items-center text-xs">
                                        <div>
                                            <strong class="text-white block">{{ $u->nombre }}</strong>
                                            <span class="text-slate-400">{{ $u->email }}</span>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-950 text-indigo-400 border border-indigo-800">
                                            {{ $u->roles->first()?->nombre ?? 'Sin Rol' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                    <!-- CASO 3: PRODUCTOS Y PRECIOS -->
                    @elseif($carpetaAbierta === 'productos')
                        <div class="space-y-3">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Muestra de Artículos en Inventario</h4>
                            <div class="divide-y divide-slate-800 border border-slate-800 rounded-2xl overflow-hidden bg-slate-950">
                                @foreach($ultimosProductos as $p)
                                    <div class="p-3 flex justify-between items-center text-xs">
                                        <div>
                                            <strong class="text-white block">{{ $p->nombre }}</strong>
                                            <span class="text-slate-500 font-mono">Cód: {{ $p->codigo_interno }} | IVA: {{ $p->alicuota_iva }}%</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-emerald-400 font-bold block">${{ number_format($p->precio_venta_base, 2) }}</span>
                                            <span class="text-slate-400 text-[10px]">{{ $p->unidadMedida->abreviatura }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                    <!-- CASO 4: FACTURACIÓN Y VENTAS -->
                    @elseif($carpetaAbierta === 'ventas')
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 p-4 rounded-2xl border border-slate-800">
                                <div>
                                    <h4 class="text-xs font-bold text-purple-400 uppercase tracking-wider">
                                        Módulo de Facturación y Ventas Fiscales
                                    </h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Consulte las facturas emitidas en el día o inicie la facturación fiscal en POS.</p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('admin.facturas') }}" 
                                       class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-bold shadow transition flex items-center space-x-1.5">
                                        <span>🧾</span>
                                        <span>Facturas del Día</span>
                                    </a>
                                    <a href="{{ route('pos') }}" 
                                       class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold shadow transition flex items-center space-x-1.5">
                                        <span>🛒</span>
                                        <span>Punto de Venta</span>
                                    </a>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Últimas Facturas Fiscales Emitidas</h4>
                                <div class="divide-y divide-slate-800 border border-slate-800 rounded-2xl overflow-hidden bg-slate-950">
                                    @forelse($ultimasFacturas as $fac)
                                        <div class="p-3 flex justify-between items-center text-xs">
                                            <div>
                                                <strong class="text-white font-mono block">{{ $fac->numero_factura }}</strong>
                                                <span class="text-slate-400">{{ $fac->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }} &bull; {{ $fac->created_at->format('d/m/Y h:i A') }}</span>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-emerald-400 font-bold block font-mono">{{ number_format($fac->total_neto_moneda_base, 2) }} Bs.</span>
                                                <span class="text-amber-400 font-mono text-[10px]">${{ number_format($fac->total_neto_moneda_referencia, 2) }}</span>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-4 text-center text-slate-500 text-xs">
                                            No hay facturas registradas recientemente.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                    <!-- CASO 5: MÓDULO RESTAURANTE, SALÓN Y MESAS -->
                    @elseif($carpetaAbierta === 'restaurante')
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 p-4 rounded-2xl border border-slate-800">
                                <div>
                                    <h4 class="text-xs font-bold text-amber-400 uppercase tracking-wider">
                                        Módulo Gastronómico: Salón, Mesas y Cocina (KDS)
                                    </h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Gestione zonas de salón, tome pedidos en mesas o supervise el despacho en cocina.</p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('pos.restaurante') }}" 
                                       class="px-3 py-1.5 bg-amber-600 hover:bg-amber-500 text-white rounded-lg text-xs font-bold shadow transition flex items-center space-x-1.5">
                                        <span>🍽️</span>
                                        <span>Salón & Mesas</span>
                                    </a>
                                    <a href="{{ route('cocina.monitor') }}" 
                                       class="px-3 py-1.5 bg-rose-600 hover:bg-rose-500 text-white rounded-lg text-xs font-bold shadow transition flex items-center space-x-1.5">
                                        <span>👨‍🍳</span>
                                        <span>Monitor Cocina (KDS)</span>
                                    </a>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Permisos Clave del Módulo</h4>
                                <div class="p-3 bg-slate-950 border border-slate-800 rounded-2xl text-xs text-slate-300 space-y-2">
                                    <p><span class="font-bold text-amber-400">restaurante.mesas:</span> Permite visualizar salón, abrir mesas y asignar comandas.</p>
                                    <p><span class="font-bold text-rose-400">restaurante.comandar:</span> Permite tomar pedidos, agregar platos y enviar a cocina.</p>
                                    <p><span class="font-bold text-indigo-400">restaurante.revisar / modificar / auditar:</span> Control granular de permisos para supervisores y roles.</p>
                                </div>
                            </div>
                        </div>

                    <!-- CASO 6: AUDITORÍA Y BITÁCORA -->
                    @else
                        <div class="space-y-3">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Historial de Auditoría de la Carpeta</h4>
                            <div class="divide-y divide-slate-800 border border-slate-800 rounded-2xl overflow-hidden bg-slate-950">
                                @forelse($ultimasBitacoras as $bit)
                                    <div class="p-3 text-xs flex justify-between items-center">
                                        <div>
                                            <span class="text-amber-400 font-bold font-mono">{{ $bit->accion }}</span>
                                            <span class="text-slate-400">en {{ $bit->modulo }} por {{ $bit->usuario->nombre ?? 'Sistema' }}</span>
                                        </div>
                                        <span class="text-slate-500 font-mono text-[10px]">{{ $bit->created_at->diffForHumans() }}</span>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-slate-500 text-xs">
                                        Sin registros de auditoría recientes.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Pie del Explorador -->
                <div class="bg-slate-950 px-6 py-3.5 border-t border-slate-800 flex justify-end">
                    <button wire:click="cerrarCarpeta" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white font-semibold rounded-xl text-xs transition">
                        Cerrar Explorador
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
