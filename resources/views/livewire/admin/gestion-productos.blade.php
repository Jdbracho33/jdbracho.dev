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
    <x-barra-lateral moduloActivo="productos" />

    <!-- Área de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>🛍️</span>
                    <span>Catálogo de Productos, Precios y Costos</span>
                </h1>
                <p class="text-xs text-slate-400">
                    Control de inventario maestro • Tasa de cotización actual: 
                    <strong class="text-emerald-400 font-mono">1 USD = {{ number_format($tasaCambio, 2) }} Bs.</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- ¿Qué significa cada término? (Glosario Catálogo de Productos) -->
                <x-boton-glosario modulo="productos" />

                <button type="button" 
                        wire:click="abrirModalCrear"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs flex items-center space-x-2 shadow-lg shadow-indigo-600/30 transition">
                    <span>+</span>
                    <span>CREAR NUEVO PRODUCTO</span>
                </button>
            </div>
        </header>

        <main class="p-6 space-y-6">
            
            <!-- Barra de Filtros -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 flex flex-col md:flex-row items-center justify-between gap-4 shadow-sm">
                <div class="flex-1 w-full flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <input type="text" 
                           wire:model.live.debounce.300ms="busqueda"
                           placeholder="Buscar por nombre, código interno o código de barras..."
                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    
                    <select wire:model.live="filtroCategoria" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">Todas las Categorías</option>
                        @foreach($categorias as $c)
                            <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="text-xs text-slate-400">
                    Total Productos: <strong class="text-white">{{ $productos->total() }}</strong>
                </div>
            </div>

            <!-- Tabla de Productos con Precios Duales (USD y Bs.) -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-x-auto shadow-xl">
                <table class="w-full min-w-[750px] text-left border-collapse text-xs">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="py-3 px-4">Artículo</th>
                            <th class="py-3 px-4">
                                <span>Categoría / Cómo se Vende</span>
                                <button type="button" @click="$dispatch('abrir-glosario', { termino: 'unidad_medida', modulo: 'productos' })" class="text-indigo-400 hover:text-white ml-1 cursor-pointer" title="¿Qué significa Cómo se vende?">🔍</button>
                            </th>
                            <th class="py-3 px-4 text-right">
                                <span>Precio de Compra (Costo)</span>
                                <button type="button" @click="$dispatch('abrir-glosario', { termino: 'costo_cpp', modulo: 'inventario' })" class="text-slate-400 hover:text-white ml-1 cursor-pointer" title="¿Qué es el Costo CPP / Precio de Compra?">🔍</button>
                            </th>
                            <th class="py-3 px-4 text-right">
                                <span>Precio de Venta ($ USD)</span>
                                <button type="button" @click="$dispatch('abrir-glosario', { termino: 'margen_comercial', modulo: 'productos' })" class="text-amber-400 hover:text-white ml-1 cursor-pointer" title="¿Qué es el Precio de Venta / Precio Base?">🔍</button>
                            </th>
                            <th class="py-3 px-4 text-right">Precio de Venta (Bs.)</th>
                            <th class="py-3 px-4 text-center">
                                <span>IVA</span>
                                <button type="button" @click="$dispatch('abrir-glosario', { termino: 'libro_ventas', modulo: 'fiscal' })" class="text-slate-400 hover:text-white ml-1 cursor-pointer" title="¿Qué es el IVA?">🔍</button>
                            </th>
                            <th class="py-3 px-4 text-center">
                                <span>Cantidad Disponible</span>
                                <button type="button" wire:click="abrirGlosario('stock')" class="text-emerald-400 hover:text-white ml-1 cursor-pointer" title="¿Qué es la Cantidad Disponible / Stock?">🔍</button>
                            </th>
                            <th class="py-3 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($productos as $p)
                            @php
                                $stockTotal = $p->existencias->sum('cantidad_disponible');
                                $precioBs = round($p->precio_venta_base * $tasaCambio, 2);
                            @endphp
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4">
                                    <div class="flex items-center space-x-3">
                                        @if($p->imagen_url)
                                            <div class="relative w-9 h-9 flex-shrink-0">
                                                <img src="{{ $p->imagen_url }}" alt="{{ $p->nombre }}" class="w-9 h-9 object-cover rounded-lg bg-slate-800 border border-slate-700" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                <div class="hidden w-9 h-9 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-sm">🛍️</div>
                                            </div>
                                        @else
                                            <div class="w-9 h-9 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-sm flex-shrink-0 text-slate-400">🛍️</div>
                                        @endif
                                        <div>
                                            <strong class="text-white block">{{ $p->nombre }}</strong>
                                            <span class="text-[10px] text-slate-400 font-mono">
                                                Cód: {{ $p->codigo_interno }} @if($p->codigo_barras) • Barcode: {{ $p->codigo_barras }} @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-indigo-400 font-semibold block">{{ $p->categoria->nombre ?? 'N/A' }}</span>
                                    <div class="flex items-center space-x-1 mt-0.5">
                                        <span class="text-slate-400 text-[10px] font-mono">{{ $p->unidadMedida->nombre ?? 'Unidad' }}</span>
                                        @if($p->es_pesable)
                                            <span class="text-[9px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30 px-1 py-0.2 rounded font-mono">⚖️ Pesable (4 dec)</span>
                                        @endif
                                        @if($p->unidades_por_caja > 1)
                                            <span class="text-[9px] font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 px-1 py-0.2 rounded font-mono">📦 Caja x{{ (float)$p->unidades_por_caja }}</span>
                                        @endif
                                        @if($p->esCombo())
                                            <span class="text-[9px] font-bold bg-purple-500/15 text-purple-300 border border-purple-500/30 px-1 py-0.2 rounded font-mono">✨ Combo ({{ $p->componentesCombo->count() ?: $p->combos->count() }} comp.)</span>
                                        @endif
                                        @if($p->presentaciones->isNotEmpty())
                                            <span class="text-[9px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 px-1 py-0.2 rounded font-mono">🏷️ Mayor ({{ $p->presentaciones->count() }})</span>
                                        @endif
                                    </div>
                                </td>
                                @php $decP = $p->es_pesable ? 4 : 2; @endphp
                                <td class="py-3 px-4 text-right font-mono text-slate-400">
                                    ${{ number_format($p->costo_promedio, $decP) }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-amber-400 text-sm font-mono">
                                    ${{ number_format($p->precio_venta_base, $decP) }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-emerald-400 text-sm font-mono">
                                    {{ number_format($precioBs, $decP) }} Bs.
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                                        {{ $p->alicuota_iva }}%
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $stockTotal <= $p->stock_minimo ? 'bg-rose-950 text-rose-300 border-rose-800 animate-pulse' : 'bg-emerald-950 text-emerald-300 border-emerald-800' }}">
                                        {{ $stockTotal }} {{ $p->unidadMedida->abreviatura ?? 'UND' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center space-x-1.5">
                                        <button type="button" 
                                                wire:click="consultarStockMultisucursal({{ $p->id }})"
                                                class="px-2.5 py-1 bg-indigo-950/80 hover:bg-indigo-800 text-indigo-300 hover:text-white rounded-lg text-xs font-bold border border-indigo-700 transition flex items-center space-x-1 cursor-pointer shadow-sm"
                                                title="Revisar cantidad existente en cada sucursal de la empresa">
                                            <span>🏢</span>
                                            <span>Sucursales</span>
                                        </button>
                                        <button type="button" 
                                                wire:click="abrirCalculadoraStock({{ $p->id }})"
                                                class="px-2.5 py-1 bg-emerald-950/80 hover:bg-emerald-800 text-emerald-300 hover:text-white rounded-lg text-xs font-bold border border-emerald-700 transition flex items-center space-x-1 cursor-pointer shadow-sm"
                                                title="Sumar mercancía que llegó con calculadora">
                                            <span>🧮</span>
                                            <span>+ Sumar Stock</span>
                                        </button>
                                        <button type="button" 
                                                wire:click="abrirModalEditar({{ $p->id }})"
                                                class="px-2.5 py-1 bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white rounded-lg text-xs font-semibold border border-slate-700 transition cursor-pointer">
                                            Editar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-500">
                                    No se encontraron productos coincidentes.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                    {{ $productos->links() }}
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL CREAR / EDITAR PRODUCTO Y PRECIOS -->
    @if($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-base font-bold text-white">
                        {{ $productoIdEdicion ? 'Editar Producto y Precio' : 'Crear Nuevo Producto en Inventario' }}
                    </h3>
                    <button wire:click="$set('mostrarModal', false)" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit="guardarProducto" class="p-6 space-y-4 text-xs overflow-y-auto">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-300 mb-1">Nombre Completo del Producto:</label>
                            <input type="text" wire:model="nombre" placeholder="Ej: Arroz Blanco Tipo I 1Kg"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            @error('nombre') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Código Interno:</label>
                            <input type="text" wire:model="codigo_interno" placeholder="Ej: ART-1002"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500 font-mono">
                            @error('codigo_interno') <span class="text-rose-400 mt-1 block">⚠ {{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Código de Barras (EAN-13 / UPC):</label>
                            <input type="text" wire:model="codigo_barras" placeholder="Ej: 7591234567890"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500 font-mono">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-300 mb-1">Categoría:</label>
                            <select wire:model="categoria_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                @foreach($categorias as $c)
                                    <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-slate-300">Cómo se Vende (Unidad de Medida):</label>
                                <button type="button" wire:click="abrirGlosario('unidad')" class="text-indigo-400 hover:text-white text-xs cursor-pointer" title="¿Qué es la Unidad de Medida?">🔍 ¿Qué es?</button>
                            </div>
                            <select wire:model="unidad_medida_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                @foreach($unidades as $u)
                                    <option value="{{ $u->id }}">{{ $u->nombre }} ({{ $u->abreviatura }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Campo de Imagen del Producto: Subida de Archivo Local + URL Remota -->
                        <div class="md:col-span-2 p-3.5 bg-slate-950/80 rounded-2xl border border-slate-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block font-semibold text-slate-300 text-xs">
                                    🖼️ Imagen del Producto (Archivo local o Enlace web):
                                </label>
                                <span class="text-[10px] text-slate-500 font-mono">JPG, PNG, WEBP (Máx. 5MB)</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <!-- Opción 1: Subir Archivo Local -->
                                <div class="space-y-1">
                                    <span class="text-[11px] text-slate-400 font-medium block">Opción A: Subir imagen desde el equipo</span>
                                    <input type="file" 
                                           wire:model="archivoImagen" 
                                           accept="image/png,image/jpeg,image/webp"
                                           class="w-full text-xs text-slate-400 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-500 cursor-pointer bg-slate-900 border border-slate-700 rounded-xl p-1">
                                    <div wire:loading wire:target="archivoImagen" class="text-[10px] text-indigo-400 animate-pulse font-medium">
                                        Subiendo y procesando imagen...
                                    </div>
                                    @error('archivoImagen')
                                        <span class="text-rose-400 text-[10px] block font-medium">⚠ {{ $message }}</span>
                                    @enderror
                                </div>

                                <!-- Opción 2: Ingresar Enlace / URL -->
                                <div class="space-y-1">
                                    <span class="text-[11px] text-slate-400 font-medium block">Opción B: O pegar enlace de imagen web</span>
                                    <input type="text" 
                                           wire:model.live.debounce.400ms="imagen_url" 
                                           placeholder="https://ejemplo.com/foto.jpg o /storage/..."
                                           class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500 focus:ring-2 focus:ring-indigo-500 font-mono">
                                    @error('imagen_url') 
                                        <span class="text-rose-400 text-[10px] block font-medium">⚠ {{ $message }}</span> 
                                    @enderror
                                </div>
                            </div>

                            <!-- Previsualización Instantánea de la Imagen -->
                            @if($archivoImagen)
                                <div class="flex items-center space-x-3 bg-slate-900 p-2.5 rounded-xl border border-indigo-500/40">
                                    <img src="{{ $archivoImagen->temporaryUrl() }}" alt="Vista previa archivo" class="w-14 h-14 object-cover rounded-xl border border-indigo-400 shadow-md">
                                    <div class="flex-1 min-w-0 text-xs">
                                        <span class="text-emerald-400 font-bold block">✔ Imagen lista para guardar</span>
                                        <span class="text-slate-400 text-[11px] truncate block">{{ $archivoImagen->getClientOriginalName() }}</span>
                                    </div>
                                    <button type="button" wire:click="$set('archivoImagen', null)" 
                                            class="px-2.5 py-1.5 bg-rose-900/60 hover:bg-rose-800 text-rose-200 text-xs font-semibold rounded-lg transition">
                                        ✕ Cancelar
                                    </button>
                                </div>
                            @elseif(!empty(trim($imagen_url ?? '')))
                                <div class="flex items-center space-x-3 bg-slate-900 p-2.5 rounded-xl border border-slate-700">
                                    <div class="relative w-14 h-14 flex-shrink-0">
                                        <img src="{{ trim($imagen_url) }}" alt="Preview" 
                                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                             class="w-14 h-14 object-cover rounded-xl border border-indigo-500/40">
                                        <div class="hidden w-14 h-14 rounded-xl border border-rose-500/50 bg-rose-950/50 text-rose-300 text-[10px] flex items-center justify-center text-center font-bold">
                                            ⚠ No carga
                                        </div>
                                    </div>
                                    <div class="flex-1 min-w-0 text-xs">
                                        <span class="text-slate-300 font-medium block">Imagen vinculada:</span>
                                        <span class="text-slate-500 text-[10px] font-mono truncate block">{{ $imagen_url }}</span>
                                    </div>
                                    <button type="button" wire:click="$set('imagen_url', '')" 
                                            class="px-2.5 py-1.5 bg-rose-900/60 hover:bg-rose-800 text-rose-200 text-xs font-semibold rounded-lg transition">
                                        ✕ Quitar
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Clasificación de Tipo de Producto y Rubro Gastronómico -->
                        <div class="md:col-span-2 p-4 bg-slate-950/80 border border-slate-800 rounded-2xl space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="font-bold text-white text-xs flex items-center space-x-2">
                                    <span>🏷️</span>
                                    <span>Tipo de Producto & Clasificación Operativa</span>
                                </label>
                                <span class="text-[10px] text-indigo-400 font-mono font-bold uppercase">Gestión de Rubro</span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <label class="flex flex-col p-2.5 rounded-xl border cursor-pointer transition {{ $tipo_producto === 'SIMPLE' ? 'bg-indigo-950/60 border-indigo-500 text-white' : 'bg-slate-900 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-bold text-xs">📦 Simple</span>
                                        <input type="radio" value="SIMPLE" wire:model.live="tipo_producto" class="text-indigo-600 bg-slate-900">
                                    </div>
                                    <span class="text-[10px] text-slate-500">Artículo estándar con stock directo</span>
                                </label>

                                <label class="flex flex-col p-2.5 rounded-xl border cursor-pointer transition {{ $tipo_producto === 'COMBO' ? 'bg-purple-950/60 border-purple-500 text-white' : 'bg-slate-900 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-bold text-xs">✨ Combo / Kit</span>
                                        <input type="radio" value="COMBO" wire:model.live="tipo_producto" class="text-purple-600 bg-slate-900">
                                    </div>
                                    <span class="text-[10px] text-slate-500">Pack de productos terminados</span>
                                </label>

                                <label class="flex flex-col p-2.5 rounded-xl border cursor-pointer transition {{ $tipo_producto === 'RECETA' ? 'bg-amber-950/60 border-amber-500 text-white shadow-md shadow-amber-950/30' : 'bg-slate-900 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-bold text-xs">🍳 Receta / Plato</span>
                                        <input type="radio" value="RECETA" wire:model.live="tipo_producto" class="text-amber-500 bg-slate-900">
                                    </div>
                                    <span class="text-[10px] text-slate-500">Plato elaborado con insumos y merma</span>
                                </label>

                                <label class="flex flex-col p-2.5 rounded-xl border cursor-pointer transition {{ $tipo_producto === 'INSUMO' ? 'bg-emerald-950/60 border-emerald-500 text-white' : 'bg-slate-900 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-bold text-xs">🥩 Insumo Base</span>
                                        <input type="radio" value="INSUMO" wire:model.live="tipo_producto" class="text-emerald-500 bg-slate-900">
                                    </div>
                                    <span class="text-[10px] text-slate-500">Materia prima cruda para recetas</span>
                                </label>
                            </div>

                            @if($tipo_producto === 'RECETA' || $tipo_producto === 'INSUMO')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800/80">
                                    <div>
                                        <label class="block font-semibold text-slate-300 text-xs mb-1">Estación de Preparación / Despacho:</label>
                                        <select wire:model="estacion_preparacion" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                            <option value="NINGUNA">Ninguna / Mostrador Directo</option>
                                            <option value="COCINA">👨‍🍳 Cocina Caliente / Platos</option>
                                            <option value="BARRA">🍹 Barra / Bebidas / Cafetería</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block font-semibold text-slate-300 text-xs mb-1">Unidad de Medida de Receta:</label>
                                        <select wire:model="unidad_receta" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                                            <option value="UNIDAD">Unidades (UND)</option>
                                            <option value="PLATO">Platos Servidos (PLATO)</option>
                                            <option value="PORCION">Porciones (PORC)</option>
                                            <option value="GRAMO">Gramos (g) / Kilogramos (Kg)</option>
                                            <option value="MILILITRO">Mililitros (ml) / Litros (L)</option>
                                        </select>
                                    </div>

                                    @if($tipo_producto === 'RECETA')
                                        <div class="sm:col-span-2">
                                            <label class="block font-semibold text-slate-300 text-xs mb-1">Rendimiento del Lote (Platos / Porciones que rinde la receta):</label>
                                            <input type="number" step="0.5" min="0.1" wire:model.live.debounce.300ms="rendimiento_porciones" wire:change="recalcularCostoDesdeReceta" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-bold" placeholder="1.0">
                                            <span class="text-[10px] text-slate-500 block">Ej: Si de 1kg arroz + 3kg mortadela + 1 aceite salen 5 platos, indica 5.0.</span>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Sección de Precios, Costos y Ganancia Deseada -->
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-3 p-4 bg-slate-950 rounded-2xl border border-slate-800">
                            <!-- 1. Precio de Compra (Costo CPP) -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block font-semibold text-slate-300 text-xs">
                                        Precio de Compra al Proveedor ($):
                                    </label>
                                    <button type="button" wire:click="abrirGlosario('costo_cpp')" class="text-slate-400 hover:text-white text-xs cursor-pointer" title="¿Qué es el Precio de Compra / Costo CPP?">🔍</button>
                                </div>
                                <input type="number" step="0.0001" wire:model.live.debounce.300ms="costo_promedio" 
                                       placeholder="0.00"
                                       class="w-full bg-slate-900 border border-slate-700 rounded-xl p-2.5 text-sm font-bold text-slate-200 focus:ring-2 focus:ring-indigo-500">
                                <span class="text-[10px] text-slate-500 block">Lo que te cuesta comprarlo (Costo CPP)</span>
                            </div>

                            <!-- 2. Ganancia Deseada (% Margen) -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block font-semibold text-emerald-400 text-xs">
                                        Ganancia Deseada (% Margen):
                                    </label>
                                    <button type="button" wire:click="abrirGlosario('margen')" class="text-emerald-400 hover:text-white text-xs cursor-pointer" title="¿Qué es el Margen de Ganancia?">🔍</button>
                                </div>
                                <div class="relative">
                                    <input type="number" step="0.5" wire:model.live.debounce.300ms="margenGananciaPorcentaje" 
                                           placeholder="30"
                                           class="w-full bg-slate-900 border border-emerald-800/80 rounded-xl p-2.5 text-sm font-bold text-emerald-300 focus:ring-2 focus:ring-emerald-500 pr-8">
                                    <span class="absolute right-3 top-2.5 text-xs font-bold text-emerald-500">%</span>
                                </div>
                                <span class="text-[10px] text-emerald-500/80 block">Calcula el precio de venta en automático</span>
                            </div>

                            <!-- 3. Precio de Venta al Cliente (Precio Base) -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block font-semibold text-amber-400 text-xs">
                                        Precio de Venta al Cliente ($):
                                    </label>
                                    <button type="button" wire:click="abrirGlosario('precio_base')" class="text-amber-400 hover:text-white text-xs cursor-pointer" title="¿Qué es el Precio de Venta / Precio Base?">🔍</button>
                                </div>
                                <input type="number" step="{{ $es_pesable ? '0.0001' : '0.01' }}" wire:model.live.debounce.300ms="precio_venta_base" 
                                       placeholder="{{ $es_pesable ? '0.0000' : '0.00' }}"
                                       class="w-full bg-slate-900 border border-amber-700/80 rounded-xl p-2.5 text-sm font-bold text-amber-300 font-mono focus:ring-2 focus:ring-amber-500">
                                <span class="text-[10px] text-slate-400 block font-mono">
                                    En Bolívares hoy: <strong class="text-emerald-400">{{ number_format($precio_venta_base * $tasaCambio, $es_pesable ? 4 : 2) }} Bs.</strong>
                                </span>
                            </div>
                        </div>

                        <!-- CONFIGURACIÓN DE PRODUCTO PESABLE Y CONTENIDO DE EMPAQUE (CAJAS / BULTOS) -->
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 p-4 bg-slate-950/80 border border-slate-800 rounded-2xl">
                            <!-- Toggle: ¿Se vende por peso? -->
                            <div class="space-y-1.5">
                                <label class="flex items-center space-x-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="es_pesable" class="rounded bg-slate-900 border-slate-700 text-amber-500 focus:ring-amber-500">
                                    <span class="font-bold text-amber-400 text-xs">⚖️ Producto vendido por peso (balanza / pesable)</span>
                                </label>
                                <p class="text-[11px] text-slate-400 pl-6 leading-relaxed">
                                    {{ $es_pesable ? '✓ Formato con 4 decimales activo para precios unitarios y venta por peso fraccionado (ej: $1.2550 / kg).' : 'Formato estándar de 2 decimales (00.00).' }}
                                </p>
                            </div>

                            <!-- Input: Contenido de la Caja o Bulto -->
                            <div class="space-y-1">
                                <label class="block font-bold text-indigo-300 text-xs flex items-center space-x-1.5">
                                    <span>📦</span>
                                    <span>Total que trae la Caja o Bulto cerrado:</span>
                                </label>
                                <div class="flex items-center space-x-2">
                                    <input type="number" step="any" min="0.0001" wire:model="unidades_por_caja" placeholder="Ej: 12, 20, 24..."
                                           class="w-full bg-slate-900 border border-indigo-700/60 rounded-xl px-3 py-2 text-xs font-bold text-white font-mono focus:ring-2 focus:ring-indigo-500">
                                    <span class="text-slate-400 text-xs font-semibold whitespace-nowrap">Unids / Kg</span>
                                </div>
                                <span class="text-[10px] text-slate-400 block">
                                    Indica cuánto contiene la caja o bulto cerrado para facilitar compras y reposiciones rápidas.
                                </span>
                            </div>
                        </div>

                        <!-- MÓDULO DE COMBOS / KITS (RECETAS Y COMPONENTES) -->
                        <div class="md:col-span-2 p-4 bg-purple-950/30 border border-purple-800/60 rounded-2xl space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="flex items-center space-x-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="es_combo" class="rounded bg-slate-900 border-purple-700 text-purple-500 focus:ring-purple-500">
                                    <span class="font-bold text-purple-300 text-sm">✨ ¿Es un Combo / Kit Promocional?</span>
                                </label>
                                <span class="text-[11px] text-purple-400 font-mono">
                                    {{ $es_combo ? 'Descuenta stock atómico de cada componente' : 'Producto simple estándar' }}
                                </span>
                            </div>

                            @if($es_combo)
                                <div class="space-y-3 pt-2 border-t border-purple-800/40">
                                    <p class="text-xs text-slate-300">
                                        Selecciona los productos simples que integran este combo. Al vender 1 unidad del combo, el sistema descontará automáticamente las cantidades de cada componente en el depósito.
                                    </p>

                                    <!-- Buscador de Componentes -->
                                    <div class="relative">
                                        <input type="text" 
                                               wire:model.live.debounce.250ms="busquedaComponente" 
                                               placeholder="Buscar componente para añadir al combo..."
                                               class="w-full bg-slate-900 border border-purple-700/60 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-400">
                                        @if(trim($busquedaComponente) !== '' && $this->componentesDisponibles->isNotEmpty())
                                            <div class="absolute left-0 right-0 top-full mt-1 bg-slate-900 border border-purple-700 rounded-xl shadow-xl z-20 max-h-48 overflow-y-auto divide-y divide-slate-800">
                                                @foreach($this->componentesDisponibles as $compDisp)
                                                    <div class="p-2 flex items-center justify-between hover:bg-purple-900/40 text-xs">
                                                        <div>
                                                            <span class="font-bold text-white">{{ $compDisp->nombre }}</span>
                                                            <span class="text-slate-400 font-mono block text-[10px]">Cód: {{ $compDisp->codigo_interno }} • Costo: ${{ number_format($compDisp->costo_promedio, 2) }}</span>
                                                        </div>
                                                        <button type="button" 
                                                                wire:click="agregarComponenteCombo({{ $compDisp->id }})" 
                                                                class="px-2 py-1 bg-purple-600 hover:bg-purple-500 text-white font-bold rounded-lg text-[11px] cursor-pointer">
                                                            + Añadir
                                                        </button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Tabla de Componentes Añadidos -->
                                    @if(!empty($componentesCombo))
                                        <div class="overflow-x-auto rounded-xl border border-purple-900/60">
                                            <table class="w-full text-left text-xs text-slate-300">
                                                <thead class="bg-purple-950/60 text-purple-200 uppercase text-[10px] font-mono">
                                                    <tr>
                                                        <th class="p-2">Componente</th>
                                                        <th class="p-2 text-center w-28">Cant. Requerida</th>
                                                        <th class="p-2 text-right">Costo Unit.</th>
                                                        <th class="p-2 text-right">Subtotal Costo</th>
                                                        <th class="p-2 text-center w-12"></th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-purple-900/40 font-mono">
                                                    @foreach($componentesCombo as $idxComp => $compRow)
                                                        <tr>
                                                            <td class="p-2 text-white font-sans font-semibold">{{ $compRow['nombre'] }}</td>
                                                            <td class="p-2 text-center">
                                                                <input type="number" step="any" min="0.0001" 
                                                                       value="{{ $compRow['cantidad'] }}"
                                                                       wire:change="actualizarCantidadComponente({{ $idxComp }}, $event.target.value)"
                                                                       class="w-20 text-center bg-slate-900 border border-purple-700/80 rounded px-1.5 py-0.5 text-xs text-purple-300 font-bold">
                                                            </td>
                                                            <td class="p-2 text-right text-slate-400">${{ number_format($compRow['costo_unitario'], 2) }}</td>
                                                            <td class="p-2 text-right text-purple-300 font-bold">${{ number_format($compRow['cantidad'] * $compRow['costo_unitario'], 2) }}</td>
                                                            <td class="p-2 text-center">
                                                                <button type="button" 
                                                                        wire:click="eliminarComponenteCombo({{ $idxComp }})" 
                                                                        class="text-rose-400 hover:text-rose-300 font-bold p-1 cursor-pointer">
                                                                    ✕
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="p-3 bg-purple-950/40 rounded-xl border border-dashed border-purple-800/60 text-center text-xs text-purple-300">
                                            No has añadido componentes a este combo. Usa el buscador superior para agregar materias primas o componentes.
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- MÓDULO DE VENTAS AL MAYOR Y DETAL (PRESENTACIONES Y PAQUETES) -->
                        <div class="md:col-span-2 p-4 bg-emerald-950/20 border border-emerald-800/60 rounded-2xl space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-emerald-300 text-sm flex items-center space-x-1.5">
                                        <span>📦</span>
                                        <span>Presentaciones Mayoristas (Ventas al Mayor y Paquetes)</span>
                                    </h4>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        Permite vender este producto por bultos, cajas o displays con código de barras propio y precio mayorista.
                                    </p>
                                </div>
                                <button type="button" 
                                        wire:click="agregarPresentacionMayor" 
                                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition cursor-pointer flex items-center space-x-1 shadow-sm">
                                    <span>+</span>
                                    <span>Añadir Presentación</span>
                                </button>
                            </div>

                            @if(!empty($presentacionesMayor))
                                <div class="space-y-2.5">
                                    @foreach($presentacionesMayor as $idxPres => $presRow)
                                        @php
                                            $unidsP = max(1.0, (float)($presRow['unidades_por_paquete'] ?? 1.0));
                                            $precioPaq = (float)($presRow['precio_paquete_usd'] ?? 0.0);
                                            $precioUnitM = (float)($presRow['precio_unitario_usd'] ?? 0.0);
                                            $precioDetal = (float)$precio_venta_base;
                                            $ahorro = ($precioDetal > 0 && $precioUnitM < $precioDetal) ? round((($precioDetal - $precioUnitM) / $precioDetal) * 100, 1) : 0;
                                        @endphp
                                        <div class="p-3 bg-slate-900 border border-slate-800 rounded-xl grid grid-cols-1 md:grid-cols-6 gap-2.5 items-center">
                                            <!-- Nombre -->
                                            <div class="md:col-span-2">
                                                <label class="text-[10px] text-slate-400 block font-semibold mb-0.5">Nombre Presentación:</label>
                                                <input type="text" wire:model="presentacionesMayor.{{ $idxPres }}.nombre" placeholder="Ej: Bulto x 24, Caja x 12"
                                                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white font-bold">
                                            </div>

                                            <!-- Unidades -->
                                            <div>
                                                <label class="text-[10px] text-slate-400 block font-semibold mb-0.5">Unidades:</label>
                                                <input type="number" step="any" min="1" 
                                                       value="{{ $presRow['unidades_por_paquete'] }}"
                                                       wire:change="actualizarUnidadesPaqueteMayor({{ $idxPres }}, $event.target.value)"
                                                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white font-mono font-bold text-center">
                                            </div>

                                            <!-- Precio Paquete USD -->
                                            <div>
                                                <label class="text-[10px] text-emerald-400 block font-semibold mb-0.5">Precio Paquete ($):</label>
                                                <input type="number" step="0.01" min="0" 
                                                       value="{{ $presRow['precio_paquete_usd'] }}"
                                                       wire:change="actualizarPrecioPaqueteMayor({{ $idxPres }}, $event.target.value)"
                                                       class="w-full bg-slate-950 border border-emerald-600/70 rounded-lg px-2.5 py-1.5 text-xs text-emerald-300 font-mono font-black text-right">
                                            </div>

                                            <!-- Precio Unitario Equivalente + Ahorro -->
                                            <div>
                                                <label class="text-[10px] text-slate-400 block font-semibold mb-0.5">Unitario ($ c/u):</label>
                                                <input type="number" step="0.0001" min="0" 
                                                       value="{{ $presRow['precio_unitario_usd'] }}"
                                                       wire:change="actualizarPrecioUnitarioMayor({{ $idxPres }}, $event.target.value)"
                                                       class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-300 font-mono text-right">
                                                @if($ahorro > 0)
                                                    <span class="inline-block mt-0.5 text-[9px] font-bold text-emerald-400 bg-emerald-950 px-1 rounded font-mono">
                                                        Ahorra {{ $ahorro }}%
                                                    </span>
                                                @endif
                                            </div>

                                            <!-- Código de Barras y Acción -->
                                            <div class="flex items-center space-x-2">
                                                <div class="flex-1">
                                                    <label class="text-[10px] text-slate-400 block font-semibold mb-0.5">Barcode Paquete:</label>
                                                    <input type="text" wire:model="presentacionesMayor.{{ $idxPres }}.codigo_barras" placeholder="Opcional"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white font-mono">
                                                </div>
                                                <button type="button" 
                                                        wire:click="eliminarPresentacionMayor({{ $idxPres }})" 
                                                        class="p-1.5 text-rose-400 hover:text-rose-300 hover:bg-rose-950 rounded-lg cursor-pointer mt-4" 
                                                        title="Eliminar presentación">
                                                    ✕
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-3 bg-slate-900/60 rounded-xl border border-dashed border-slate-800 text-center text-xs text-slate-400">
                                    No hay presentaciones mayoristas configuradas. Presione "+ Añadir Presentación" para agregar ventas por bulto o caja.
                                </div>
                            @endif
                        </div>

                        <!-- MÓDULO DE COMPOSICIÓN / RECETA Y ESCANDALLO DEL PLATO (GASTRONOMÍA) -->
                        @if($tipo_producto === 'RECETA')
                            <div class="md:col-span-2 p-4 bg-amber-950/20 border border-amber-800/60 rounded-2xl space-y-4">
                                <div class="flex items-center justify-between border-b border-amber-800/40 pb-2.5">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-base">🍳</span>
                                        <span class="font-bold text-amber-300 text-sm">Composición del Plato / Receta (Escandallo)</span>
                                    </div>
                                    <span class="text-[11px] text-amber-400 font-mono">
                                        Descuento automático de insumos al vender
                                    </span>
                                </div>

                                <p class="text-xs text-slate-300 leading-relaxed">
                                    Agrega los ingredientes crudos que componen este plato. El sistema calculará el costo teórico exacto ($ CPP) sumando la cantidad requerida y el porcentaje de merma de cada insumo.
                                </p>

                                <!-- Buscador de Insumos -->
                                <div class="relative">
                                    <input type="text" 
                                           wire:model.live.debounce.250ms="busquedaInsumo" 
                                           placeholder="Escribe el nombre o código del insumo (ej: Carne de Res, Queso, Harina, Aceite)..."
                                           class="w-full bg-slate-900 border border-amber-700/60 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-amber-500">

                                    @if(strlen(trim($busquedaInsumo)) > 0)
                                        <div class="absolute left-0 right-0 top-full mt-1 bg-slate-900 border border-amber-700/80 rounded-xl shadow-2xl z-30 max-h-52 overflow-y-auto divide-y divide-slate-800">
                                            @forelse($this->insumosDisponibles as $insumoItem)
                                                <div wire:click="agregarIngredienteReceta({{ $insumoItem->id }})" 
                                                     class="p-2.5 hover:bg-amber-950/60 flex items-center justify-between cursor-pointer transition">
                                                    <div class="flex items-center space-x-2">
                                                        <span class="text-xs">🥩</span>
                                                        <div>
                                                            <span class="font-semibold text-white block text-xs">{{ $insumoItem->nombre }}</span>
                                                            <span class="text-[10px] text-slate-400 font-mono">
                                                                {{ $insumoItem->codigo_interno }} | Unidad: {{ $insumoItem->unidad_receta ?? $insumoItem->unidadMedida?->nombre ?? 'UND' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="text-right">
                                                        <span class="text-xs font-bold text-emerald-400 font-mono">
                                                            ${{ number_format($insumoItem->costo_promedio, 4) }}
                                                        </span>
                                                        <span class="text-[10px] text-indigo-400 block">+ Añadir a Receta</span>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="p-3 text-center text-xs text-slate-400">
                                                    No se encontraron insumos activos con "{{ $busquedaInsumo }}"
                                                </div>
                                            @endforelse
                                        </div>
                                    @endif
                                </div>

                                <!-- Tabla de Ingredientes Agregados -->
                                @if(!empty($recetaIngredientes))
                                    <div class="space-y-2">
                                        <div class="grid grid-cols-12 gap-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider px-2">
                                            <span class="col-span-4">Insumo / Ingrediente</span>
                                            <span class="col-span-2 text-center">Cant. Neta</span>
                                            <span class="col-span-2 text-center">Merma (%)</span>
                                            <span class="col-span-2 text-right">Costo Unit</span>
                                            <span class="col-span-1 text-right">Subtotal</span>
                                            <span class="col-span-1 text-center">Acción</span>
                                        </div>

                                        @foreach($recetaIngredientes as $idx => $ingrediente)
                                            <div class="p-2.5 bg-slate-900 border border-slate-800 rounded-xl grid grid-cols-12 gap-2 items-center text-xs">
                                                <div class="col-span-4">
                                                    <span class="font-bold text-white block truncate">{{ $ingrediente['nombre'] }}</span>
                                                    <span class="text-[10px] text-slate-400 font-mono">{{ $ingrediente['codigo_interno'] }} ({{ $ingrediente['unidad'] }})</span>
                                                </div>

                                                <div class="col-span-2">
                                                    <input type="number" step="any" min="0.0001" 
                                                           value="{{ $ingrediente['cantidad_requerida'] }}"
                                                           wire:change="actualizarCantidadIngrediente({{ $idx }}, $event.target.value)"
                                                           class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2 py-1 text-xs text-white font-mono text-center">
                                                </div>

                                                <div class="col-span-2">
                                                    <div class="relative">
                                                        <input type="number" step="0.5" min="0" max="100" 
                                                               value="{{ $ingrediente['merma_porcentaje'] }}"
                                                               wire:change="actualizarMermaIngrediente({{ $idx }}, $event.target.value)"
                                                               class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2 py-1 text-xs text-amber-300 font-mono text-center pr-5">
                                                        <span class="absolute right-1.5 top-1 text-[10px] text-slate-400 font-bold">%</span>
                                                    </div>
                                                </div>

                                                <div class="col-span-2 text-right font-mono text-slate-300">
                                                    ${{ number_format($ingrediente['costo_unitario'], 4) }}
                                                </div>

                                                <div class="col-span-1 text-right font-mono font-bold text-emerald-400">
                                                    ${{ number_format($ingrediente['costo_subtotal'], 2) }}
                                                </div>

                                                <div class="col-span-1 text-center">
                                                    <button type="button" 
                                                            wire:click="eliminarIngredienteReceta({{ $idx }})" 
                                                            class="text-rose-400 hover:text-rose-300 p-1 hover:bg-rose-950 rounded cursor-pointer"
                                                            title="Quitar ingrediente">
                                                        ✕
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach

                                        <!-- Banner Resumen de Escandallo -->
                                        <div class="p-3 bg-slate-950 rounded-xl border border-amber-700/60 flex flex-wrap items-center justify-between gap-3 text-xs">
                                            <div>
                                                <span class="text-slate-400 block text-[11px]">Costo Teórico Total (CPP con Merma):</span>
                                                <span class="text-sm font-bold text-amber-400 font-mono">${{ number_format($costo_promedio, 4) }}</span>
                                            </div>

                                            <div>
                                                <span class="text-slate-400 block text-[11px]">Margen Aplicado ({{ $margenGananciaPorcentaje }}%):</span>
                                                <span class="text-xs font-semibold text-emerald-400 font-mono">+${{ number_format(max(0, $precio_venta_base - $costo_promedio), 2) }}</span>
                                            </div>

                                            <div class="text-right">
                                                <span class="text-slate-400 block text-[11px]">Precio de Venta Sugerido:</span>
                                                <span class="text-sm font-black text-emerald-400 font-mono">${{ number_format($precio_venta_base, 2) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-4 bg-slate-900/60 rounded-xl border border-dashed border-amber-800/40 text-center text-xs text-slate-400">
                                        🍳 No hay ingredientes agregados a la receta aún. Utiliza el buscador superior para agregar insumos.
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-slate-300">Impuesto IVA:</label>
                                <button type="button" wire:click="abrirGlosario('iva')" class="text-purple-400 hover:text-white text-xs cursor-pointer" title="¿Qué es el IVA?">🔍 ¿Qué es?</button>
                            </div>
                            <select wire:model="alicuota_iva" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white">
                                <option value="16.00">16.00% (IVA General)</option>
                                <option value="8.00">8.00% (IVA Reducido)</option>
                                <option value="0.00">0.00% (Exento / Sin IVA)</option>
                            </select>
                        </div>

                        @if(!$productoIdEdicion)
                            <div>
                                <label class="block font-semibold text-emerald-400 mb-1">Stock Inicial para Almacén Principal:</label>
                                <input type="number" step="1" wire:model="stockInicial" 
                                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-emerald-400 font-bold">
                            </div>
                        @else
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Stock Mínimo (Alerta):</label>
                                    <input type="number" step="1" wire:model="stock_minimo" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Stock Máximo:</label>
                                    <input type="number" step="1" wire:model="stock_maximo" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                                </div>
                            </div>

                            <!-- Botón directo a calculadora de stock si está en edición -->
                            <div class="md:col-span-2 p-3 bg-slate-950 rounded-2xl border border-emerald-900/50 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center space-x-2.5">
                                    <span class="text-2xl">🧮</span>
                                    <div>
                                        <strong class="text-white text-xs block">¿Llegó más mercancía de este producto?</strong>
                                        <span class="text-[11px] text-slate-400">Suma con la calculadora el monto que llega con el existente</span>
                                    </div>
                                </div>
                                <button type="button" 
                                        wire:click="abrirCalculadoraStock({{ $productoIdEdicion }})"
                                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition cursor-pointer shadow-md flex items-center space-x-1.5">
                                    <span>🧮</span>
                                    <span>Abrir Calculadora de Reposición</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center space-x-2 pt-2">
                        <label class="flex items-center space-x-2 cursor-pointer text-slate-300">
                            <input type="checkbox" wire:model="activo" class="rounded bg-slate-950 border-slate-800 text-indigo-600 focus:ring-indigo-500">
                            <span>Producto Disponible para Facturación en Punto de Venta</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex justify-end space-x-3">
                        <button type="button" wire:click="$set('mostrarModal', false)"
                                class="px-4 py-2 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/30">
                            {{ $productoIdEdicion ? 'Actualizar Producto y Precios' : 'Guardar Producto' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL CALCULADORA DE REPOSICIÓN DE STOCK   -->
    <!-- ========================================== -->
    @if($mostrarCalculadoraStock)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-emerald-500/30 rounded-3xl p-6 w-full max-w-xl max-h-[92vh] overflow-y-auto shadow-2xl text-xs space-y-5 animate-in fade-in zoom-in-95 duration-200">
                <!-- Encabezado -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="p-2.5 bg-emerald-500/10 text-emerald-400 rounded-2xl text-xl">
                            🧮
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white">Calculadora para Sumar Mercancía</h3>
                            <p class="text-[11px] text-slate-400">Suma la cantidad que te acaba de llegar a la que ya tienes guardada</p>
                        </div>
                    </div>
                    <button type="button" wire:click="$set('mostrarCalculadoraStock', false)" 
                            class="text-slate-400 hover:text-white text-lg font-bold p-1">&times;</button>
                </div>

                <!-- Detalle del Producto -->
                <div class="bg-slate-950 p-4 rounded-2xl border border-slate-800 space-y-2">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider">Producto Seleccionado:</span>
                            <h4 class="text-sm font-black text-white">{{ $productoStockNombre }}</h4>
                            <span class="text-[11px] text-slate-400 font-mono">Código: {{ $productoStockCodigo ?: 'N/A' }} | Medida: {{ $productoStockUnidad }}</span>
                        </div>
                    </div>
                    <!-- Depósito de destino -->
                    <div class="pt-2 border-t border-slate-900">
                        <label class="block font-semibold text-slate-300 mb-1">Depósito / Almacén donde entrará la mercancía:</label>
                        <select wire:model.live="depositoStockId" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($depositos as $dep)
                                <option value="{{ $dep->id }}">{{ $dep->nombre }} ({{ $dep->codigo }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Pizarra de la Suma (Existente + Llegó = Total) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-center bg-slate-950/80 p-4 rounded-2xl border border-slate-800">
                    <div class="p-3 bg-slate-900/80 rounded-xl border border-slate-800">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">1. Tienes Actualmente</span>
                        <span class="text-xl font-black text-amber-400 block mt-1">{{ number_format($stockActualExistente, 2) }}</span>
                        <span class="text-[10px] text-slate-500">{{ $productoStockUnidad }}</span>
                    </div>
                    <div class="p-3 bg-emerald-950/40 rounded-xl border border-emerald-800/40">
                        <span class="text-[10px] font-bold text-emerald-300 block uppercase">2. Te Llegó (+)</span>
                        <span class="text-xl font-black text-emerald-400 block mt-1">+{{ number_format((float)($cantidadLlegada ?: 0), 2) }}</span>
                        <span class="text-[10px] text-emerald-500/80">{{ $productoStockUnidad }}</span>
                    </div>
                    <div class="p-3 bg-indigo-950/40 rounded-xl border border-indigo-800/40">
                        <span class="text-[10px] font-bold text-indigo-300 block uppercase">3. Total Resultante (=)</span>
                        <span class="text-xl font-black text-white block mt-1">
                            {{ number_format((float)$stockActualExistente + (float)($cantidadLlegada ?: 0), 2) }}
                        </span>
                        <span class="text-[10px] text-indigo-400">Nuevo inventario</span>
                    </div>
                </div>

                <!-- Campo de Entrada Directa de lo que Llegó -->
                <div class="space-y-3">
                    <div>
                        <label class="block font-semibold text-white mb-1.5 flex items-center justify-between">
                            <span>¿Cuántas unidades llegaron exactamente?</span>
                            <button type="button" wire:click="limpiarCantidadLlegada" class="text-[10px] text-red-400 hover:text-red-300 underline font-semibold">
                                Borrar / Poner en 0
                            </button>
                        </label>
                        <div class="relative">
                            <input type="number" step="any" min="0.01" wire:model.live="cantidadLlegada"
                                   placeholder="Escribe el número aquí o usa los botones rápidos"
                                   class="w-full bg-slate-950 border-2 border-emerald-500/50 focus:border-emerald-400 rounded-2xl px-4 py-3 text-lg font-black text-emerald-300 text-center tracking-wider">
                        </div>
                    </div>

                    <!-- Botones Rápidos de Suma -->
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 block mb-1.5">Sumar cantidades frecuentes:</span>
                        <div class="grid grid-cols-7 gap-1.5">
                            <button type="button" wire:click="agregarRapidoCantidad(1)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs">+1</button>
                            <button type="button" wire:click="agregarRapidoCantidad(5)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs">+5</button>
                            <button type="button" wire:click="agregarRapidoCantidad(10)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs">+10</button>
                            <button type="button" wire:click="agregarRapidoCantidad(12)" class="py-2 bg-indigo-900/60 hover:bg-indigo-800 text-indigo-200 font-bold rounded-xl text-xs" title="1 Docena">+12</button>
                            <button type="button" wire:click="agregarRapidoCantidad(24)" class="py-2 bg-indigo-900/60 hover:bg-indigo-800 text-indigo-200 font-bold rounded-xl text-xs" title="2 Docenas / Bulto chico">+24</button>
                            <button type="button" wire:click="agregarRapidoCantidad(50)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs">+50</button>
                            <button type="button" wire:click="agregarRapidoCantidad(100)" class="py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold rounded-xl text-xs">+100</button>
                        </div>
                    </div>

                    <!-- Multiplicador por Bultos o Cajas -->
                    <div class="p-4 bg-slate-950/80 rounded-2xl border border-indigo-900/40 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-wide flex items-center space-x-1.5">
                                <span>📦</span>
                                <span>Ingreso por Cajas o Bultos Cerrados</span>
                            </span>
                            @if($unidadesPorBulto > 0 && $bultosEmpaque > 0)
                                <span class="text-emerald-400 font-mono font-bold text-xs bg-emerald-950/60 border border-emerald-800/60 px-2 py-0.5 rounded-lg">
                                    Subtotal: +{{ (float)($bultosEmpaque * $unidadesPorBulto) }} {{ $productoStockUnidad }}
                                </span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-400">
                            Indique cuántas cajas o bultos llegaron y cuánto contiene cada uno en total:
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-5">
                                <label class="text-[10px] font-semibold text-slate-300 block mb-1">Cantidad de Cajas / Bultos:</label>
                                <input type="number" step="1" min="1" wire:model.live="bultosEmpaque" placeholder="Ej: 5"
                                       class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white text-center font-bold focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div class="sm:col-span-1 text-center font-bold text-slate-500 text-sm hidden sm:block pb-2">
                                ×
                            </div>
                            <div class="sm:col-span-6">
                                <label class="text-[10px] font-semibold text-slate-300 block mb-1">Total que trae cada Caja/Bulto ({{ $productoStockUnidad }}):</label>
                                <input type="number" step="any" min="0.0001" wire:model.live="unidadesPorBulto" placeholder="Ej: 12, 20, 24..."
                                       class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-amber-300 text-center font-bold font-mono focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-800/60">
                            <span class="text-[11px] text-slate-400">
                                @if($bultosEmpaque > 0 && $unidadesPorBulto > 0)
                                    Cálculo: <strong class="text-white">{{ (float)$bultosEmpaque }} empaques</strong> × <strong class="text-amber-300">{{ (float)$unidadesPorBulto }} {{ $productoStockUnidad }}</strong> = <strong class="text-emerald-400">+{{ (float)($bultosEmpaque * $unidadesPorBulto) }} {{ $productoStockUnidad }}</strong>
                                @else
                                    Escriba la cantidad de empaques y el contenido total de cada uno.
                                @endif
                            </span>
                            <button type="button" wire:click="sumarBultosACantidad"
                                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-600/30 transition flex items-center space-x-1.5 cursor-pointer">
                                <span>➕</span>
                                <span>Añadir al Stock Llegado</span>
                            </button>
                        </div>
                    </div>

                    <!-- Nota o Motivo -->
                    <div>
                        <label class="block font-semibold text-slate-400 mb-1">Nota o Motivo (Opcional):</label>
                        <input type="text" wire:model="motivoSumaStock" placeholder="Ej: Factura de proveedor #9482, compra de contado..."
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="pt-3 border-t border-slate-800 flex justify-end space-x-3">
                    <button type="button" wire:click="$set('mostrarCalculadoraStock', false)"
                            class="px-4 py-2 bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold">
                        Cancelar
                    </button>
                    <button type="button" wire:click="procesarSumaStock"
                            class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold shadow-lg shadow-emerald-600/30 flex items-center space-x-2">
                        <span>✅</span>
                        <span>Confirmar y Guardar Nuevo Stock</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL GLOSARIO / LUPA EXPLICATIVA          -->
    <!-- ========================================== -->
    @if($mostrarModalGlosario)
        <div class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 border border-indigo-500/30 rounded-3xl p-6 w-full max-w-2xl shadow-2xl text-xs space-y-5 animate-in fade-in zoom-in-95 duration-200">
                <!-- Encabezado -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="p-2.5 bg-indigo-500/10 text-indigo-400 rounded-2xl text-xl">
                            🔍
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white">Guía de Términos del Sistema</h3>
                            <p class="text-[11px] text-slate-400">Explicación en palabras sencillas de cada concepto del negocio</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarGlosario" 
                            class="text-slate-400 hover:text-white text-lg font-bold p-1">&times;</button>
                </div>

                <!-- Botones para filtrar términos rápidamente -->
                <div class="flex flex-wrap gap-1.5 pb-2 border-b border-slate-800/80">
                    <button type="button" wire:click="$set('terminoGlosario', 'todos')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'todos' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Ver Todos
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'costo_cpp')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'costo_cpp' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Precio de Compra (Costo)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'margen')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'margen' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Ganancia Deseada (%)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'precio_base')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'precio_base' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Precio de Venta
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'unidad')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'unidad' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Cómo se Vende (Medida)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'iva')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'iva' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Impuesto IVA
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'stock')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'stock' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Cantidad Disponible (Stock)
                    </button>
                    <button type="button" wire:click="$set('terminoGlosario', 'kardex')"
                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $terminoGlosario == 'kardex' ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        Historial (Kárdex)
                    </button>
                </div>

                <!-- Lista de Explicaciones -->
                <div class="space-y-3.5 max-h-[60vh] overflow-y-auto pr-2">
                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'costo_cpp')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-emerald-500/20 text-emerald-400 font-bold rounded text-[11px]">PRECIO DE COMPRA AL PROVEEDOR (Costo CPP)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es la cantidad de dinero que tu negocio paga al proveedor por cada unidad de producto.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>¿Por qué se llama CPP?</strong> Significa <em>Costo Promedio Ponderado</em>. Si compraste 10 refrescos a $1.00 hoy y mañana compraste 10 a $1.20, el sistema calcula automáticamente que en promedio te costaron $1.10 cada uno, evitando pérdidas.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'margen')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-amber-500/20 text-amber-400 font-bold rounded text-[11px]">GANANCIA DESEADA (% MARGEN)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el porcentaje de beneficio o ganancia que quieres ganarle al producto sobre lo que te costó.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>Ejemplo:</strong> Si el producto te costó <strong>$10.00</strong> y pones <strong>30% de ganancia</strong>, el sistema sumará $3.00 y colocará automáticamente tu precio de venta en <strong>$13.00</strong>.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'precio_base')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-indigo-500/20 text-indigo-400 font-bold rounded text-[11px]">PRECIO DE VENTA AL CLIENTE (Precio Base)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el monto que le vas a cobrar al cliente en caja antes de agregarle el impuesto de ley (IVA).
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>¿Cómo funciona?</strong> Puedes dejar que el sistema lo calcule con tu ganancia deseada, o puedes escribirlo directamente si quieres poner un precio redondo (ej: $15.00). El sistema automáticamente ajustará tu porcentaje de ganancia.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'unidad')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-sky-500/20 text-sky-400 font-bold rounded text-[11px]">CÓMO SE VENDE (Unidad de Medida / Unidad Unitaria)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es la forma en que despachas o cobras la mercancía en el mostrador.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>Opciones:</strong>
                                <br>• <strong>UND / Pieza:</strong> Se vende por unidades enteras (ej: un cuaderno, una camisa, un repuesto).
                                <br>• <strong>KG / Kilo:</strong> Se pesa en balanza y admite decimales (ej: 1.350 kg de carne, queso, jamón).
                                <br>• <strong>LT / Litro:</strong> Se despacha por volumen (ej: aceites a granel, pinturas).
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'iva')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-purple-500/20 text-purple-400 font-bold rounded text-[11px]">IMPUESTO AL VALOR AGREGADO (Alícuota IVA)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el tributo obligatorio establecido por las leyes del SENIAT que se añade al precio final de venta.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                <strong>Valores legales en Venezuela:</strong>
                                <br>• <strong>General (16%):</strong> La mayoría de productos y servicios comerciales.
                                <br>• <strong>Exento (0%):</strong> Alimentos esenciales de la cesta básica (harina, leche, huevos), medicinas y libros.
                                <br>• <strong>Reducido (8%):</strong> Bienes y servicios con tasa especial según decreto oficial.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'stock')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-teal-500/20 text-teal-400 font-bold rounded text-[11px]">CANTIDAD DISPONIBLE (Stock / Existencias)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es el número de unidades físicas que tienes en tus anaqueles o almacenes listas para vender.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                Cada vez que realizas una venta en el Punto de Venta (POS), esta cantidad disminuye automáticamente. Con la <strong>Calculadora de Reposición (🧮)</strong> puedes sumarle inmediatamente cuando recibas pedidos de proveedores.
                            </p>
                        </div>
                    @endif

                    @if($terminoGlosario == 'todos' || $terminoGlosario == 'kardex')
                        <div class="p-3.5 bg-slate-950 rounded-2xl border border-slate-800 space-y-1.5">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 bg-rose-500/20 text-rose-400 font-bold rounded text-[11px]">HISTORIAL DE ENTRADAS Y SALIDAS (Kárdex de Inventario)</span>
                            </div>
                            <p class="text-slate-300 text-xs leading-relaxed">
                                <strong>¿Qué es?</strong> Es la bitácora o libro de registros que anota cada movimiento de mercancía: compras recibidas, ventas realizadas, devoluciones de clientes o ajustes por pérdida/conteo.
                            </p>
                            <p class="text-slate-400 text-[11px] leading-relaxed">
                                Te dice exactamente la fecha, hora, usuario responsable y motivo de por qué aumentó o disminuyó el inventario.
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Botón de Cerrar -->
                <div class="pt-3 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarGlosario"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-600/30">
                        Entendido / Cerrar Guía
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- ======================================================== -->
    <!-- MODAL DE CONSULTA DE STOCK MULTISUCURSAL                 -->
    <!-- ======================================================== -->
    @if($mostrarModalStockMultisucursal && $this->productoMultisucursal)
        @php
            $prodMulti = $this->productoMultisucursal;
            $sucursalesRed = $prodMulti->stockEnSucursales();
            $totalRed = $prodMulti->stockTotal;
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-slate-900 rounded-3xl shadow-2xl border border-slate-800 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                
                <!-- Encabezado del Modal -->
                <div class="bg-slate-950 px-6 py-4 border-b border-slate-800 flex justify-between items-center flex-shrink-0">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center font-bold text-lg">
                            🏢
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>Disponibilidad en Red de Sucursales</span>
                                <span class="px-2 py-0.5 rounded text-[10px] bg-indigo-950 text-indigo-300 border border-indigo-800 font-mono">
                                    Multisucursal
                                </span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Existencias discriminadas por cada sucursal o almacén de la empresa</p>
                        </div>
                    </div>
                    <button wire:click="cerrarModalStockMultisucursal" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                    <!-- Ficha del Producto -->
                    <div class="bg-slate-950 border border-slate-800 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-950 text-indigo-300 border border-indigo-800">
                                    {{ $prodMulti->codigo_interno }}
                                </span>
                                <span class="text-slate-400 text-[11px]">{{ $prodMulti->categoria->nombre ?? 'General' }}</span>
                            </div>
                            <h4 class="text-base font-bold text-white mt-1">{{ $prodMulti->nombre }}</h4>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-xs text-slate-400 block font-semibold">Stock Total en Red:</span>
                            <span class="text-xl font-mono font-black text-emerald-400">
                                {{ $totalRed }} {{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}
                            </span>
                        </div>
                    </div>

                    <!-- Lista de Sucursales y Cantidades -->
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold text-slate-300 uppercase tracking-wider block">
                            Detalle de Stock por Cada Sucursal:
                        </span>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse($sucursalesRed as $suc)
                                <div class="p-3.5 rounded-2xl border {{ $suc['cantidad_disponible'] > 0 ? 'bg-slate-950/80 border-slate-800' : 'bg-slate-950/40 border-slate-800/60 opacity-60' }} space-y-2">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <div class="flex items-center space-x-1.5">
                                                <span class="text-xs font-bold text-white">{{ $suc['nombre'] }}</span>
                                                @if($suc['es_principal'])
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-950 text-amber-300 border border-amber-800">Principal</span>
                                                @endif
                                            </div>
                                            <span class="text-[10px] text-slate-500 font-mono block">Cód: {{ $suc['codigo'] }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-lg font-black font-mono block {{ $suc['cantidad_disponible'] > 0 ? 'text-emerald-400' : 'text-slate-500' }}">
                                                {{ $suc['cantidad_disponible'] }}
                                            </span>
                                            <span class="text-[9px] text-slate-500 font-mono block">{{ $prodMulti->unidadMedida?->abreviatura ?? 'UND' }}</span>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-900 text-[11px] text-slate-400 space-y-0.5">
                                        @if(!empty($suc['ubicacion']) || !empty($suc['direccion']))
                                            <p class="truncate">📍 {{ $suc['direccion'] ?: $suc['ubicacion'] }}</p>
                                        @endif
                                        @if(!empty($suc['telefono']))
                                            <p class="text-indigo-400">📞 {{ $suc['telefono'] }}</p>
                                        @endif
                                    </div>

                                    <div class="pt-1 flex items-center justify-between text-[10px]">
                                        <span class="px-2 py-0.5 rounded-full font-bold {{ $suc['cantidad_disponible'] > 0 ? 'bg-emerald-950 text-emerald-300 border border-emerald-800' : 'bg-slate-900 text-slate-500 border border-slate-800' }}">
                                            {{ $suc['cantidad_disponible'] > 0 ? '✓ ' . $suc['cantidad_disponible'] . ' disponibles' : '✕ Sin existencia' }}
                                        </span>
                                        @if($suc['cantidad_reservada'] > 0)
                                            <span class="text-amber-400 font-mono">({{ $suc['cantidad_reservada'] }} reservadas)</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="sm:col-span-2 text-center py-6 text-slate-500 text-xs">
                                    No hay sucursales registradas en el sistema.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-950 border-t border-slate-800 flex justify-end">
                    <button type="button" wire:click="cerrarModalStockMultisucursal" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition">
                        Cerrar Consulta
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
