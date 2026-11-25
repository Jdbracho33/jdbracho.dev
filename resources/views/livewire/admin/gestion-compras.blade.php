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
    <x-barra-lateral moduloActivo="compras" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>🛒</span>
                    <span>Gestión de Compras y Cuentas por Pagar (CxP)</span>
                </h1>
                <p class="text-xs text-slate-400">Recepción de mercancía, libro fiscal de compras, recálculo de CPP e integración de pagos</p>
            </div>

            <div class="flex items-center space-x-3">
                <a href="{{ route('admin.proveedores') }}" 
                   wire:navigate
                   class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold rounded-xl text-xs flex items-center space-x-2 transition border border-slate-700">
                    <span>🏢</span>
                    <span>PROVEEDORES</span>
                </a>

                <button type="button" 
                        wire:click="cambiarPestana('nueva')"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>➕</span>
                    <span>CARGAR FACTURA DE COMPRA</span>
                </button>
            </div>
        </header>

        <main class="p-6 space-y-6">
            
            <!-- Barra de Pestañas -->
            <div class="flex items-center space-x-2 border-b border-slate-800 pb-3">
                <button type="button" 
                        wire:click="cambiarPestana('facturas')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'facturas' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>🧾</span>
                    <span>Facturas de Compra</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('nueva')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'nueva' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>➕</span>
                    <span>Registrar Factura</span>
                </button>
                <button type="button" 
                        wire:click="cambiarPestana('cxp')"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestanaActiva === 'cxp' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                    <span>💳</span>
                    <span>Cuentas por Pagar (CxP)</span>
                </button>
            </div>

            <!-- PESTAÑA 1: LISTADO DE FACTURAS DE COMPRA -->
            @if($pestanaActiva === 'facturas')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                    <div class="flex-1 w-full flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda"
                               placeholder="Buscar por # factura, control o proveedor..."
                               class="w-full sm:w-80 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">

                        <select wire:model.live="filtroProveedorId" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="">-- Todos los Proveedores --</option>
                            @foreach($proveedores as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->nombre_razon_social }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="filtroEstado" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="">-- Todos los Estados --</option>
                            <option value="PAGADA">PAGADA</option>
                            <option value="PENDIENTE">PENDIENTE (Crédito)</option>
                            <option value="ANULADA">ANULADA</option>
                        </select>
                    </div>

                    <div class="text-xs text-slate-400">
                        Facturas registradas: <strong class="text-white">{{ $compras instanceof \Illuminate\Pagination\LengthAwarePaginator ? $compras->total() : 0 }}</strong>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Fecha Reg.</th>
                                    <th class="py-3 px-4"># Factura Proveedor</th>
                                    <th class="py-3 px-4"># Control</th>
                                    <th class="py-3 px-4">Proveedor</th>
                                    <th class="py-3 px-4">Depósito</th>
                                    <th class="py-3 px-4 text-right">Total Bs</th>
                                    <th class="py-3 px-4 text-right">Total Ref ($)</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Asiento</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($compras as $c)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono text-slate-400">{{ $c->fecha_registro->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">{{ $c->numero_factura_proveedor }}</td>
                                        <td class="py-3 px-4 font-mono text-slate-500">{{ $c->numero_control_proveedor ?: '-' }}</td>
                                        <td class="py-3 px-4 font-semibold text-white">{{ $c->proveedor->nombre_razon_social ?? 'N/A' }}</td>
                                        <td class="py-3 px-4 text-slate-300">{{ $c->deposito->nombre ?? 'N/A' }}</td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-200">
                                            Bs. {{ number_format($c->total_neto_moneda_base, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-emerald-400">
                                            ${{ number_format($c->total_neto_moneda_referencia, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $c->estado === 'PAGADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($c->estado === 'PENDIENTE' ? 'bg-amber-950 text-amber-300 border-amber-800' : 'bg-rose-950 text-rose-300 border-rose-800') }}">
                                                {{ $c->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @if($c->comprobante_diario_id)
                                                <span class="text-emerald-400 font-bold" title="Asiento #{{ $c->comprobante_diario_id }}">✓ Asentado</span>
                                            @else
                                                <span class="text-slate-500">Pendiente</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-8 text-center text-slate-500">
                                            No se han registrado facturas de compra aún.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($compras instanceof \Illuminate\Pagination\LengthAwarePaginator && $compras->hasPages())
                        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                            {{ $compras->links() }}
                        </div>
                    @endif
                </div>

            <!-- PESTAÑA 2: CARGAR NUEVA FACTURA DE COMPRA -->
            @elseif($pestanaActiva === 'nueva')
                <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-6">
                    <div class="border-b border-slate-800 pb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-white flex items-center space-x-2">
                                <span>📥</span>
                                <span>Registro de Factura de Compra / Recepción de Mercancía</span>
                            </h2>
                            <p class="text-xs text-slate-400">Calcula automáticamente el Costo Promedio Ponderado (CPP), suma stock físico y registra asiento contable.</p>
                        </div>

                        <div class="bg-slate-950 px-4 py-2 rounded-xl border border-slate-800 text-xs">
                            <span class="text-slate-400">Tasa de Cambio Oficial:</span>
                            <strong class="text-emerald-400 font-mono ml-1">Bs. {{ number_format($tasa_cambio, 4) }}</strong>
                        </div>
                    </div>

                    <form wire:submit="procesarCompra" class="space-y-6 text-xs">
                        
                        <!-- Datos del Proveedor y Factura -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 bg-slate-950/60 p-4 rounded-2xl border border-slate-800/80">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Proveedor:</label>
                                <select wire:model.live="proveedor_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                    <option value="">-- Seleccionar Proveedor --</option>
                                    @foreach($proveedores as $prov)
                                        <option value="{{ $prov->id }}">{{ $prov->tipo_documento }}-{{ $prov->numero_documento }} {{ $prov->nombre_razon_social }}</option>
                                    @endforeach
                                </select>
                                @error('proveedor_id') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Número Factura Proveedor:</label>
                                <input type="text" wire:model="numero_factura_proveedor" placeholder="Ej: 001248" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                @error('numero_factura_proveedor') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Número Control Fiscal:</label>
                                <input type="text" wire:model="numero_control_proveedor" placeholder="Ej: 00-001248" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Depósito Receptor:</label>
                                <select wire:model="deposito_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                    @foreach($depositos as $dep)
                                        <option value="{{ $dep->id }}">{{ $dep->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Fecha Emisión:</label>
                                <input type="date" wire:model="fecha_emision" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Condición de Pago:</label>
                                <select wire:model.live="condicion_pago" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-bold">
                                    <option value="CONTADO">CONTADO (Cancelada en el acto)</option>
                                    <option value="CREDITO">CRÉDITO (Generar Cuenta por Pagar)</option>
                                </select>
                            </div>

                            @if($condicion_pago === 'CREDITO')
                                <div>
                                    <label class="block font-semibold text-amber-400 mb-1">Días de Crédito:</label>
                                    <input type="number" min="0" wire:model="dias_credito" class="w-full bg-slate-900 border border-amber-600 rounded-xl px-3 py-2 text-xs text-amber-300 font-bold">
                                </div>
                            @endif

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Tasa de Cambio Usada:</label>
                                <input type="number" step="0.0001" min="0.0001" wire:model.live.debounce.300ms="tasa_cambio" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-emerald-400 font-mono font-bold">
                            </div>
                        </div>

                        <!-- Renglones de Productos -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                    <span>📦</span>
                                    <span>Líneas de Detalle de Productos</span>
                                </h3>

                                <button type="button" 
                                        wire:click="agregarItem"
                                        class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 font-bold rounded-xl text-xs flex items-center space-x-1 border border-slate-700 transition">
                                    <span>➕</span>
                                    <span>Agregar Línea</span>
                                </button>
                            </div>

                            <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-x-auto">
                                <table class="w-full min-w-[750px] text-left text-xs border-collapse">
                                    <thead class="bg-slate-900 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                        <tr>
                                            <th class="py-2.5 px-3">Producto</th>
                                            <th class="py-2.5 px-3 text-center w-28">Cantidad</th>
                                            <th class="py-2.5 px-3 text-right w-36">Costo Unit. (Bs)</th>
                                            <th class="py-2.5 px-3 text-center w-28">IVA (%)</th>
                                            <th class="py-2.5 px-3 text-right w-36">Total Línea (Bs)</th>
                                            <th class="py-2.5 px-3 text-center w-16">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        @foreach($items as $idx => $it)
                                            @php
                                                $cantL = (float) ($it['cantidad'] ?? 0);
                                                $puL = (float) ($it['precio_unitario'] ?? 0);
                                                $ivaL = (float) ($it['alicuota_iva'] ?? 16);
                                                $subL = $cantL * $puL;
                                                $totL = $subL + ($subL * ($ivaL / 100));
                                            @endphp
                                            <tr>
                                                <td class="py-2 px-3">
                                                    <select wire:model.live="items.{{ $idx }}.producto_id" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-white">
                                                        @foreach($productos as $p)
                                                            <option value="{{ $p->id }}">{{ $p->codigo_interno }} - {{ $p->nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                                        <input type="text" wire:model.live.debounce.300ms="items.{{ $idx }}.numero_lote" placeholder="Lote # (Opcional)" class="bg-slate-950 border border-slate-800 rounded px-2 py-0.5 text-amber-300 font-mono w-28">
                                                        <input type="date" wire:model.live="items.{{ $idx }}.fecha_vencimiento" class="bg-slate-950 border border-slate-800 rounded px-2 py-0.5 text-slate-300 font-mono">
                                                        <input type="text" wire:model.live.debounce.300ms="items.{{ $idx }}.seriales" placeholder="Seriales / IMEI (separados por coma)" class="bg-slate-950 border border-slate-800 rounded px-2 py-0.5 text-sky-300 font-mono flex-1 min-w-[120px]">
                                                    </div>
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <input type="number" step="0.01" min="0.01" wire:model.live.debounce.300ms="items.{{ $idx }}.cantidad" class="w-full bg-slate-900 border border-slate-800 text-center rounded-lg py-1.5 px-2 text-xs text-white font-bold">
                                                </td>
                                                <td class="py-2 px-3 text-right">
                                                    <input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="items.{{ $idx }}.precio_unitario" class="w-full bg-slate-900 border border-slate-800 text-right rounded-lg py-1.5 px-2 text-xs text-emerald-400 font-mono font-bold">
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <select wire:model.live="items.{{ $idx }}.alicuota_iva" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2 py-1.5 text-xs text-center text-amber-400 font-bold">
                                                        <option value="16">16%</option>
                                                        <option value="8">8%</option>
                                                        <option value="0">0% Exento</option>
                                                    </select>
                                                </td>
                                                <td class="py-2 px-3 text-right font-mono font-bold text-slate-200">
                                                    Bs. {{ number_format($totL, 2) }}
                                                </td>
                                                <td class="py-2 px-3 text-center">
                                                    <button type="button" 
                                                            wire:click="eliminarItem({{ $idx }})"
                                                            class="text-rose-400 hover:text-rose-300 text-base font-bold"
                                                            title="Eliminar fila">&times;</button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Panel de Totales y Liquidación -->
                        <div class="flex flex-col sm:flex-row justify-between items-center bg-slate-950 p-5 rounded-2xl border border-slate-800 gap-4">
                            <div class="text-xs space-y-1 text-slate-400">
                                <div>Líneas de compra: <strong class="text-white">{{ count($items) }}</strong></div>
                                <div>Condición: <strong class="text-indigo-400">{{ $condicion_pago }}</strong></div>
                            </div>

                            <div class="flex flex-wrap items-center gap-6">
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 uppercase block">Subtotal Neto</span>
                                    <span class="text-sm font-mono font-bold text-slate-300">Bs. {{ number_format($totalesCompra['subtotal'], 2) }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 uppercase block">Crédito Fiscal IVA</span>
                                    <span class="text-sm font-mono font-bold text-amber-400">Bs. {{ number_format($totalesCompra['iva'], 2) }}</span>
                                </div>
                                <div class="text-right bg-slate-900 px-4 py-2 rounded-xl border border-slate-800">
                                    <span class="text-[10px] text-emerald-400 uppercase block font-bold">Total Factura</span>
                                    <div class="text-base font-mono font-bold text-white">Bs. {{ number_format($totalesCompra['total_bs'], 2) }}</div>
                                    <div class="text-xs font-mono text-emerald-400 font-bold">${{ number_format($totalesCompra['total_usd'], 2) }} USD</div>
                                </div>

                                <button type="submit" 
                                        class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-2xl shadow-xl shadow-indigo-600/30 text-xs flex items-center space-x-2 transition">
                                    <span>💾</span>
                                    <span>PROCESAR Y ASENTAR COMPRA</span>
                                </button>
                            </div>
                        </div>

                    </form>
                </div>

            <!-- PESTAÑA 3: CUENTAS POR PAGAR (CxP) -->
            @elseif($pestanaActiva === 'cxp')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm">
                    <div class="w-full sm:w-80">
                        <select wire:model.live="filtroProveedorId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-xs text-white">
                            <option value="">-- Filtrar por Proveedor --</option>
                            @foreach($proveedores as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->nombre_razon_social }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="text-xs text-slate-400">
                        Deudas pendientes: <strong class="text-white">{{ $cuentasPorPagar instanceof \Illuminate\Pagination\LengthAwarePaginator ? $cuentasPorPagar->total() : 0 }}</strong>
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-xs border-collapse">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Proveedor</th>
                                    <th class="py-3 px-4">Factura Origen</th>
                                    <th class="py-3 px-4">Emisión</th>
                                    <th class="py-3 px-4">Vencimiento</th>
                                    <th class="py-3 px-4 text-right">Monto Total</th>
                                    <th class="py-3 px-4 text-right">Abonado</th>
                                    <th class="py-3 px-4 text-right">Saldo Restante</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @forelse($cuentasPorPagar as $cxp)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-semibold text-white">
                                            {{ $cxp->proveedor->nombre_razon_social ?? 'N/A' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono font-bold text-indigo-400">
                                            {{ $cxp->compra->numero_factura_proveedor ?? "CXP-{$cxp->id}" }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400">{{ $cxp->fecha_emision->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 font-mono text-amber-400 font-bold">{{ $cxp->fecha_vencimiento->format('d/m/Y') }}</td>
                                        <td class="py-3 px-4 text-right font-mono text-slate-300">
                                            Bs. {{ number_format($cxp->monto_total, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-emerald-400">
                                            Bs. {{ number_format($cxp->monto_abonado, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold text-rose-400">
                                            Bs. {{ number_format($cxp->monto_restante, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $cxp->estado === 'PAGADA' ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : ($cxp->estado === 'PARCIAL' ? 'bg-amber-950 text-amber-300 border-amber-800' : 'bg-rose-950 text-rose-300 border-rose-800') }}">
                                                {{ $cxp->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @if($cxp->estado !== 'PAGADA')
                                                <button type="button" 
                                                        wire:click="abrirModalAbono({{ $cxp->id }})"
                                                        class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold text-[11px] transition shadow">
                                                    💵 Pagar / Abonar
                                                </button>
                                            @else
                                                <span class="text-slate-500 text-[11px]">✓ Finiquitada</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-8 text-center text-slate-500">
                                            No hay cuentas por pagar registradas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($cuentasPorPagar instanceof \Illuminate\Pagination\LengthAwarePaginator && $cuentasPorPagar->hasPages())
                        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                            {{ $cuentasPorPagar->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </main>
    </div>

    <!-- Modal para Registrar Abono a Cuenta por Pagar -->
    @if($mostrarModalAbono)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-md max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>💵</span>
                        <span>Abono a Cuenta por Pagar</span>
                    </h3>
                    <button wire:click="$set('mostrarModalAbono', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="procesarAbono" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Monto a Abonar (Bs):</label>
                        <input type="number" step="0.01" min="0.01" wire:model="montoAbono" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-sm text-emerald-400 font-mono font-bold">
                        @error('montoAbono') <span class="text-rose-400 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Método de Pago:</label>
                        <select wire:model="metodoPagoAbonoId" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($metodosPago as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Referencia / Comprobante de Pago:</label>
                        <input type="text" wire:model="referenciaAbono" placeholder="Ej: TRANSF-982347" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-300 mb-1">Notas / Observaciones:</label>
                        <textarea wire:model="notasAbono" rows="2" placeholder="Detalles de la transferencia o pago..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white"></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t border-slate-800">
                        <button type="button" wire:click="$set('mostrarModalAbono', false)" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl">Cancelar</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-lg shadow-emerald-600/30">Confirmar Abono</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
