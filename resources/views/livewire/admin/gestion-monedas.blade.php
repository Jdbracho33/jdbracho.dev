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

    <!-- Barra Lateral -->
    <x-barra-lateral moduloActivo="monedas" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>🪙</span>
                    <span>Configuración Multimoneda y Cuentas de Cobro</span>
                </h1>
                <p class="text-xs text-slate-400">Personalización de métodos de pago (Venezuela, BNC, Dólares, Euros, Zelle, etc.) y control cambiario diario</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2">
                <!-- Directorio y Enlace a la Lista de APIs Monetarias en Venezuela -->
                <button type="button" 
                        wire:click="abrirDirectorioApis" 
                        class="px-3.5 py-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 text-xs font-black rounded-xl shadow-lg shadow-amber-500/20 transition flex items-center space-x-1.5 cursor-pointer">
                    <span>🇻🇪</span>
                    <span>Lista de APIs en Venezuela</span>
                </button>

                <!-- ¿Qué significa cada término? (Glosario Monedas & Tasas) -->
                <x-boton-glosario modulo="monedas" />

                <button type="button" 
                        wire:click="abrirModalCrearMoneda" 
                        class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-xl border border-slate-700 transition flex items-center space-x-1.5 shadow">
                    <span>➕</span>
                    <span>Nueva Moneda / Divisa</span>
                </button>

                @if(\App\Models\ConfiguracionSistema::moduloHabilitado('bancos'))
                <button type="button" 
                        wire:click="abrirModalCrearCuentaBancaria" 
                        class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-emerald-600/30 transition flex items-center space-x-1.5">
                    <span>🏦</span>
                    <span>+ Cuenta Bancaria</span>
                </button>
                @endif

                <button type="button" 
                        wire:click="abrirModalCrearMetodo" 
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5">
                    <span>💳</span>
                    <span>+ Nueva Cuenta o Método de Pago</span>
                </button>
            </div>
        </header>

        <main class="p-6 space-y-6">
            
            <!-- PANEL SUPERIOR: REGULADOR DE TASA CAMBIARIA (MANUAL O UTILIZANDO LINK DE API DEL MONTO) -->
            <div class="bg-gradient-to-br from-slate-900 to-indigo-950/60 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-5">
                
                <!-- BARRA DE SELECCIÓN DE MONEDA (DÓLAR, PESO, EURO, ENTRE OTROS MONTOS) -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm font-bold text-white flex items-center space-x-1.5">
                            <span>🪙</span>
                            <span>Seleccionar Divisa a Gestionar:</span>
                        </span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach($monedas->where('es_moneda_base', false) as $monedaItem)
                                @php
                                    $esActiva = ($codigoMonedaSeleccionada === $monedaItem->codigo);
                                    $bandera = match($monedaItem->codigo) {
                                        'USD' => '🇺🇸',
                                        'EUR' => '🇪🇺',
                                        'COP' => '🇨🇴',
                                        'BRL' => '🇧🇷',
                                        default => '💵',
                                    };
                                    $tasaItem = \App\Models\TasaCambio::obtenerTasaOficial($monedaItem->codigo, 'VES');
                                @endphp
                                <button type="button" 
                                        wire:click="seleccionarMonedaGestion('{{ $monedaItem->codigo }}')"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 border {{ $esActiva ? 'bg-indigo-600 text-white border-indigo-400 shadow-md shadow-indigo-600/30' : 'bg-slate-950 text-slate-300 border-slate-800 hover:border-slate-700 hover:text-white' }}">
                                    <span>{{ $bandera }}</span>
                                    <span>{{ $monedaItem->codigo }}</span>
                                    <span class="text-[10px] opacity-75 font-mono">({{ number_format($tasaItem, 4) }} Bs.)</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Enlace Rápido al Directorio de APIs Monetarias en Venezuela -->
                    <button type="button" 
                            wire:click="abrirDirectorioApis" 
                            class="text-xs text-amber-400 hover:text-amber-300 font-bold flex items-center space-x-1 underline underline-offset-4 cursor-pointer transition">
                        <span>🔗</span>
                        <span>Ver lista de APIs monetarias en Venezuela</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-4">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">
                                Cotización y Tasa Cambiaria Oficial
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $modoTasa === 'api' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30' }}">
                                {{ $modoTasa === 'api' ? '● Modo Link de la API del Monto' : '● Modo Ingreso Manual' }}
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-white flex items-center space-x-2 mt-0.5">
                            <span>Gestión de Tasa de Cambio: 1 {{ $codigoMonedaSeleccionada }} en Bolívares (VES)</span>
                        </h2>
                    </div>

                    <!-- Selector de Modo: Manual vs Utilizar Link de la API -->
                    <div class="flex items-center bg-slate-950 p-1 rounded-2xl border border-slate-800 shadow-inner">
                        <button type="button" 
                                wire:click="cambiarModoTasa('manual')"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $modoTasa === 'manual' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                            <span>✍️</span>
                            <span>Ingresar Monto Manual</span>
                        </button>
                        <button type="button" 
                                wire:click="cambiarModoTasa('api')"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $modoTasa === 'api' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                            <span>🌐</span>
                            <span>Utilizar Link de la API</span>
                        </button>
                    </div>

                    <div class="text-right">
                        <span class="text-xs text-slate-400 block">Tasa Vigente en el Sistema</span>
                        <span class="text-2xl font-black text-emerald-400 font-mono">{{ number_format($nuevaTasa, 4) }} Bs.</span>
                    </div>
                </div>

                <!-- CONTENIDO SEGÚN EL MODO SELECCIONADO (MANUAL O LINK DE API) -->
                @if($modoTasa === 'manual')
                    <!-- 1. MODO INGRESO MANUAL DEL MONTO -->
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs text-slate-400">
                                Ingrese manualmente el valor de la tasa oficial que desee aplicar a las operaciones de <strong>{{ $codigoMonedaSeleccionada }}</strong>, o consulte el valor sugerido de la API:
                            </span>
                            
                            <div class="flex items-center space-x-2">
                                <button type="button" 
                                        wire:click="consultarLinkApi"
                                        wire:loading.attr="disabled"
                                        class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 active:bg-slate-900 border border-slate-700 text-indigo-300 text-xs font-bold rounded-xl transition flex items-center space-x-1.5 shadow">
                                    <span wire:loading.remove wire:target="consultarLinkApi">📥</span>
                                    <span wire:loading wire:target="consultarLinkApi" class="inline-block animate-spin text-xs">⏳</span>
                                    <span>Traer sugerencia vía API</span>
                                </button>
                                
                                <button type="button" 
                                        wire:click="abrirDirectorioApis" 
                                        class="px-3 py-1.5 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/30 text-amber-300 text-xs font-bold rounded-xl transition flex items-center space-x-1 shadow">
                                    <span>📋</span>
                                    <span>APIs en Venezuela</span>
                                </button>
                            </div>
                        </div>

                        <form wire:submit="actualizarTasa" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 items-end text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">
                                    Monto de Tasa (Bs. por 1 {{ $codigoMonedaSeleccionada }}): <span class="text-rose-400">*</span>
                                </label>
                                <input type="number" step="0.0001" wire:model="nuevaTasa" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm font-bold text-emerald-400 focus:ring-2 focus:ring-indigo-500">
                                @error('nuevaTasa') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Fecha de Vigencia:</label>
                                <input type="date" wire:model="fechaTasa" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Fuente / Justificación:</label>
                                <input type="text" wire:model="fuente" placeholder="Ej: BCV / Mercado Oficial / Frontera" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <button type="submit" 
                                    class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white font-bold rounded-xl text-xs shadow-lg shadow-indigo-600/30 transition flex items-center justify-center space-x-1.5">
                                <span>💾</span>
                                <span>APLICAR MONTO MANUAL</span>
                            </button>
                        </form>
                    </div>
                @else
                    <!-- 2. MODO UTILIZAR LINK DE LA API DEL MONTO -->
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-slate-200 block">
                                    Enlace / Endpoint Directo de la API para {{ $codigoMonedaSeleccionada }}:
                                </span>
                                <p class="text-[11px] text-slate-400">
                                    Ingrese o pegue el link de la API que devuelva el monto de cotización en formato JSON, o elija uno de los servicios recomendados de Venezuela.
                                </p>
                            </div>

                            <button type="button" 
                                    wire:click="abrirDirectorioApis" 
                                    class="px-3.5 py-1.5 bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/40 text-amber-300 text-xs font-bold rounded-xl transition flex items-center space-x-1.5 shadow">
                                <span>🇻🇪</span>
                                <span>Directorio de APIs Monetarias en Venezuela</span>
                            </button>
                        </div>

                        <!-- Campo de URL de la API con Botón de Probar / Consultar -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
                            <div class="lg:col-span-8 relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500 text-xs font-mono">
                                    🔗
                                </span>
                                <input type="url" 
                                       wire:model="urlApiTasa" 
                                       placeholder="Ej: https://ve.dolarapi.com/v1/dolares/oficial"
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl pl-9 pr-4 py-2.5 text-xs text-white font-mono focus:ring-2 focus:ring-indigo-500 placeholder-slate-600">
                                @error('urlApiTasa') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div class="lg:col-span-4 flex items-center space-x-2">
                                <button type="button" 
                                        wire:click="consultarLinkApi"
                                        wire:loading.attr="disabled"
                                        class="flex-1 py-2.5 px-4 bg-slate-800 hover:bg-slate-700 active:bg-slate-900 border border-slate-700 text-indigo-300 font-bold rounded-xl text-xs transition flex items-center justify-center space-x-1.5 shadow">
                                    <span wire:loading.remove wire:target="consultarLinkApi">📥</span>
                                    <span wire:loading wire:target="consultarLinkApi" class="inline-block animate-spin text-xs">⏳</span>
                                    <span>Consultar Link de API</span>
                                </button>

                                <button type="button" 
                                        wire:click="sincronizarMontoDesdeLinkApi"
                                        wire:loading.attr="disabled"
                                        class="flex-1 py-2.5 px-4 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-emerald-600/30 transition flex items-center justify-center space-x-1.5">
                                    <span wire:loading.remove wire:target="sincronizarMontoDesdeLinkApi">⚡</span>
                                    <span wire:loading wire:target="sincronizarMontoDesdeLinkApi" class="inline-block animate-spin text-xs">⏳</span>
                                    <span>Sincronizar y Aplicar</span>
                                </button>
                            </div>
                        </div>

                        <!-- Atajos Rápidos de Endpoints Sugeridos según la moneda seleccionada -->
                        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                            <span class="text-[11px] text-slate-400 font-medium">Links rápidos para {{ $codigoMonedaSeleccionada }}:</span>
                            @if($codigoMonedaSeleccionada === 'USD')
                                <button type="button" 
                                        wire:click="$set('urlApiTasa', 'https://ve.dolarapi.com/v1/dolares/oficial')"
                                        class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 text-slate-300 text-[11px] rounded-lg border border-slate-800 transition">
                                    DolarApi BCV (Oficial)
                                </button>
                                <button type="button" 
                                        wire:click="$set('urlApiTasa', 'https://pydolarve.org/api/v1/dollar?page=bcv')"
                                        class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 text-slate-300 text-[11px] rounded-lg border border-slate-800 transition">
                                    PyDolarVE BCV
                                </button>
                                <button type="button" 
                                        wire:click="$set('urlApiTasa', 'https://ve.dolarapi.com/v1/dolares/paralelo')"
                                        class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 text-slate-300 text-[11px] rounded-lg border border-slate-800 transition">
                                    DolarApi Paralelo
                                </button>
                                <button type="button" 
                                        wire:click="$set('urlApiTasa', 'https://criptoya.com/api/dolar')"
                                        class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 text-slate-300 text-[11px] rounded-lg border border-slate-800 transition">
                                    CriptoYA Dólar Bancos
                                </button>
                            @elseif($codigoMonedaSeleccionada === 'EUR')
                                <button type="button" 
                                        wire:click="$set('urlApiTasa', 'https://ve.dolarapi.com/v1/euros/oficial')"
                                        class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 text-slate-300 text-[11px] rounded-lg border border-slate-800 transition">
                                    DolarApi Euro Oficial BCV
                                </button>
                            @elseif($codigoMonedaSeleccionada === 'COP')
                                <button type="button" 
                                        wire:click="$set('urlApiTasa', 'https://ve.dolarapi.com/v1/dolares/oficial')"
                                        class="px-2.5 py-1 bg-slate-950 hover:bg-slate-800 text-slate-300 text-[11px] rounded-lg border border-slate-800 transition">
                                    Paridad Frontera (BCV / TRM)
                                </button>
                            @endif
                        </div>

                        <!-- Previsualización de Datos Obtenidos de la API -->
                        @if($tasaSugeridaApi)
                            <div class="p-3.5 bg-slate-950/80 rounded-2xl border border-emerald-500/30 flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div class="flex items-center space-x-3">
                                    <span class="w-8 h-8 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-sm">
                                        ✓
                                    </span>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-[11px] font-bold text-slate-400">Monto Detectado en la API:</span>
                                            <strong class="text-sm font-black text-emerald-400 font-mono">{{ number_format($tasaSugeridaApi, 4) }} Bs.</strong>
                                        </div>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">
                                            Fuente: <span class="text-slate-300 font-medium">{{ $fuenteSugeridaApi ?? 'Servicio API' }}</span> &bull; 
                                            Fecha: <span class="text-amber-400 font-mono">{{ $fechaSugeridaApi ?? now()->format('d/m/Y') }}</span>
                                        </span>
                                    </div>
                                </div>

                                <button type="button" 
                                        wire:click="sincronizarMontoDesdeLinkApi"
                                        class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow transition flex items-center space-x-1">
                                    <span>💾</span>
                                    <span>Confirmar y Aplicar Tasa</span>
                                </button>
                            </div>
                        @endif

                        <!-- Opciones de Auto-Actualización Diaria -->
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-800/80 text-xs">
                            <label class="flex items-center space-x-2 cursor-pointer bg-slate-950/70 border border-slate-800 px-3.5 py-2 rounded-xl hover:border-slate-700 transition">
                                <input type="checkbox" wire:click="toggleAutoActualizar" @checked($autoActualizarTasa) class="rounded bg-slate-900 border-slate-700 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-slate-300 font-medium">Actualizar automáticamente cada día al iniciar la jornada</span>
                            </label>

                            <div class="text-[11px] text-slate-400">
                                <span>Última sincronización exitosa: </span>
                                <strong class="text-emerald-400 font-mono">{{ $ultimaSincronizacion ?? 'No registrada aún' }}</strong>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- DOS COLUMNAS: CATÁLOGO DE MONEDAS Y MÉTODOS DE PAGO PERSONALIZADOS -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- Columna 1: Monedas en el ERP (4 cols) -->
                <div class="lg:col-span-4 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4 flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>💵</span>
                                <span>Monedas del Sistema</span>
                            </h3>
                            <button type="button" wire:click="abrirModalCrearMoneda" class="text-indigo-400 hover:text-indigo-300 text-xs font-semibold">
                                + Agregar
                            </button>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($monedas as $m)
                                <div class="p-3 bg-slate-950 rounded-xl border border-slate-800 flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <span class="w-9 h-9 bg-slate-900 rounded-lg flex items-center justify-center text-sm font-bold text-amber-400 font-mono border border-slate-800">
                                            {{ $m->simbolo }}
                                        </span>
                                        <div>
                                            <strong class="text-white text-xs block leading-tight">{{ $m->nombre }}</strong>
                                            <span class="text-[10px] text-slate-400 font-mono">ISO: {{ $m->codigo }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold border {{ $m->es_moneda_base ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($m->es_referencia ? 'bg-indigo-950 text-indigo-300 border-indigo-800' : 'bg-slate-800 text-slate-300 border-slate-700') }}">
                                        {{ $m->es_moneda_base ? 'Local (Base)' : ($m->es_referencia ? 'Referencia USD' : 'Divisa') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800/80 text-[11px] text-slate-400 leading-relaxed">
                        💡 <strong>Soporte Multidivisas:</strong> Puede cobrar en cualquier moneda agregada. Las cuentas bancarias se vinculan a su divisa correspondiente.
                    </div>
                </div>

                <!-- Columna 2: Métodos de Cobro y Cuentas Bancarias Personalizadas (8 cols) -->
                <div class="lg:col-span-8 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>💳</span>
                                <span>Cuentas Bancarias y Métodos de Cobro (POS)</span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Configure libremente sus cuentas (ej. Banco de Venezuela, BNC, Dólares Efectivo, Zelle) para discriminar los pagos</p>
                        </div>

                        <button type="button" 
                                wire:click="abrirModalCrearMetodo" 
                                class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-lg shadow transition flex items-center space-x-1">
                            <span>➕</span>
                            <span>Nueva Cuenta</span>
                        </button>
                    </div>

                    <div class="divide-y divide-slate-800 border border-slate-800 rounded-xl overflow-hidden bg-slate-950">
                        @forelse($metodos as $met)
                            @php
                                $icono = match(true) {
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'DIVISA') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'DOLAR') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'USD') => '💵',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'EUR') => '💶',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'PESO') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'COP') => '🇨🇴',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'PUNTO') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'POS') => '💳',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'MOVIL') => '📱',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'ZELLE') => '⚡',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'BANCO') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'TRANSF') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'BNC') || str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'VENEZUELA') => '🏦',
                                    str_contains(strtoupper($met->codigo . ' ' . $met->nombre), 'CREDITO') => '📝',
                                    default => '💰',
                                };
                            @endphp
                            <div class="p-3.5 flex flex-wrap items-center justify-between gap-3 hover:bg-slate-900/60 transition {{ !$met->activo ? 'opacity-60 bg-slate-950/40' : '' }}">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <span class="text-xl p-2 bg-slate-900 rounded-xl border border-slate-800 flex-shrink-0">{{ $icono }}</span>
                                    <div class="min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <strong class="text-white text-xs block truncate">{{ $met->nombre }}</strong>
                                            <span class="px-2 py-0.2 rounded text-[9px] font-bold font-mono {{ $met->moneda ? 'bg-indigo-950 text-indigo-300 border border-indigo-800' : 'bg-slate-800 text-slate-400' }}">
                                                {{ $met->moneda ? $met->moneda->codigo . ' (' . $met->moneda->simbolo . ')' : 'Crédito' }}
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10px] text-slate-400 font-mono mt-0.5">
                                            <span>Identificador: <span class="text-slate-300">{{ $met->codigo }}</span></span>
                                            @if($met->cuenta_contable_codigo)
                                                <span>• Cta / Banco: <strong class="text-amber-400">{{ $met->cuenta_contable_codigo }}</strong></span>
                                            @endif
                                            @if($met->requiere_referencia)
                                                <span>• <span class="text-cyan-400 font-semibold">Requiere N° Ref</span></span>
                                            @endif
                                            @if($met->permite_cambio)
                                                <span>• <span class="text-emerald-400 font-semibold">Permite Vuelto</span></span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2 flex-shrink-0">
                                    <!-- Botón Estado Habilitado / Deshabilitado -->
                                    <button type="button" 
                                            wire:click="alternarMetodoPago({{ $met->id }})"
                                            title="Clic para cambiar estado en el POS"
                                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold border transition {{ $met->activo ? 'bg-emerald-950 text-emerald-300 border-emerald-800 hover:bg-emerald-900' : 'bg-rose-950 text-rose-300 border-rose-800 hover:bg-rose-900' }}">
                                        {{ $met->activo ? '✓ HABILITADO' : '✗ DESHABILITADO' }}
                                    </button>

                                    <!-- Botón Editar -->
                                    <button type="button" 
                                            wire:click="abrirModalEditarMetodo({{ $met->id }})"
                                            title="Editar información de la cuenta o método"
                                            class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg border border-slate-700 transition text-xs">
                                        ✏️
                                    </button>

                                    <!-- Botón Eliminar -->
                                    <button type="button" 
                                            wire:click="eliminarMetodoPago({{ $met->id }})"
                                            wire:confirm="¿Seguro que desea eliminar o retirar este método de pago?"
                                            title="Eliminar método"
                                            class="p-1.5 bg-slate-800 hover:bg-rose-900/60 text-slate-400 hover:text-rose-200 rounded-lg border border-slate-700 hover:border-rose-800 transition text-xs">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-500">
                                No hay métodos de pago registrados. Haga clic en "+ Nueva Cuenta o Método de Pago".
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            @if(\App\Models\ConfiguracionSistema::moduloHabilitado('bancos'))
            <!-- CUENTAS BANCARIAS Y TESORERÍA CORPORATIVA -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">🏦</span>
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>Cuentas Bancarias Registradas (Tesorería)</span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-950 text-emerald-300 border border-emerald-800 font-mono font-bold">
                                    {{ $cuentasBancarias->count() }} cuenta(s)
                                </span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Control de números de cuenta de 20 dígitos en Venezuela, tipo de cuenta, monedas y saldos contables</p>
                        </div>
                    </div>

                    <button type="button" 
                            wire:click="abrirModalCrearCuentaBancaria" 
                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-lg shadow transition flex items-center space-x-1 cursor-pointer">
                        <span>➕</span>
                        <span>Registrar Cuenta Bancaria</span>
                    </button>
                </div>

                @if($cuentasBancarias->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        @foreach($cuentasBancarias as $cb)
                            @php
                                $bancoUpper = strtoupper($cb->banco_nombre);
                                $iconoBanco = match(true) {
                                    str_contains($bancoUpper, 'VENEZUELA') || str_contains($bancoUpper, 'BDV') => '🔴',
                                    str_contains($bancoUpper, 'BNC') => '🟢',
                                    str_contains($bancoUpper, 'BANESCO') => '🟡',
                                    str_contains($bancoUpper, 'MERCANTIL') => '🔵',
                                    str_contains($bancoUpper, 'PROVINCIAL') || str_contains($bancoUpper, 'BBVA') => '🔷',
                                    str_contains($bancoUpper, 'BANCAMIGA') => '🟠',
                                    default => '🏦',
                                };
                            @endphp
                            <div class="bg-slate-950 p-4 rounded-xl border border-slate-800 flex flex-col justify-between hover:border-slate-700 transition space-y-3 {{ !$cb->activa ? 'opacity-60' : '' }}">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-2 min-w-0">
                                            <span class="text-lg">{{ $iconoBanco }}</span>
                                            <strong class="text-white text-xs font-bold truncate">{{ $cb->banco_nombre }}</strong>
                                        </div>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-bold font-mono {{ $cb->activa ? 'bg-emerald-950 text-emerald-300 border border-emerald-800' : 'bg-rose-950 text-rose-300 border border-rose-800' }}">
                                            {{ $cb->activa ? 'ACTIVA' : 'INACTIVA' }}
                                        </span>
                                    </div>

                                    <div class="mt-2 space-y-1 font-mono text-[11px]">
                                        <div class="text-slate-300 font-bold tracking-wider select-all">
                                            {{ $cb->numero_cuenta }}
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] text-slate-400">
                                            <span>Tipo: <strong class="text-indigo-300">{{ $cb->tipo_cuenta }}</strong></span>
                                            <span>Moneda: <strong class="text-amber-300">{{ $cb->moneda->codigo ?? 'VES' }}</strong></span>
                                        </div>
                                        @if($cb->cuenta_contable_codigo)
                                            <div class="text-[10px] text-slate-500">
                                                Cta Contable: <strong class="text-slate-300">{{ $cb->cuenta_contable_codigo }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-slate-900 flex items-center justify-between">
                                    <div>
                                        <span class="text-[10px] text-slate-500 block uppercase">Saldo Disponible:</span>
                                        <span class="text-xs font-black text-emerald-400 font-mono">
                                            {{ number_format((float) $cb->saldo_actual, 2) }} {{ $cb->moneda->simbolo ?? 'Bs.' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center space-x-1.5">
                                        <button type="button" 
                                                wire:click="alternarCuentaBancaria({{ $cb->id }})" 
                                                title="Cambiar estado" 
                                                class="px-2 py-1 rounded text-[10px] font-bold border transition cursor-pointer {{ $cb->activa ? 'bg-amber-950/60 text-amber-300 border-amber-800 hover:bg-amber-900' : 'bg-emerald-950/60 text-emerald-300 border-emerald-800 hover:bg-emerald-900' }}">
                                            {{ $cb->activa ? 'Desactivar' : 'Activar' }}
                                        </button>
                                        <button type="button" 
                                                wire:click="abrirModalEditarCuentaBancaria({{ $cb->id }})" 
                                                title="Editar cuenta" 
                                                class="p-1 text-slate-400 hover:text-white rounded hover:bg-slate-800 text-xs cursor-pointer">
                                            ✏️
                                        </button>
                                        <button type="button" 
                                                wire:click="eliminarCuentaBancaria({{ $cb->id }})" 
                                                wire:confirm="¿Seguro que desea eliminar esta cuenta bancaria?" 
                                                title="Eliminar cuenta" 
                                                class="p-1 text-slate-400 hover:text-rose-400 rounded hover:bg-slate-800 text-xs cursor-pointer">
                                            🗑️
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 text-center text-xs text-slate-500 bg-slate-950 rounded-xl border border-slate-800/80">
                        No hay cuentas bancarias registradas en tesorería. Haga clic en "+ Registrar Cuenta Bancaria" para agregar los números de cuenta oficiales de la empresa.
                    </div>
                @endif
            </div>
            @endif

            <!-- HISTÓRICO Y BITÁCORA DE TASAS CAMBIARIAS -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4"
                 x-data="{ vistaHistorial: 'tasas' }">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">📜</span>
                        <div>
                            <h3 class="text-sm font-bold text-white">Historial y Bitácora de Tasas de Cambio</h3>
                            <p class="text-[11px] text-slate-400">Registro cronológico de todas las actualizaciones con su fecha, hora exacta y usuario</p>
                        </div>
                    </div>

                    <!-- Botones de Alternancia de Vista -->
                    <div class="flex items-center space-x-1.5 bg-slate-950 p-1 rounded-xl border border-slate-800 text-xs">
                        <button type="button" 
                                @click="vistaHistorial = 'tasas'"
                                :class="vistaHistorial === 'tasas' ? 'bg-indigo-600 text-white font-bold' : 'text-slate-400 hover:text-white'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer flex items-center space-x-1.5">
                            <span>📈 Historial de Tasas ({{ count($historicoTasas) }})</span>
                        </button>
                        <button type="button" 
                                @click="vistaHistorial = 'bitacora'"
                                :class="vistaHistorial === 'bitacora' ? 'bg-indigo-600 text-white font-bold' : 'text-slate-400 hover:text-white'"
                                class="px-3 py-1.5 rounded-lg transition cursor-pointer flex items-center space-x-1.5">
                            <span>🛡️ Bitácora de Auditoría ({{ count($bitacoraTasas) }})</span>
                        </button>
                    </div>
                </div>

                <!-- TABLA 1: HISTORIAL DE TASAS -->
                <div x-show="vistaHistorial === 'tasas'" class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-xs border-collapse">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-2.5 px-4">Fecha y Hora de Carga</th>
                                <th class="py-2.5 px-4">Par de Monedas</th>
                                <th class="py-2.5 px-4 text-right">Tasa Aplicada</th>
                                <th class="py-2.5 px-4">Fuente / Motivo</th>
                                <th class="py-2.5 px-4">Cargado Por</th>
                                <th class="py-2.5 px-4 text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($historicoTasas as $t)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-2.5 px-4 font-mono">
                                        <div class="font-bold text-white flex items-center space-x-1">
                                            <span>📅</span>
                                            <span>{{ $t->created_at ? $t->created_at->format('d/m/Y') : $t->fecha->format('d/m/Y') }}</span>
                                        </div>
                                        <div class="text-[11px] text-amber-400 font-mono flex items-center space-x-1 mt-0.5">
                                            <span>⏰</span>
                                            <span>{{ $t->created_at ? $t->created_at->format('h:i:s A') : '00:00:00' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <strong class="text-white text-xs">
                                            1 {{ $t->monedaOrigen->codigo ?? 'USD' }}
                                        </strong>
                                        <span class="text-slate-400">➔</span>
                                        <span class="text-emerald-400 font-bold">{{ $t->monedaDestino->codigo ?? 'VES' }}</span>
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-400 text-sm">
                                        {{ number_format($t->tasa, 4) }} Bs.
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-300">
                                        {{ $t->fuente ?: 'Banco Central / Oficial' }}
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-300">
                                        <span class="inline-flex items-center space-x-1 bg-slate-950 px-2 py-0.5 rounded-lg border border-slate-800 text-[11px]">
                                            <span>👤</span>
                                            <span>{{ $t->usuario->nombre ?? 'Sistema / Administrador' }}</span>
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        @if($t->activa)
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-950 text-emerald-300 border border-emerald-700 animate-pulse">
                                                🟢 VIGENTE
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400 border border-slate-700">
                                                HISTÓRICA
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-500">
                                        No hay registros de tasas en el historial.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- TABLA 2: BITÁCORA DE AUDITORÍA -->
                <div x-show="vistaHistorial === 'bitacora'" class="overflow-x-auto" style="display: none;">
                    <table class="w-full min-w-[700px] text-left text-xs border-collapse">
                        <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-2.5 px-4">Fecha y Hora</th>
                                <th class="py-2.5 px-4">Usuario</th>
                                <th class="py-2.5 px-4">Acción</th>
                                <th class="py-2.5 px-4">Detalle de Modificación</th>
                                <th class="py-2.5 px-4">Dirección IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($bitacoraTasas as $b)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="py-2.5 px-4 font-mono">
                                        <div class="font-bold text-white">{{ $b->created_at->format('d/m/Y') }}</div>
                                        <div class="text-[11px] text-amber-400 font-mono">⏰ {{ $b->created_at->format('h:i:s A') }}</div>
                                    </td>
                                    <td class="py-2.5 px-4 text-white font-medium">
                                        👤 {{ $b->usuario->nombre ?? 'Sistema' }}
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-950 text-indigo-300 border border-indigo-800">
                                            {{ $b->accion }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 font-mono text-[11px] text-slate-300">
                                        @if(is_array($b->datos_nuevos))
                                            Tasa: <strong class="text-emerald-400">{{ $b->datos_nuevos['tasa'] ?? 'N/A' }} Bs.</strong> 
                                            | Fuente: {{ $b->datos_nuevos['fuente'] ?? '-' }}
                                        @else
                                            {{ json_encode($b->datos_nuevos) }}
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-500 font-mono text-[11px]">
                                        {{ $b->direccion_ip ?? '127.0.0.1' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-500">
                                        No hay eventos registrados en la bitácora de auditoría.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL CREAR / EDITAR MÉTODO DE PAGO O CUENTA BANCARIA -->
    <!-- ======================================================== -->
    @if($mostrarModalMetodo)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <div class="bg-slate-800/80 px-6 py-4 flex justify-between items-center border-b border-slate-700">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center space-x-2">
                            <span>💳</span>
                            <span>{{ $metodoIdEdicion ? 'Editar Método de Pago / Cuenta' : 'Registrar Nuevo Método / Cuenta de Pago' }}</span>
                        </h3>
                        <p class="text-xs text-slate-400">Personalice sus cuentas (ej. Banco de Venezuela, BNC, Dólares, Zelle, etc.)</p>
                    </div>
                    <button wire:click="cerrarModalMetodo" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarMetodoPago" class="p-6 space-y-4 text-xs">
                    
                    <!-- Nombre del Método -->
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Nombre Descriptivo de la Cuenta o Método: <span class="text-rose-400">*</span></label>
                        <input type="text" 
                               wire:model="nombreMetodo" 
                               placeholder="Ej: Pago Móvil / Banco de Venezuela, BNC Punto, Efectivo Dólares" 
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500 placeholder-slate-600">
                        @error('nombreMetodo') <span class="text-rose-400 text-[11px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- Moneda Asociada -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Moneda que Recibe: <span class="text-rose-400">*</span></label>
                            <select wire:model="monedaIdMetodo" 
                                    class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                @foreach($monedas as $mon)
                                    <option value="{{ $mon->id }}">{{ $mon->nombre }} ({{ $mon->simbolo }} - {{ $mon->codigo }})</option>
                                @endforeach
                                <option value="">Sin Moneda (Crédito Comercial)</option>
                            </select>
                            @error('monedaIdMetodo') <span class="text-rose-400 text-[11px] block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <!-- Código / N° de Cuenta para Conciliación -->
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">N° de Cuenta o Código Bancario (Opcional):</label>
                            <input type="text" 
                                   wire:model="cuentaContableCodigo" 
                                   placeholder="Ej: 0102-BDV, 0191-BNC, CHASE-USD" 
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500 placeholder-slate-600">
                        </div>
                    </div>

                    <!-- Código Único del Sistema (Opcional) -->
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Código Identificador (Opcional - se genera automático):</label>
                        <input type="text" 
                               wire:model="codigoMetodo" 
                               placeholder="Ej: PM_BDV, BNC_PUNTO, EFECTIVO_USD" 
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono text-slate-300 focus:ring-2 focus:ring-indigo-500 placeholder-slate-600">
                        <span class="text-[10px] text-slate-500">Si lo deja en blanco se generará automáticamente según el nombre.</span>
                    </div>

                    <!-- Opciones de Operación -->
                    <div class="bg-slate-950 p-3.5 rounded-xl border border-slate-800 space-y-2.5">
                        <label class="flex items-center space-x-2.5 cursor-pointer">
                            <input type="checkbox" wire:model="requiereReferencia" class="rounded border-slate-700 text-indigo-600 focus:ring-indigo-500 bg-slate-900">
                            <div>
                                <span class="font-semibold text-white block">Exigir Número de Referencia / Comprobante</span>
                                <span class="text-[10px] text-slate-400 block">Recomendado para transferencias, Pago Móvil y puntos para conciliar con el banco.</span>
                            </div>
                        </label>

                        <label class="flex items-center space-x-2.5 cursor-pointer pt-2 border-t border-slate-800/80">
                            <input type="checkbox" wire:model="permiteCambio" class="rounded border-slate-700 text-indigo-600 focus:ring-indigo-500 bg-slate-900">
                            <div>
                                <span class="font-semibold text-white block">Permite Entregar Cambio / Vuelto</span>
                                <span class="text-[10px] text-slate-400 block">Marcar únicamente para dinero en efectivo físico (Bs., USD, EUR).</span>
                            </div>
                        </label>

                        <label class="flex items-center space-x-2.5 cursor-pointer pt-2 border-t border-slate-800/80">
                            <input type="checkbox" wire:model="activoMetodo" class="rounded border-slate-700 text-indigo-600 focus:ring-indigo-500 bg-slate-900">
                            <div>
                                <span class="font-semibold text-white block">Habilitado en el Punto de Venta (POS)</span>
                                <span class="text-[10px] text-slate-400 block">Si se desmarca, los cajeros no podrán seleccionar esta cuenta al facturar.</span>
                            </div>
                        </label>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex justify-end space-x-3 pt-3 border-t border-slate-800">
                        <button type="button" 
                                wire:click="cerrarModalMetodo" 
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold rounded-xl transition">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5">
                            <span>💾</span>
                            <span>{{ $metodoIdEdicion ? 'Actualizar Cuenta' : 'Guardar Cuenta' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL CREAR NUEVA MONEDA / DIVISA (COP, EUR, USDT, etc.) -->
    <!-- ======================================================== -->
    @if($mostrarModalMoneda)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <div class="bg-slate-800/80 px-6 py-4 flex justify-between items-center border-b border-slate-700">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center space-x-2">
                            <span>🪙</span>
                            <span>Registrar Nueva Moneda / Divisa</span>
                        </h3>
                        <p class="text-xs text-slate-400">Agregue divisas adicionales para cobro y métodos de pago</p>
                    </div>
                    <button wire:click="cerrarModalMoneda" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarMoneda" class="p-6 space-y-4 text-xs">
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Código ISO (3 letras): <span class="text-rose-400">*</span></label>
                            <input type="text" 
                                   maxlength="3" 
                                   wire:model="nuevaMonedaCodigo" 
                                   placeholder="Ej: COP, BRL" 
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-amber-400 uppercase focus:ring-2 focus:ring-indigo-500">
                            @error('nuevaMonedaCodigo') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Símbolo: <span class="text-rose-400">*</span></label>
                            <input type="text" 
                                   wire:model="nuevaMonedaSimbolo" 
                                   placeholder="Ej: COL$, R$, €" 
                                   class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-bold text-white focus:ring-2 focus:ring-indigo-500">
                            @error('nuevaMonedaSimbolo') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Nombre Completo de la Moneda: <span class="text-rose-400">*</span></label>
                        <input type="text" 
                               wire:model="nuevaMonedaNombre" 
                               placeholder="Ej: Peso Colombiano, Real Brasileño" 
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                        @error('nuevaMonedaNombre') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Tasa de Cambio Inicial (Bs. por 1 unidad de esta moneda): <span class="text-rose-400">*</span></label>
                        <input type="number" 
                               step="0.0001" 
                               wire:model="nuevaMonedaTasaInicial" 
                               class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-emerald-400 focus:ring-2 focus:ring-indigo-500">
                        @error('nuevaMonedaTasaInicial') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end space-x-3 pt-3 border-t border-slate-800">
                        <button type="button" 
                                wire:click="cerrarModalMoneda" 
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold rounded-xl transition">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5">
                            <span>🪙</span>
                            <span>Crear Moneda</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL DIRECTORIO DE APIS MONETARIAS Y CAMBIARIAS EN VZLA -->
    <!-- ======================================================== -->
    @if($mostrarModalDirectorioApis)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-md flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-slate-700/80 rounded-3xl shadow-2xl w-full max-w-4xl overflow-hidden animate-in fade-in zoom-in-95 duration-200 flex flex-col max-h-[90vh]">
                
                <!-- Encabezado del Modal con Identidad Venezolana -->
                <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 px-6 py-5 flex justify-between items-start border-b border-slate-800 flex-shrink-0">
                    <div class="space-y-1">
                        <div class="flex items-center space-x-2">
                            <span class="text-xl">🇻🇪</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                Directorio de Servicios Cambiarios
                            </span>
                        </div>
                        <h3 class="text-lg font-black text-white flex items-center space-x-2">
                            <span>Lista de APIs Monetarias en Venezuela</span>
                        </h3>
                        <p class="text-xs text-slate-400">
                            Endpoints oficiales y de mercado para sincronizar en vivo cotizaciones de Dólar (USD), Euro (EUR), Peso Colombiano (COP) y Criptodivisas
                        </p>
                    </div>

                    <button type="button" 
                            wire:click="cerrarDirectorioApis" 
                            class="text-slate-400 hover:text-white bg-slate-800/80 hover:bg-slate-700 p-2 rounded-xl transition cursor-pointer text-sm font-bold">
                        ✕
                    </button>
                </div>

                <!-- Barra de Búsqueda y Filtros de Moneda -->
                <div class="p-4 bg-slate-950/90 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 flex-shrink-0">
                    <!-- Buscador -->
                    <div class="relative flex-1 min-w-[240px]">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500 text-xs">
                            🔍
                        </span>
                        <input type="text" 
                               wire:model.live.debounce.250ms="busquedaApi" 
                               placeholder="Buscar por proveedor, moneda, descripción o endpoint..." 
                               class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-9 pr-8 py-2 text-xs text-white placeholder-slate-500 focus:ring-2 focus:ring-indigo-500">
                        @if(!empty($busquedaApi))
                            <button type="button" 
                                    wire:click="$set('busquedaApi', '')" 
                                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-500 hover:text-white text-xs">
                                ✕
                            </button>
                        @endif
                    </div>

                    <!-- Píldoras de Filtro por Divisa -->
                    <div class="flex items-center space-x-1.5 text-xs bg-slate-900 p-1 rounded-xl border border-slate-800">
                        @foreach(['TODAS' => 'Todas', 'USD' => '🇺🇸 USD', 'EUR' => '🇪🇺 EUR', 'COP' => '🇨🇴 COP', 'USDT' => '🪙 USDT'] as $claveFiltro => $etiquetaFiltro)
                            <button type="button" 
                                    wire:click="$set('filtroMonedaApi', '{{ $claveFiltro }}')"
                                    class="px-2.5 py-1 rounded-lg font-bold text-[11px] transition {{ $filtroMonedaApi === $claveFiltro ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                                {{ $etiquetaFiltro }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Lista de APIs Monetarias en Tarjetas con Scroll -->
                <div class="p-6 overflow-y-auto space-y-4 flex-1">
                    @forelse($directorioApis as $apiItem)
                        <div class="p-4 bg-slate-950/90 border border-slate-800 hover:border-indigo-500/50 rounded-2xl transition space-y-3 shadow-md hover:shadow-indigo-950/30 group">
                            
                            <!-- Cabecera de la API -->
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="flex items-start space-x-3">
                                    <span class="text-2xl p-2 bg-slate-900 rounded-xl border border-slate-800 flex-shrink-0 group-hover:scale-110 transition-transform">
                                        {{ $apiItem['icono'] ?? '🌐' }}
                                    </span>
                                    <div>
                                        <div class="flex items-center space-x-2 flex-wrap">
                                            <h4 class="text-sm font-bold text-white group-hover:text-indigo-300 transition">
                                                {{ $apiItem['nombre'] }}
                                            </h4>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ str_contains(strtolower($apiItem['tipo']), 'oficial') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700' }}">
                                                {{ $apiItem['badge'] }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-indigo-500/15 text-indigo-400 border border-indigo-500/30">
                                                {{ $apiItem['moneda'] }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                            {{ $apiItem['descripcion'] }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Botón Primario: Inyectar y Usar en el Configurador -->
                                <button type="button" 
                                        wire:click="seleccionarApiDelDirectorio('{{ $apiItem['url_endpoint'] }}', '{{ $apiItem['moneda'] }}')"
                                        class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5 cursor-pointer flex-shrink-0 active:scale-95">
                                    <span>⚡</span>
                                    <span>Usar este Link de API</span>
                                </button>
                            </div>

                            <!-- Enlaces y URLs Técnicas -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-2 border-t border-slate-800/80 items-center text-xs">
                                <!-- Endpoint JSON Directo -->
                                <div class="sm:col-span-8 flex items-center space-x-2 bg-slate-900 px-3 py-1.5 rounded-xl border border-slate-800 font-mono text-[11px] text-emerald-400 overflow-hidden"
                                     title="URL directa del endpoint JSON">
                                    <span class="text-slate-500 select-none">GET:</span>
                                    <span class="truncate flex-1 select-all">{{ $apiItem['url_endpoint'] }}</span>
                                </div>

                                <!-- Enlace Externo a la Documentación Oficial -->
                                <div class="sm:col-span-4 flex items-center justify-end space-x-2">
                                    <a href="{{ $apiItem['url_web'] }}" 
                                       target="_blank" 
                                       rel="noopener noreferrer" 
                                       class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl border border-slate-800 transition flex items-center space-x-1.5 text-[11px] font-semibold"
                                       title="Abrir la documentación oficial o portal web en una pestaña nueva">
                                        <span>📖</span>
                                        <span>Documentación Web</span>
                                        <span class="text-[9px] opacity-70">↗</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-500 space-y-2">
                            <span class="text-3xl block">🔍</span>
                            <strong class="text-white text-sm block">No se encontraron APIs con ese criterio</strong>
                            <p class="text-xs text-slate-400">Intente con otro término o seleccione "Todas" en las pestañas de filtro.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Pie del Modal -->
                <div class="p-4 bg-slate-950 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3 flex-shrink-0 text-xs text-slate-400">
                    <div class="flex items-center space-x-2">
                        <span class="text-amber-400 font-bold">💡 Consejo:</span>
                        <span>Al hacer clic en "Usar este Link de API", el sistema cargará el enlace y consultará automáticamente el monto.</span>
                    </div>

                    <button type="button" 
                            wire:click="cerrarDirectorioApis" 
                            class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold rounded-xl transition cursor-pointer">
                        Cerrar Directorio
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL REGISTRAR / EDITAR CUENTA BANCARIA -->
    @if($mostrarModalCuentaBancaria)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-200">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-lg overflow-hidden shadow-2xl animate-in zoom-in-95 duration-200 flex flex-col">
                <div class="p-5 bg-slate-950 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">🏦</span>
                        <h3 class="text-sm font-bold text-white">
                            {{ $cuentaBancariaIdEdicion ? 'Editar Cuenta Bancaria' : 'Registrar Nueva Cuenta Bancaria (Tesorería)' }}
                        </h3>
                    </div>
                    <button type="button" wire:click="cerrarModalCuentaBancaria" class="text-slate-400 hover:text-white font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form wire:submit.prevent="guardarCuentaBancaria" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block text-slate-300 font-bold mb-1">Nombre del Banco / Institución Financiera *</label>
                        <input type="text" 
                               wire:model="cbBancoNombre" 
                               placeholder="Ej: Banco de Venezuela, Banesco, Banco Mercantil, BNC, Chase Bank" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                        @error('cbBancoNombre') <span class="text-rose-400 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-slate-300 font-bold mb-1">Número de Cuenta *</label>
                        <input type="text" 
                               wire:model="cbNumeroCuenta" 
                               placeholder="Ej: 0102-0000-00-0000000000 (20 dígitos en Venezuela)" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                        @error('cbNumeroCuenta') <span class="text-rose-400 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-slate-300 font-bold mb-1">Tipo de Cuenta *</label>
                            <select wire:model="cbTipoCuenta" 
                                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500 cursor-pointer">
                                <option value="CORRIENTE">Corriente</option>
                                <option value="AHORRO">Ahorro</option>
                                <option value="INTERNACIONAL">Internacional / Divisa</option>
                            </select>
                            @error('cbTipoCuenta') <span class="text-rose-400 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-slate-300 font-bold mb-1">Moneda de la Cuenta *</label>
                            <select wire:model="cbMonedaId" 
                                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-indigo-500 cursor-pointer">
                                @foreach($monedas as $m)
                                    <option value="{{ $m->id }}">{{ $m->nombre }} ({{ $m->codigo }})</option>
                                @endforeach
                            </select>
                            @error('cbMonedaId') <span class="text-rose-400 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-slate-300 font-bold mb-1">Saldo Actual / Inicial</label>
                            <input type="number" 
                                   step="0.01" 
                                   wire:model="cbSaldoActual" 
                                   placeholder="0.00" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                            @error('cbSaldoActual') <span class="text-rose-400 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-slate-300 font-bold mb-1">Código Contable (VEN-NIF)</label>
                            <input type="text" 
                                   wire:model="cbCuentaContableCodigo" 
                                   placeholder="Ej: 1.1.01.02.001" 
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                            @error('cbCuentaContableCodigo') <span class="text-rose-400 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end space-x-2 border-t border-slate-800">
                        <button type="button" 
                                wire:click="cerrarModalCuentaBancaria" 
                                class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold rounded-xl transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg shadow-emerald-600/30 transition cursor-pointer">
                            {{ $cuentaBancariaIdEdicion ? 'Actualizar Cuenta' : 'Guardar Cuenta Bancaria' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
