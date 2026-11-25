<div class="min-h-screen bg-slate-950 flex flex-col lg:flex-row font-sans text-slate-100 overflow-x-hidden selection:bg-indigo-500 selection:text-white">
    
    <!-- COLUMNA IZQUIERDA: PORTADA / WELCOME Y PRESENTACIÓN DE FUNCIONES DEL ERP (60%) -->
    <div class="w-full lg:w-7/12 p-8 lg:p-14 flex flex-col justify-between relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950/80 border-b lg:border-b-0 lg:border-r border-slate-800">
        
        <!-- Luces y Efectos de Fondo -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-emerald-600/15 rounded-full blur-3xl pointer-events-none"></div>

        <!-- Encabezado / Branding -->
        <div class="relative z-10 space-y-3">
            <div class="inline-flex items-center space-x-3 px-3.5 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-xs font-semibold tracking-wide uppercase">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Sistema Administrativo & ERP Comercial</span>
            </div>

            <div class="flex items-center space-x-3">
                <div class="p-3 bg-indigo-600 rounded-2xl shadow-xl shadow-indigo-600/30 text-white font-black text-2xl tracking-wider">
                    ERP
                </div>
                <div>
                    <h1 class="text-2xl lg:text-3xl font-extrabold text-white tracking-tight">
                        Software Administrativo Multimoneda
                    </h1>
                    <p class="text-xs lg:text-sm text-slate-400 font-medium">
                        Arquitectura Comercial Robusta • Nivel Saint Enterprise / A2 / Galac
                    </p>
                </div>
            </div>
        </div>

        <!-- Cuadrícula de Funciones del Sistema (6 Módulos Principales) -->
        <div class="relative z-10 my-8 grid grid-cols-1 md:grid-cols-2 gap-4">
            
            <!-- 1. POS y Facturación -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 hover:border-slate-700 transition space-y-2">
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-white">Punto de Venta (POS) Reactivo</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Búsqueda instantánea con escáner [F2], cálculo fiscal en vivo (IVA 16%, 8%, Exento) y liquidación rápida [F4].
                </p>
            </div>

            <!-- 2. Multimoneda y Split Payment -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 hover:border-slate-700 transition space-y-2">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-white">Multimoneda & Split Payments</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Cotización dual automática (Moneda base VES y divisa USD). Soporte para pagos divididos (Efectivo, Zelle, Pago Móvil).
                </p>
            </div>

            <!-- 3. Inventario y Multialmacén -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 hover:border-slate-700 transition space-y-2">
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-white">Inventario, Depósitos & Kárdex</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Múltiples unidades (Caja x 12, Bulto x 24, Kg, Unidad) con conversión automática, alertas de stock mínimo y método CPP.
                </p>
            </div>

            <!-- 4. Contabilidad Automatizada -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 hover:border-slate-700 transition space-y-2">
                <div class="w-8 h-8 rounded-xl bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-white">Contabilidad Automatizada</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Plan de cuentas jerárquico. Generación automática de asientos de partida doble obligatoria (Debe = Haber) en cada venta.
                </p>
            </div>

            <!-- 5. Nómina y RRHH -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 hover:border-slate-700 transition space-y-2">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-white">Nómina & Recursos Humanos</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Cálculo quincenal/mensual, deducciones parafiscales de ley (SSO, Paro Forzoso, FAOV) y emisión de recibos digitales.
                </p>
            </div>

            <!-- 6. Seguridad y Auditoría -->
            <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 hover:border-slate-700 transition space-y-2">
                <div class="w-8 h-8 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-white">Seguridad & Bitácora Forense</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Roles con permisos granulares y registro exhaustivo de transacciones con captura de IP, usuario y datos modificados.
                </p>
            </div>
        </div>

        <!-- Pie de Información del Sistema -->
        <div class="relative z-10 pt-4 border-t border-slate-800/80 flex flex-wrap items-center justify-between text-xs text-slate-500">
            <span>Laravel 12 • Livewire 3 • Tailwind CSS</span>
            <span class="text-slate-400 font-medium">Metodología Coderfree (Víctor Arana)</span>
        </div>
    </div>

    <!-- COLUMNA DERECHA: MÓDULO DE LOGIN CON SELECTOR DE PERFILES (40%) -->
    <div class="w-full lg:w-5/12 p-8 lg:p-12 flex flex-col justify-center bg-slate-950 relative z-10">
        
        <div class="w-full max-w-md mx-auto space-y-6">
            
            <div class="space-y-1">
                <h2 class="text-2xl font-black text-white tracking-tight">Acceso al Sistema</h2>
                <p class="text-xs text-slate-400">Seleccione su rol o ingrese manualmente sus credenciales</p>
            </div>

            <!-- SELECTOR DE PERFILES / ROLES (ACCESO RÁPIDO PARA DESARROLLO LOCAL) -->
            @if(app()->environment('local'))
            <div class="space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">
                    1. Acceso Rápido Demo (Entorno Local):
                </span>
                
                <div class="grid grid-cols-2 gap-2 text-xs">
                    
                    <!-- Perfil 1: Administrador Maestro -->
                    <button type="button" 
                            wire:click="seleccionarPerfil('admin')"
                            class="p-3 rounded-xl border text-left transition flex items-center space-x-2.5 {{ $perfilActivo === 'admin' ? 'bg-amber-500/15 border-amber-500/60 text-amber-300 shadow-md shadow-amber-500/10' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                        <span class="text-base">👑</span>
                        <div>
                            <strong class="block text-white">Administrador</strong>
                            <span class="text-[10px] text-amber-400 font-mono">admin@admin.com</span>
                        </div>
                    </button>

                    <!-- Perfil 2: Cajero POS -->
                    <button type="button" 
                            wire:click="seleccionarPerfil('cajero')"
                            class="p-3 rounded-xl border text-left transition flex items-center space-x-2.5 {{ $perfilActivo === 'cajero' ? 'bg-indigo-500/15 border-indigo-500/60 text-indigo-300 shadow-md shadow-indigo-500/10' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                        <span class="text-base">💳</span>
                        <div>
                            <strong class="block text-white">Cajero (POS)</strong>
                            <span class="text-[10px] text-indigo-400 font-mono">cajero@</span>
                        </div>
                    </button>

                    <!-- Perfil 3: Contador -->
                    <button type="button" 
                            wire:click="seleccionarPerfil('contador')"
                            class="p-3 rounded-xl border text-left transition flex items-center space-x-2.5 {{ $perfilActivo === 'contador' ? 'bg-sky-500/15 border-sky-500/60 text-sky-300 shadow-md shadow-sky-500/10' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                        <span class="text-base">📊</span>
                        <div>
                            <strong class="block text-white">Contador</strong>
                            <span class="text-[10px] text-sky-400 font-mono">contador@</span>
                        </div>
                    </button>

                    <!-- Perfil 4: Almacenista -->
                    <button type="button" 
                            wire:click="seleccionarPerfil('almacen')"
                            class="p-3 rounded-xl border text-left transition flex items-center space-x-2.5 {{ $perfilActivo === 'almacen' ? 'bg-emerald-500/15 border-emerald-500/60 text-emerald-300 shadow-md shadow-emerald-500/10' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                        <span class="text-base">📦</span>
                        <div>
                            <strong class="block text-white">Almacenista</strong>
                            <span class="text-[10px] text-emerald-400 font-mono">almacen@</span>
                        </div>
                    </button>

                    <!-- Perfil 5: Mesonero (Salón & Mesas) -->
                    <button type="button" 
                            wire:click="seleccionarPerfil('mesonero')"
                            class="p-3 rounded-xl border text-left transition flex items-center space-x-2.5 col-span-2 {{ $perfilActivo === 'mesonero' ? 'bg-purple-500/15 border-purple-500/60 text-purple-300 shadow-md shadow-purple-500/10' : 'bg-slate-900 border-slate-800 text-slate-400 hover:bg-slate-800/80 hover:text-slate-200' }}">
                        <span class="text-base">🍽️</span>
                        <div>
                            <strong class="block text-white">Mesonero (Salón & Mesas)</strong>
                            <span class="text-[10px] text-purple-400 font-mono">mesonero@empresa.com</span>
                        </div>
                    </button>
                </div>
            </div>
            @endif

            <!-- FORMULARIO DE ACCESO -->
            <form wire:submit="iniciarSesion" class="space-y-4 pt-2">
                
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                        Correo Electrónico
                    </label>
                    <div class="relative">
                        <input type="email" 
                               wire:model="email" 
                               placeholder="correo@empresa.com"
                               class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                    </div>
                    @error('email')
                        <p class="mt-1 text-xs text-rose-400 font-medium">⚠ {{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                        Contraseña
                    </label>
                    <div class="relative">
                        <input type="password" 
                               wire:model="password" 
                               placeholder="••••••••"
                               class="w-full px-4 py-3 bg-slate-900 border border-slate-800 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-rose-400 font-medium">⚠ {{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center space-x-2 text-slate-400 cursor-pointer hover:text-slate-200">
                        <input type="checkbox" wire:model="recordarme" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-indigo-600 focus:ring-indigo-500">
                        <span>Recordar sesión</span>
                    </label>
                    <span class="text-slate-500 text-[11px]">Control de Sesión Segura</span>
                </div>

                <!-- Botón Principal de Acceso -->
                <button type="submit" 
                        class="w-full py-3.5 px-4 bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition duration-150 flex items-center justify-center space-x-2">
                    <span wire:loading.remove>INGRESAR AL SISTEMA</span>
                    <span wire:loading class="flex items-center space-x-2">
                        <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Validando permisos...</span>
                    </span>
                </button>
            </form>

            <!-- Nota de Acceso Seguro y Enlace a la Guía -->
            <div class="p-4 rounded-xl bg-slate-900/40 border border-slate-800/80 text-center space-y-2">
                <p class="text-xs text-slate-400">
                    Al ingresar, el sistema audita la IP y registra la sesión en la bitácora contable y administrativa.
                </p>
                <div class="pt-1 border-t border-slate-800/60">
                    <a href="{{ route('welcome') }}" 
                       class="text-[11px] text-indigo-400 hover:text-indigo-300 font-semibold inline-flex items-center space-x-1 transition">
                        <span>📖</span>
                        <span>Instrucciones de Instalación (Windows / Mac / Linux)</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
