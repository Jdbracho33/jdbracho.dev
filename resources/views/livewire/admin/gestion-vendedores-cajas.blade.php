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

    <!-- Barra Lateral de Navegación ERP -->
    <x-barra-lateral moduloActivo="vendedores_cajas" />

    <!-- Área Principal de Trabajo -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">

        <!-- Encabezado de la Vista -->
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-xl text-amber-400 shadow-inner">
                    👥
                </div>
                <div>
                    <h1 class="text-lg font-black text-white flex items-center space-x-2">
                        <span>Gestión de Vendedores y Cajas</span>
                        <span class="text-xs bg-amber-500/20 text-amber-400 px-2 py-0.5 rounded-full border border-amber-500/30 font-bold uppercase">
                            Control Comercial
                        </span>
                    </h1>
                    <p class="text-xs text-slate-400">
                        Administración de vendedores que atienden a los clientes y terminales de cobro (cajas físicas)
                    </p>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <!-- ¿Qué significa cada término? (Glosario Cajas & Vendedores) -->
                <x-boton-glosario modulo="cajas" />

                <a href="{{ route('pos') }}" 
                   class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center space-x-2 cursor-pointer">
                    <span>🛒</span>
                    <span>Ir al POS</span>
                </a>
                <a href="{{ route('admin.facturas') }}" 
                   class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center space-x-1.5 cursor-pointer">
                    <span>🧾</span>
                    <span>Facturas del Día</span>
                </a>
            </div>
        </header>

        <!-- Mensajes Flash de Sesión -->
        @if (session()->has('exito'))
            <div class="bg-emerald-600 text-white px-6 py-2.5 text-xs font-bold flex items-center justify-between shadow-lg">
                <span>✓ {{ session('exito') }}</span>
                <button type="button" @click="$el.parentElement.remove()" class="text-white hover:text-slate-200 text-base">&times;</button>
            </div>
        @endif

        <!-- Contenedor con Scroll -->
        <div class="flex-1 overflow-y-auto p-6 space-y-6">

            <!-- Pestañas y Acciones Principales -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4 shadow-lg">
                
                <!-- Selector de Pestañas -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-slate-950 p-1.5 rounded-xl border border-slate-800">
                    <button type="button" 
                            wire:click="$set('pestañaActiva', 'vendedores')" 
                            class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center space-x-2 cursor-pointer {{ $pestañaActiva === 'vendedores' ? 'bg-amber-600 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white' }}">
                        <span>👤</span>
                        <span>Vendedores / Asesores ({{ count($vendedores) }})</span>
                    </button>
                    <button type="button" 
                            wire:click="$set('pestañaActiva', 'cajas')" 
                            class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center space-x-2 cursor-pointer {{ $pestañaActiva === 'cajas' ? 'bg-sky-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                        <span>🖥️</span>
                        <span>Cajas / Terminales ({{ count($cajas) }})</span>
                    </button>
                    <button type="button" 
                            wire:click="$set('pestañaActiva', 'arqueos')" 
                            class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center space-x-2 cursor-pointer {{ $pestañaActiva === 'arqueos' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-white' }}">
                        <span>🔒</span>
                        <span>Arqueos y Cierres Z ({{ count($arqueos) }})</span>
                    </button>
                </div>

                <!-- Buscador Rápido y Botón de Creación -->
                <div class="flex items-center space-x-3 w-full sm:w-auto">
                    <div class="relative flex-1 sm:w-64">
                        <input type="text" 
                               wire:model.live.debounce.300ms="busqueda" 
                               placeholder="Buscar por código, nombre o cédula..." 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:ring-2 focus:ring-amber-500">
                        <span class="absolute right-3 top-2.5 text-slate-500 text-xs">🔍</span>
                    </div>

                    @if($pestañaActiva === 'vendedores')
                        <button type="button" 
                                wire:click="abrirModalCrearVendedor" 
                                class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-slate-950 font-black rounded-xl text-xs shadow-lg shadow-amber-600/30 transition flex items-center space-x-1.5 flex-shrink-0 cursor-pointer">
                            <span>+</span>
                            <span>Nuevo Vendedor</span>
                        </button>
                    @elseif($pestañaActiva === 'cajas')
                        <button type="button" 
                                wire:click="abrirModalCrearCaja" 
                                class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-sky-600/30 transition flex items-center space-x-1.5 flex-shrink-0 cursor-pointer">
                            <span>+</span>
                            <span>Nueva Caja</span>
                        </button>
                    @endif
                </div>

            </div>

            <!-- CONTENIDO DE LA PESTAÑA: VENDEDORES -->
            @if($pestañaActiva === 'vendedores')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-white">Vendedores y Asesores Registrados</h2>
                            <p class="text-xs text-slate-400">Personal que atiende a los clientes y genera ventas o comisiones</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[750px] text-left text-xs text-slate-300">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold text-[10px] border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Código</th>
                                    <th class="py-3 px-4">Nombre Completo</th>
                                    <th class="py-3 px-4">Cédula / Documento</th>
                                    <th class="py-3 px-4">Teléfono</th>
                                    <th class="py-3 px-4 text-center">% Comisión</th>
                                    <th class="py-3 px-4 text-center">Ventas Realizadas</th>
                                    <th class="py-3 px-4 text-center">Clientes Atendidos</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($vendedores as $vnd)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-amber-400 text-xs">
                                            {{ $vnd->codigo }}
                                        </td>
                                        <td class="py-3 px-4 font-bold text-white">
                                            {{ $vnd->nombre }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400">
                                            {{ $vnd->cedula ?? 'N/A' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-slate-400">
                                            {{ $vnd->telefono ?? 'N/A' }}
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono font-bold text-indigo-400">
                                            {{ number_format($vnd->comision_porcentaje, 2) }}%
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono font-bold text-emerald-400">
                                            {{ $vnd->facturas_count ?? 0 }}
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono text-slate-300">
                                            {{ $vnd->clientes_atendidos_count ?? 0 }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="toggleActivoVendedor({{ $vnd->id }})" 
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold cursor-pointer transition {{ $vnd->activo ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30 hover:bg-rose-500/30' }}">
                                                {{ $vnd->activo ? 'ACTIVO' : 'INACTIVO' }}
                                            </button>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="abrirModalEditarVendedor({{ $vnd->id }})" 
                                                    class="p-1.5 bg-slate-800 hover:bg-slate-700 text-amber-400 hover:text-white rounded-lg transition border border-slate-700 cursor-pointer" 
                                                    title="Editar Vendedor">
                                                ✏️
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-8 text-center text-slate-500 text-xs">
                                            No se encontraron vendedores registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- TABLA DE ARQUEOS Y CIERRES Z DE CAJA -->
            @if($pestañaActiva === 'arqueos')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>📜</span>
                                <span>Auditoría de Arqueos, Cortes X y Cierres Z</span>
                            </h3>
                            <p class="text-xs text-slate-400">Historial de conciliación de efectivo y cierres de jornada por caja</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-300">
                            <thead class="bg-slate-950 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">N° / Tipo</th>
                                    <th class="py-3 px-4">Caja / Terminal</th>
                                    <th class="py-3 px-4">Cajero / Operador</th>
                                    <th class="py-3 px-4">Apertura / Cierre</th>
                                    <th class="py-3 px-4 text-right">Efectivo Esperado (Bs. / $)</th>
                                    <th class="py-3 px-4 text-right">Efectivo Contado (Bs. / $)</th>
                                    <th class="py-3 px-4 text-center">Diferencia</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($arqueos as $arq)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold">
                                            <span class="text-sky-400 block">#{{ $arq->id }}</span>
                                            <span class="text-[9px] px-1.5 py-0.5 rounded font-black {{ $arq->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'bg-purple-900/60 text-purple-300 border border-purple-700' : 'bg-sky-900/60 text-sky-300 border border-sky-700' }}">
                                                {{ $arq->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'CIERRE Z' : 'CORTE X' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-bold text-white">
                                            {{ $arq->caja->nombre ?? 'Caja' }}
                                        </td>
                                        <td class="py-3 px-4 text-slate-300">
                                            👤 {{ $arq->usuario->nombre ?? 'Operador' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-[11px]">
                                            <span class="block text-slate-200">{{ $arq->fecha_apertura->format('d/m/Y h:i A') }}</span>
                                            <span class="text-[10px] text-slate-400">Cierre: {{ $arq->fecha_cierre ? $arq->fecha_cierre->format('h:i A') : 'En curso' }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono">
                                            <span class="block font-bold text-white">{{ number_format($arq->total_esperado_efectivo_bs, 2) }} Bs.</span>
                                            <span class="text-[10px] text-amber-400 font-bold">${{ number_format($arq->total_esperado_efectivo_usd, 2) }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono">
                                            <span class="block font-bold text-emerald-400">{{ number_format($arq->monto_real_efectivo_bs ?? 0, 2) }} Bs.</span>
                                            <span class="text-[10px] text-emerald-300 font-bold">${{ number_format($arq->monto_real_efectivo_usd ?? 0, 2) }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono">
                                            @php $dif = (float) $arq->diferencia_bs; @endphp
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black {{ abs($dif) < 0.05 ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : ($dif > 0 ? 'bg-amber-950 text-amber-400 border border-amber-800' : 'bg-rose-950 text-rose-400 border border-rose-800') }}">
                                                {{ abs($dif) < 0.05 ? 'Cuadrado' : number_format($dif, 2) . ' Bs.' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black {{ $arq->estado === 'ABIERTA' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-700 text-slate-300' }}">
                                                {{ $arq->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="verTicketArqueo({{ $arq->id }})" 
                                                    class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold border border-slate-700 cursor-pointer transition">
                                                <span>Ticket 📄</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-8 text-center text-slate-500 text-xs">
                                            No se han registrado arqueos o cierres de caja aún.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- CONTENIDO DE LA PESTAÑA: CAJAS -->
            @if($pestañaActiva === 'cajas')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-white">Cajas y Terminales de Facturación</h2>
                            <p class="text-xs text-slate-400">Estaciones de trabajo físico y terminales de cobro en mostrador</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[750px] text-left text-xs text-slate-300">
                            <thead class="bg-slate-950 text-slate-400 uppercase font-semibold text-[10px] border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">Código</th>
                                    <th class="py-3 px-4">Nombre de la Caja</th>
                                    <th class="py-3 px-4">Usuario / Cajero Asignado</th>
                                    <th class="py-3 px-4">Depósito / Sucursal</th>
                                    <th class="py-3 px-4">Descripción / Ubicación</th>
                                    <th class="py-3 px-4 text-center">Facturas Procesadas</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($cajas as $cj)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-sky-400 text-xs">
                                             {{ $cj->codigo }}
                                        </td>
                                        <td class="py-3 px-4 font-bold text-white">
                                            {{ $cj->nombre }}
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($cj->usuario)
                                                <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-950 text-sky-300 border border-sky-800">
                                                    <span>👤</span>
                                                    <span>{{ $cj->usuario->nombre }}</span>
                                                </span>
                                            @else
                                                <span class="text-slate-500 italic text-[11px]">Rotativa / Sin Asignar</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-slate-300">
                                            {{ $cj->deposito->nombre ?? 'Principal' }}
                                        </td>
                                        <td class="py-3 px-4 text-slate-400">
                                            {{ $cj->descripcion ?? 'Mostrador General' }}
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono font-bold text-emerald-400">
                                            {{ $cj->facturas_count ?? 0 }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="toggleActivoCaja({{ $cj->id }})" 
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold cursor-pointer transition {{ $cj->activa ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30 hover:bg-rose-500/30' }}">
                                                {{ $cj->activa ? 'ACTIVA' : 'INACTIVA' }}
                                            </button>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="abrirModalEditarCaja({{ $cj->id }})" 
                                                    class="p-1.5 bg-slate-800 hover:bg-slate-700 text-sky-400 hover:text-white rounded-lg transition border border-slate-700 cursor-pointer" 
                                                    title="Editar Caja">
                                                ✏️
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-slate-500 text-xs">
                                            No se encontraron cajas registradas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- TABLA DE ARQUEOS Y CIERRES Z DE CAJA -->
            @if($pestañaActiva === 'arqueos')
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                    <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>📜</span>
                                <span>Auditoría de Arqueos, Cortes X y Cierres Z</span>
                            </h3>
                            <p class="text-xs text-slate-400">Historial de conciliación de efectivo y cierres de jornada por caja</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-300">
                            <thead class="bg-slate-950 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                                <tr>
                                    <th class="py-3 px-4">N° / Tipo</th>
                                    <th class="py-3 px-4">Caja / Terminal</th>
                                    <th class="py-3 px-4">Cajero / Operador</th>
                                    <th class="py-3 px-4">Apertura / Cierre</th>
                                    <th class="py-3 px-4 text-right">Efectivo Esperado (Bs. / $)</th>
                                    <th class="py-3 px-4 text-right">Efectivo Contado (Bs. / $)</th>
                                    <th class="py-3 px-4 text-center">Diferencia</th>
                                    <th class="py-3 px-4 text-center">Estado</th>
                                    <th class="py-3 px-4 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-medium">
                                @forelse($arqueos as $arq)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold">
                                            <span class="text-sky-400 block">#{{ $arq->id }}</span>
                                            <span class="text-[9px] px-1.5 py-0.5 rounded font-black {{ $arq->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'bg-purple-900/60 text-purple-300 border border-purple-700' : 'bg-sky-900/60 text-sky-300 border border-sky-700' }}">
                                                {{ $arq->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'CIERRE Z' : 'CORTE X' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 font-bold text-white">
                                            {{ $arq->caja->nombre ?? 'Caja' }}
                                        </td>
                                        <td class="py-3 px-4 text-slate-300">
                                            👤 {{ $arq->usuario->nombre ?? 'Operador' }}
                                        </td>
                                        <td class="py-3 px-4 font-mono text-[11px]">
                                            <span class="block text-slate-200">{{ $arq->fecha_apertura->format('d/m/Y h:i A') }}</span>
                                            <span class="text-[10px] text-slate-400">Cierre: {{ $arq->fecha_cierre ? $arq->fecha_cierre->format('h:i A') : 'En curso' }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono">
                                            <span class="block font-bold text-white">{{ number_format($arq->total_esperado_efectivo_bs, 2) }} Bs.</span>
                                            <span class="text-[10px] text-amber-400 font-bold">${{ number_format($arq->total_esperado_efectivo_usd, 2) }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono">
                                            <span class="block font-bold text-emerald-400">{{ number_format($arq->monto_real_efectivo_bs ?? 0, 2) }} Bs.</span>
                                            <span class="text-[10px] text-emerald-300 font-bold">${{ number_format($arq->monto_real_efectivo_usd ?? 0, 2) }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono">
                                            @php $dif = (float) $arq->diferencia_bs; @endphp
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black {{ abs($dif) < 0.05 ? 'bg-emerald-950 text-emerald-400 border border-emerald-800' : ($dif > 0 ? 'bg-amber-950 text-amber-400 border border-amber-800' : 'bg-rose-950 text-rose-400 border border-rose-800') }}">
                                                {{ abs($dif) < 0.05 ? 'Cuadrado' : number_format($dif, 2) . ' Bs.' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black {{ $arq->estado === 'ABIERTA' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-700 text-slate-300' }}">
                                                {{ $arq->estado }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <button type="button" 
                                                    wire:click="verTicketArqueo({{ $arq->id }})" 
                                                    class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold border border-slate-700 cursor-pointer transition">
                                                <span>Ticket 📄</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="py-8 text-center text-slate-500 text-xs">
                                            No se han registrado arqueos o cierres de caja aún.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>

    </div>

    <!-- MODAL CREAR / EDITAR VENDEDOR -->
    @if($mostrarModalVendedor)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
                <div class="bg-slate-900 text-white p-5 flex items-center justify-between border-b border-slate-800 flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>👤</span>
                        <span>{{ $vendedorIdEdicion ? 'Editar Vendedor' : 'Registrar Nuevo Vendedor' }}</span>
                    </h3>
                    <button type="button" wire:click="$set('mostrarModalVendedor', false)" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                </div>

                <form wire:submit="guardarVendedor" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Código: <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="vendedorCodigo" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 font-mono font-bold text-slate-900 uppercase">
                            @error('vendedorCodigo') <span class="text-rose-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">% Comisión:</label>
                            <input type="number" step="0.01" min="0" max="100" wire:model="vendedorComision" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 font-mono font-bold text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nombre Completo: <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="vendedorNombre" placeholder="Ej: Juan Pérez" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm font-bold text-slate-900">
                        @error('vendedorNombre') <span class="text-rose-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Cédula:</label>
                            <input type="text" wire:model="vendedorCedula" placeholder="V-12345678" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 font-mono text-slate-900">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Teléfono:</label>
                            <input type="text" wire:model="vendedorTelefono" placeholder="0412-1234567" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 font-mono text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Correo Electrónico:</label>
                        <input type="email" wire:model="vendedorEmail" placeholder="vendedor@empresa.com" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                    </div>

                    <div class="flex items-center space-x-2 pt-1">
                        <input type="checkbox" id="vendedorActivo" wire:model="vendedorActivo" class="rounded text-amber-600 focus:ring-amber-500">
                        <label for="vendedorActivo" class="text-xs font-bold text-slate-700">Vendedor Activo para Facturación</label>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="$set('mostrarModalVendedor', false)" class="px-4 py-2 text-slate-500 hover:text-slate-800 font-semibold cursor-pointer">Cancelar</button>
                        <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-500 text-slate-950 font-black rounded-xl shadow-lg transition cursor-pointer">Guardar Vendedor</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL CREAR / EDITAR CAJA -->
    @if($mostrarModalCaja)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg max-h-[92vh] overflow-hidden flex flex-col">
                <div class="bg-slate-900 text-white p-5 flex items-center justify-between border-b border-slate-800 flex-shrink-0">
                    <h3 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>🖥️</span>
                        <span>{{ $cajaIdEdicion ? 'Editar Caja' : 'Registrar Nueva Caja' }}</span>
                    </h3>
                    <button type="button" wire:click="$set('mostrarModalCaja', false)" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                </div>

                <form wire:submit="guardarCaja" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Código de Caja: <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="cajaCodigo" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 font-mono font-bold text-slate-900 uppercase">
                            @error('cajaCodigo') <span class="text-rose-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Depósito / Sucursal:</label>
                            <select wire:model="cajaDepositoId" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-medium">
                                @foreach($depositos as $dep)
                                    <option value="{{ $dep->id }}">{{ $dep->codigo }} - {{ $dep->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Nombre de la Caja: <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="cajaNombre" placeholder="Ej: Caja 01 - Principal" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm font-bold text-slate-900">
                        @error('cajaNombre') <span class="text-rose-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Descripción / Ubicación:</label>
                        <input type="text" wire:model="cajaDescripcion" placeholder="Ej: Pasillo Central - Planta Baja" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Usuario / Cajero Asignado:</label>
                        <select wire:model="cajaUsuarioId" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-medium">
                            <option value="">— Sin Asignar (Caja Rotativa / Cualquier Operador) —</option>
                            @foreach($usuarios as $usr)
                                <option value="{{ $usr->id }}">👤 {{ $usr->nombre }} ({{ $usr->email }})</option>
                            @endforeach
                        </select>
                        <span class="text-[10px] text-slate-500 mt-0.5 block">Usuario responsable que atenderá esta caja en mostrador (modificable en cualquier momento).</span>
                    </div>

                    <div class="flex items-center space-x-2 pt-1">
                        <input type="checkbox" id="cajaActiva" wire:model="cajaActiva" class="rounded text-sky-600 focus:ring-sky-500">
                        <label for="cajaActiva" class="text-xs font-bold text-slate-700">Caja Activa para Facturación</label>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-200">
                        <button type="button" wire:click="$set('mostrarModalCaja', false)" class="px-4 py-2 text-slate-500 hover:text-slate-800 font-semibold cursor-pointer">Cancelar</button>
                        <button type="submit" class="px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-lg transition cursor-pointer">Guardar Caja</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL DE TICKET IMPRIMIBLE DE ARQUEO / CIERRE (ADMINISTRADOR) -->
    @if($mostrarModalTicketArqueo && $arqueoTicket)
        @php 
            $empresaDatos = \App\Models\Empresa::obtenerDatos(); 
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden text-slate-900">
                
                <div class="bg-slate-900 text-white px-5 py-3.5 flex justify-between items-center no-print">
                    <span class="font-bold text-xs">Comprobante de {{ $arqueoTicket->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'Cierre Z' : 'Corte X' }}</span>
                    <div class="flex items-center space-x-2">
                        <button type="button" onclick="window.print()" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded cursor-pointer">
                            Imprimir 🖨️
                        </button>
                        <button type="button" wire:click="$set('mostrarModalTicketArqueo', false)" class="text-slate-400 hover:text-white text-lg font-bold cursor-pointer">&times;</button>
                    </div>
                </div>

                <div class="p-6 space-y-4 bg-white text-slate-900 text-xs font-mono max-h-[80vh] overflow-y-auto">
                    <!-- Membrete -->
                    <div class="text-center border-b border-dashed border-slate-300 pb-3">
                        <h2 class="font-black text-sm uppercase">{{ $empresaDatos->nombre_razon_social }}</h2>
                        <p class="text-[10px] text-slate-600 font-bold">RIF: {{ $empresaDatos->identificacion_fiscal }}</p>
                        <p class="text-[9px] text-slate-500">{{ $empresaDatos->direccion }}</p>
                        <div class="mt-2 py-1 px-3 bg-slate-900 text-white font-black text-xs uppercase tracking-widest inline-block rounded">
                            {{ $arqueoTicket->tipo_cierre === 'DEFINITIVO_CIERRE_Z' ? 'COMPROBANTE DE CIERRE Z' : 'COMPROBANTE DE CORTE X' }}
                        </div>
                    </div>

                    <!-- Datos Generales -->
                    <div class="text-[11px] space-y-1 border-b border-dashed border-slate-300 pb-2.5">
                        <div class="flex justify-between">
                            <span>COMPROBANTE N°:</span>
                            <span class="font-bold font-mono">CIERRE-{{ str_pad($arqueoTicket->id, 6, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>TERMINAL / CAJA:</span>
                            <span class="font-bold">{{ $arqueoTicket->caja->nombre ?? 'Caja' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>OPERADOR / CAJERO:</span>
                            <span>{{ $arqueoTicket->usuario->nombre ?? 'Cajero' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>FECHA APERTURA:</span>
                            <span>{{ $arqueoTicket->fecha_apertura->format('d/m/Y h:i A') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>FECHA CIERRE:</span>
                            <span>{{ $arqueoTicket->fecha_cierre ? $arqueoTicket->fecha_cierre->format('d/m/Y h:i A') : 'En curso' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>TOTAL FACTURAS:</span>
                            <span class="font-bold">{{ $arqueoTicket->total_facturas }}</span>
                        </div>
                    </div>

                    <!-- Fondos y Ventas -->
                    <div class="text-[11px] space-y-1 border-b border-dashed border-slate-300 pb-2.5">
                        <span class="font-bold block uppercase text-[10px] text-slate-600">Resumen de Fondos y Cobros:</span>
                        <div class="flex justify-between">
                            <span>Fondo Inicial (Base Bs.):</span>
                            <span>{{ number_format($arqueoTicket->monto_inicial_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Fondo Inicial (Base $):</span>
                            <span>${{ number_format($arqueoTicket->monto_inicial_usd, 2) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-800">
                            <span>Ventas Efectivo Bs.:</span>
                            <span>{{ number_format($arqueoTicket->ventas_efectivo_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-800">
                            <span>Ventas Efectivo Divisa ($):</span>
                            <span>${{ number_format($arqueoTicket->ventas_efectivo_usd, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas Pago Móvil:</span>
                            <span>{{ number_format($arqueoTicket->ventas_pago_movil_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas Punto de Venta:</span>
                            <span>{{ number_format($arqueoTicket->ventas_punto_venta_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas Transferencia/Zelle:</span>
                            <span>{{ number_format($arqueoTicket->ventas_transferencia_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ventas a Crédito:</span>
                            <span>{{ number_format($arqueoTicket->ventas_credito_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-rose-700">
                            <span>Vueltos Entregados Bs.:</span>
                            <span>-{{ number_format($arqueoTicket->vueltos_entregados_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between text-rose-700">
                            <span>Vueltos Entregados $:</span>
                            <span>-${{ number_format($arqueoTicket->vueltos_entregados_usd, 2) }}</span>
                        </div>
                    </div>

                    <!-- Cuadre Físico y Diferencias -->
                    <div class="text-[11px] space-y-1.5 border-b border-dashed border-slate-300 pb-3">
                        <span class="font-bold block uppercase text-[10px] text-slate-600">Arqueo y Cuadre de Gaveta:</span>
                        <div class="flex justify-between">
                            <span>Total Efectivo Esperado Bs.:</span>
                            <span class="font-bold">{{ number_format($arqueoTicket->total_esperado_efectivo_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Efectivo Esperado $:</span>
                            <span class="font-bold">${{ number_format($arqueoTicket->total_esperado_efectivo_usd, 2) }}</span>
                        </div>
                        <div class="flex justify-between bg-slate-100 p-1 rounded font-bold">
                            <span>Efectivo Físico Contado Bs.:</span>
                            <span>{{ number_format($arqueoTicket->monto_real_efectivo_bs ?? 0, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between bg-slate-100 p-1 rounded font-bold">
                            <span>Efectivo Físico Contado $:</span>
                            <span>${{ number_format($arqueoTicket->monto_real_efectivo_usd ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between font-black text-xs pt-1">
                            <span>DIFERENCIA EN BS.:</span>
                            <span>{{ number_format($arqueoTicket->diferencia_bs, 2) }} Bs.</span>
                        </div>
                        <div class="flex justify-between font-black text-xs">
                            <span>DIFERENCIA EN USD:</span>
                            <span>${{ number_format($arqueoTicket->diferencia_usd, 2) }}</span>
                        </div>
                    </div>

                    @if($arqueoTicket->observaciones)
                        <div class="text-[10px] text-slate-600 italic">
                            <span>Obs: {{ $arqueoTicket->observaciones }}</span>
                        </div>
                    @endif

                    <!-- Firmas de Conformidad -->
                    <div class="grid grid-cols-2 gap-4 pt-6 text-center text-[9px] text-slate-700">
                        <div class="border-t border-slate-400 pt-1">
                            <strong class="block uppercase">Firma del Cajero</strong>
                            <span>{{ $arqueoTicket->usuario->nombre ?? 'Cajero' }}</span>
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

</div>
