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
                <!-- ¿Qué significa cada término? (Glosario Monedas & Tasas) -->
                <x-boton-glosario modulo="monedas" />

                <button type="button" 
                        wire:click="abrirModalCrearMoneda" 
                        class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-xl border border-slate-700 transition flex items-center space-x-1.5 shadow">
                    <span>➕</span>
                    <span>Nueva Moneda / Divisa</span>
                </button>

                <button type="button" 
                        wire:click="abrirModalCrearMetodo" 
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center space-x-1.5">
                    <span>💳</span>
                    <span>+ Nueva Cuenta o Método de Pago</span>
                </button>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <!-- PANEL SUPERIOR: REGULADOR DE TASA CAMBIARIA (MANUAL O AUTOMÁTICA VÍA API) -->
            <div class="bg-gradient-to-br from-slate-900 to-indigo-950/60 border border-slate-800 rounded-3xl p-6 shadow-xl space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-4">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">
                                Regulador de Cotización Cambiaria
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $modoTasa === 'api' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30' }}">
                                {{ $modoTasa === 'api' ? '● Modo API Automático' : '● Modo Manual' }}
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-white">Gestión de Tasa Oficial (USD a VES)</h2>
                    </div>

                    <!-- Selector de Modo: Manual vs Automático API -->
                    <div class="flex items-center bg-slate-950 p-1 rounded-2xl border border-slate-800 shadow-inner">
                        <button type="button" 
                                wire:click="cambiarModoTasa('manual')"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $modoTasa === 'manual' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                            <span>✍️</span>
                            <span>Ingreso Manual</span>
                        </button>
                        <button type="button" 
                                wire:click="cambiarModoTasa('api')"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $modoTasa === 'api' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                            <span>🌐</span>
                            <span>Automático vía API</span>
                        </button>
                    </div>

                    <div class="text-right">
                        <span class="text-xs text-slate-400 block">Tasa Vigente en el Sistema</span>
                        <span class="text-2xl font-black text-emerald-400 font-mono">{{ number_format($nuevaTasa, 4) }} Bs.</span>
                    </div>
                </div>

                <!-- CONTENIDO SEGÚN EL MODO SELECCIONADO -->
                @if($modoTasa === 'manual')
                    <!-- MODO MANUAL CON AYUDA DE CONSULTA API -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-400">
                                Ingrese manualmente el valor de la tasa oficial que desee aplicar a las operaciones, o use el botón asistente para traer la sugerencia del BCV:
                            </span>
                            <button type="button" 
                                    wire:click="consultarApiBcv"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 active:bg-slate-900 border border-slate-700 text-indigo-300 text-xs font-bold rounded-xl transition flex items-center space-x-1.5 shadow">
                                <span wire:loading.remove wire:target="consultarApiBcv">📥</span>
                                <span wire:loading wire:target="consultarApiBcv" class="inline-block animate-spin text-xs">⏳</span>
                                <span>Traer valor BCV como sugerencia</span>
                            </button>
                        </div>

                        <form wire:submit="actualizarTasa" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 items-end text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Monto de Tasa (Bs. por 1 USD):</label>
                                <input type="number" step="0.0001" wire:model="nuevaTasa" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm font-bold text-emerald-400 focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Fecha de Vigencia:</label>
                                <input type="date" wire:model="fechaTasa" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Fuente / Justificación:</label>
                                <input type="text" wire:model="fuente" placeholder="Ej: BCV / Mercado Oficial" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <button type="submit" 
                                    class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white font-bold rounded-xl text-xs shadow-lg shadow-indigo-600/30 transition flex items-center justify-center space-x-1.5">
                                <span>💾</span>
                                <span>APLICAR NUEVA TASA</span>
                            </button>
                        </form>
                    </div>
                @else
                    <!-- MODO API AUTOMÁTICO -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                        <div class="lg:col-span-7 space-y-3">
                            <div class="flex items-center space-x-3">
                                <span class="h-3 w-3 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span class="text-xs font-bold text-slate-200">Proveedor API: Banco Central de Venezuela (DolarApi)</span>
                                <span class="text-[10px] text-slate-400 bg-slate-800 px-2 py-0.5 rounded-lg border border-slate-700">HTTPS / Oficial</span>
                            </div>

                            <p class="text-xs text-slate-400 leading-relaxed">
                                En este modo, el sistema consulta en tiempo real los servidores oficiales para obtener la cotización diaria del BCV. Puede sincronizarla al instante con un clic o activar la actualización automática al abrir el sistema.
                            </p>

                            <div class="flex flex-wrap items-center gap-4 text-xs">
                                <label class="flex items-center space-x-2 cursor-pointer bg-slate-950/70 border border-slate-800 px-3.5 py-2 rounded-xl hover:border-slate-700 transition">
                                    <input type="checkbox" wire:click="toggleAutoActualizar" @checked($autoActualizarTasa) class="rounded bg-slate-900 border-slate-700 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-slate-300 font-medium">Actualizar automáticamente cada día al iniciar</span>
                                </label>

                                <div class="text-[11px] text-slate-400">
                                    <span>Última sincronización: </span>
                                    <strong class="text-emerald-400 font-mono">{{ $ultimaSincronizacion ?? 'No registrada aún' }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 justify-end">
                            <button type="button" 
                                    wire:click="sincronizarDirectoApi"
                                    wire:loading.attr="disabled"
                                    class="flex-1 py-3 px-5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold rounded-2xl text-xs shadow-lg shadow-emerald-600/30 transition flex items-center justify-center space-x-2">
                                <span wire:loading.remove wire:target="sincronizarDirectoApi">🔄</span>
                                <span wire:loading wire:target="sincronizarDirectoApi" class="inline-block animate-spin text-sm">⏳</span>
                                <span>SINCRONIZAR BCV AHORA</span>
                            </button>

                            <button type="button" 
                                    wire:click="consultarEuroApi"
                                    title="Sincronizar cotización oficial del Euro BCV si maneja facturación o cobros en Euros"
                                    class="py-3 px-3.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 font-semibold rounded-2xl text-xs transition flex items-center justify-center space-x-1.5 shadow">
                                <span>💶</span>
                                <span>Euro BCV</span>
                            </button>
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
</div>
