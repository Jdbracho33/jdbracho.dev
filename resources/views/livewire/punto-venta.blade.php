@php
    $empresaDatos = $empresaDatos ?? $this->empresa ?? \App\Models\Empresa::obtenerDatos();
@endphp
<div class="h-screen flex bg-slate-100 font-sans text-slate-800 overflow-hidden"
     x-data="{
        notificacion: null,
        tipoNotificacion: 'info',
        mostrarAlerta(mensaje, tipo = 'info') {
            this.notificacion = mensaje;
            this.tipoNotificacion = tipo;
            setTimeout(() => { this.notificacion = null }, 4000);
        },
        imprimirFacturaPos() {
            window.print();
        }
     }"
     @alerta.window="mostrarAlerta($event.detail.mensaje, $event.detail.tipo)"
     @imprimir-factura.window="setTimeout(() => { window.print(); }, 350)"
     @imprimir-cierre.window="setTimeout(() => { window.print(); }, 350)"
     @abrir-gaveta.window="/* Pulso de apertura RJ11 a gaveta de dinero */"
     @keydown.window.f2.prevent="$refs.inputBusqueda.focus()"
     @keydown.window.f3.prevent="$wire.abrirConsultadorPrecio()"
     @keydown.window.f4.prevent="$wire.abrirCobro()"
     @keydown.window.f6.prevent="$wire.toggleModalVitrina()"
     @keydown.window.f7.prevent="$wire.aparcarTicket()"
     @keydown.window.f8.prevent="$wire.abrirModalArqueo()"
     @keydown.window.f9.prevent="$wire.abrirModalTicketsEnEspera()"
     @keydown.window.f10.prevent="$wire.abrirModalMovimientoCaja()"
     @keydown.window.f12.prevent="$wire.abrirCobro()"
     @keydown.window.escape="$wire.set('mostrarModalCobro', false); $wire.set('mostrarModalConsultarPrecio', false); $wire.set('mostrarModalArqueoCaja', false); $wire.set('mostrarModalTicketArqueo', false); $wire.set('mostrarModalTicketsEnEspera', false); $wire.set('mostrarModalMovimientoCaja', false); $wire.set('mostrarModalStockMultisucursal', false); $wire.set('mostrarModalVitrina', false); $wire.set('busqueda', '')">

    <!-- Estilos de Impresión Fiscal Específicos para el POS -->
    <style>
        @media print {
            body * {
                visibility: hidden !important;
            }
            #seccion-impresion-pos, #seccion-impresion-pos *,
            #seccion-impresion-cierre, #seccion-impresion-cierre * {
                visibility: visible !important;
            }
            #seccion-impresion-pos, #seccion-impresion-cierre {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 10px !important;
                background: white !important;
                color: black !important;
                font-family: monospace, sans-serif !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <!-- Notificación Flotante Toast Alpine.js -->
    <div x-show="notificacion" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed top-5 right-5 z-50 max-w-md px-5 py-3 rounded-xl shadow-2xl text-white font-medium flex items-center space-x-3"
         :class="{
            'bg-emerald-600': tipoNotificacion === 'success',
            'bg-rose-600': tipoNotificacion === 'error',
            'bg-amber-500': tipoNotificacion === 'warning',
            'bg-blue-600': tipoNotificacion === 'info'
         }"
         style="display: none;">
        <span x-text="notificacion"></span>
    </div>

    <!-- Barra Lateral de Navegación ERP -->
    <x-barra-lateral moduloActivo="pos" />

    <!-- Área de Trabajo de Facturación y Ventas -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

    <!-- Barra Superior: Parámetros del POS y Multimoneda -->
    <header class="bg-slate-900 text-white px-3 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-2.5 shadow-md border-b border-slate-800">
        <div class="flex flex-wrap items-center gap-2 sm:gap-4">
            @php
                $empresaPOS = \App\Models\Empresa::obtenerDatos();
            @endphp
            <div class="flex items-center space-x-2.5">
                @if($empresaPOS?->logo_url)
                    <img src="{{ $empresaPOS->logo_url }}" alt="Logo" class="w-8 h-8 sm:w-9 sm:h-9 object-contain rounded-lg p-0.5 bg-white shadow flex-shrink-0">
                @else
                    <span class="p-1.5 sm:p-2 bg-indigo-600 rounded-lg text-white font-bold text-xs sm:text-sm tracking-wider flex-shrink-0">ERP</span>
                @endif
                <div>
                    <h1 class="text-xs sm:text-sm font-bold leading-tight text-white truncate max-w-[140px] sm:max-w-xs">{{ $empresaPOS->nombre_comercial ?: $empresaPOS->nombre_razon_social }}</h1>
                    <p class="text-[9px] sm:text-[10px] text-slate-400">Punto de Venta / Facturación Fiscal</p>
                </div>
            </div>

            <!-- Selector de Tienda / Sucursal Activa (Multisucursal) -->
            <div class="flex items-center space-x-2 bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-700 shadow-sm" title="Tienda / Sucursal activa donde se está facturando">
                <span class="text-sm">🏢</span>
                <div>
                    <span class="text-[9px] text-slate-400 uppercase font-bold tracking-wider block">Tienda / Sucursal</span>
                    <select wire:change="cambiarSucursal($event.target.value)" class="bg-transparent text-xs sm:text-sm font-black text-emerald-400 focus:outline-none cursor-pointer">
                        @foreach($depositos as $dep)
                            <option value="{{ $dep->id }}" {{ $dep->id === $depositoId ? 'selected' : '' }} class="bg-slate-900 text-white font-medium">
                                {{ $dep->nombre }} {{ $dep->es_principal ? '★ (Principal)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Selector de Caja / Terminal -->
            <div class="flex items-center space-x-1.5 bg-slate-800 px-2.5 py-1.5 rounded-lg border border-slate-700" title="Caja en que se atiende y registra la venta">
                <span class="text-xs text-slate-400 uppercase font-bold flex items-center space-x-1">
                    <span>🖥️</span>
                </span>
                <select wire:model.live="cajaId" class="bg-transparent text-xs font-semibold text-sky-400 focus:outline-none cursor-pointer max-w-[150px] truncate">
                    @forelse($cajas as $cj)
                        <option value="{{ $cj->id }}" class="bg-slate-800 text-white">
                            {{ $cj->nombre }} {{ $cj->usuario ? '('.$cj->usuario->nombre.')' : '(Libre)' }}
                        </option>
                    @empty
                        <option value="" class="bg-slate-800 text-white">Caja Principal</option>
                    @endforelse
                </select>
                @if($this->cajaSeleccionada)
                    <button type="button" 
                            wire:click="abrirModalCambiarUsuarioCaja" 
                            class="text-[10px] bg-sky-950/80 hover:bg-sky-900 text-sky-300 border border-sky-800 px-1.5 py-0.5 rounded font-bold cursor-pointer transition flex items-center space-x-1" 
                            title="Haga clic para cambiar o asignar el usuario que atiende esta caja">
                        <span>👤</span>
                        <span class="max-w-[80px] truncate">{{ $this->cajaSeleccionada->usuario ? $this->cajaSeleccionada->usuario->nombre : 'Asignar' }}</span>
                        <span>✏️</span>
                    </button>
                @endif
                <button type="button" 
                        wire:click="abrirModalNuevaCaja" 
                        class="text-xs text-slate-400 hover:text-white px-1 font-bold rounded hover:bg-slate-700" 
                        title="Registrar nueva caja">+</button>
            </div>

            <!-- Selector de Vendedor -->
            <div class="flex items-center space-x-1.5 bg-slate-800 px-2.5 py-1.5 rounded-lg border border-slate-700" title="Vendedor que atendió al cliente">
                <span class="text-xs text-slate-400 uppercase font-bold flex items-center space-x-1">
                    <span>👤</span>
                </span>
                <select wire:model.live="vendedorId" class="bg-transparent text-xs font-semibold text-amber-400 focus:outline-none cursor-pointer max-w-[140px] truncate">
                    @forelse($vendedores as $vnd)
                        <option value="{{ $vnd->id }}" class="bg-slate-800 text-white">{{ $vnd->nombre }}</option>
                    @empty
                        <option value="" class="bg-slate-800 text-white">Mostrador General</option>
                    @endforelse
                </select>
                <button type="button" 
                        wire:click="abrirModalNuevoVendedor" 
                        class="text-xs text-slate-400 hover:text-white px-1 font-bold rounded hover:bg-slate-700" 
                        title="Registrar nuevo vendedor">+</button>
            </div>
        </div>

        <!-- Indicador de Tasa de Cambio Diaria (Solo Lectura / Fijo) -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <div class="bg-slate-800/80 px-3.5 py-1.5 rounded-xl border border-slate-700 text-right flex items-center space-x-2.5 shadow-sm">
                <span class="p-1.5 bg-slate-900 rounded-lg text-xs" title="Tasa cambiaria oficial fijada para operaciones comerciales">💵</span>
                <div>
                    <span class="text-[9px] text-slate-400 block uppercase font-bold tracking-wider">Tasa Oficial USD / VES</span>
                    <div class="flex items-center space-x-1.5 justify-end">
                        <span class="text-xs font-bold text-amber-400">1 USD =</span>
                        <span class="text-sm font-black text-emerald-400 font-mono">{{ number_format($tasaCambio, 4) }}</span>
                        <span class="text-xs text-slate-300 font-bold">Bs.</span>
                    </div>
                </div>
                <button type="button" 
                        wire:click="sincronizarTasaBcv" 
                        wire:loading.attr="disabled"
                        class="p-1.5 text-slate-400 hover:text-emerald-400 active:scale-90 transition rounded-lg hover:bg-slate-700/60 ml-0.5 cursor-pointer"
                        title="Sincronizar cotización oficial del BCV en vivo vía API">
                    <span wire:loading.remove wire:target="sincronizarTasaBcv">🔄</span>
                    <span wire:loading wire:target="sincronizarTasaBcv" class="inline-block animate-spin text-xs">⏳</span>
                </button>
            </div>

            <!-- Botón Destacado: Consultar Precio sin Modificar Factura [F3] -->
            <button type="button" 
                    wire:click="abrirConsultadorPrecio" 
                    class="px-3 py-1.5 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black rounded-xl text-xs flex items-center space-x-1.5 shadow-lg shadow-amber-500/25 transition transform active:scale-95 cursor-pointer"
                    title="Consulte el precio de cualquier producto sin tocar ni modificar la factura actual [F3]">
                <span class="text-sm">🔍</span>
                <span class="tracking-wide">PRECIO</span>
                <span class="bg-black/20 text-slate-950 px-1 py-0.5 rounded text-[10px] font-mono">[F3]</span>
            </button>

            <!-- Botón Arqueo y Cierre de Caja [F8] -->
            <button type="button" 
                    wire:click="abrirModalArqueo" 
                    class="px-3.5 py-1.5 bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-500 hover:to-indigo-500 text-white font-black rounded-xl text-xs flex items-center space-x-1.5 shadow-lg shadow-sky-600/25 transition transform active:scale-95 cursor-pointer"
                    title="Realizar Arqueo en Vivo (Corte X) o Cierre Definitivo de Caja (Cierre Z) [F8]">
                <span class="text-sm">🔒</span>
                <span class="tracking-wide">ARQUEO / CIERRE</span>
                <span class="bg-black/20 text-white px-1 py-0.5 rounded text-[10px] font-mono">[F8]</span>
            </button>

            <!-- Botón Importar Presupuesto / Cotización -->
            <button type="button" 
                    wire:click="abrirModalCotizaciones" 
                    class="px-3 py-1.5 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white font-black rounded-xl text-xs flex items-center space-x-1.5 shadow-lg shadow-purple-600/25 transition transform active:scale-95 cursor-pointer"
                    title="Importar Presupuesto o Cotización directamente al carrito">
                <span>📑</span>
                <span class="tracking-wide">COTIZACIONES</span>
            </button>

            <!-- Botón Aparcar Ticket [F7] -->
            <button type="button" 
                    wire:click="aparcarTicket" 
                    class="px-3 py-1.5 bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white font-black rounded-xl text-xs flex items-center space-x-1.5 shadow-lg shadow-orange-600/25 transition transform active:scale-95 cursor-pointer"
                    title="Poner ticket en espera (Parking) para atender a otro cliente [F7]">
                <span>🅿️</span>
                <span class="tracking-wide">APARCAR</span>
                <span class="bg-black/20 text-white px-1 py-0.5 rounded text-[10px] font-mono">[F7]</span>
            </button>

            <!-- Botón Recuperar Tickets en Espera [F9] -->
            <button type="button" 
                    wire:click="abrirModalTicketsEnEspera" 
                    class="relative px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white font-black rounded-xl text-xs flex items-center space-x-1.5 border border-slate-700 shadow transition transform active:scale-95 cursor-pointer"
                    title="Ver y recuperar tickets aparcados en espera [F9]">
                <span>📋</span>
                <span class="tracking-wide">EN ESPERA</span>
                @if(count($this->ticketsEnEsperaActivos) > 0)
                    <span class="px-1.5 py-0.2 bg-emerald-500 text-slate-950 rounded-full text-[10px] font-black animate-pulse">
                        {{ count($this->ticketsEnEsperaActivos) }}
                    </span>
                @endif
                <span class="bg-black/20 text-slate-300 px-1 py-0.5 rounded text-[10px] font-mono">[F9]</span>
            </button>

            <!-- Botón Sangría / Avance de Caja [F10] -->
            <button type="button" 
                    wire:click="abrirModalMovimientoCaja" 
                    class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-amber-400 font-black rounded-xl text-xs flex items-center space-x-1.5 border border-amber-500/30 shadow transition transform active:scale-95 cursor-pointer"
                    title="Registrar Sangría de efectivo o Avance de caja con PIN de Supervisor [F10]">
                <span>💸</span>
                <span class="tracking-wide">SANGRÍA</span>
                <span class="bg-black/20 text-amber-300 px-1 py-0.5 rounded text-[10px] font-mono">[F10]</span>
            </button>

            <!-- Botón Apertura Gaveta RJ11 -->
            <button type="button" 
                    wire:click="abrirGavetaRJ11" 
                    class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-emerald-400 font-bold rounded-xl text-xs flex items-center space-x-1 border border-emerald-500/30 shadow transition"
                    title="Disparar pulso eléctrico RJ11 para apertura de gaveta portamonedas">
                <span>⚡</span>
                <span class="tracking-wide">RJ11</span>
            </button>

            <!-- Acceso Directo al POS de Restaurante y Salón -->
            <a href="{{ route('pos.restaurante') }}" 
               class="px-3 py-1.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 text-white font-black rounded-xl text-xs flex items-center space-x-1.5 shadow-lg shadow-orange-600/25 transition transform active:scale-95 cursor-pointer"
               title="Ir al Punto de Venta de Restaurante, Salón y Comandas">
                <span>🍽️</span>
                <span class="tracking-wide">RESTAURANTE</span>
            </a>

            <!-- ¿Qué significa cada término? (Glosario Pedagógico POS) -->
            <x-boton-glosario modulo="pos" />

            <!-- Accesos Rápidos de Teclado -->
            <div class="hidden lg:flex items-center space-x-2 text-xs text-slate-400">
                <span class="px-2 py-1 bg-slate-800 rounded border border-slate-700 text-slate-300 font-mono">[F2] Buscar</span>
                <span class="px-2 py-1 bg-emerald-950 text-emerald-400 rounded border border-emerald-800 font-mono">[F4] Cobrar</span>
            </div>

            <!-- Usuario Autenticado y Salir -->
            @auth
                <div class="flex items-center space-x-3 pl-4 border-l border-slate-700">
                    <!-- Acceso a Facturas del Día -->
                    <a href="{{ route('admin.facturas') }}" 
                       class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg text-xs font-semibold flex items-center space-x-1.5 border border-slate-700 shadow transition"
                       title="Visualizar Facturas del Día">
                        <span>🧾</span>
                        <span>Facturas del Día</span>
                    </a>

                    @if(auth()->user()->esSuperAdmin() || auth()->user()->tieneRol('Administrador'))
                        <a href="{{ route('admin.dashboard') }}" 
                           class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-bold flex items-center space-x-1.5 shadow transition"
                           title="Ir al Tablero Principal">
                            <span>📊</span>
                            <span>Dashboard</span>
                        </a>
                        <a href="{{ route('admin.carpetas') }}" 
                           class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-bold flex items-center space-x-1.5 shadow transition">
                            <span>📂</span>
                            <span>Carpetas & Permisos</span>
                        </a>
                    @endif

                    <div class="text-right hidden sm:block">
                        <span class="text-xs font-bold text-white block">{{ auth()->user()->nombre }}</span>
                        <span class="text-[10px] text-emerald-400 font-semibold uppercase">{{ auth()->user()->roles->first()?->nombre ?? 'Usuario' }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" 
                                title="Cerrar Sesión" 
                                class="p-2 bg-slate-800 hover:bg-rose-900/60 hover:text-rose-400 text-slate-400 rounded-lg border border-slate-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <!-- Contenido Principal: Dos Columnas Responsivas -->
    <div class="flex-1 flex flex-col lg:flex-row overflow-y-auto lg:overflow-hidden">
        
        <!-- Columna Izquierda: Búsqueda y Renglones de Factura (Área Ampliada) -->
        <main class="w-full lg:flex-1 min-w-0 flex flex-col p-2.5 sm:p-4 space-y-3 sm:space-y-4 lg:overflow-y-auto">
            
            <!-- Barra de Búsqueda Instantánea y Cliente -->
            <div class="bg-white p-3 sm:p-4 rounded-xl shadow-sm border border-slate-200 flex flex-col md:flex-row gap-3 sm:gap-4 items-center justify-between">
                
                <!-- Buscador con Autocompletado Livewire estilo Select + Botón Vitrina Modal -->
                <div class="w-full md:w-7/12 flex items-center space-x-2">
                    <div class="relative flex-1" @click.outside="$wire.set('busqueda', '')">
                        <div class="relative">
                            <input x-ref="inputBusqueda" 
                                   wire:model.live.debounce.250ms="busqueda"
                                   wire:keydown.enter="escanearOCargarPrimero"
                                   type="text" 
                                   placeholder="Escanee código de barras, balanza o escriba nombre... [F2 + Enter]"
                                   class="w-full pl-10 pr-8 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:bg-white transition font-medium text-slate-800 placeholder-slate-400">
                            <svg class="w-5 h-5 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            @if(trim($busqueda) !== '')
                                <button type="button" 
                                        wire:click="$set('busqueda', '')" 
                                        class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600 text-sm font-bold p-1 cursor-pointer"
                                        title="Limpiar búsqueda">
                                    &times;
                                </button>
                            @endif
                        </div>

                        <!-- Dropdown de Resultados de Búsqueda ESTILO SELECT -->
                        @if(count($this->productosFiltrados) > 0)
                            <div class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-xl shadow-2xl border border-slate-200 z-50 max-h-80 overflow-y-auto divide-y divide-slate-100 ring-1 ring-black/5 animate-in fade-in zoom-in-95 duration-150">
                                <div class="px-3 py-1.5 bg-slate-50 text-[10px] font-bold text-slate-500 uppercase tracking-wider flex items-center justify-between sticky top-0 z-10 border-b border-slate-100">
                                    <span class="flex items-center space-x-1">
                                        <span>🔍 {{ count($this->productosFiltrados) }} productos encontrados</span>
                                    </span>
                                    <span class="text-indigo-600 font-mono text-[9px] lowercase">[Enter] o clic para seleccionar</span>
                                </div>
                                @foreach($this->productosFiltrados as $prod)
                                    @php 
                                        $esCombo = $prod->esCombo();
                                        $stockActual = $esCombo 
                                            ? $prod->obtenerStockDisponibleEnDeposito($depositoId)
                                            : $prod->stockEnDeposito($depositoId); 
                                        $extConStock = $prod->totalSucursalesExternasConStock($depositoId);
                                        $tieneMayor = $prod->presentaciones->isNotEmpty();
                                        $presM = $tieneMayor ? ($prod->presentacionMayorPrincipal ?: $prod->presentaciones->first()) : null;
                                    @endphp
                                    <div wire:key="select-prod-{{ $prod->id }}"
                                         class="w-full text-left px-3 py-2 hover:bg-indigo-50/80 transition flex flex-col sm:flex-row sm:items-center justify-between gap-2 group border-l-4 border-transparent hover:border-indigo-600">
                                        <div class="flex items-center space-x-2.5 min-w-0 flex-1">
                                            @if($prod->imagen_url)
                                                <div class="relative w-8 h-8 flex-shrink-0">
                                                    <img src="{{ $prod->imagen_url }}" 
                                                         alt="{{ $prod->nombre }}"
                                                         class="w-8 h-8 object-cover rounded-md bg-slate-100 border border-slate-200"
                                                         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                    <div class="hidden w-8 h-8 rounded-md bg-slate-100 border border-slate-200 flex items-center justify-center text-xs">🛍️</div>
                                                </div>
                                            @else
                                                <div class="w-8 h-8 rounded-md bg-slate-100 border border-slate-200 flex items-center justify-center text-xs flex-shrink-0 text-slate-500">🛍️</div>
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                <p class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 truncate leading-snug">
                                                    {{ $prod->nombre }}
                                                </p>
                                                <div class="flex items-center space-x-1.5 text-[10px] text-slate-500 font-mono mt-0.5">
                                                    <span class="bg-slate-100 text-slate-700 px-1 py-0.2 rounded font-semibold">{{ $prod->codigo_interno }}</span>
                                                    <span>• IVA {{ (float)$prod->alicuota_iva }}%</span>
                                                    @if($esCombo)
                                                        <span class="text-purple-700 bg-purple-50 border border-purple-200 px-1 rounded font-bold">✨ Combo ({{ $prod->componentesCombo->count() ?: $prod->combos->count() }} comp.)</span>
                                                    @endif
                                                    @if($prod->es_pesable)
                                                        <span class="text-amber-700 bg-amber-50 px-1 rounded font-bold">⚖️ Pesable</span>
                                                    @endif
                                                    @if($tieneMayor && $presM)
                                                        <span class="text-emerald-700 bg-emerald-50 border border-emerald-200 px-1 rounded font-bold">📦 Mayor ({{ $presM->nombre }})</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center space-x-2 text-right flex-shrink-0 justify-end">
                                            <div class="text-right">
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full inline-block {{ $stockActual > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                    {{ $esCombo ? 'Armables: ' . $stockActual : 'Stock: ' . $stockActual . ' ' . ($prod->unidadMedida?->abreviatura ?? 'UND') }}
                                                </span>
                                                @if(!$esCombo && $extConStock > 0)
                                                    <span wire:click.stop="consultarStockMultisucursal({{ $prod->id }})" 
                                                          title="Revisar stock en sucursales externas"
                                                          class="block text-[9px] text-indigo-600 hover:text-indigo-800 hover:underline font-bold cursor-pointer">
                                                        🏢 Otras ({{ $extConStock }})
                                                    </span>
                                                @endif
                                            </div>

                                            <!-- Precios y Botones Duales Rápidos -->
                                            <div class="flex items-center space-x-1.5">
                                                @if($tieneMayor && $presM)
                                                    <button type="button" 
                                                            wire:click="seleccionarProductoDeSelect({{ $prod->id }})" 
                                                            class="px-2 py-1 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg text-left cursor-pointer transition">
                                                        <span class="text-[9px] text-slate-500 font-bold block">Detal:</span>
                                                        <span class="text-xs font-black text-indigo-600 font-mono">${{ number_format($prod->precio_venta_base, 2) }}</span>
                                                    </button>
                                                    <button type="button" 
                                                            wire:click="agregarPresentacionMayor({{ $presM->id }})" 
                                                            class="px-2 py-1 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 rounded-lg text-left cursor-pointer transition">
                                                        <span class="text-[9px] text-emerald-800 font-bold block">{{ $presM->nombre }}:</span>
                                                        <span class="text-xs font-black text-emerald-600 font-mono">${{ number_format($presM->precio_paquete_usd, 2) }}</span>
                                                    </button>
                                                @else
                                                    <div class="text-right min-w-[70px]">
                                                        <p class="text-xs sm:text-sm font-black text-emerald-600 font-mono leading-tight">
                                                            ${{ number_format($prod->precio_venta_base, $prod->es_pesable ? 4 : 2) }}
                                                        </p>
                                                        <p class="text-[10px] text-slate-500 font-semibold font-mono">
                                                            {{ number_format($prod->precio_venta_base * $tasaCambio, $prod->es_pesable ? 4 : 2) }} Bs.
                                                        </p>
                                                    </div>
                                                    <button type="button" 
                                                            wire:click="seleccionarProductoDeSelect({{ $prod->id }})"
                                                            class="px-2.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-lg text-xs cursor-pointer shadow-sm">
                                                        {{ $esCombo ? '+ Combo' : '+ Añadir' }}
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Botón Mostrar Vitrina al lado de la barra de Escaneo estilo Modal -->
                    <button type="button" 
                            wire:click="abrirModalVitrina" 
                            class="px-3 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white font-bold rounded-xl text-xs flex items-center space-x-1.5 shadow-md shadow-indigo-600/20 transition transform active:scale-95 whitespace-nowrap cursor-pointer flex-shrink-0"
                            title="Abrir Catálogo / Vitrina de Productos en Modal [F6]">
                        <span class="text-sm">🛍️</span>
                        <span class="tracking-wide hidden sm:inline">Vitrina</span>
                        <span class="bg-black/20 text-white px-1 py-0.5 rounded text-[9px] font-mono">[F6]</span>
                    </button>
                </div>

                <!-- Búsqueda / Ingreso Predictivo de Cliente por Nombre, Cédula o RIF -->
                <div class="w-full md:w-5/12 flex flex-col space-y-1.5 relative" @click.outside="$wire.cerrarResultadosClientes()">
                    <div class="flex items-center space-x-1.5">
                        <div class="relative flex-1">
                            <input type="text" 
                                   wire:model.live.debounce.250ms="cedulaBusqueda" 
                                   wire:keydown.enter.prevent="buscarClientePorCedula"
                                   placeholder="Buscar por Nombre, Cédula o RIF... [Enter]" 
                                   class="w-full bg-slate-50 border border-slate-300 rounded-lg pl-7 pr-7 py-1.5 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-indigo-500 focus:bg-white transition">
                            <span class="absolute left-2 top-2 text-slate-400 text-xs">🪪</span>
                            <button type="button" 
                                    wire:click="buscarClientePorCedula" 
                                    class="absolute right-1.5 top-1 p-1 text-indigo-600 hover:text-indigo-800 font-bold text-xs cursor-pointer" 
                                    title="Buscar o registrar cliente">
                                🔍
                            </button>
                        </div>
                    </div>

                    <!-- Lista Desplegable Predictiva de Clientes -->
                    @if($mostrarResultadosClientes && $this->clientesSugeridos->isNotEmpty())
                        <div class="absolute left-0 right-0 top-10 z-40 bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden divide-y divide-slate-100 max-h-64 overflow-y-auto animate-in fade-in zoom-in-95 duration-150">
                            <div class="px-3 py-1.5 bg-slate-50 text-[10px] font-bold text-slate-500 uppercase flex justify-between items-center">
                                <span>Coincidencias ({{ $this->clientesSugeridos->count() }})</span>
                                <span class="text-indigo-600 font-mono">Clic para seleccionar</span>
                            </div>
                            @foreach($this->clientesSugeridos as $sug)
                                <button type="button"
                                        wire:click="seleccionarClienteSugerido({{ $sug->id }})"
                                        class="w-full px-3 py-2 text-left hover:bg-indigo-50/80 transition flex items-center justify-between group">
                                    <div class="min-w-0 pr-2">
                                        <div class="font-bold text-xs text-slate-900 group-hover:text-indigo-900 truncate">
                                            {{ $sug->nombre_razon_social }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 flex items-center space-x-2 mt-0.5">
                                            <span class="font-mono font-semibold text-indigo-600 bg-indigo-50 px-1 rounded">{{ $sug->numero_documento }}</span>
                                            @if($sug->telefono)
                                                <span>📞 {{ $sug->telefono }}</span>
                                            @endif
                                            @if($sug->direccion)
                                                <span class="truncate max-w-[150px]">📍 {{ Str::limit($sug->direccion, 25) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="text-xs text-indigo-600 font-semibold opacity-0 group-hover:opacity-100 transition whitespace-nowrap">
                                        Elegir →
                                    </span>
                                </button>
                            @endforeach
                            <div class="p-2 bg-slate-50 border-t border-slate-100 text-center">
                                <button type="button" 
                                        wire:click="abrirModalNuevoCliente(cedulaBusqueda)"
                                        class="text-xs text-indigo-600 hover:text-indigo-800 font-bold">
                                    + Registrar nuevo cliente con este dato
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Ficha Compacta del Cliente Seleccionado y Datos de Atención -->
                    @php 
                        $cliActual = $this->clienteSeleccionado; 
                        $vndActual = $this->vendedorSeleccionado;
                        $cjaActual = $this->cajaSeleccionada;
                    @endphp
                    @if($cliActual)
                        <div class="bg-indigo-50/60 border border-indigo-100 rounded-lg px-2.5 py-1.5 flex flex-wrap items-center justify-between text-[11px] gap-2">
                            <div class="truncate mr-2">
                                <span class="font-bold text-indigo-950">{{ $cliActual->nombre_razon_social }}</span>
                                <span class="text-indigo-600 font-mono font-semibold">({{ $cliActual->numero_documento }})</span>
                                @if($cliActual->telefono)
                                    <span class="text-slate-500">• 📞 {{ $cliActual->telefono }}</span>
                                @endif
                                @if($cliActual->direccion)
                                    <span class="text-slate-500 truncate block sm:inline text-[10px]">• 📍 {{ Str::limit($cliActual->direccion, 30) }}</span>
                                @endif
                                <div class="mt-0.5 text-[10px] flex items-center space-x-2 text-slate-600">
                                    <span class="font-medium text-amber-800 bg-amber-100/70 px-1.5 py-0.5 rounded">
                                        <strong>{{ $vndActual?->nombre ?? 'Mostrador General' }}</strong>
                                    </span>
                                    <span class="font-medium text-sky-800 bg-sky-100/70 px-1.5 py-0.5 rounded">
                                        <strong>{{ $cjaActual?->nombre ?? 'Caja Principal' }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tabla de Renglones / Carrito de Factura (Área Principal Inmediata) -->
            <div class="flex-1 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                <div class="overflow-x-auto overflow-y-auto flex-1">
                    <table class="w-full text-left border-collapse min-w-[550px] lg:min-w-full">
                        <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">#</th>
                                <th class="py-3 px-4">Producto</th>
                                <th class="py-3 px-4 text-center">Unidad</th>
                                <th class="py-3 px-4 text-right">Precio ($)</th>
                                <th class="py-3 px-4 text-right">Precio (Bs.)</th>
                                <th class="py-3 px-4 text-center">Cant.</th>
                                <th class="py-3 px-4 text-right">Subtotal</th>
                                <th class="py-3 px-4 text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($carrito as $index => $item)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-4 text-slate-400 font-mono text-xs">{{ $index + 1 }}</td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center space-x-2">
                                            <p class="font-semibold text-slate-800">{{ $item['nombre'] }}</p>
                                            @if(!empty($item['es_combo']))
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800">
                                                    ✨ Combo / Kit
                                                </span>
                                            @else
                                                <button type="button" 
                                                        wire:click="alternarModoVentaLinea({{ $index }})" 
                                                        class="inline-flex items-center space-x-1 px-2 py-0.5 rounded text-[10px] font-bold transition cursor-pointer {{ !empty($item['es_venta_mayor']) ? 'bg-amber-100 text-amber-900 border border-amber-300 hover:bg-amber-200' : 'bg-slate-100 text-slate-700 hover:bg-indigo-100 hover:text-indigo-800' }}"
                                                        title="Haga clic para alternar entre venta al Detal o al Mayor">
                                                    <span>{{ !empty($item['es_venta_mayor']) ? '📦 Mayor (' . ($item['nombre_presentacion'] ?? 'PQT') . ')' : '🏷️ Detal' }}</span>
                                                    <span class="text-[9px] text-indigo-600">⇄</span>
                                                </button>
                                            @endif
                                        </div>
                                        <div class="flex items-center space-x-2 text-xs text-slate-400 font-mono mt-0.5">
                                            <span>{{ $item['codigo'] }} • IVA {{ $item['alicuota_iva'] }}%</span>
                                            @if(!empty($item['es_venta_mayor']))
                                                <span class="text-amber-700 bg-amber-50 px-1 rounded font-semibold font-mono">Factor: x{{ (float)$item['factor_conversion'] }}</span>
                                            @endif
                                            <button type="button" 
                                                    wire:click="consultarStockMultisucursal({{ $item['producto_id'] }})" 
                                                    class="text-[10px] text-indigo-600 hover:text-indigo-800 hover:underline inline-flex items-center space-x-0.5 cursor-pointer font-sans font-bold" 
                                                    title="Revisar existencia en sucursales externas">
                                                <span>🏢</span>
                                                <span>Sucursales</span>
                                            </button>
                                        </div>

                                        @php
                                            $tieneLotes = !empty($item['maneja_lotes']) || !empty($item['numero_lote']) || !empty($item['lotes_disponibles']);
                                            $tieneSeriales = !empty($item['maneja_seriales']) || !empty($item['serial_imei']) || !empty($item['seriales_disponibles']);
                                            $listaLotes = $item['lotes_disponibles'] ?? ($tieneLotes ? $this->obtenerLotesProducto($item['producto_id']) : []);
                                            $listaSeriales = $item['seriales_disponibles'] ?? ($tieneSeriales ? $this->obtenerSerialesProducto($item['producto_id']) : []);
                                        @endphp

                                        @if($tieneLotes || !empty($listaLotes))
                                            <div class="mt-1.5 flex items-center space-x-1.5 text-xs">
                                                <span class="text-[10px] font-bold text-amber-800 bg-amber-100 px-1.5 py-0.5 rounded flex items-center space-x-1">
                                                    <span>🏷️</span>
                                                    <span>Lote FEFO:</span>
                                                </span>
                                                @if(!empty($listaLotes))
                                                    <select wire:change="asignarLoteItem({{ $index }}, $event.target.value)"
                                                            class="text-xs py-0.5 px-2 border border-amber-300 rounded-md bg-amber-50/70 text-amber-950 font-mono font-medium focus:ring-1 focus:ring-amber-500">
                                                        @foreach($listaLotes as $lt)
                                                            <option value="{{ $lt['numero_lote'] }}" {{ ($item['numero_lote'] ?? '') === $lt['numero_lote'] ? 'selected' : '' }}>
                                                                {{ $lt['numero_lote'] }} (Vence: {{ \Carbon\Carbon::parse($lt['fecha_vencimiento'])->format('d/m/Y') }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input type="text" 
                                                           value="{{ $item['numero_lote'] ?? '' }}" 
                                                           wire:change="asignarLoteItem({{ $index }}, $event.target.value)"
                                                           wire:blur="asignarLoteItem({{ $index }}, $event.target.value)"
                                                           placeholder="N° Lote" 
                                                           class="text-xs py-0.5 px-2 border border-amber-300 rounded-md bg-amber-50/70 text-amber-950 font-mono w-28 focus:ring-1 focus:ring-amber-500">
                                                @endif
                                            </div>
                                        @endif

                                        @if($tieneSeriales || !empty($listaSeriales))
                                            <div class="mt-1.5 flex items-center space-x-1.5 text-xs">
                                                <span class="text-[10px] font-bold text-sky-800 bg-sky-100 px-1.5 py-0.5 rounded flex items-center space-x-1">
                                                    <span>🔢</span>
                                                    <span>Serial/IMEI:</span>
                                                </span>
                                                @if(!empty($listaSeriales))
                                                    <select wire:change="asignarSerialItem({{ $index }}, $event.target.value)"
                                                            class="text-xs py-0.5 px-2 border border-sky-300 rounded-md bg-sky-50/70 text-sky-950 font-mono font-medium focus:ring-1 focus:ring-sky-500">
                                                        <option value="">-- Seleccionar Serial --</option>
                                                        @foreach($listaSeriales as $srl)
                                                            <option value="{{ $srl }}" {{ ($item['serial_imei'] ?? '') === $srl ? 'selected' : '' }}>
                                                                {{ $srl }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input type="text" 
                                                           value="{{ $item['serial_imei'] ?? '' }}" 
                                                           wire:change="asignarSerialItem({{ $index }}, $event.target.value)"
                                                           wire:blur="asignarSerialItem({{ $index }}, $event.target.value)"
                                                           placeholder="Serial / IMEI" 
                                                           class="text-xs py-0.5 px-2 border border-sky-300 rounded-md bg-sky-50/70 text-sky-950 font-mono w-36 focus:ring-1 focus:ring-sky-500">
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="bg-slate-100 text-slate-600 text-xs px-2 py-0.5 rounded font-mono">{{ $item['unidad'] }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-medium text-slate-600">
                                        ${{ number_format($item['precio_unitario_ref'], ($item['es_pesable'] ?? false) ? 4 : 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-medium text-slate-800">
                                        {{ number_format($item['precio_unitario_base'], ($item['es_pesable'] ?? false) ? 4 : 2) }} Bs.
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <input type="number" 
                                               min="{{ ($item['es_pesable'] ?? false) ? '0.0001' : '1' }}" 
                                               step="{{ ($item['es_pesable'] ?? false) ? '0.0001' : '1' }}"
                                               max="{{ $item['stock_disponible'] }}"
                                               value="{{ ($item['es_pesable'] ?? false) ? number_format($item['cantidad'], 4, '.', '') : (int)$item['cantidad'] }}"
                                               wire:change="actualizarCantidad({{ $index }}, $event.target.value)"
                                               wire:blur="actualizarCantidad({{ $index }}, $event.target.value)"
                                               wire:keydown.enter.prevent="actualizarCantidad({{ $index }}, $event.target.value)"
                                               class="w-24 text-center border border-slate-300 rounded-lg py-1 px-1 text-sm font-bold font-mono focus:ring-2 focus:ring-indigo-500">
                                        @if(($item['unidades_por_caja'] ?? 1) > 1)
                                            <button type="button" 
                                                    wire:click="sumarCajaBulto({{ $index }})"
                                                    class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold block mx-auto mt-1 bg-indigo-50 hover:bg-indigo-100 px-1.5 py-0.5 rounded transition cursor-pointer"
                                                    title="Sumar 1 caja/bulto completo (+{{ (float)$item['unidades_por_caja'] }} unidades)">
                                                +1 Caja ({{ (float)$item['unidades_por_caja'] }})
                                            </button>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold font-mono text-slate-900">
                                        {{ number_format($item['total'], 2) }} Bs.
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button wire:click="eliminarItem({{ $index }})" 
                                                class="text-rose-500 hover:text-rose-700 p-1 hover:bg-rose-50 rounded transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-16 text-center text-slate-400">
                                        <div class="flex flex-col items-center justify-center">
                                            <svg class="w-12 h-12 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                            </svg>
                                            <p class="text-sm font-medium">El carrito de venta está vacío</p>
                                            <p class="text-xs text-slate-400">Presione [F2] o escanee un código de barras para comenzar.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Barra Inferior de Acciones Rápidas -->
                <div class="p-3 bg-slate-50 border-t border-slate-200 flex justify-between items-center text-xs text-slate-500">
                    <span>Total Ítems: <strong>{{ count($carrito) }}</strong> renglones</span>
                    <button wire:click="solicitarVaciarCarrito" 
                            @click="confirm('¿Desea vaciar todos los renglones del carrito?') || $event.stopImmediatePropagation()"
                            class="text-rose-600 hover:underline font-semibold">
                        Vaciar Carrito
                    </button>
                </div>
            </div>
        </main>

        <!-- Columna Derecha: Liquidación Fiscal y Resumen (Más Angosto / Optimizado POS) -->
        <aside class="w-full lg:w-72 xl:w-80 flex-shrink-0 bg-white border-t lg:border-t-0 lg:border-l border-slate-200 flex flex-col justify-between p-3.5 sm:p-4 shadow-lg lg:overflow-y-auto">
            
            <div class="space-y-4">
                <div class="border-b border-slate-200 pb-2.5">
                    <h2 class="text-base font-bold text-slate-900 leading-tight">Resumen Fiscal de Factura</h2>
                    <p class="text-[11px] text-slate-500">Libro de Ventas • Alícuotas según Ley</p>
                </div>

                <!-- Desglose Impositivo y Subtotales -->
                <div class="space-y-1.5 text-xs text-slate-600">
                    <div class="flex justify-between">
                        <span>Subtotal Neto:</span>
                        <span class="font-semibold text-slate-800 font-mono">{{ number_format($this->totales['subtotal'], 2) }} Bs.</span>
                    </div>

                    @if($this->totales['exento'] > 0)
                        <div class="flex justify-between text-[11px] text-slate-500">
                            <span>Monto Exento (0%):</span>
                            <span class="font-mono">{{ number_format($this->totales['exento'], 2) }} Bs.</span>
                        </div>
                    @endif

                    @if($this->totales['base16'] > 0)
                        <div class="flex justify-between text-[11px] text-slate-500">
                            <span>Base Imponible (16%):</span>
                            <span class="font-mono">{{ number_format($this->totales['base16'], 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-xs text-slate-700 font-semibold">
                            <span>IVA General (16%):</span>
                            <span class="font-mono">{{ number_format($this->totales['iva16'], 2) }} Bs.</span>
                        </div>
                    @endif

                    @if($this->totales['base8'] > 0)
                        <div class="flex justify-between text-[11px] text-slate-500">
                            <span>Base Imponible (8%):</span>
                            <span class="font-mono">{{ number_format($this->totales['base8'], 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-xs text-slate-700 font-semibold">
                            <span>IVA Reducido (8%):</span>
                            <span class="font-mono">{{ number_format($this->totales['iva8'], 2) }} Bs.</span>
                        </div>
                    @endif

                    <!-- Descuento Global -->
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-600">Descuento (%):</span>
                        <input type="number" 
                               min="0" 
                               max="100" 
                               wire:model.live.debounce.400ms="descuentoPorcentaje" 
                               class="w-16 text-right border border-slate-300 rounded px-1.5 py-0.5 text-xs font-bold font-mono focus:ring-1 focus:ring-indigo-500">
                    </div>

                    @if($this->totales['descuento_monto'] > 0)
                        <div class="flex justify-between text-xs text-rose-600 font-semibold">
                            <span>Monto Descontado:</span>
                            <span class="font-mono">-{{ number_format($this->totales['descuento_monto'], 2) }} Bs.</span>
                        </div>
                    @endif
                </div>

                <!-- Tarjeta de Total a Pagar Bimoneda Compacta -->
                <div class="bg-gradient-to-br from-slate-900 to-indigo-950 p-4 rounded-xl text-white shadow-xl space-y-1.5">
                    <span class="text-[10px] uppercase font-bold tracking-widest text-indigo-300 block">Total a Cancelar</span>
                    
                    <div class="flex items-baseline justify-between">
                        <span class="text-xs font-medium text-slate-300">VES:</span>
                        <span class="text-2xl font-black text-emerald-400 font-mono">
                            {{ number_format($this->totales['total_base'], 2) }} <span class="text-xs font-normal">Bs.</span>
                        </span>
                    </div>

                    <div class="flex items-baseline justify-between pt-1.5 border-t border-slate-800 text-xs">
                        <span class="text-[11px] font-medium text-slate-400">USD:</span>
                        <span class="text-lg font-bold text-amber-400 font-mono">
                            ${{ number_format($this->totales['total_ref'], 2) }} <span class="text-[10px] font-normal">USD</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Botón Maestro de Cobro y Facturación -->
            <div class="space-y-2 pt-4 border-t border-slate-200">
                <button type="button" 
                        wire:click="abrirCobro"
                        @disabled(count($carrito) === 0)
                        class="w-full py-3 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-black text-base rounded-xl shadow-lg hover:shadow-emerald-600/30 transition flex items-center justify-center space-x-2 cursor-pointer active:scale-98">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <span class="tracking-wide">COBRAR [F4]</span>
                </button>
            </div>
        </aside>
    </div>

    <!-- Barra Inferior Fija de Cobro Rápido para Dispositivos Móviles y Tablets -->
    <div class="lg:hidden sticky bottom-0 inset-x-0 z-30 bg-slate-900 border-t border-slate-800 px-4 py-3 flex items-center justify-between gap-3 shadow-2xl">
        <div class="min-w-0 flex-1">
            <span class="text-[10px] text-slate-400 uppercase font-bold block leading-none">Total Factura:</span>
            <div class="flex items-baseline space-x-2 mt-1 truncate">
                <span class="text-lg font-black text-emerald-400 font-mono">{{ number_format($this->totales['total_base'], 2) }} Bs.</span>
                <span class="text-xs font-bold text-amber-400 font-mono">(${{ number_format($this->totales['total_ref'], 2) }})</span>
            </div>
        </div>
        <button type="button" 
                wire:click="abrirCobro"
                @disabled(count($carrito) === 0)
                class="px-5 py-3 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-700 text-white font-black rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-emerald-600/30 active:scale-95 transition flex-shrink-0 cursor-pointer">
            <span class="text-base">💳</span>
            <span>COBRAR ({{ count($carrito) }})</span>
        </button>
    </div>
    </div>

    <!-- MODAL DE COBRO COMBINADO (SPLIT PAYMENT MULTIMONEDA) -->
    @if($mostrarModalCobro)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold">Liquidación y Métodos de Pago Combinados</h3>
                        <p class="text-xs text-slate-400">Soporte Multimoneda: Efectivo Bs./$, Pago Móvil, Punto de Venta, Zelle y Crédito</p>
                    </div>
                    <button wire:click="$set('mostrarModalCobro', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-5">
                    
                    <!-- Resumen Multimoneda: Facturado, Abonado y Restante en Bs. y Dólares -->
                    <div class="grid grid-cols-3 gap-3 bg-slate-900 p-3.5 rounded-2xl text-center text-white border border-slate-800 shadow-lg">
                        <!-- FACTURADO -->
                        <div class="p-2.5 bg-slate-800/70 rounded-xl border border-slate-700/60">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Facturado (Total)</span>
                            <span class="text-base sm:text-lg font-black text-white block mt-0.5 font-mono">
                                {{ number_format($this->totales['total_base'], 2) }} Bs.
                            </span>
                            <span class="text-xs font-bold text-amber-400 block font-mono">
                                ${{ number_format($this->totales['total_ref'], 2) }} USD
                            </span>
                        </div>

                        <!-- ABONADO -->
                        <div class="p-2.5 bg-slate-800/70 rounded-xl border border-slate-700/60">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Abonado (Pagado)</span>
                            <span class="text-base sm:text-lg font-black text-emerald-400 block mt-0.5 font-mono">
                                {{ number_format($this->totalPagadoBase, 2) }} Bs.
                            </span>
                            <span class="text-xs font-bold text-emerald-300 block font-mono">
                                ${{ number_format($this->totalPagadoRef, 2) }} USD
                            </span>
                        </div>

                        <!-- RESTANTE -->
                        <div class="p-2.5 bg-slate-800/70 rounded-xl border border-slate-700/60">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Resta (Por Pagar)</span>
                            <span class="text-base sm:text-lg font-black {{ $this->restantePorPagarBase > 0.05 ? 'text-rose-400' : 'text-emerald-400' }} block mt-0.5 font-mono">
                                {{ number_format($this->restantePorPagarBase, 2) }} Bs.
                            </span>
                            <span class="text-xs font-bold {{ $this->restantePorPagarRef > 0.01 ? 'text-rose-300' : 'text-emerald-300' }} block font-mono">
                                ${{ number_format($this->restantePorPagarRef, 2) }} USD
                            </span>
                        </div>
                    </div>

                    <!-- Banner de Vuelto / Cambio a Devolver en Bs. y Dólares -->
                    @if($this->cambioBase > 0)
                        <div class="bg-amber-50 border-2 border-amber-400 p-4 rounded-2xl text-amber-950 shadow-md space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2.5">
                                    <span class="text-3xl">💵</span>
                                    <div>
                                        <span class="text-xs font-black uppercase tracking-wider text-amber-950 block">Vuelto / Cambio a Entregar al Cliente:</span>
                                        <span class="text-[11px] text-amber-800">Verifique el dinero a entregar antes de emitir la factura</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-xl font-black text-amber-950 block font-mono">{{ number_format($this->cambioBase, 2) }} Bs.</span>
                                    @if($this->cambioRef > 0)
                                        <span class="text-xs font-bold text-amber-800 block font-mono">≈ ${{ number_format($this->cambioRef, 2) }} USD</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Selector de Modalidad de Entrega de Vuelto -->
                            <div class="pt-2.5 border-t border-amber-200 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-amber-900">Modalidad en que entrega el vuelto:</span>
                                <div class="flex items-center space-x-2 text-xs font-bold">
                                    <label class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border cursor-pointer transition {{ $metodoCambio === 'EFECTIVO_BS' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-white text-slate-700 border-amber-300 hover:bg-amber-100' }}">
                                        <input type="radio" wire:model.live="metodoCambio" value="EFECTIVO_BS" class="hidden">
                                        <span>💵 Efectivo Bs.</span>
                                    </label>
                                    <label class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border cursor-pointer transition {{ $metodoCambio === 'EFECTIVO_USD' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-white text-slate-700 border-amber-300 hover:bg-amber-100' }}">
                                        <input type="radio" wire:model.live="metodoCambio" value="EFECTIVO_USD" class="hidden">
                                        <span>💲 Divisa $ USD</span>
                                    </label>
                                    <label class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg border cursor-pointer transition {{ $metodoCambio === 'PAGO_MOVIL' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-white text-slate-700 border-amber-300 hover:bg-amber-100' }}">
                                        <input type="radio" wire:model.live="metodoCambio" value="PAGO_MOVIL" class="hidden">
                                        <span>📱 Pago Móvil</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- ASIGNACIÓN COMERCIAL: VENDEDOR Y CAJA EN QUE FUE ATENDIDO EL CLIENTE -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-100/90 p-3.5 rounded-2xl border border-slate-200">
                        <!-- Vendedor que Atendió -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center space-x-1.5">
                                    <span>👤</span>
                                    <span>Vendedor que Atendió:</span>
                                </label>
                                <button type="button" 
                                        wire:click="abrirModalNuevoVendedor" 
                                        class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold flex items-center space-x-0.5 cursor-pointer"
                                        title="Registrar nuevo vendedor">
                                    <span>+</span>
                                    <span>Nuevo Vendedor</span>
                                </button>
                            </div>
                            <select wire:model.live="vendedorId" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500 shadow-sm cursor-pointer">
                                @forelse($vendedores as $v)
                                    <option value="{{ $v->id }}">{{ $v->nombre }} @if($v->codigo)({{ $v->codigo }})@endif</option>
                                @empty
                                    <option value="">Mostrador General</option>
                                @endforelse
                            </select>
                        </div>

                        <!-- Caja / Terminal de Cobro -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center space-x-1.5">
                                    <span>🖥️</span>
                                    <span>Caja en que se Cobra:</span>
                                </label>
                                <button type="button" 
                                        wire:click="abrirModalNuevaCaja" 
                                        class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold flex items-center space-x-0.5 cursor-pointer"
                                        title="Registrar nueva caja">
                                    <span>+</span>
                                    <span>Nueva Caja</span>
                                </button>
                            </div>
                            <select wire:model.live="cajaId" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500 shadow-sm cursor-pointer">
                                @forelse($cajas as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->nombre }} ({{ $c->codigo }}) - {{ $c->usuario ? 'Atendida por: ' . $c->usuario->nombre : 'Rotativa / Sin Asignar' }}
                                    </option>
                                @empty
                                    <option value="">Caja 01 - Principal</option>
                                @endforelse
                            </select>
                            @if($this->cajaSeleccionada)
                                <div class="mt-1 flex items-center justify-between text-[11px] px-1">
                                    <span class="text-slate-500">
                                        Atendida por: <strong class="text-sky-700">{{ $this->cajaSeleccionada->usuario ? $this->cajaSeleccionada->usuario->nombre : 'Sin Asignar (Rotativa)' }}</strong>
                                    </span>
                                    <button type="button" 
                                            wire:click="abrirModalCambiarUsuarioCaja" 
                                            class="text-indigo-600 hover:text-indigo-800 font-bold underline cursor-pointer text-[10px]">
                                        Modificar Cajero
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- FLUJO DE PAGO: 1° MÉTODO/MONEDA -> 2° MONTO Y TASA DE CAMBIO -->
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-4">
                        
                        <!-- PASO 1: SELECCIÓN DE MÉTODO DE PAGO Y MONEDA -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1.5">
                                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px] font-black">1</span>
                                    <span>Seleccionar Método de Pago / Moneda:</span>
                                </span>
                                <span class="text-[10px] text-slate-500 font-medium">USD, EUR, Bs., Pago Móvil, Zelle o Crédito</span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach($metodosPago as $met)
                                    @php
                                        $esSeleccionado = ($metodoPagoId == $met->id);
                                        $textoBusqueda = strtoupper($met->codigo . ' ' . $met->nombre);
                                        $iconoMet = match(true) {
                                            str_contains($textoBusqueda, 'DIVISA') || str_contains($textoBusqueda, 'DOLAR') || str_contains($textoBusqueda, 'USD') => '💵',
                                            str_contains($textoBusqueda, 'EUR') || str_contains($textoBusqueda, 'EURO') => '💶',
                                            str_contains($textoBusqueda, 'PESO') || str_contains($textoBusqueda, 'COP') => '🇨🇴',
                                            str_contains($textoBusqueda, 'MOVIL') || str_contains($textoBusqueda, 'PAGO_MOVIL') => '📱',
                                            str_contains($textoBusqueda, 'PUNTO') || str_contains($textoBusqueda, 'POS') || str_contains($textoBusqueda, 'TARJETA') || str_contains($textoBusqueda, 'DEBITO') => '💳',
                                            str_contains($textoBusqueda, 'ZELLE') => '⚡',
                                            str_contains($textoBusqueda, 'BANCO') || str_contains($textoBusqueda, 'TRANSF') || str_contains($textoBusqueda, 'BNC') || str_contains($textoBusqueda, 'BDV') || str_contains($textoBusqueda, 'VENEZUELA') || str_contains($textoBusqueda, 'BANESCO') || str_contains($textoBusqueda, 'MERCANTIL') || str_contains($textoBusqueda, 'PROVINCIAL') => '🏦',
                                            str_contains($textoBusqueda, 'CREDITO') => '📝',
                                            default => '💰',
                                        };
                                    @endphp
                                    <button type="button" 
                                            wire:click="seleccionarMetodo({{ $met->id }})"
                                            class="p-2 rounded-xl border text-left text-xs transition flex items-center space-x-2 {{ $esSeleccionado ? 'bg-indigo-600 text-white border-indigo-600 shadow-md shadow-indigo-600/30' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100 hover:border-slate-300' }}">
                                        <span class="text-base flex-shrink-0">{{ $iconoMet }}</span>
                                        <div class="overflow-hidden min-w-0">
                                            <strong class="block truncate leading-tight text-[11px]">{{ $met->nombre }}</strong>
                                            <div class="flex items-center space-x-1">
                                                <span class="text-[9px] block truncate font-mono {{ $esSeleccionado ? 'text-indigo-200' : 'text-slate-400' }}">
                                                    {{ $met->moneda ? $met->moneda->codigo : 'Crédito' }}
                                                </span>
                                                @if($met->cuenta_contable_codigo)
                                                    <span class="text-[8px] font-mono px-1 rounded {{ $esSeleccionado ? 'bg-indigo-700 text-indigo-100' : 'bg-slate-100 text-slate-500' }}">
                                                        {{ $met->cuenta_contable_codigo }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- PASO 2: INGRESO DEL MONTO Y TASA DE CAMBIO APLICADA -->
                        <div class="pt-3 border-t border-slate-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1.5">
                                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px] font-black">2</span>
                                    <span>Monto a Abonar en {{ $this->metodoSeleccionado?->moneda?->nombre ?? 'Moneda' }}:</span>
                                </span>

                                <!-- TASA DEL DÓLAR USADA AL MOMENTO DE PAGAR -->
                                <div class="inline-flex items-center px-2 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-300 text-[11px] font-bold">
                                    <span>💵 Tasa Oficial Usada:</span>
                                    <span class="ml-1 font-mono text-emerald-950 font-black">1 USD = {{ number_format($this->tasaCambio, 2) }} Bs.</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
                                <div>
                                    <label class="text-[11px] text-slate-600 font-semibold block mb-1">
                                        Monto en {{ $this->metodoSeleccionado?->moneda?->nombre ?? 'Moneda' }} ({{ $this->metodoSeleccionado?->moneda?->simbolo ?? 'Bs.' }}):
                                    </label>
                                    <div class="relative">
                                        <input type="number" 
                                               step="0.01" 
                                               wire:model.live="montoPagoIngresado" 
                                               wire:keydown.enter.prevent="agregarPago"
                                               class="w-full bg-white border-2 border-indigo-200 focus:border-indigo-600 rounded-xl px-3 py-2 text-base font-black text-slate-900 focus:ring-2 focus:ring-indigo-500 font-mono">
                                        <span class="absolute right-3 top-2.5 text-xs font-bold text-slate-400">
                                            {{ $this->metodoSeleccionado?->moneda?->codigo ?? 'VES' }}
                                        </span>
                                    </div>

                                    <!-- Billetes / Atajos Rápidos de Pago -->
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <span class="text-[10px] text-slate-400 font-bold uppercase">Billetes:</span>
                                        @if($this->metodoSeleccionado?->moneda?->es_referencia || $this->metodoSeleccionado?->moneda?->codigo === 'USD')
                                            <button type="button" wire:click="setMontoRapido(5)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$5</button>
                                            <button type="button" wire:click="setMontoRapido(10)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$10</button>
                                            <button type="button" wire:click="setMontoRapido(20)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$20</button>
                                            <button type="button" wire:click="setMontoRapido(50)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$50</button>
                                            <button type="button" wire:click="setMontoRapido(100)" class="px-2 py-0.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-bold rounded">$100</button>
                                        @endif
                                        <button type="button" wire:click="seleccionarMetodo({{ $this->metodoPagoId }})" class="px-2 py-0.5 bg-indigo-100 hover:bg-indigo-200 text-indigo-700 text-[10px] font-bold rounded">
                                            Restante Exacto
                                        </button>
                                    </div>
                                </div>

                                <!-- Previsualización de Equivalencia y Datos Bancarios -->
                                <div class="bg-white p-3 rounded-xl border border-slate-200 space-y-2">
                                    <div>
                                        <span class="text-[10px] text-slate-500 font-bold uppercase block">Equivalencia al Momento de Pagar:</span>
                                        <div class="mt-0.5">
                                            <span class="text-base font-black text-indigo-900 block font-mono">
                                                {{ number_format($this->equivalenteBaseIngresado, 2) }} Bs.
                                            </span>
                                            @if($this->tasaPagoActual > 1)
                                                <span class="text-[10px] text-slate-500 font-medium block">
                                                    Tasa aplicada: {{ number_format($this->tasaPagoActual, 2) }} Bs. por 1 {{ $this->metodoSeleccionado?->moneda?->codigo ?? 'USD' }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                                        <input type="text" 
                                               wire:model="referenciaPago" 
                                               placeholder="N° Referencia / Lote" 
                                               class="w-full bg-slate-50 border border-slate-300 rounded-lg p-1.5 text-xs">
                                        <input type="text" 
                                               wire:model="bancoOrigen" 
                                               placeholder="Banco Origen" 
                                               class="w-full bg-slate-50 border border-slate-300 rounded-lg p-1.5 text-xs">
                                    </div>
                                </div>
                            </div>

                            <button type="button" 
                                    wire:click="agregarPago"
                                    class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-bold rounded-xl text-xs shadow-md shadow-indigo-600/30 transition flex items-center justify-center space-x-2">
                                <span>+</span>
                                <span>REGISTRAR ABONO / PAGO</span>
                            </button>

                            <!-- AVISO DE LO QUE SE DEBE / RESTANTE POR PAGAR (UBICADO DEBAJO DEL BOTÓN DE REGISTRAR ABONO) -->
                            <div class="mt-2.5 p-3 rounded-2xl border text-center transition-all duration-200 {{ $this->restantePorPagarBase > 0.05 ? 'bg-rose-50 border-rose-300 text-rose-950 shadow-sm' : ($this->cambioBase > 0 ? 'bg-amber-50 border-amber-300 text-amber-950 shadow-sm' : 'bg-emerald-50 border-emerald-300 text-emerald-950 shadow-sm') }}">
                                @if($this->restantePorPagarBase > 0.05)
                                    <div class="flex items-center justify-between">
                                        <div class="text-left">
                                            <span class="text-[10px] text-rose-600 font-black uppercase tracking-wider block flex items-center gap-1">
                                                <span>⚠️</span>
                                                <span>AVISO: RESTANTE POR PAGAR (SE DEBE)</span>
                                            </span>
                                            <span class="text-[11px] text-rose-700 font-medium">Falta por cubrir para completar la factura:</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-base sm:text-lg font-black text-rose-600 font-mono block leading-tight">
                                                {{ number_format($this->restantePorPagarBase, 2) }} Bs.
                                            </span>
                                            <span class="text-xs font-bold text-rose-500 font-mono block">
                                                ≈ ${{ number_format($this->restantePorPagarRef, 2) }} USD
                                            </span>
                                        </div>
                                    </div>
                                @elseif($this->cambioBase > 0)
                                    <div class="flex items-center justify-between">
                                        <div class="text-left">
                                            <span class="text-[10px] text-amber-800 font-black uppercase tracking-wider block flex items-center gap-1">
                                                <span>💵</span>
                                                <span>VUELTO / CAMBIO A ENTREGAR AL CLIENTE</span>
                                            </span>
                                            <span class="text-[11px] text-amber-700 font-medium">Entregar en efectivo al cliente:</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-base sm:text-lg font-black text-amber-900 font-mono block leading-tight">
                                                {{ number_format($this->cambioBase, 2) }} Bs.
                                            </span>
                                            <span class="text-xs font-bold text-amber-700 font-mono block">
                                                ≈ ${{ number_format($this->cambioRef, 2) }} USD
                                            </span>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center justify-center space-x-2 text-emerald-800 py-0.5">
                                        <span class="text-base font-black">✓</span>
                                        <span class="text-xs font-black uppercase tracking-wider">¡TOTAL PAGADO CUBIERTO! NO SE DEBE NADA (0.00 Bs. Pendientes)</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- LISTA DE PAGOS ASIGNADOS A LA FACTURA CON LA TASA DEL DÓLAR USADA -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Pagos Asignados a la Factura</h4>
                            <span class="text-xs text-slate-500 font-mono">{{ count($pagosRegistrados) }} abono(s)</span>
                        </div>

                        <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden max-h-48 overflow-y-auto bg-slate-50">
                            @forelse($pagosRegistrados as $idx => $p)
                                <div class="p-3 bg-white flex justify-between items-center text-xs hover:bg-slate-50 transition">
                                    <div class="space-y-0.5">
                                        <p class="font-bold text-slate-900 text-sm flex items-center space-x-1.5">
                                            <span>{{ $p['nombre_metodo'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-100 text-indigo-700">
                                                {{ $p['simbolo_moneda'] ?? '' }}{{ number_format($p['monto_en_moneda'], 2) }} {{ $p['codigo_moneda'] ?? '' }}
                                            </span>
                                        </p>
                                        <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-2">
                                            @if($p['tasa_cambio_pago'] > 1)
                                                <span class="inline-flex items-center text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                                    💵 Tasa usada: {{ number_format($p['tasa_cambio_pago'], 2) }} Bs./$
                                                </span>
                                            @endif
                                            @if($p['referencia_operacion'])
                                                <span>Ref: <strong class="text-slate-700 font-mono">{{ $p['referencia_operacion'] }}</strong></span>
                                            @endif
                                            @if($p['banco_origen'])
                                                <span>• Banco: <strong class="text-slate-700">{{ $p['banco_origen'] }}</strong></span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-3 text-right">
                                        <div>
                                            <span class="font-black text-slate-900 block text-sm font-mono">
                                                {{ number_format($p['monto_equivalente_base'], 2) }} Bs.
                                            </span>
                                            <span class="text-[10px] text-slate-400 block font-mono">Equivalente Fiscal</span>
                                        </div>
                                        <button type="button" 
                                                wire:click="eliminarPago({{ $idx }})" 
                                                class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded font-bold text-base" 
                                                title="Eliminar este abono">&times;</button>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-xs text-slate-400 bg-white">
                                    <span class="text-2xl block mb-1">💳</span>
                                    No hay pagos registrados aún. Seleccione el método arriba y haga clic en "REGISTRAR ABONO / PAGO".
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Footer del Modal -->
                <div class="bg-slate-100 px-6 py-4 flex justify-between items-center border-t border-slate-200">
                    <button wire:click="$set('mostrarModalCobro', false)" class="px-4 py-2 text-slate-600 hover:text-slate-800 text-sm font-semibold">
                        Cancelar
                    </button>

                    <button type="button" 
                            wire:click="procesarVenta"
                            wire:loading.attr="disabled"
                            @disabled(!empty($pagosRegistrados) && $this->restantePorPagarBase > 0.05)
                            class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold rounded-xl shadow-lg transition flex items-center space-x-2">
                        <span wire:loading.remove wire:target="procesarVenta">CONFIRMAR Y EMITIR FACTURA [F12]</span>
                        <span wire:loading wire:target="procesarVenta" class="flex items-center space-x-2">
                            <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>PROCESANDO FACTURA...</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL DE FACTURA RECIÉN EMITIDA / IMPRESIÓN FISCAL INMEDIATA -->
    @if($mostrarModalFacturaEmitida)
        @php
            $facturaPOS = $this->facturaReciente;
            $empresaDatos = $this->empresa;
        @endphp

        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl overflow-hidden flex flex-col max-h-[92vh]">
                
                <!-- Barra Superior de Acciones Rápidas (No Imprimible) -->
                <div class="no-print bg-slate-900 text-white p-4 sm:p-5 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-xl text-emerald-400 shadow-inner">
                            ✓
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-black uppercase tracking-wider text-emerald-400 bg-emerald-950/80 px-2 py-0.5 rounded-md border border-emerald-500/30">
                                    ¡Factura Emitida con Éxito!
                                </span>
                            </div>
                            <h3 class="text-base sm:text-lg font-black text-white font-mono mt-0.5">
                                {{ $facturaRecienteNumero }}
                            </h3>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 sm:space-x-3">
                        <!-- Botón Principal: Imprimir Factura Ahora -->
                        <button type="button" 
                                @click="imprimirFacturaPos()"
                                class="py-2.5 px-4 sm:px-6 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl text-xs sm:text-sm font-black shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2 cursor-pointer transform active:scale-95">
                            <span class="text-base">🖨️</span>
                            <span>IMPRIMIR FACTURA AHORA</span>
                        </button>

                        <!-- Botón Nueva Venta -->
                        <button type="button" 
                                wire:click="cerrarModalFacturaEmitida"
                                class="py-2.5 px-3 sm:px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 cursor-pointer">
                            <span>➕</span>
                            <span>Nueva Venta</span>
                        </button>
                    </div>
                </div>

                <!-- Sub-barra informativa y accesos secundarios (No Imprimible) -->
                <div class="no-print bg-slate-50 px-5 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-2">
                    <div class="flex items-center space-x-2">
                        <span class="text-emerald-700 font-bold">✓ Inventario rebajado</span>
                        <span>&bull;</span>
                        <span class="text-indigo-700 font-bold">✓ Asiento contable registrado en Libro Diario</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <a href="{{ route('admin.facturas') }}" 
                           class="text-indigo-600 hover:text-indigo-800 font-bold underline flex items-center space-x-1">
                            <span>🧾</span>
                            <span>Ver en Facturas del Día</span>
                        </a>
                    </div>
                </div>

                <!-- SECCIÓN IMPRIMIBLE / VISTA PREVIA FISCAL (ID: seccion-impresion-pos) -->
                <div id="seccion-impresion-pos" class="p-6 md:p-8 space-y-5 bg-white text-slate-900 text-xs font-sans max-h-[70vh] overflow-y-auto">
                    @if($facturaPOS)
                        <!-- Membrete Dinámico de la Empresa -->
                        <div class="text-center border-b border-slate-300 pb-4">
                            @if($empresaDatos->logo_url)
                                <div class="mb-2 flex justify-center">
                                    <img src="{{ $empresaDatos->logo_url }}" alt="Logo" class="h-16 max-w-[220px] object-contain">
                                </div>
                            @endif

                            <h2 class="text-base font-black tracking-wider uppercase text-slate-900 leading-snug">
                                {{ $empresaDatos->nombre_razon_social }}
                            </h2>

                            @if($empresaDatos->nombre_comercial)
                                <p class="text-xs font-bold text-indigo-700">"{{ $empresaDatos->nombre_comercial }}"</p>
                            @endif

                            <p class="text-[11px] font-bold text-slate-700 mt-0.5">
                                RIF: <span class="font-mono">{{ $empresaDatos->identificacion_fiscal }}</span>
                                &bull; <span class="text-indigo-900 font-semibold">{{ $empresaDatos->condicion_seniat }}</span>
                                @if($empresaDatos->propietario_representante)
                                    &bull; Propietario: {{ $empresaDatos->propietario_representante }}
                                @endif
                            </p>

                            @if($empresaDatos->direccion)
                                <p class="text-[10px] text-slate-600 leading-tight mt-0.5">
                                    {{ $empresaDatos->direccion }}
                                    @if($empresaDatos->ciudad) &bull; {{ $empresaDatos->ciudad }} @endif
                                </p>
                            @endif

                            @if($empresaDatos->telefono_principal || $empresaDatos->telefono_secundario || $empresaDatos->email)
                                <p class="text-[10px] text-slate-600 mt-0.5">
                                    @if($empresaDatos->telefono_principal || $empresaDatos->telefono_secundario)
                                        Teléfonos: {{ $empresaDatos->telefono_principal }} {{ $empresaDatos->telefono_secundario ? '/ ' . $empresaDatos->telefono_secundario : '' }}
                                    @endif
                                    @if($empresaDatos->email)
                                        &bull; {{ $empresaDatos->email }}
                                    @endif
                                </p>
                            @endif

                            @if($empresaDatos->slogan)
                                <p class="text-[9px] italic text-slate-500 font-medium mt-1">"{{ $empresaDatos->slogan }}"</p>
                            @endif

                            <!-- Denominación del Documento y Condición Tributaria Especial -->
                            <div class="mt-2.5 flex flex-col items-center justify-center space-y-1">
                                <span class="px-4 py-1 bg-slate-900 text-white rounded-lg font-black text-xs uppercase tracking-widest border border-slate-700">
                                    {{ $facturaPOS->denominacion_documento }}
                                </span>
                                @if($empresaDatos->es_contribuyente_formal)
                                    <div class="py-1 px-3 bg-amber-50 border border-amber-300 rounded text-amber-900 font-black text-[10px] tracking-wide uppercase inline-block">
                                        CONTRIBUYENTE FORMAL DEL IVA - NO SUJETO AL COBRO NI RETENCIÓN DEL IMPUESTO AL VALOR AGREGADO (ART. 8 LEY DEL IVA)
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Datos del Documento y Control Fiscal -->
                        <div class="grid grid-cols-2 gap-4 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                            <div>
                                <div class="flex items-center space-x-1.5">
                                    <span class="font-bold text-slate-700">{{ $facturaPOS->denominacion_documento }} N°:</span>
                                    <span class="font-black text-indigo-700 font-mono text-sm">{{ $facturaPOS->numero_factura }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">N° CONTROL FISCAL:</span>
                                    <span class="font-mono text-slate-900 font-bold">{{ $facturaPOS->numero_control_fiscal }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">CÓDIGO OPERACIÓN:</span>
                                    <span class="font-mono text-indigo-900 font-bold bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200 text-[11px]">{{ $facturaPOS->codigo_operacion }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">DEPÓSITO / SUCURSAL:</span>
                                    <span class="text-slate-800">{{ $facturaPOS->deposito->nombre ?? 'Principal' }}</span>
                                </div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    <span class="font-bold text-sky-900">CAJA DE ATENCIÓN:</span>
                                    <span class="text-sky-800 font-bold bg-sky-100/80 px-1.5 py-0.5 rounded font-mono text-[11px]">{{ $facturaPOS->nombre_caja }}</span>
                                </div>
                                @if($facturaPOS->factura_origen_id)
                                    <div class="mt-1 text-[11px] font-semibold text-rose-700">
                                        <span>DOCUMENTO AFECTADO: Factura N° {{ $facturaPOS->facturaOrigen?->numero_factura }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="text-right">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <span class="font-bold text-slate-700">FECHA Y HORA (EXACTA):</span>
                                    <span class="font-mono font-semibold text-slate-900">{{ $facturaPOS->fecha_hora_emision_completa }}</span>
                                </div>
                                <div class="flex items-center justify-end space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">TASA OFICIAL BCV:</span>
                                    <span class="font-mono font-bold text-slate-900">{{ number_format($facturaPOS->tasa_cambio, 2) }} Bs./USD</span>
                                </div>
                                <div class="flex items-center justify-end space-x-1.5 mt-1">
                                    <span class="font-bold text-amber-900">VENDEDOR / ASESOR:</span>
                                    <span class="text-amber-800 font-bold bg-amber-100/80 px-1.5 py-0.5 rounded font-mono text-[11px]">{{ $facturaPOS->nombre_vendedor }}</span>
                                </div>
                                <div class="flex items-center justify-end space-x-1.5 mt-1">
                                    <span class="font-bold text-slate-700">CAJERO / OPERADOR:</span>
                                    <span class="text-slate-800">{{ $facturaPOS->usuario->nombre ?? 'Cajero' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Datos del Cliente -->
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block">Razón Social / Nombre:</span>
                                    <strong class="text-slate-900 text-xs block">{{ $facturaPOS->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL' }}</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block">Cédula / RIF:</span>
                                    <strong class="text-slate-900 text-xs font-mono block">{{ $facturaPOS->cliente->numero_documento ?? 'V-99999999' }}</strong>
                                </div>
                                @if($facturaPOS->cliente?->telefono)
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-500 uppercase block">Teléfono:</span>
                                        <span class="text-slate-800 text-[11px] font-mono block">{{ $facturaPOS->cliente->telefono }}</span>
                                    </div>
                                @endif
                                <div class="{{ $facturaPOS->cliente?->telefono ? '' : 'col-span-2' }}">
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block">Dirección Fiscal:</span>
                                    <span class="text-slate-700 text-[11px] block">{{ $facturaPOS->cliente->direccion ?? 'Ciudad' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tabla de Productos Facturados -->
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-slate-700 font-bold text-[10px] uppercase border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3 text-center">#</th>
                                        <th class="py-2 px-3">Código</th>
                                        <th class="py-2 px-3">Descripción</th>
                                        <th class="py-2 px-3 text-center">Cant.</th>
                                        <th class="py-2 px-3 text-right">P. Unit ($)</th>
                                        <th class="py-2 px-3 text-right">P. Unit (Bs.)</th>
                                        <th class="py-2 px-3 text-center">Alic.</th>
                                        <th class="py-2 px-3 text-right">Total (Bs.)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($facturaPOS->detalles as $idx => $det)
                                        <tr class="hover:bg-slate-50">
                                            <td class="py-2 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                                            <td class="py-2 px-3 font-mono text-[11px] text-slate-600">{{ $det->producto->codigo_interno ?? 'PROD' }}</td>
                                            <td class="py-2 px-3 font-bold text-slate-900">{{ $det->producto->nombre ?? 'Artículo' }}</td>
                                            @php
                                                $esPes = $det->producto?->es_pesable ?? false;
                                                $dPrecio = $esPes ? 4 : 2;
                                                $dCant = $esPes ? 4 : 2;
                                            @endphp
                                            <td class="py-2 px-3 text-center font-bold font-mono">
                                                {{ (float) $det->cantidad == (int) $det->cantidad ? (int) $det->cantidad : number_format($det->cantidad, $dCant) }}
                                                <span class="text-[9px] text-slate-500">{{ $det->producto->unidadMedida->abreviatura ?? 'UND' }}</span>
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-600">${{ number_format($det->precio_unitario_moneda_ref, $dPrecio) }}</td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-800">{{ number_format($det->precio_unitario_moneda_base, $dPrecio) }}</td>
                                            <td class="py-2 px-3 text-center font-mono text-[10px]">
                                                @if((float) $det->alicuota_iva == 0)
                                                    <span class="font-bold text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded">(E) 0%</span>
                                                @elseif((float) $det->alicuota_iva == 16.00)
                                                    <span class="font-bold text-slate-800 bg-slate-100 px-1.5 py-0.5 rounded">(G) 16%</span>
                                                @elseif((float) $det->alicuota_iva == 8.00)
                                                    <span class="font-bold text-indigo-800 bg-indigo-50 px-1.5 py-0.5 rounded">(R) 8%</span>
                                                @else
                                                    <span class="font-bold text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded">{{ number_format($det->alicuota_iva, 0) }}%</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-right font-bold font-mono text-slate-900">{{ number_format($det->total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Resumen Fiscal y Liquidación -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                            
                            <!-- Formas de Pago Aplicadas (Split Payments) -->
                            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Formas de Pago Aplicadas:</span>
                                <div class="space-y-1.5">
                                    @foreach($facturaPOS->pagos as $pago)
                                        <div class="flex justify-between items-center text-[11px] border-b border-slate-200/60 pb-1">
                                            <div>
                                                <span class="font-bold text-slate-800">{{ $pago->metodoPago->nombre ?? 'Método' }}</span>
                                                @if($pago->tasa_cambio_pago > 1)
                                                    <span class="text-[9px] text-emerald-700 font-bold block">
                                                        💵 Tasa del dólar usada: {{ number_format($pago->tasa_cambio_pago, 2) }} Bs./$
                                                    </span>
                                                @endif
                                                @if($pago->referencia_operacion)
                                                    <span class="text-[9px] text-slate-500 block font-mono">
                                                        Ref: {{ $pago->referencia_operacion }} @if($pago->banco_origen) ({{ $pago->banco_origen }}) @endif
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-right font-mono">
                                                <span class="text-slate-900 font-bold">{{ number_format($pago->monto_equivalente_base, 2) }} Bs.</span>
                                                @if($pago->tasa_cambio_pago > 1)
                                                    <span class="text-[10px] text-slate-500 block">(${{ number_format($pago->monto_en_moneda, 2) }} USD)</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Cuadro de Totales y Bases Imponibles -->
                            <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-1.5 text-[11px]">
                                <div class="flex justify-between text-slate-600">
                                    <span>Subtotal Neto:</span>
                                    <span class="font-mono font-bold">{{ number_format($facturaPOS->subtotal_neto, 2) }} Bs.</span>
                                </div>

                                @if($facturaPOS->monto_exento > 0)
                                    <div class="flex justify-between text-slate-600">
                                        <span>Monto Exento (E):</span>
                                        <span class="font-mono font-bold">{{ number_format($facturaPOS->monto_exento, 2) }} Bs.</span>
                                    </div>
                                @endif

                                @if($facturaPOS->base_imponible_general > 0)
                                    <div class="flex justify-between text-slate-600">
                                        <span>Base Imponible General (16%):</span>
                                        <span class="font-mono">{{ number_format($facturaPOS->base_imponible_general, 2) }} Bs.</span>
                                    </div>
                                    <div class="flex justify-between text-slate-600">
                                        <span>IVA General (16%):</span>
                                        <span class="font-mono font-bold">{{ number_format($facturaPOS->impuesto_general, 2) }} Bs.</span>
                                    </div>
                                @endif

                                @if($facturaPOS->base_imponible_reducida > 0)
                                    <div class="flex justify-between text-slate-600">
                                        <span>Base Imponible Reducida (8%):</span>
                                        <span class="font-mono">{{ number_format($facturaPOS->base_imponible_reducida, 2) }} Bs.</span>
                                    </div>
                                    <div class="flex justify-between text-slate-600">
                                        <span>IVA Reducido (8%):</span>
                                        <span class="font-mono font-bold">{{ number_format($facturaPOS->impuesto_reducido, 2) }} Bs.</span>
                                    </div>
                                @endif

                                @if($facturaPOS->descuento_monto > 0)
                                    <div class="flex justify-between text-rose-600 font-semibold">
                                        <span>Descuento ({{ number_format($facturaPOS->descuento_porcentaje, 1) }}%):</span>
                                        <span class="font-mono">-{{ number_format($facturaPOS->descuento_monto, 2) }} Bs.</span>
                                    </div>
                                @endif

                                <div class="border-t border-slate-300 pt-2 flex justify-between items-baseline">
                                    <strong class="text-sm text-slate-900 uppercase">Total a Pagar:</strong>
                                    <strong class="text-base text-emerald-700 font-mono font-black">
                                        {{ number_format($facturaPOS->total_neto_moneda_base, 2) }} Bs.
                                    </strong>
                                </div>

                                <div class="flex justify-between items-baseline text-xs text-amber-700 font-bold border-t border-dashed border-slate-200 pt-1">
                                    <span>Equivalente en Divisas:</span>
                                    <span class="font-mono">${{ number_format($facturaPOS->total_neto_moneda_referencia, 2) }} USD</span>
                                </div>

                                @if($facturaPOS->monto_recibido_base > 0)
                                    <div class="flex justify-between items-baseline text-[11px] text-slate-700 font-bold border-t border-slate-200 pt-1.5">
                                        <span>Total Pagado / Recibido:</span>
                                        <span class="font-mono">{{ number_format($facturaPOS->monto_recibido_base, 2) }} Bs. (${{ number_format($facturaPOS->monto_recibido_ref, 2) }})</span>
                                    </div>
                                @endif

                                @if($facturaPOS->monto_cambio_base > 0)
                                    <div class="flex justify-between items-baseline text-xs text-amber-900 font-black border-t border-slate-200 pt-1 bg-amber-50 px-2 py-1 rounded">
                                        <span>Cambio / Vuelto Entregado:</span>
                                        <span class="font-mono">
                                            @if($facturaPOS->metodo_cambio === 'EFECTIVO_USD')
                                                ${{ number_format($facturaPOS->monto_cambio_ref, 2) }} USD (Divisa)
                                            @elseif($facturaPOS->metodo_cambio === 'PAGO_MOVIL')
                                                {{ number_format($facturaPOS->monto_cambio_base, 2) }} Bs. (Pago Móvil)
                                            @else
                                                {{ number_format($facturaPOS->monto_cambio_base, 2) }} Bs. (Efectivo)
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>

                        </div>

                        <!-- Frase de Conformidad y Cláusula de Recepción (Código de Comercio y Ley del IVA) -->
                        <div class="mt-4 pt-3 border-t border-slate-300 text-[10px] text-slate-700 space-y-2">
                            <p class="italic text-center leading-snug font-medium">
                                "Recibí conforme la cantidad y calidad de los bienes y/o servicios descritos en este documento a entera satisfacción, aceptando expresamente los términos mercantiles y constituyendo título ejecutivo y de crédito según las leyes vigentes."
                            </p>
                            <div class="grid grid-cols-2 gap-8 pt-4 text-center text-[9px] text-slate-600">
                                <div class="border-t border-slate-400 mx-3 pt-1">
                                    <strong class="uppercase block font-bold text-slate-800">Firma del Cliente / Receptor</strong>
                                    <span class="text-[8px] text-slate-500 font-mono">C.I. / RIF: {{ $facturaPOS->cliente->numero_documento ?? 'V-________' }}</span>
                                </div>
                                <div class="border-t border-slate-400 mx-3 pt-1">
                                    <strong class="uppercase block font-bold text-slate-800">Firma y Sello del Emisor</strong>
                                    <span class="text-[8px] text-slate-500">Caja: {{ $facturaPOS->nombre_caja }} &bull; Op: {{ $facturaPOS->usuario->nombre ?? 'Cajero' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Pie Fiscal y Leyenda Legal Dinámica SENIAT -->
                        <div class="text-center pt-3 border-t border-slate-200 text-[9px] text-slate-500 space-y-0.5 leading-tight">
                            <p class="font-bold text-slate-700">DOCUMENTO EMITIDO CONFORME A LA PROVIDENCIA ADMINISTRATIVA N° {{ $empresaDatos->numero_providencia_seniat ?: 'SNAT/2011/00071' }} DEL SENIAT</p>
                            @if($empresaDatos->datos_imprenta_autorizada)
                                <p>{{ $empresaDatos->datos_imprenta_autorizada }}</p>
                            @endif
                            @if($empresaDatos->rango_control_asignado)
                                <p>{{ $empresaDatos->rango_control_asignado }}</p>
                            @endif
                            <p>{{ $empresaDatos->pie_factura ?: 'ESTE COMPROBANTE CONSTITUYE TÍTULO VALOR • GRACIAS POR SU COMPRA' }}</p>
                            <p class="font-bold text-slate-400 mt-1 uppercase text-[8px]">ORIGINAL: CLIENTE &bull; COPIA: CONTABILIDAD</p>
                        </div>
                    @else
                        <div class="text-center py-8 text-slate-500">
                            <p class="text-sm font-semibold">Cargando documento fiscal...</p>
                        </div>
                    @endif
                </div>

                <!-- Barra Inferior de Cierre (No Imprimible) -->
                <div class="no-print bg-slate-100 p-4 border-t border-slate-200 flex items-center justify-between">
                    <p class="text-xs text-slate-500 hidden sm:block">
                        Presiona <kbd class="px-2 py-0.5 bg-white border border-slate-300 rounded shadow-sm text-slate-800 font-mono text-[10px]">Ctrl+P</kbd> o usa el botón para imprimir directamente.
                    </p>
                    <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                        <button type="button" 
                                @click="imprimirFacturaPos()"
                                class="py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow transition flex items-center space-x-1.5 cursor-pointer">
                            <span>🖨️</span>
                            <span>Imprimir Factura</span>
                        </button>
                        <button type="button" 
                                wire:click="cerrarModalFacturaEmitida" 
                                class="py-2 px-4 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow transition cursor-pointer">
                            ➕ Siguiente Venta
                        </button>
                    </div>
                </div>

            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL DE CONSULTA RÁPIDA DE PRECIOS (PRICE CHECKER / SOLO CONSULTA)       -->
    <!-- No modifica el carrito, abonos, cliente ni totales de la factura en curso -->
    <!-- ========================================================================= -->
    @if($mostrarModalConsultarPrecio)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4 animate-in fade-in duration-200"
             @keydown.escape.window="$wire.cerrarConsultadorPrecio()">
            
            <div class="bg-white rounded-3xl shadow-2xl border-2 border-amber-400/60 w-full max-w-2xl overflow-hidden flex flex-col max-h-[92vh]">
                
                <!-- Encabezado del Modal de Consulta -->
                <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-amber-950 text-white p-5 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-xl text-amber-400 shadow-inner">
                            🔍
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-base font-black text-white">Consulta Rápida de Precios</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    Factura Protegida
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Verifique precios y stock para otro cliente sin alterar la factura ni el cobro en curso.
                            </p>
                        </div>
                    </div>

                    <button type="button" 
                            wire:click="cerrarConsultadorPrecio" 
                            class="p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition font-bold text-lg cursor-pointer"
                            title="Cerrar consulta [Esc]">
                        ✕
                    </button>
                </div>

                <!-- Cuerpo del Modal -->
                <div class="p-5 flex-1 overflow-y-auto space-y-4">
                    
                    <!-- Barra de Búsqueda / Escaneo -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Escanee el código de barras o escriba el nombre del artículo:
                        </label>
                        <div class="relative" x-data x-init="$nextTick(() => $refs.inputConsulta?.focus())">
                            <span class="absolute left-3.5 top-3 text-amber-500 text-lg">🔍</span>
                            <input type="text" 
                                   x-ref="inputConsulta"
                                   wire:model.live.debounce.250ms="busquedaConsultaPrecio" 
                                   placeholder="Pase el código de barras por el lector o escriba nombre/código..." 
                                   class="w-full bg-slate-50 border-2 border-amber-300/80 rounded-2xl pl-11 pr-12 py-3 text-sm text-slate-900 font-semibold focus:ring-4 focus:ring-amber-400/20 focus:border-amber-500 focus:bg-white transition shadow-sm">
                            
                            @if(!empty($busquedaConsultaPrecio))
                                <button type="button" 
                                        wire:click="limpiarProductoConsulta" 
                                        class="absolute right-3.5 top-2.5 p-1 text-slate-400 hover:text-slate-600 rounded-lg text-sm font-bold cursor-pointer"
                                        title="Limpiar búsqueda">
                                    ✕
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
                            <span>Tasa oficial de cambio aplicada: <strong class="text-slate-800 font-mono">1 USD = {{ number_format($tasaCambio, 4) }} Bs.</strong></span>
                            <span class="text-amber-700 font-semibold">[F3 / Esc para cerrar]</span>
                        </div>
                    </div>

                    <!-- Si hay producto detallado seleccionado o coincidencia única -->
                    @php $prodDetalle = $this->productoDetalleConsulta; @endphp
                    @if($prodDetalle)
                        @php
                            $stockEnDep = $prodDetalle->stockEnDeposito($depositoId);
                            $esPesable = (bool) $prodDetalle->es_pesable;
                            $dec = $esPesable ? 4 : 2;
                            $precioUsd = (float) $prodDetalle->precio_venta_base;
                            $precioBs = round($precioUsd * $tasaCambio, $dec);
                            $alicuota = (float) $prodDetalle->alicuota_iva;
                            $montoIvaBs = round(($precioBs * $alicuota) / 100, 2);
                            $totalConIvaBs = $precioBs + $montoIvaBs;
                            $totalConIvaUsd = ($tasaCambio > 0) ? round($totalConIvaBs / $tasaCambio, $dec) : $precioUsd;
                        @endphp
                        
                        <div class="bg-gradient-to-br from-slate-50 to-amber-50/40 border-2 border-amber-400/70 rounded-3xl p-5 shadow-lg space-y-4 animate-in zoom-in-95 duration-150">
                            
                            <!-- Cabecera del Producto -->
                            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-amber-200/80 pb-3">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500 text-slate-950 uppercase font-mono">
                                            {{ $prodDetalle->categoria->nombre ?? 'General' }}
                                        </span>
                                        <span class="text-xs text-slate-500 font-mono">
                                            Cód: {{ $prodDetalle->codigo_interno }} 
                                            @if($prodDetalle->codigo_barras) • Barcode: {{ $prodDetalle->codigo_barras }} @endif
                                        </span>
                                    </div>
                                    <h4 class="text-lg font-black text-slate-900 mt-1 leading-snug">
                                        {{ $prodDetalle->nombre }}
                                    </h4>
                                </div>

                                <div class="text-right">
                                    <span class="text-[10px] uppercase font-bold text-slate-400 block">Condición IVA</span>
                                    <span class="inline-block px-2.5 py-0.5 rounded text-xs font-bold {{ $alicuota == 0 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-indigo-100 text-indigo-800 border border-indigo-300' }}">
                                        {{ $alicuota == 0 ? 'Exento (E)' : "IVA {$alicuota}% (G)" }}
                                    </span>
                                </div>
                            </div>

                            <!-- PRECIOS GIGANTES EN DÓLARES Y BOLÍVARES -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                
                                <!-- Recuadro Dólares -->
                                <div class="bg-white rounded-2xl p-4 border border-emerald-300 shadow-sm flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-xs text-slate-500 font-semibold mb-1">
                                        <span class="flex items-center gap-1 text-emerald-700 font-bold">
                                            <span>💵</span>
                                            <span>PRECIO EN DÓLARES</span>
                                        </span>
                                        <span class="text-[10px] font-mono bg-emerald-50 text-emerald-700 px-1.5 py-0.5 rounded font-bold">USD</span>
                                    </div>
                                    <div class="my-1">
                                        <span class="text-3xl font-black text-emerald-600 font-mono tracking-tight">
                                            ${{ number_format($precioUsd, $dec) }}
                                        </span>
                                    </div>
                                    @if($alicuota > 0)
                                        <div class="text-[11px] text-slate-500 pt-1 border-t border-slate-100">
                                            Con IVA ({{ $alicuota }}%): <strong class="text-slate-800 font-mono">${{ number_format($totalConIvaUsd, $dec) }}</strong>
                                        </div>
                                    @else
                                        <div class="text-[11px] text-emerald-600 font-semibold pt-1 border-t border-slate-100">
                                            ✓ Producto Exento de IVA
                                        </div>
                                    @endif
                                </div>

                                <!-- Recuadro Bolívares -->
                                <div class="bg-white rounded-2xl p-4 border border-amber-300 shadow-sm flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-xs text-slate-500 font-semibold mb-1">
                                        <span class="flex items-center gap-1 text-amber-800 font-bold">
                                            <span>🇻🇪</span>
                                            <span>PRECIO EN BOLÍVARES</span>
                                        </span>
                                        <span class="text-[10px] font-mono bg-amber-50 text-amber-800 px-1.5 py-0.5 rounded font-bold">VES</span>
                                    </div>
                                    <div class="my-1">
                                        <span class="text-3xl font-black text-amber-600 font-mono tracking-tight">
                                            {{ number_format($precioBs, $dec) }}
                                        </span>
                                        <span class="text-sm font-bold text-slate-600">Bs.</span>
                                    </div>
                                    @if($alicuota > 0)
                                        <div class="text-[11px] text-slate-500 pt-1 border-t border-slate-100">
                                            Total con IVA: <strong class="text-slate-900 font-mono">{{ number_format($totalConIvaBs, 2) }} Bs.</strong>
                                        </div>
                                    @else
                                        <div class="text-[11px] text-emerald-600 font-semibold pt-1 border-t border-slate-100">
                                            ✓ Total a cobrar: {{ number_format($precioBs, 2) }} Bs.
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- DISPONIBILIDAD Y EXISTENCIA EN ALMACÉN LOCAL -->
                            <div class="bg-white rounded-2xl p-3.5 border border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center space-x-2">
                                    <span class="text-base">📦</span>
                                    <div>
                                        <span class="text-[10px] text-slate-400 block font-bold uppercase">Disponibilidad en Tienda Actual ({{ $depositoActual->nombre }}):</span>
                                        <span class="text-sm font-black {{ $stockEnDep > 0 ? 'text-slate-900' : 'text-rose-600' }}">
                                            {{ $stockEnDep }} {{ $prodDetalle->unidadMedida?->abreviatura ?? 'UND' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2">
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $stockEnDep > ($prodDetalle->stock_minimo ?? 5) ? 'bg-emerald-100 text-emerald-800' : ($stockEnDep > 0 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                        {{ $stockEnDep > ($prodDetalle->stock_minimo ?? 5) ? '✓ Stock Disponible' : ($stockEnDep > 0 ? '⚠ Stock Mínimo' : '✕ Agotado') }}
                                    </span>
                                </div>
                            </div>

                            <!-- DISPONIBILIDAD EN SUCURSALES EXTERNAS -->
                            @php
                                $stockExternoDetalle = $prodDetalle->stockEnSucursalesExternas($depositoId);
                            @endphp
                            <div class="bg-white rounded-2xl p-4 border border-slate-200 space-y-2.5">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                    <h5 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                                        <span>🏢</span>
                                        <span>Disponibilidad en Sucursales Externas:</span>
                                    </h5>
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded-full {{ $stockExternoDetalle->sum('cantidad_disponible') > 0 ? 'bg-indigo-100 text-indigo-700 font-bold' : 'bg-slate-100 text-slate-500' }}">
                                        Total Red: {{ $prodDetalle->stockTotal }} {{ $prodDetalle->unidadMedida?->abreviatura ?? 'UND' }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    @forelse($stockExternoDetalle as $sucExterna)
                                        <div class="p-2.5 rounded-xl border {{ $sucExterna['cantidad_disponible'] > 0 ? 'bg-emerald-50/50 border-emerald-200' : 'bg-slate-50 border-slate-200 opacity-75' }} flex items-center justify-between">
                                            <div class="space-y-0.5">
                                                <span class="font-bold text-slate-800 block text-xs">{{ $sucExterna['nombre'] }}</span>
                                                <span class="text-[10px] text-slate-500 block truncate max-w-[180px]">📍 {{ $sucExterna['ubicacion'] ?: 'Sucursal Externa' }}</span>
                                                @if(!empty($sucExterna['telefono']))
                                                    <span class="text-[10px] text-indigo-600 block">📞 {{ $sucExterna['telefono'] }}</span>
                                                @endif
                                            </div>
                                            <div class="text-right">
                                                <span class="text-sm font-black font-mono block {{ $sucExterna['cantidad_disponible'] > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                                    {{ $sucExterna['cantidad_disponible'] }}
                                                </span>
                                                <span class="text-[9px] px-1.5 py-0.2 rounded font-bold uppercase {{ $sucExterna['cantidad_disponible'] > 0 ? 'bg-emerald-200/60 text-emerald-900' : 'bg-slate-200 text-slate-600' }}">
                                                    {{ $sucExterna['cantidad_disponible'] > 0 ? 'Disponible' : 'Sin Stock' }}
                                                </span>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="sm:col-span-2 text-center py-2 text-slate-400 text-xs">
                                            No hay otras sucursales registradas en el sistema.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                    @elseif(count($this->productosConsulta) > 0)
                        <!-- Lista de Resultados Múltiples -->
                        <div class="space-y-2">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">
                                Se encontraron {{ count($this->productosConsulta) }} productos coincidentes:
                            </span>

                            <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden max-h-72 overflow-y-auto">
                                @foreach($this->productosConsulta as $p)
                                    @php 
                                        $pStock = $p->stockEnDeposito($depositoId);
                                        $pUsd = (float) $p->precio_venta_base;
                                        $pBs = round($pUsd * $tasaCambio, 2);
                                    @endphp
                                    <button type="button" 
                                            wire:click="seleccionarProductoConsulta({{ $p->id }})"
                                            class="w-full text-left p-3 hover:bg-amber-50/70 transition flex items-center justify-between group cursor-pointer">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                                🏷️
                                            </div>
                                            <div>
                                                <p class="text-xs font-bold text-slate-900 group-hover:text-amber-800">{{ $p->nombre }}</p>
                                                <span class="text-[10px] text-slate-500 font-mono">Cód: {{ $p->codigo_interno }} • Stock: {{ $pStock }} {{ $p->unidadMedida?->abreviatura }}</span>
                                            </div>
                                        </div>

                                        <div class="text-right">
                                            <span class="text-sm font-black text-emerald-600 font-mono block">${{ number_format($pUsd, 2) }}</span>
                                            <span class="text-[11px] text-slate-500 font-mono block">{{ number_format($pBs, 2) }} Bs.</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                    @else
                        <!-- Estado Vacío / Instrucción Inicial -->
                        <div class="py-12 px-6 text-center space-y-3 bg-slate-50 rounded-3xl border border-dashed border-slate-300">
                            <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-3xl mx-auto shadow-inner">
                                🛒
                            </div>
                            <h4 class="text-sm font-bold text-slate-800">Listo para Consultar Precios</h4>
                            <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                                Escanee el código de barras del producto o escriba su nombre arriba para responder la duda del cliente. La factura que está cobrando actualmente seguirá intacta.
                            </p>
                        </div>
                    @endif

                </div>

                <!-- Pie del Modal -->
                <div class="bg-slate-100 p-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="flex items-center space-x-2 text-slate-500">
                        <span class="text-emerald-600 font-bold">🔒</span>
                        <span>Esta ventana es <strong>exclusiva para consulta</strong> y no agrega ítems a la venta.</span>
                    </div>

                    <button type="button" 
                            wire:click="cerrarConsultadorPrecio" 
                            class="w-full sm:w-auto px-5 py-2.5 bg-slate-800 hover:bg-slate-700 active:bg-slate-900 text-white font-bold rounded-xl shadow transition flex items-center justify-center space-x-1.5 cursor-pointer">
                        <span>✕</span>
                        <span>Cerrar Consulta [Esc]</span>
                    </button>
                </div>

            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL DE REGISTRO RÁPIDO DE CLIENTE / USUARIO POR CÉDULA                   -->
    <!-- Si la cédula no está guardada, solicita: Cédula, Nombre, Teléfono, Dirección-->
    <!-- ========================================================================= -->
    @if($mostrarModalNuevoCliente)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden flex flex-col">
                
                <div class="bg-slate-900 text-white p-5 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/20 border border-indigo-500/40 flex items-center justify-center text-xl text-indigo-400">
                            👤
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white">Registro Rápido de Cliente / Usuario</h3>
                            <p class="text-xs text-slate-400">Complete los datos requeridos para asociarlo a la factura</p>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="cerrarModalNuevoCliente" 
                            class="text-slate-400 hover:text-white p-1 text-lg font-bold cursor-pointer">
                        ✕
                    </button>
                </div>

                <form wire:submit="guardarNuevoCliente" class="p-6 space-y-4 text-xs">
                    
                    <!-- Cédula / Documento con Selector de Nacionalidad -->
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Cédula / Documento: <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex space-x-2">
                            <select wire:model="nuevoClienteTipoDoc" class="w-24 bg-slate-50 border border-slate-300 rounded-xl px-2.5 py-2.5 font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                <option value="V">V- (Venezolano)</option>
                                <option value="E">E- (Extranjero)</option>
                                <option value="J">J- (Jurídico / RIF)</option>
                                <option value="G">G- (Gubernamental)</option>
                            </select>
                            <input type="text" 
                                   wire:model="nuevoClienteNumeroDoc" 
                                   placeholder="Ej: 28123456" 
                                   class="flex-1 bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 font-mono text-sm font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500">
                        </div>
                        @error('nuevoClienteNumeroDoc') <span class="text-rose-500 text-[11px] block mt-1 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <!-- Nombre / Razón Social -->
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nombre y Apellido / Razón Social: <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               wire:model="nuevoClienteNombre" 
                               placeholder="Ej: María Hernández" 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-indigo-500">
                        @error('nuevoClienteNombre') <span class="text-rose-500 text-[11px] block mt-1 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Teléfono / WhatsApp -->
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Teléfono / WhatsApp: <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   wire:model="nuevoClienteTelefono" 
                                   placeholder="Ej: 0414-1234567" 
                                   class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 font-mono text-sm text-slate-900 focus:ring-2 focus:ring-indigo-500">
                            @error('nuevoClienteTelefono') <span class="text-rose-500 text-[11px] block mt-1 font-semibold">{{ $message }}</span> @enderror
                        </div>

                        <!-- Correo Electrónico (Opcional) -->
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Correo Electrónico:
                            </label>
                            <input type="email" 
                                   wire:model="nuevoClienteEmail" 
                                   placeholder="correo@ejemplo.com" 
                                   class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-500">
                            @error('nuevoClienteEmail') <span class="text-rose-500 text-[11px] block mt-1 font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Dirección -->
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Dirección Fiscal / Habitación: <span class="text-rose-500">*</span>
                        </label>
                        <textarea wire:model="nuevoClienteDireccion" 
                                  rows="2" 
                                  placeholder="Ej: Av. Principal, Edif. Centro, Apto. 4-B..." 
                                  class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-500"></textarea>
                        @error('nuevoClienteDireccion') <span class="text-rose-500 text-[11px] block mt-1 font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                        <button type="button" 
                                wire:click="cerrarModalNuevoCliente" 
                                class="px-4 py-2 rounded-xl text-slate-500 hover:text-slate-800 font-semibold transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                            <span>Guardar y Asignar a la Factura</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL DE REGISTRO RÁPIDO DE NUEVO VENDEDOR                                -->
    <!-- ========================================================================= -->
    @if($mostrarModalNuevoVendedor)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200"
             @keydown.escape.window="$wire.cerrarModalNuevoVendedor()">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden flex flex-col">
                <div class="bg-gradient-to-r from-slate-900 to-amber-950 text-white p-5 flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-xl text-amber-400">
                            👤
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-white">Registrar Nuevo Vendedor</h3>
                            <p class="text-xs text-amber-300">Asesor o vendedor que atiende en el mostrador</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalNuevoVendedor" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nombre del Vendedor: <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               wire:model="nuevoVendedorNombre" 
                               placeholder="Ej: Juan Pérez" 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm text-slate-900 font-bold focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Cédula (Opcional):
                            </label>
                            <input type="text" 
                                   wire:model="nuevoVendedorCedula" 
                                   placeholder="V-12345678" 
                                   class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-900 focus:ring-2 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Teléfono:
                            </label>
                            <input type="text" 
                                   wire:model="nuevoVendedorTelefono" 
                                   placeholder="0412-1234567" 
                                   class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-900 focus:ring-2 focus:ring-amber-500">
                        </div>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                        <button type="button" 
                                wire:click="cerrarModalNuevoVendedor" 
                                class="px-4 py-2 rounded-xl text-slate-500 hover:text-slate-800 font-semibold text-xs transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" 
                                wire:click="guardarNuevoVendedor" 
                                wire:loading.attr="disabled"
                                class="px-5 py-2.5 bg-amber-600 hover:bg-amber-500 text-slate-950 font-black rounded-xl text-xs shadow-lg shadow-amber-600/30 transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                            <span>Guardar y Asignar Vendedor</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL DE REGISTRO RÁPIDO DE NUEVA CAJA                                    -->
    <!-- ========================================================================= -->
    @if($mostrarModalNuevaCaja)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200"
             @keydown.escape.window="$wire.cerrarModalNuevaCaja()">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden flex flex-col">
                <div class="bg-gradient-to-r from-slate-900 to-sky-950 text-white p-5 flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-500/20 border border-sky-500/40 flex items-center justify-center text-xl text-sky-400">
                            🖥️
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-white">Registrar Nueva Caja</h3>
                            <p class="text-xs text-sky-300">Terminal o estación de facturación</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalNuevaCaja" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Código de Caja: <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               wire:model="nuevaCajaCodigo" 
                               placeholder="Ej: CAJA-02" 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-mono font-bold text-slate-900 uppercase focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nombre de la Caja: <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               wire:model="nuevaCajaNombre" 
                               placeholder="Ej: Caja 02 - Pasillo Central" 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-bold text-slate-900 focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Usuario / Cajero Asignado:
                        </label>
                        <select wire:model="nuevaCajaUsuarioId" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-900 font-medium focus:ring-2 focus:ring-sky-500">
                            <option value="">— Sin Asignar (Caja Rotativa / Cualquier Cajero) —</option>
                            @foreach($usuarios as $u)
                                <option value="{{ $u->id }}">👤 {{ $u->nombre }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                        <span class="text-[10px] text-slate-500 mt-1 block">Usuario responsable de atender esta caja (modificable).</span>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                        <button type="button" 
                                wire:click="cerrarModalNuevaCaja" 
                                class="px-4 py-2 rounded-xl text-slate-500 hover:text-slate-800 font-semibold text-xs transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" 
                                wire:click="guardarNuevaCaja" 
                                wire:loading.attr="disabled"
                                class="px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-sky-600/30 transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                            <span>Guardar y Seleccionar Caja</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL PARA MODIFICAR / REASIGNAR USUARIO ASIGNADO A LA CAJA               -->
    <!-- ========================================================================= -->
    @if($mostrarModalCambiarUsuarioCaja && $this->cajaSeleccionada)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200"
             @keydown.escape.window="$wire.cerrarModalCambiarUsuarioCaja()">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden flex flex-col">
                <div class="bg-gradient-to-r from-slate-900 to-sky-950 text-white p-5 flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-500/20 border border-sky-500/40 flex items-center justify-center text-xl text-sky-400">
                            👤
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-white">Modificar Usuario de Caja</h3>
                            <p class="text-xs text-sky-300">{{ $this->cajaSeleccionada->nombre }} ({{ $this->cajaSeleccionada->codigo }})</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalCambiarUsuarioCaja" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                </div>

                <div class="p-6 space-y-4 text-xs">
                    <div class="p-3 bg-sky-50 border border-sky-200 rounded-xl text-sky-900">
                        Cada caja es atendida por un usuario específico, pero es 100% modificable para rotación de turnos, cambios de cajero o relevos durante la jornada.
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Usuario / Cajero Asignado a esta Caja:
                        </label>
                        <select wire:model="usuarioAsignadoCajaId" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-900 font-medium focus:ring-2 focus:ring-sky-500">
                            <option value="">— Sin Asignar (Caja Rotativa / Libre) —</option>
                            @foreach($usuarios as $u)
                                <option value="{{ $u->id }}">👤 {{ $u->nombre }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                        <span class="text-[10px] text-slate-500 mt-1 block">El usuario seleccionado quedará registrado como el operador responsable de esta caja.</span>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                        <button type="button" 
                                wire:click="cerrarModalCambiarUsuarioCaja" 
                                class="px-4 py-2 rounded-xl text-slate-500 hover:text-slate-800 font-semibold text-xs transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button" 
                                wire:click="reasignarUsuarioCaja" 
                                class="px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-sky-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                            <span>Guardar y Aplicar Cambio</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================== -->
    <!-- MODAL DE ARQUEO Y CIERRE DE CAJA (CORTE X / CIERRE Z)          -->
    <!-- ============================================================== -->
    @if($mostrarModalArqueoCaja)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <span class="p-2 bg-sky-950 text-sky-400 border border-sky-800 rounded-xl text-lg">🔒</span>
                        <div>
                            <h3 class="text-base sm:text-lg font-black tracking-wide flex items-center space-x-2">
                                <span>Control de Arqueo y Cierre de Caja</span>
                                <span class="text-[10px] bg-sky-900/80 text-sky-300 border border-sky-700 px-2 py-0.5 rounded-full font-mono">
                                    {{ $this->cajaSeleccionada?->nombre ?? 'Caja' }}
                                </span>
                            </h3>
                            <p class="text-xs text-slate-400">
                                Operador: <strong class="text-slate-200">{{ auth()->user()?->nombre ?? 'Cajero' }}</strong>
                                @if($this->arqueoActivo)
                                    &bull; Sesión iniciada: <span class="font-mono text-emerald-400">{{ $this->arqueoActivo->fecha_apertura->format('d/m/Y h:i A') }}</span>
                                @else
                                    &bull; <span class="text-amber-400 font-bold">Sin apertura de caja activa</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalArqueo" class="text-slate-400 hover:text-white text-2xl font-bold cursor-pointer">&times;</button>
                </div>

                <!-- Barra de Pestañas del Arqueo -->
                <div class="bg-slate-100 px-6 pt-3 border-b border-slate-200 flex space-x-2">
                    <button type="button" 
                            wire:click="$set('pestanaArqueo', 'estado')"
                            class="px-4 py-2 font-bold text-xs rounded-t-xl transition cursor-pointer flex items-center space-x-1.5 {{ $pestanaArqueo === 'estado' ? 'bg-white text-sky-700 border-t-2 border-sky-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>📊</span>
                        <span>Corte X (En Vivo)</span>
                    </button>

                    <button type="button" 
                            wire:click="$set('pestanaArqueo', 'cierre')"
                            class="px-4 py-2 font-bold text-xs rounded-t-xl transition cursor-pointer flex items-center space-x-1.5 {{ $pestanaArqueo === 'cierre' ? 'bg-white text-sky-700 border-t-2 border-sky-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>🔒</span>
                        <span>Cuadre y Cierre Z</span>
                    </button>

                    <button type="button" 
                            wire:click="$set('pestanaArqueo', 'apertura')"
                            class="px-4 py-2 font-bold text-xs rounded-t-xl transition cursor-pointer flex items-center space-x-1.5 {{ $pestanaArqueo === 'apertura' ? 'bg-white text-sky-700 border-t-2 border-sky-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>💼</span>
                        <span>Fondo Inicial (Base)</span>
                    </button>

                    <button type="button" 
                            wire:click="$set('pestanaArqueo', 'historial')"
                            class="px-4 py-2 font-bold text-xs rounded-t-xl transition cursor-pointer flex items-center space-x-1.5 {{ $pestanaArqueo === 'historial' ? 'bg-white text-sky-700 border-t-2 border-sky-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>📜</span>
                        <span>Historial de Cierres</span>
                    </button>
                </div>

                <div class="p-6 max-h-[75vh] overflow-y-auto space-y-6">

                    <!-- ============================================== -->
                    <!-- PESTAÑA 1: ESTADO EN VIVO (CORTE X)             -->
                    <!-- ============================================== -->
                    @if($pestanaArqueo === 'estado')
                        @php $corte = $this->datosCorteX; @endphp
                        
                        <!-- Tarjetas de Saldos Esperados en Efectivo en Gaveta -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Efectivo Esperado en Bolívares -->
                            <div class="bg-gradient-to-br from-emerald-900 to-slate-900 text-white p-5 rounded-2xl border border-emerald-700/60 shadow-lg relative overflow-hidden">
                                <span class="text-xs uppercase font-bold tracking-wider text-emerald-300 block mb-1">💵 Efectivo Esperado en Gaveta (Bs.)</span>
                                <div class="flex items-baseline space-x-2">
                                    <span class="text-3xl font-black font-mono text-white">{{ number_format($corte['total_esperado_efectivo_bs'], 2) }}</span>
                                    <span class="text-sm font-bold text-emerald-300">Bs.</span>
                                </div>
                                <div class="mt-3 pt-3 border-t border-emerald-800/80 text-[11px] text-slate-300 space-y-1">
                                    <div class="flex justify-between">
                                        <span>Fondo Inicial (Base):</span>
                                        <span class="font-mono font-bold">{{ number_format($corte['monto_inicial_bs'], 2) }} Bs.</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>+ Cobros en Efectivo Bs.:</span>
                                        <span class="font-mono font-bold text-emerald-400">+{{ number_format($corte['ventas_efectivo_bs'], 2) }} Bs.</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>- Vueltos Entregados Bs.:</span>
                                        <span class="font-mono font-bold text-rose-300">-{{ number_format($corte['vueltos_entregados_bs'], 2) }} Bs.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Efectivo Esperado en Dólares ($ USD) -->
                            <div class="bg-gradient-to-br from-amber-900 to-slate-900 text-white p-5 rounded-2xl border border-amber-700/60 shadow-lg relative overflow-hidden">
                                <span class="text-xs uppercase font-bold tracking-wider text-amber-300 block mb-1">💲 Efectivo Esperado en Gaveta ($ USD)</span>
                                <div class="flex items-baseline space-x-2">
                                    <span class="text-3xl font-black font-mono text-white">${{ number_format($corte['total_esperado_efectivo_usd'], 2) }}</span>
                                    <span class="text-sm font-bold text-amber-300">USD</span>
                                </div>
                                <div class="mt-3 pt-3 border-t border-amber-800/80 text-[11px] text-slate-300 space-y-1">
                                    <div class="flex justify-between">
                                        <span>Fondo Inicial ($):</span>
                                        <span class="font-mono font-bold">${{ number_format($corte['monto_inicial_usd'], 2) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>+ Cobros en Efectivo $:</span>
                                        <span class="font-mono font-bold text-amber-400">+${{ number_format($corte['ventas_efectivo_usd'], 2) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>- Vueltos Entregados $:</span>
                                        <span class="font-mono font-bold text-rose-300">-${{ number_format($corte['vueltos_entregados_usd'], 2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Desglose Completo de Cobros Electrónicos y Ventas -->
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 mb-3 flex items-center justify-between">
                                <span>Desglose por Métodos de Pago (Facturas: {{ $corte['total_facturas'] }})</span>
                                <span class="text-[10px] text-slate-500 font-mono">Tasa BCV: {{ number_format($tasaCambio, 2) }} Bs.</span>
                            </h4>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                                <div class="bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="text-slate-500 font-semibold block text-[10px] uppercase">📱 Pago Móvil:</span>
                                    <span class="text-sm font-black text-slate-900 font-mono">{{ number_format($corte['ventas_pago_movil_bs'], 2) }} Bs.</span>
                                </div>
                                <div class="bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="text-slate-500 font-semibold block text-[10px] uppercase">💳 Punto de Venta:</span>
                                    <span class="text-sm font-black text-slate-900 font-mono">{{ number_format($corte['ventas_punto_venta_bs'], 2) }} Bs.</span>
                                </div>
                                <div class="bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="text-slate-500 font-semibold block text-[10px] uppercase">🏦 Transferencias / Zelle:</span>
                                    <span class="text-sm font-black text-slate-900 font-mono">{{ number_format($corte['ventas_transferencia_bs'], 2) }} Bs.</span>
                                </div>
                                <div class="bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="text-slate-500 font-semibold block text-[10px] uppercase">📋 Ventas a Crédito:</span>
                                    <span class="text-sm font-black text-slate-900 font-mono">{{ number_format($corte['ventas_credito_bs'], 2) }} Bs.</span>
                                </div>
                                <div class="bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="text-slate-500 font-semibold block text-[10px] uppercase">💵 Total Vueltos Bs.:</span>
                                    <span class="text-sm font-black text-rose-600 font-mono">-{{ number_format($corte['vueltos_entregados_bs'], 2) }} Bs.</span>
                                </div>
                                <div class="bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="text-slate-500 font-semibold block text-[10px] uppercase">💲 Total Vueltos USD:</span>
                                    <span class="text-sm font-black text-rose-600 font-mono">-${{ number_format($corte['vueltos_entregados_usd'], 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Botones de Acción -->
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-200">
                            <button type="button" 
                                    wire:click="procesarCierreCaja('PARCIAL_CORTE_X')"
                                    wire:loading.attr="disabled"
                                    class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl transition flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                                <span>📄 Imprimir Corte X Parcial</span>
                            </button>

                            <button type="button" 
                                    wire:click="$set('pestanaArqueo', 'cierre')"
                                    class="px-5 py-2.5 bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-500 hover:to-indigo-500 text-white font-black text-xs rounded-xl shadow-lg shadow-sky-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                                <span>🔒 Ir al Cuadre Físico y Cierre Z Definitivo &rarr;</span>
                            </button>
                        </div>
                    @endif

                    <!-- ============================================== -->
                    <!-- PESTAÑA 2: CUADRE Y CIERRE Z DEFINITIVO        -->
                    <!-- ============================================== -->
                    @if($pestanaArqueo === 'cierre')
                        @php 
                            $corte = $this->datosCorteX; 
                            $esperadoBs = (float) $corte['total_esperado_efectivo_bs'];
                            $esperadoUsd = (float) $corte['total_esperado_efectivo_usd'];
                            $valConteoBs = (float) ($conteoFisicoEfectivoBs ?? $this->conteoFisicoEfectivoBs ?? 0);
                            $valConteoUsd = (float) ($conteoFisicoEfectivoUsd ?? $this->conteoFisicoEfectivoUsd ?? 0);
                            $difBs = round($valConteoBs - $esperadoBs, 2);
                            $difUsd = round($valConteoUsd - $esperadoUsd, 2);
                        @endphp

                        <div class="space-y-5 text-xs">
                            <div class="bg-sky-50 p-4 rounded-xl border border-sky-200 text-sky-950">
                                <h4 class="font-black text-sm mb-1 flex items-center space-x-1.5">
                                    <span>🔍</span>
                                    <span>Arqueo Físico de Efectivo en Gaveta</span>
                                </h4>
                                <p class="text-[11px] text-sky-800">
                                    Ingrese el total de billetes y monedas que tiene físicamente en la gaveta de dinero. El sistema calculará en tiempo real si el efectivo cuadra exacto o si existe sobrante o faltante.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <!-- Conteo Bolívares -->
                                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-3">
                                    <div class="flex justify-between items-center">
                                        <label class="font-black text-slate-800 uppercase tracking-wider block">
                                            💵 Efectivo Físico Contado (Bs.):
                                        </label>
                                        <span class="text-[10px] text-slate-500 font-mono">Esperado: {{ number_format($esperadoBs, 2) }} Bs.</span>
                                    </div>
                                    <input type="number" 
                                           step="0.01" 
                                           wire:model.live.debounce.300ms="conteoFisicoEfectivoBs" 
                                           class="w-full bg-white border-2 border-slate-300 rounded-xl px-4 py-3 text-lg font-black font-mono text-slate-900 focus:border-emerald-500 focus:outline-none"
                                           placeholder="0.00">
                                    
                                    <!-- Semáforo de Diferencia Bs -->
                                    <div class="p-3 rounded-xl border flex items-center justify-between font-mono font-bold {{ abs($difBs) < 0.05 ? 'bg-emerald-50 text-emerald-900 border-emerald-300' : ($difBs > 0 ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-rose-50 text-rose-900 border-rose-300') }}">
                                        <span>Diferencia Bs.:</span>
                                        <span class="text-sm font-black">
                                            @if(abs($difBs) < 0.05)
                                                🟢 Exacto (0.00 Bs.)
                                            @elseif($difBs > 0)
                                                🟡 Sobrante: +{{ number_format($difBs, 2) }} Bs.
                                            @else
                                                🔴 Faltante: {{ number_format($difBs, 2) }} Bs.
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <!-- Conteo Dólares ($ USD) -->
                                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-3">
                                    <div class="flex justify-between items-center">
                                        <label class="font-black text-slate-800 uppercase tracking-wider block">
                                            💲 Efectivo Físico Contado ($ USD):
                                        </label>
                                        <span class="text-[10px] text-slate-500 font-mono">Esperado: ${{ number_format($esperadoUsd, 2) }}</span>
                                    </div>
                                    <input type="number" 
                                           step="0.01" 
                                           wire:model.live.debounce.300ms="conteoFisicoEfectivoUsd" 
                                           class="w-full bg-white border-2 border-slate-300 rounded-xl px-4 py-3 text-lg font-black font-mono text-slate-900 focus:border-amber-500 focus:outline-none"
                                           placeholder="0.00">
                                    
                                    <!-- Semáforo de Diferencia USD -->
                                    <div class="p-3 rounded-xl border flex items-center justify-between font-mono font-bold {{ abs($difUsd) < 0.05 ? 'bg-emerald-50 text-emerald-900 border-emerald-300' : ($difUsd > 0 ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-rose-50 text-rose-900 border-rose-300') }}">
                                        <span>Diferencia $:</span>
                                        <span class="text-sm font-black">
                                            @if(abs($difUsd) < 0.05)
                                                🟢 Exacto ($0.00)
                                            @elseif($difUsd > 0)
                                                🟡 Sobrante: +${{ number_format($difUsd, 2) }}
                                            @else
                                                🔴 Faltante: -${{ number_format(abs($difUsd), 2) }}
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Observaciones del Cierre -->
                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Observaciones o Justificación de Diferencias:
                                </label>
                                <textarea wire:model="observacionesArqueo" 
                                          rows="2" 
                                          class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-xs text-slate-900 focus:ring-2 focus:ring-sky-500" 
                                          placeholder="Ej: Cierre de jornada conforme sin novedades, o justificación de cualquier billete deteriorado o cambio..."></textarea>
                            </div>

                            <!-- Botón de Cierre Z -->
                            <div class="pt-4 border-t border-slate-200 flex justify-between items-center">
                                <button type="button" 
                                        wire:click="$set('pestanaArqueo', 'estado')" 
                                        class="px-4 py-2 text-slate-600 hover:text-slate-900 font-bold">
                                    &larr; Volver al Resumen
                                </button>

                                <button type="button" 
                                        wire:click="procesarCierreCaja('DEFINITIVO_CIERRE_Z')"
                                        wire:loading.attr="disabled"
                                        wire:confirm="¿Está seguro de que desea emitir el CIERRE Z DEFINITIVO de esta caja? Esto cerrará la jornada activa."
                                        class="px-6 py-3 bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-500 hover:to-rose-600 text-white font-black text-xs rounded-xl shadow-xl shadow-rose-600/30 transition flex items-center space-x-2 cursor-pointer disabled:opacity-50">
                                    <span>🔒 CONFIRMAR CIERRE Z DEFINITIVO</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- ============================================== -->
                    <!-- PESTAÑA 3: APERTURA Y FONDO INICIAL             -->
                    <!-- ============================================== -->
                    @if($pestanaArqueo === 'apertura')
                        <div class="space-y-5 text-xs max-w-xl mx-auto py-2">
                            <div class="bg-amber-50 p-4 rounded-xl border border-amber-200 text-amber-950">
                                <h4 class="font-black text-sm mb-1 flex items-center space-x-1.5">
                                    <span>💼</span>
                                    <span>Fondo Inicial de Caja (Base para Dar Vueltos)</span>
                                </h4>
                                <p class="text-[11px] text-amber-800">
                                    Establezca el dinero con el que el cajero inicia el turno para dar cambio a los clientes.
                                </p>
                            </div>

                            <div class="space-y-4 bg-slate-50 p-5 rounded-2xl border border-slate-200">
                                <div>
                                    <label class="block font-bold text-slate-800 uppercase tracking-wider mb-1">
                                        Fondo Inicial en Bolívares (Bs.):
                                    </label>
                                    <input type="number" 
                                           step="0.01" 
                                           wire:model="montoInicialBs" 
                                           class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-base font-bold font-mono text-slate-900 focus:ring-2 focus:ring-amber-500" 
                                           placeholder="0.00">
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-800 uppercase tracking-wider mb-1">
                                        Fondo Inicial en Divisas ($ USD):
                                    </label>
                                    <input type="number" 
                                           step="0.01" 
                                           wire:model="montoInicialUsd" 
                                           class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-base font-bold font-mono text-slate-900 focus:ring-2 focus:ring-amber-500" 
                                           placeholder="0.00">
                                </div>

                                <div class="pt-3 border-t border-slate-200 flex justify-end space-x-2">
                                    <button type="button" 
                                            wire:click="abrirSesionCaja" 
                                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-emerald-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                                        <span>Guardar Fondo e Iniciar Turno</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- ============================================== -->
                    <!-- PESTAÑA 4: HISTORIAL DE ARQUEOS Y CIERRES      -->
                    <!-- ============================================== -->
                    @if($pestanaArqueo === 'historial')
                        <div class="space-y-4">
                            <table class="w-full text-left text-xs border border-slate-200 rounded-xl overflow-hidden">
                                <thead class="bg-slate-900 text-white text-[10px] uppercase font-bold tracking-wider">
                                    <tr>
                                        <th class="py-2.5 px-3">N° / Tipo</th>
                                        <th class="py-2.5 px-3">Caja / Cajero</th>
                                        <th class="py-2.5 px-3">Fecha y Hora</th>
                                        <th class="py-2.5 px-3 text-right">Esperado Bs. / $</th>
                                        <th class="py-2.5 px-3 text-right">Contado Bs. / $</th>
                                        <th class="py-2.5 px-3 text-center">Diferencia</th>
                                        <th class="py-2.5 px-3 text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 font-sans">
                                    @forelse($this->historialArqueos as $arq)
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="py-2.5 px-3 font-bold">
                                                <span class="block text-indigo-700 font-mono">#{{ $arq->id }}</span>
                                                <span class="text-[9px] px-1.5 py-0.5 rounded font-black {{ $arq->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'bg-purple-100 text-purple-800' : 'bg-sky-100 text-sky-800' }}">
                                                    {{ $arq->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'CIERRE Z' : 'CORTE X' }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <strong class="text-slate-800 block">{{ $arq->caja->nombre ?? 'Caja' }}</strong>
                                                <span class="text-[10px] text-slate-500">{{ $arq->usuario->nombre ?? 'Operador' }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-[11px] font-mono">
                                                <span class="block">{{ $arq->fecha_apertura->format('d/m/Y h:i A') }}</span>
                                                <span class="text-[10px] text-slate-500">Cierre: {{ $arq->fecha_cierre ? $arq->fecha_cierre->format('h:i A') : 'Abierta' }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono">
                                                <span class="block font-bold">{{ number_format($arq->total_esperado_efectivo_bs, 2) }} Bs.</span>
                                                <span class="text-[10px] text-slate-500">${{ number_format($arq->total_esperado_efectivo_usd, 2) }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono">
                                                <span class="block font-bold text-slate-900">{{ number_format($arq->monto_real_efectivo_bs ?? 0, 2) }} Bs.</span>
                                                <span class="text-[10px] text-slate-500">${{ number_format($arq->monto_real_efectivo_usd ?? 0, 2) }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                @php $difTot = (float) $arq->diferencia_bs; @endphp
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-black {{ abs($difTot) < 0.05 ? 'bg-emerald-100 text-emerald-800' : ($difTot > 0 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                                    {{ abs($difTot) < 0.05 ? 'Cuadrado' : number_format($difTot, 2) . ' Bs.' }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button type="button" 
                                                        wire:click="verTicketArqueo({{ $arq->id }})" 
                                                        class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded text-[10px] font-bold cursor-pointer">
                                                    <span>Ticket 📄</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-slate-400">
                                                No hay registros de arqueos o cierres anteriores en esta caja.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    @endif

    <!-- ============================================================== -->
    <!-- MODAL DE TICKET IMPRIMIBLE DE ARQUEO / CIERRE DE CAJA          -->
    <!-- ============================================================== -->
    @if($mostrarModalTicketArqueo && $this->arqueoSeleccionado)
        @php
            $arqTicket = $this->arqueoSeleccionado;
            $empresaDatos = $empresaDatos ?? $this->empresa ?? \App\Models\Empresa::obtenerDatos();
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <div class="bg-slate-900 text-white px-5 py-3.5 flex justify-between items-center no-print">
                    <span class="font-bold text-xs">Comprobante de {{ $arqTicket->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'Cierre Z' : 'Corte X' }}</span>
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="window.print()" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded cursor-pointer">
                            Imprimir 🖨️
                        </button>
                        <button type="button" wire:click="$set('mostrarModalTicketArqueo', false)" class="text-slate-400 hover:text-white text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                </div>

                <!-- SECCIÓN IMPRIMIBLE DE CIERRE DE CAJA (ID: seccion-impresion-cierre) -->
                <div id="seccion-impresion-cierre" class="p-6 space-y-4 bg-white text-slate-900 text-xs font-mono max-h-[80vh] overflow-y-auto">
                    <!-- Membrete -->
                    <div class="text-center border-b border-dashed border-slate-300 pb-3">
                        <h2 class="font-black text-sm uppercase">{{ $empresaDatos->nombre_razon_social }}</h2>
                        <p class="text-[10px] text-slate-600 font-bold">RIF: {{ $empresaDatos->identificacion_fiscal }}</p>
                        <p class="text-[9px] text-slate-500">{{ $empresaDatos->direccion }}</p>
                        <div class="mt-2 py-1 px-3 bg-slate-900 text-white font-black text-xs uppercase tracking-widest inline-block rounded">
                            {{ $arqTicket->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'COMPROBANTE DE CIERRE Z' : 'COMPROBANTE DE CORTE X' }}
                        </div>
                    </div>

                    <!-- Datos Generales -->
                    <div class="text-[11px] space-y-1 border-b border-dashed border-slate-300 pb-2.5">
                        <div class="flex justify-between">
                            <span>COMPROBANTE N°:</span>
                            <span class="font-bold font-mono">CIERRE-{{ str_pad($arqTicket->id, 6, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>TERMINAL / CAJA:</span>
                            <span class="font-bold">{{ $arqTicket->caja->nombre ?? 'Caja' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>OPERADOR / CAJERO:</span>
                            <span>{{ $arqTicket->usuario->nombre ?? 'Cajero' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>FECHA APERTURA:</span>
                            <span>{{ $arqTicket->fecha_apertura->format('d/m/Y h:i A') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>FECHA CIERRE:</span>
                            <span>{{ $arqTicket->fecha_cierre ? $arqTicket->fecha_cierre->format('d/m/Y h:i A') : 'En curso' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>TOTAL FACTURAS:</span>
                            <span class="font-bold">{{ $arqTicket->total_facturas }}</span>
                        </div>
                    </div>

                    <!-- Fondos y Ventas -->
                    <div class="text-[11px] space-y-1 border-b border-dashed border-slate-300 pb-2.5">
                        <span class="font-bold block uppercase text-[10px] text-slate-600">Resumen de Fondos y Cobros:</span>
                        <div class="flex justify-between">
                            <span>Fondo Inicial (Base Bs.):</span>
                            <span>{{ number_format($arqTicket->monto_inicial_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Fondo Inicial (Base $):</span>
                            <span>${{ number_format($arqTicket->monto_inicial_usd, 2) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-800">
                            <span>Ventas Efectivo Bs.:</span>
                            <span>{{ number_format($arqTicket->ventas_efectivo_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-800">
                            <span>Ventas Efectivo Divisa ($):</span>
                            <span>${{ number_format($arqTicket->ventas_efectivo_usd, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas Pago Móvil:</span>
                            <span>{{ number_format($arqTicket->ventas_pago_movil_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas Punto de Venta:</span>
                            <span>{{ number_format($arqTicket->ventas_punto_venta_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas Transferencia/Zelle:</span>
                            <span>{{ number_format($arqTicket->ventas_transferencia_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas a Crédito:</span>
                            <span>{{ number_format($arqTicket->ventas_credito_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-rose-700">
                            <span>Vueltos Entregados Bs.:</span>
                            <span>-{{ number_format($arqTicket->vueltos_entregados_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-rose-700">
                            <span>Vueltos Entregados $:</span>
                            <span>-${{ number_format($arqTicket->vueltos_entregados_usd, 2) }}</span>
                        </div>
                    </div>

                    <!-- Cuadre Físico y Diferencias -->
                    <div class="text-[11px] space-y-1.5 border-b border-dashed border-slate-300 pb-3">
                        <span class="font-bold block uppercase text-[10px] text-slate-600">Arqueo y Cuadre de Gaveta:</span>
                        <div class="flex justify-between">
                            <span>Total Efectivo Esperado Bs.:</span>
                            <span class="font-bold">{{ number_format($arqTicket->total_esperado_efectivo_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Efectivo Esperado $:</span>
                            <span class="font-bold">${{ number_format($arqTicket->total_esperado_efectivo_usd, 2) }}</span>
                        </div>
                        <div class="flex justify-between bg-slate-100 p-1 rounded font-bold">
                            <span>Efectivo Físico Contado Bs.:</span>
                            <span>{{ number_format($arqTicket->monto_real_efectivo_bs ?? 0, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between bg-slate-100 p-1 rounded font-bold">
                            <span>Efectivo Físico Contado $:</span>
                            <span>${{ number_format($arqTicket->monto_real_efectivo_usd ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between font-black text-xs pt-1">
                            <span>DIFERENCIA EN BS.:</span>
                            <span>{{ number_format($arqTicket->diferencia_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between font-black text-xs">
                            <span>DIFERENCIA EN USD:</span>
                            <span>${{ number_format($arqTicket->diferencia_usd, 2) }}</span>
                        </div>
                    </div>

                    @if($arqTicket->observaciones)
                        <div class="text-[10px] text-slate-600 italic">
                            <span>Obs: {{ $arqTicket->observaciones }}</span>
                        </div>
                    @endif

                    <!-- Firmas de Conformidad -->
                    <div class="grid grid-cols-2 gap-4 pt-6 text-center text-[9px] text-slate-700">
                        <div class="border-t border-slate-400 pt-1">
                            <strong class="block uppercase">Firma del Cajero</strong>
                            <span>{{ $arqTicket->usuario->nombre ?? 'Cajero' }}</span>
                        </div>
                        <div class="border-t border-slate-400 pt-1">
                            <strong class="block uppercase">Firma del Supervisor</strong>
                            <span>Auditoría de Caja</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL 1: TICKETS EN ESPERA (PARKING DE VENTAS POS - F9)   -->
    <!-- ========================================================= -->
    @if($mostrarModalTicketsEnEspera)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-2xl overflow-hidden shadow-2xl space-y-4 p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <span class="p-2.5 bg-orange-600 rounded-2xl text-white text-xl shadow-lg shadow-orange-600/30">
                            🅿️
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-white">Tickets en Espera (Parking de Ventas)</h3>
                            <p class="text-xs text-slate-400">Seleccione un ticket para recuperarlo al carrito o descartarlo</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalTicketsEnEspera" class="text-slate-400 hover:text-white p-1 rounded-lg">
                        ✕
                    </button>
                </div>

                <div class="max-h-96 overflow-y-auto space-y-3">
                    @forelse($this->ticketsEnEsperaActivos as $tck)
                        <div class="bg-slate-950 border border-slate-800 rounded-2xl p-4 flex items-center justify-between hover:border-slate-700 transition">
                            <div class="space-y-1">
                                <div class="flex items-center space-x-2">
                                    <span class="font-mono font-bold text-orange-400 text-sm">{{ $tck->codigo_ticket }}</span>
                                    <span class="text-xs text-slate-400">• {{ $tck->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-xs font-semibold text-white">
                                    Cliente: {{ $tck->cliente_nombre ?? 'Consumidor Final' }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    {{ count($tck->contenido_carrito ?? []) }} artículo(s) • Total estimado:
                                    <span class="text-emerald-400 font-bold font-mono">{{ number_format($tck->total_estimado_base, 2) }} Bs.</span>
                                    <span class="text-slate-400">($ {{ number_format($tck->total_estimado_ref, 2) }})</span>
                                </div>
                            </div>

                            <div class="flex items-center space-x-2">
                                <button type="button" 
                                        wire:click="recuperarTicket({{ $tck->id }})" 
                                        class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center space-x-1.5 shadow-lg shadow-emerald-600/30 transition">
                                    <span>🛒</span>
                                    <span>Recuperar</span>
                                </button>
                                <button type="button" 
                                        wire:click="descartarTicket({{ $tck->id }})" 
                                        class="p-2 bg-slate-800 hover:bg-rose-900/60 hover:text-rose-400 text-slate-400 rounded-xl transition"
                                        title="Descartar ticket">
                                    🗑️
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-slate-500">
                            <span class="text-3xl block mb-2">🅿️</span>
                            <p class="text-xs">No hay tickets aparcados en espera actualmente.</p>
                            <p class="text-[11px] text-slate-600 mt-1">Presione [F7] en cualquier momento con artículos en el carrito para ponerlos en espera.</p>
                        </div>
                    @endforelse
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarModalTicketsEnEspera" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition">
                        Cerrar [Esc]
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- =============================================================== -->
    <!-- MODAL 2: MOVIMIENTOS DE CAJA MENOR (SANGRÍA / AVANCE CON PIN)   -->
    <!-- =============================================================== -->
    @if($mostrarModalMovimientoCaja)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-md overflow-hidden shadow-2xl space-y-5 p-6">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <span class="p-2.5 bg-amber-600 rounded-2xl text-white text-xl shadow-lg shadow-amber-600/30">
                            💸
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-white">Movimiento de Efectivo en Caja</h3>
                            <p class="text-xs text-slate-400">Sangrías de seguridad o Avances de sencillo con PIN</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarModalMovimientoCaja" class="text-slate-400 hover:text-white p-1 rounded-lg">
                        ✕
                    </button>
                </div>

                <div class="space-y-4">
                    <!-- Tipo de Operación -->
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5 uppercase tracking-wide">Tipo de Movimiento:</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" 
                                    wire:click="$set('tipoMovimientoCaja', 'SANGRIA')"
                                    class="py-2.5 px-3 rounded-xl text-xs font-black transition border {{ $tipoMovimientoCaja === 'SANGRIA' ? 'bg-rose-600/20 text-rose-400 border-rose-500 shadow' : 'bg-slate-800 text-slate-400 border-slate-700' }}">
                                🔴 Sangría (Retiro a Bóveda)
                            </button>
                            <button type="button" 
                                    wire:click="$set('tipoMovimientoCaja', 'AVANCE')"
                                    class="py-2.5 px-3 rounded-xl text-xs font-black transition border {{ $tipoMovimientoCaja === 'AVANCE' ? 'bg-emerald-600/20 text-emerald-400 border-emerald-500 shadow' : 'bg-slate-800 text-slate-400 border-slate-700' }}">
                                🟢 Avance (Ingreso Sencillo)
                            </button>
                        </div>
                    </div>

                    <!-- Moneda y Monto -->
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1.5 uppercase">Moneda:</label>
                            <select wire:model.live="monedaMovimientoCaja" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-bold focus:ring-1 focus:ring-amber-500">
                                <option value="VES">Bolívares (Bs.)</option>
                                <option value="USD">Dólares ($)</option>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-slate-300 mb-1.5 uppercase">Monto en Efectivo:</label>
                            <input type="number" 
                                   step="0.01" 
                                   wire:model.live="montoMovimientoCaja" 
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white font-mono font-bold focus:ring-1 focus:ring-amber-500" 
                                   placeholder="0.00">
                        </div>
                    </div>

                    <!-- Motivo / Justificación -->
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1.5 uppercase">Motivo / Concepto Justificado:</label>
                        <input type="text" 
                               wire:model.live="motivoMovimientoCaja" 
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500 focus:ring-1 focus:ring-amber-500" 
                               placeholder="Ej: Resguardo en bóveda por acumulación de efectivo...">
                    </div>

                    <!-- PIN de Supervisor Requerido -->
                    <div class="bg-slate-950/80 border border-amber-500/30 rounded-2xl p-4 space-y-2">
                        <label class="block text-xs font-black text-amber-400 uppercase tracking-wide">
                            🔐 Autorización: PIN de Supervisor
                        </label>
                        <input type="password" 
                               wire:model.live="pinSupervisorMovimiento" 
                               class="w-full bg-slate-900 border border-amber-500/50 rounded-xl px-3 py-2.5 text-center text-sm font-mono tracking-widest text-white focus:ring-2 focus:ring-amber-500" 
                               placeholder="Ingrese PIN o clave de Administrador...">
                        <p class="text-[10px] text-slate-500 text-center">Requiere credencial de Administrador o Super Administrador</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-2">
                    <button type="button" wire:click="cerrarModalMovimientoCaja" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition">
                        Cancelar
                    </button>
                    <button type="button" 
                            wire:click="registrarMovimientoCaja" 
                            class="px-5 py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-amber-600/30 transition">
                        Autorizar y Asentar Movimiento
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL DE CONSULTA DE STOCK MULTISUCURSAL (RED DE TIENDAS) -->
    <!-- ======================================================== -->
    @if($mostrarModalStockMultisucursal && $this->productoMultisucursal)
        @php
            $prodMulti = $this->productoMultisucursal;
            $stockLocal = $prodMulti->stockEnDeposito($depositoId);
            $sucursalesRed = $prodMulti->stockEnSucursales($depositoId);
            $totalRed = $prodMulti->stockTotal;
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4 animate-in fade-in duration-200"
             @keydown.escape.window="$wire.cerrarModalStockMultisucursal()">
            
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden flex flex-col max-h-[92vh]">
                <!-- Encabezado del Modal -->
                <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-5 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-xl text-indigo-300">
                            🏢
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-base font-black text-white">Disponibilidad en Red de Sucursales</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-500/30 text-indigo-300 border border-indigo-500/40 font-mono">
                                    Multisucursal
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Existencias en tiempo real en la tienda actual y en cada sucursal externa.
                            </p>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="cerrarModalStockMultisucursal" 
                            class="p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition font-bold text-lg cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- Contenido -->
                <div class="p-5 overflow-y-auto space-y-4">
                    <!-- Ficha del Producto Consultado -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 font-mono">
                                    {{ $prodMulti->codigo_interno }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $prodMulti->categoria->nombre ?? 'General' }}</span>
                            </div>
                            <h4 class="text-base font-black text-slate-900 mt-1">{{ $prodMulti->nombre }}</h4>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-xs font-black text-emerald-600 font-mono block text-sm">
                                ${{ number_format($prodMulti->precio_venta_base, $prodMulti->es_pesable ? 4 : 2) }}
                            </span>
                            <span class="text-xs text-slate-500 font-mono block">
                                {{ number_format($prodMulti->precio_venta_base * $tasaCambio, $prodMulti->es_pesable ? 4 : 2) }} Bs.
                            </span>
                        </div>
                    </div>

                    <!-- Tarjeta Destacada: Tienda Local Actual -->
                    <div class="bg-gradient-to-r from-emerald-950 via-slate-900 to-slate-900 text-white rounded-2xl p-4 border border-emerald-600/50 shadow-md">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <span class="p-1.5 bg-emerald-500/20 text-emerald-400 rounded-xl text-base">📍</span>
                                <div>
                                    <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider block">TIENDA ACTUAL DE ATENCIÓN (LOCAL)</span>
                                    <h5 class="text-sm font-black text-white">{{ $depositoActual->nombre }} ({{ $depositoActual->codigo }})</h5>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-2xl font-black font-mono {{ $stockLocal > 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                    {{ $stockLocal }}
                                </span>
                                <span class="text-xs text-slate-300 block font-semibold">{{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}</span>
                            </div>
                        </div>
                        <div class="mt-2 pt-2 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                            <span>Estado en esta tienda: <strong class="{{ $stockLocal > 0 ? 'text-emerald-400' : 'text-rose-400' }}">{{ $stockLocal > 0 ? 'Disponible para Venta Inmediata' : 'Sin Existencia Local' }}</strong></span>
                            @if($stockLocal > 0)
                                <button type="button" 
                                        wire:click="agregarProducto({{ $prodMulti->id }}); cerrarModalStockMultisucursal();" 
                                        class="px-2.5 py-1 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold rounded-lg text-xs transition">
                                    + Agregar a la Factura
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Lista de Sucursales Externas -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h5 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center space-x-1.5">
                                <span>🌐</span>
                                <span>Existencias en Sucursales Externas:</span>
                            </h5>
                            <span class="text-[11px] text-slate-500 font-mono">
                                Total Red: <strong class="text-slate-900">{{ $totalRed }} {{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}</strong>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse($sucursalesRed->where('es_actual', false) as $suc)
                                <div class="p-3.5 rounded-2xl border {{ $suc['cantidad_disponible'] > 0 ? 'bg-white border-slate-200 shadow-sm' : 'bg-slate-50 border-slate-200 opacity-60' }} space-y-2">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <div class="flex items-center space-x-1.5">
                                                <span class="text-xs font-black text-slate-900">{{ $suc['nombre'] }}</span>
                                                @if($suc['es_principal'])
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800">Principal</span>
                                                @endif
                                            </div>
                                            <span class="text-[10px] text-slate-500 font-mono block">Cód: {{ $suc['codigo'] }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-xl font-black font-mono block {{ $suc['cantidad_disponible'] > 0 ? 'text-emerald-600' : 'text-slate-400' }}">
                                                {{ $suc['cantidad_disponible'] }}
                                            </span>
                                            <span class="text-[10px] text-slate-400 font-mono block">{{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}</span>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 space-y-0.5">
                                        @if(!empty($suc['ubicacion']) || !empty($suc['direccion']))
                                            <p class="truncate">📍 {{ $suc['direccion'] ?: $suc['ubicacion'] }}</p>
                                        @endif
                                        @if(!empty($suc['telefono']))
                                            <p class="text-indigo-600 font-semibold">📞 Contacto: {{ $suc['telefono'] }}</p>
                                        @endif
                                    </div>

                                    @if($suc['cantidad_disponible'] > 0)
                                        <div class="pt-1 flex items-center justify-between">
                                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                                ✓ {{ $suc['cantidad_disponible'] }} disponibles
                                            </span>
                                            <button type="button" 
                                                    wire:click="cambiarSucursal({{ $suc['deposito_id'] }}); cerrarModalStockMultisucursal();"
                                                    class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline cursor-pointer"
                                                    title="Cambiar venta actual a esta sucursal">
                                                Facturar en esta tienda →
                                            </button>
                                        </div>
                                    @else
                                        <div class="pt-1">
                                            <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                                ✕ Agotado en esta sucursal
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="sm:col-span-2 text-center py-6 text-slate-400 text-xs">
                                    No hay sucursales externas registradas en la empresa.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                    <button type="button" wire:click="cerrarModalStockMultisucursal" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition">
                        Cerrar Consulta
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL IMPORTAR PRESUPUESTO / COTIZACIÓN -->
    @if($mostrarModalCotizaciones)
        @php
            $cotizacionesDisponibles = \App\Models\Cotizacion::with(['cliente', 'detalles'])
                ->whereIn('estado', ['PENDIENTE', 'APROBADA'])
                ->latest('fecha_emision')
                ->take(15)
                ->get();
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>📑</span>
                        <span>Importar Presupuesto / Cotización al Carrito</span>
                    </h3>
                    <button wire:click="cerrarModalCotizaciones" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-4 text-xs overflow-y-auto">
                    <p class="text-slate-400">Seleccione una cotización vigente para cargar automáticamente sus productos y el cliente asociado en la caja actual:</p>

                    <div class="divide-y divide-slate-800 border border-slate-800 rounded-2xl overflow-hidden">
                        @forelse($cotizacionesDisponibles as $cot)
                            <div class="p-4 bg-slate-950/60 hover:bg-slate-800/50 transition flex items-center justify-between gap-4">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <span class="font-mono font-bold text-indigo-400 text-sm">{{ $cot->numero_cotizacion }}</span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $cot->estado === 'APROBADA' ? 'bg-indigo-950 text-indigo-300 border-indigo-800' : 'bg-amber-950 text-amber-300 border-amber-800' }}">
                                            {{ $cot->estado }}
                                        </span>
                                    </div>
                                    <div class="font-bold text-white text-xs mt-0.5">{{ $cot->cliente->nombre_razon_social ?? 'Cliente General' }}</div>
                                    <div class="text-[10px] text-slate-500">
                                        Emisión: {{ $cot->fecha_emision->format('d/m/Y') }} | Vence: {{ $cot->fecha_vencimiento->format('d/m/Y') }} | Ítems: {{ $cot->detalles->count() }}
                                    </div>
                                </div>

                                <div class="flex items-center space-x-4">
                                    <div class="text-right">
                                        <div class="text-xs font-mono font-bold text-emerald-400">${{ number_format($cot->total_usd, 2) }} USD</div>
                                        <div class="text-[10px] font-mono text-slate-300">Bs. {{ number_format($cot->total_bs, 2) }}</div>
                                    </div>

                                    <button type="button" 
                                            wire:click="cargarCotizacionEnCarrito({{ $cot->id }})"
                                            class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition shadow flex items-center space-x-1">
                                        <span>🛒</span>
                                        <span>Cargar</span>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-slate-500">
                                No hay cotizaciones pendientes o aprobadas disponibles para cargar.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="p-4 bg-slate-950 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarModalCotizaciones" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL VITRINA / CATÁLOGO DE PRODUCTOS EN TIENDA -->
    @if($mostrarModalVitrina)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             x-data
             @keydown.window.escape="$wire.set('mostrarModalVitrina', false)">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
                <!-- Header del Modal -->
                <div class="px-5 py-3.5 bg-gradient-to-r from-slate-900 via-slate-900 to-indigo-950 text-white flex items-center justify-between border-b border-slate-800 flex-shrink-0">
                    <div class="flex items-center space-x-3">
                        <span class="p-2 bg-indigo-500/20 text-indigo-300 rounded-xl text-lg">🛍️</span>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-sm font-black uppercase tracking-wide text-white">Vitrina de Productos • {{ $depositoActual->nombre }}</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $depositoActual->es_principal ? 'bg-amber-500/30 text-amber-300 border border-amber-500/40' : 'bg-sky-500/30 text-sky-300 border border-sky-500/40' }}">
                                    {{ $depositoActual->es_principal ? 'Tienda Principal' : 'Sucursal' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400">Catálogo visual con existencias locales y acceso directo al carrito</p>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="cerrarModalVitrina" 
                            class="text-slate-400 hover:text-white text-2xl font-bold p-1 leading-none rounded-lg hover:bg-slate-800 transition cursor-pointer">
                        &times;
                    </button>
                </div>

                <!-- Selector de Categorías -->
                <div class="px-5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center space-x-2 overflow-x-auto flex-shrink-0">
                    <button type="button" 
                            wire:click="filtrarCategoriaTienda('')" 
                            class="px-3.5 py-1.5 rounded-xl font-bold text-xs transition whitespace-nowrap cursor-pointer {{ $categoriaSeleccionadaTienda === '' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                        Todos los Productos
                    </button>
                    @foreach($categorias as $cat)
                        <button type="button" 
                                wire:click="filtrarCategoriaTienda('{{ $cat->id }}')" 
                                class="px-3.5 py-1.5 rounded-xl font-bold text-xs transition whitespace-nowrap cursor-pointer {{ (string)$categoriaSeleccionadaTienda === (string)$cat->id ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                            {{ $cat->nombre }}
                        </button>
                    @endforeach
                </div>

                <!-- Grilla de Productos de la Vitrina -->
                <div class="p-5 overflow-y-auto flex-1 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                    @forelse($this->productosTiendaPrincipal as $pTienda)
                        @php
                            $esCombo = $pTienda->esCombo();
                            $stockEnEstaTienda = $esCombo 
                                ? $pTienda->obtenerStockDisponibleEnDeposito($depositoId)
                                : $pTienda->stockEnDeposito($depositoId);
                            $extConStock = $pTienda->totalSucursalesExternasConStock($depositoId);
                            $tieneMayor = $pTienda->presentaciones->isNotEmpty();
                            $presM = $tieneMayor ? ($pTienda->presentacionMayorPrincipal ?: $pTienda->presentaciones->first()) : null;
                        @endphp
                        <div class="bg-white border {{ $stockEnEstaTienda > 0 ? 'border-slate-200 hover:border-indigo-400' : 'border-rose-200 bg-rose-50/20' }} rounded-xl p-3 flex flex-col justify-between transition shadow-sm hover:shadow group">
                            <div>
                                <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono mb-1">
                                    <span class="truncate">{{ $pTienda->codigo_interno }}</span>
                                    <div class="flex items-center space-x-1">
                                        @if($esCombo)
                                            <span class="text-purple-700 bg-purple-50 border border-purple-200 px-1 rounded font-bold">✨ COMBO</span>
                                        @endif
                                        @if($tieneMayor)
                                            <span class="text-emerald-700 bg-emerald-50 border border-emerald-200 px-1 rounded font-bold">🏷️ MAYOR</span>
                                        @endif
                                        @if($pTienda->es_pesable)
                                            <span class="text-amber-700 bg-amber-50 px-1 rounded font-bold">⚖️ Balanza</span>
                                        @endif
                                    </div>
                                </div>
                                <h5 class="text-xs font-bold text-slate-900 line-clamp-2 leading-tight group-hover:text-indigo-600" title="{{ $pTienda->nombre }}">
                                    {{ $pTienda->nombre }}
                                </h5>
                                @if($esCombo)
                                    <p class="text-[10px] text-purple-600 font-semibold mt-0.5">
                                        Incluye {{ $pTienda->componentesCombo->count() ?: $pTienda->combos->count() }} componentes
                                    </p>
                                @endif
                            </div>

                            <div class="mt-2.5 pt-2 border-t border-slate-100 space-y-2">
                                <div class="flex items-center justify-between text-[10px]">
                                    <span class="font-bold px-1.5 py-0.5 rounded {{ $stockEnEstaTienda > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $esCombo ? 'Armables: ' . $stockEnEstaTienda : 'Stock: ' . $stockEnEstaTienda . ' ' . ($pTienda->unidadMedida?->abreviatura ?? 'UND') }}
                                    </span>

                                    @if(!$esCombo && $extConStock > 0)
                                        <button type="button" 
                                                wire:click="consultarStockMultisucursal({{ $pTienda->id }})" 
                                                title="Ver stock en sucursales externas"
                                                class="text-indigo-600 hover:underline font-bold flex items-center space-x-0.5 bg-indigo-50 px-1.5 py-0.5 rounded cursor-pointer">
                                            <span>🏢 Otras ({{ $extConStock }})</span>
                                        </button>
                                    @endif
                                </div>

                                @if($tieneMayor && $presM)
                                    @php
                                        $ahorro = $presM->obtenerPorcentajeAhorro();
                                    @endphp
                                    <!-- VISUALIZACIÓN DUAL EN LA MISMA CASILLA (MAYOR Y DETAL) -->
                                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2 space-y-1.5 text-xs">
                                        <!-- Sección Detal -->
                                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-1">
                                            <div>
                                                <span class="text-[9px] font-bold text-slate-500 uppercase block">Detal (1 {{ $pTienda->unidadMedida?->abreviatura ?? 'UND' }})</span>
                                                <span class="text-xs font-black text-indigo-700 font-mono">${{ number_format($pTienda->precio_venta_base, 2) }}</span>
                                            </div>
                                            @if($stockEnEstaTienda > 0)
                                                <button type="button" 
                                                        wire:click="agregarProducto({{ $pTienda->id }})" 
                                                        class="px-2 py-1 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded text-[10px] transition cursor-pointer">
                                                    + Detal
                                                </button>
                                            @endif
                                        </div>

                                        <!-- Sección Mayor -->
                                        <div class="flex items-center justify-between pt-0.5">
                                            <div>
                                                <div class="flex items-center space-x-1">
                                                    <span class="text-[9px] font-bold text-emerald-800 uppercase">{{ $presM->nombre }}</span>
                                                    @if($ahorro > 0)
                                                        <span class="bg-emerald-100 text-emerald-800 text-[8px] px-1 rounded font-bold font-mono">-{{ $ahorro }}%</span>
                                                    @endif
                                                </div>
                                                <div class="flex items-baseline space-x-1">
                                                    <span class="text-xs font-black text-emerald-600 font-mono">${{ number_format($presM->precio_paquete_usd, 2) }}</span>
                                                    <span class="text-[9px] text-slate-400 font-mono">(${{ number_format($presM->precio_unitario_usd, 2) }} c/u)</span>
                                                </div>
                                            </div>
                                            @if($stockEnEstaTienda >= $presM->unidades_por_paquete)
                                                <button type="button" 
                                                        wire:click="agregarPresentacionMayor({{ $presM->id }})" 
                                                        class="px-2 py-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded text-[10px] transition cursor-pointer">
                                                    + Mayor
                                                </button>
                                            @else
                                                <span class="text-[9px] text-slate-400 italic">Sin bulto</span>
                                            @endif
                                        </div>
                                    </div>
                                @elseif($stockEnEstaTienda > 0)
                                    <div class="flex items-baseline justify-between mb-1">
                                        <span class="text-sm font-black text-emerald-600 font-mono">
                                            ${{ number_format($pTienda->precio_venta_base, $pTienda->es_pesable ? 4 : 2) }}
                                        </span>
                                        <span class="text-[10px] text-slate-500 font-mono">
                                            {{ number_format($pTienda->precio_venta_base * $tasaCambio, $pTienda->es_pesable ? 4 : 2) }} Bs.
                                        </span>
                                    </div>

                                    <button type="button" 
                                            wire:click="agregarProducto({{ $pTienda->id }})" 
                                            class="w-full py-1.5 {{ $esCombo ? 'bg-purple-600 hover:bg-purple-500' : 'bg-indigo-600 hover:bg-indigo-500' }} text-white font-bold rounded-lg text-xs transition shadow-sm cursor-pointer flex items-center justify-center space-x-1">
                                        <span>+</span>
                                        <span>{{ $esCombo ? 'Agregar Combo' : 'Agregar a Factura' }}</span>
                                    </button>
                                @else
                                    <div class="flex items-baseline justify-between mb-1">
                                        <span class="text-sm font-black text-slate-400 font-mono">
                                            ${{ number_format($pTienda->precio_venta_base, 2) }}
                                        </span>
                                        <span class="text-[10px] text-slate-400 font-mono">
                                            {{ number_format($pTienda->precio_venta_base * $tasaCambio, 2) }} Bs.
                                        </span>
                                    </div>

                                    <button type="button" 
                                            wire:click="consultarStockMultisucursal({{ $pTienda->id }})" 
                                            class="w-full py-1.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded-lg text-xs transition shadow-sm cursor-pointer flex items-center justify-center space-x-1">
                                        <span>🏢 Ver en otras sucursales</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-sm">
                            No se encontraron productos registrados en esta tienda.
                        </div>
                    @endforelse
                </div>

                <!-- Footer del Modal -->
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                    <span class="text-xs text-slate-500">Mostrando {{ $this->productosTiendaPrincipal->count() }} productos en catálogo</span>
                    <button type="button" 
                            wire:click="cerrarModalVitrina" 
                            class="px-4 py-1.5 bg-slate-800 hover:bg-slate-700 text-white font-semibold rounded-lg text-xs transition cursor-pointer">
                        Cerrar [ESC]
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
