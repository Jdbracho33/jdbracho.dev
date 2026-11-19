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
    <x-barra-lateral moduloActivo="empresa" />

    <!-- Área Principal de Trabajo -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <header class="bg-slate-900 border-b border-slate-800 px-4 sm:px-6 pl-14 sm:pl-16 lg:pl-6 py-4 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-20 shadow-md">
            <div>
                <h1 class="text-lg font-bold text-white flex items-center space-x-2">
                    <span>🏢</span>
                    <span>Datos de la Empresa y Cumplimiento Fiscal SENIAT</span>
                </h1>
                <p class="text-xs text-slate-400">Parámetros tributarios (Providencia 00071, IGTF, RIF, membrete fiscal) y personalización del local</p>
            </div>

            <div class="flex items-center space-x-3">
                <!-- ¿Qué significa cada término? (Glosario Empresa & SENIAT) -->
                <x-boton-glosario modulo="empresa" />

                <button type="button" 
                        wire:click="guardar" 
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2">
                    <span>💾</span>
                    <span>GUARDAR CAMBIOS</span>
                </button>
            </div>
        </header>

        <main class="p-6 max-w-7xl mx-auto w-full space-y-6">
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- COLUMNA IZQUIERDA: FORMULARIO DE DATOS (7 cols) -->
                <form wire:submit="guardar" class="lg:col-span-7 space-y-6">
                    
                    <!-- BLOQUE 1: IDENTIFICACIÓN LEGAL Y COMERCIAL -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                        <h2 class="text-sm font-bold text-white flex items-center space-x-2 border-b border-slate-800 pb-3">
                            <span>📝</span>
                            <span>Identificación del Negocio</span>
                        </h2>

                        <div class="space-y-3.5 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">
                                    Razón Social / Nombre Legal (Según RIF): <span class="text-rose-400">*</span>
                                </label>
                                <input type="text" 
                                       wire:model.live="nombreRazonSocial" 
                                       placeholder="Ej: INVERSIONES Y COMERCIALIZADORA LOS ANDES C.A." 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2.5 text-xs text-white focus:ring-2 focus:ring-indigo-500 uppercase">
                                @error('nombreRazonSocial') <span class="text-rose-400 text-[11px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">
                                        Nombre Comercial del Local:
                                    </label>
                                    <input type="text" 
                                           wire:model.live="nombreComercial" 
                                           placeholder="Ej: Mini Market Los Andes" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">
                                        Número de RIF (J-, V-, G-, E-): <span class="text-rose-400">*</span>
                                    </label>
                                    <input type="text" 
                                           wire:model.live="identificacionFiscal" 
                                           placeholder="Ej: J-40123456-7" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-amber-400 font-mono font-bold focus:ring-2 focus:ring-indigo-500 uppercase">
                                    @error('identificacionFiscal') <span class="text-rose-400 text-[11px] block mt-1">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">
                                    Dueño / Propietario / Representante Legal:
                                </label>
                                <input type="text" 
                                       wire:model.live="propietarioRepresentante" 
                                       placeholder="Ej: Carlos Eduardo Mendoza" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 2: REGULACIÓN FISCAL SENIAT & IGTF -->
                    <div class="bg-gradient-to-br from-slate-900 to-indigo-950/40 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>⚖️</span>
                                <span>Parámetros Fiscales SENIAT & IGTF</span>
                            </h2>
                            <span class="text-[10px] text-indigo-400 font-mono font-bold uppercase tracking-wider">Normativa Tributaria</span>
                        </div>

                        <div class="space-y-3.5 text-xs">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Condición Tributaria ante el SENIAT:</label>
                                    <select wire:model.live="condicionSeniat" 
                                            class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                        <option value="Contribuyente Ordinario">Contribuyente Ordinario</option>
                                        <option value="Contribuyente Especial">Contribuyente Especial / Agente de Retención</option>
                                        <option value="Contribuyente Formal">Contribuyente Formal (Art. 8 Ley del IVA - Imprime leyenda obligatoria en facturas)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">N° Providencia de Facturación:</label>
                                    <input type="text" 
                                           wire:model.live="numeroProvidenciaSeniat" 
                                           placeholder="Ej: SNAT/2011/00071" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs font-mono text-white focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>

                            <!-- Interruptor IGTF Divisas -->
                            <div class="p-3 bg-slate-950 rounded-xl border border-slate-800 space-y-2">
                                <label class="flex items-center space-x-2.5 cursor-pointer">
                                    <input type="checkbox" wire:model.live="aplicaIgtfDivisas" class="rounded border-slate-700 text-indigo-600 focus:ring-indigo-500 bg-slate-900">
                                    <div>
                                        <span class="font-semibold text-white block">Aplica Percepción de IGTF en Pagos con Divisas (Ley IGTF)</span>
                                        <span class="text-[10px] text-slate-400 block">Exigido por el SENIAT a Contribuyentes Especiales para cobros en efectivo en moneda extranjera.</span>
                                    </div>
                                </label>

                                @if($aplicaIgtfDivisas)
                                    <div class="pt-2 border-t border-slate-800/80 flex items-center space-x-3">
                                        <span class="text-[11px] text-slate-300 font-semibold">Alícuota IGTF (%):</span>
                                        <input type="number" step="0.01" wire:model.live="porcentajeIgtf" class="w-20 bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-xs text-amber-400 font-mono font-bold text-right">
                                        <span class="text-[10px] text-slate-500">(Normalmente 3.00% según Gaceta Oficial N° 6.687 Extraordinario)</span>
                                    </div>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Imprenta Digital / Autorizada (Opcional):</label>
                                    <input type="text" 
                                           wire:model.live="datosImprentaAutorizada" 
                                           placeholder="Ej: Imprenta Grafisegur C.A. - RIF J-31234567-8" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Rango de N° de Control Asignado:</label>
                                    <input type="text" 
                                           wire:model.live="rangoControlAsignado" 
                                           placeholder="Ej: Desde 00-00000001 hasta 00-00050000" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs font-mono text-white focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 2.1: MODO DE OPERACIÓN Y RUBRO (COMERCIO / RESTAURANTE / HÍBRIDO) -->
                    <div class="bg-gradient-to-br from-slate-900 to-amber-950/30 border border-amber-900/30 rounded-2xl p-5 shadow-lg space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>🍽️</span>
                                <span>Rubro del Negocio y Modo Gastronómico</span>
                            </h2>
                            <span class="text-[10px] text-amber-400 font-mono font-bold uppercase tracking-wider">Módulo Dinámico</span>
                        </div>

                        <div class="space-y-4 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-2">Modo Operativo del Sistema:</label>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition {{ $modoOperacion === 'COMERCIO' ? 'bg-indigo-950/60 border-indigo-500 text-white shadow-md shadow-indigo-900/20' : 'bg-slate-950/70 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="font-bold text-xs flex items-center space-x-1.5">
                                                <span>🏬</span>
                                                <span>Comercio Puro</span>
                                            </span>
                                            <input type="radio" value="COMERCIO" wire:model.live="modoOperacion" class="text-indigo-600 bg-slate-900">
                                        </div>
                                        <span class="text-[10px] leading-relaxed text-slate-400">Mini Market, Ferretería, Tienda Retail. Oculta mesas y comandas.</span>
                                    </label>

                                    <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition {{ $modoOperacion === 'RESTAURANTE' ? 'bg-amber-950/60 border-amber-500 text-white shadow-md shadow-amber-900/20' : 'bg-slate-950/70 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="font-bold text-xs flex items-center space-x-1.5">
                                                <span>🍴</span>
                                                <span>Restaurante</span>
                                            </span>
                                            <input type="radio" value="RESTAURANTE" wire:model.live="modoOperacion" class="text-amber-500 bg-slate-900">
                                        </div>
                                        <span class="text-[10px] leading-relaxed text-slate-400">Salón con mapa de mesas, comanderas táctiles, escandallos y monitor KDS.</span>
                                    </label>

                                    <label class="flex flex-col p-3 rounded-xl border cursor-pointer transition {{ $modoOperacion === 'HIBRIDO' ? 'bg-emerald-950/60 border-emerald-500 text-white shadow-md shadow-emerald-900/20' : 'bg-slate-950/70 border-slate-800 text-slate-400 hover:border-slate-700' }}">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="font-bold text-xs flex items-center space-x-1.5">
                                                <span>☕</span>
                                                <span>Híbrido</span>
                                            </span>
                                            <input type="radio" value="HIBRIDO" wire:model.live="modoOperacion" class="text-emerald-500 bg-slate-900">
                                        </div>
                                        <span class="text-[10px] leading-relaxed text-slate-400">Panaderías, Bodegones con Barra, Cafeterías. POS Rápido + Comandas.</span>
                                    </label>
                                </div>
                            </div>

                            @if($modoOperacion !== 'COMERCIO')
                                <div class="p-3.5 bg-slate-950 rounded-xl border border-amber-900/30 space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <div>
                                            <label class="block font-semibold text-slate-300 mb-1">Porcentaje de Servicio / Propina Sugerida (%):</label>
                                            <input type="number" step="0.5" wire:model.live="porcentajeServicio" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs font-mono font-bold text-amber-400">
                                        </div>

                                        <div class="flex flex-col justify-end space-y-2">
                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                <input type="checkbox" wire:model.live="cobrarServicioPorDefecto" class="rounded border-slate-700 text-amber-500 bg-slate-900">
                                                <span class="text-xs text-slate-300 font-medium">Calcular servicio por defecto en la precuenta</span>
                                            </label>

                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                <input type="checkbox" wire:model.live="imprimirComandaCocina" class="rounded border-slate-700 text-amber-500 bg-slate-900">
                                                <span class="text-xs text-slate-300 font-medium">Imprimir ticket de comanda al enviar a cocina/barra</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- BLOQUE 3: LOGOTIPO DEL LOCAL -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                                <span>🖼️</span>
                                <span>Logotipo del Negocio</span>
                            </h2>
                            <span class="text-[11px] text-slate-400">Aparecerá en facturas y membretes</span>
                        </div>

                        <div class="space-y-4 text-xs">
                            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 bg-slate-950 rounded-xl border border-slate-800">
                                <div class="w-24 h-24 rounded-2xl bg-slate-900 border-2 border-dashed border-slate-700 flex items-center justify-center overflow-hidden flex-shrink-0 relative">
                                    @if($logo)
                                        <img src="{{ $logo->temporaryUrl() }}" alt="Nuevo Logo" class="max-w-full max-h-full object-contain p-1">
                                    @elseif($logoActualUrl)
                                        <img src="{{ $logoActualUrl }}" alt="Logo Actual" class="max-w-full max-h-full object-contain p-1">
                                    @else
                                        <div class="text-center text-slate-600">
                                            <span class="text-2xl block">🏪</span>
                                            <span class="text-[9px] block">Sin Logo</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="space-y-2 flex-1">
                                    <label class="block font-semibold text-slate-300">
                                        Subir / Cambiar Archivo de Imagen:
                                    </label>
                                    <input type="file" 
                                           wire:model="logo" 
                                           accept="image/png, image/jpeg, image/jpg, image/webp" 
                                           class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-500 cursor-pointer">
                                    <span class="text-[10px] text-slate-500 block">Formatos recomendados: PNG o JPG transparentes/blancos (Máx. 2MB).</span>
                                    @error('logo') <span class="text-rose-400 text-[11px] block">{{ $message }}</span> @enderror

                                    @if($logoActualUrl || $logo)
                                        <button type="button" 
                                                wire:click="eliminarLogo" 
                                                wire:confirm="¿Seguro que desea eliminar el logo actual?"
                                                class="text-[11px] text-rose-400 hover:text-rose-300 font-semibold flex items-center space-x-1 pt-1">
                                            <span>🗑️</span>
                                            <span>Quitar Logotipo</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 4: UBICACIÓN Y CONTACTO -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                        <h2 class="text-sm font-bold text-white flex items-center space-x-2 border-b border-slate-800 pb-3">
                            <span>📍</span>
                            <span>Ubicación y Canales de Contacto</span>
                        </h2>

                        <div class="space-y-3.5 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">
                                    Dirección Física / Domicilio Fiscal:
                                </label>
                                <textarea wire:model.live="direccion" 
                                          rows="2" 
                                          placeholder="Ej: Av. Principal con Calle Comercio, Edif. Torre Central, Nivel PB, Local 1-A" 
                                          class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Ciudad / Estado:</label>
                                    <input type="text" 
                                           wire:model.live="ciudad" 
                                           placeholder="Ej: Caracas, Venezuela" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Teléfono Principal:</label>
                                    <input type="text" 
                                           wire:model.live="telefonoPrincipal" 
                                           placeholder="Ej: (0212) 555-1234" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                </div>

                                <div>
                                    <label class="block font-semibold text-slate-300 mb-1">Teléfono / WhatsApp:</label>
                                    <input type="text" 
                                           wire:model.live="telefonoSecundario" 
                                           placeholder="Ej: (0414) 123-4567" 
                                           class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Correo Electrónico:</label>
                                <input type="email" 
                                       wire:model.live="email" 
                                       placeholder="Ej: ventas@tunegocio.com" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                    </div>

                    <!-- BLOQUE 5: SLOGAN Y PIE DE FACTURA -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg space-y-4">
                        <h2 class="text-sm font-bold text-white flex items-center space-x-2 border-b border-slate-800 pb-3">
                            <span>🧾</span>
                            <span>Lemas y Pie Legal de Factura / Ticket</span>
                        </h2>

                        <div class="space-y-3.5 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Lema Comercial / Slogan:</label>
                                <input type="text" 
                                       wire:model.live="slogan" 
                                       placeholder="Ej: Calidad, Variedad y Mejor Precio Garantizado" 
                                       class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-300 mb-1">Leyenda Legal al Pie de Factura:</label>
                                <textarea wire:model.live="pieFactura" 
                                          rows="2" 
                                          placeholder="Ej: Documento emitido conforme a las Providencias Administrativas del SENIAT. Conserve su factura para cualquier reclamo." 
                                          class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-white focus:ring-2 focus:ring-indigo-500"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" 
                                class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2">
                            <span>💾</span>
                            <span>GUARDAR Y ACTUALIZAR DATOS FISCALES</span>
                        </button>
                    </div>

                </form>

                <!-- COLUMNA DERECHA: VISTA PREVIA EN VIVO DE FACTURA SENIAT (5 cols) -->
                <div class="lg:col-span-5 space-y-4 sticky top-24">
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-xl">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-2 mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400 flex items-center space-x-1.5">
                                <span>⚖️</span>
                                <span>Vista Previa del Documento Fiscal SENIAT</span>
                            </span>
                            <span class="text-[10px] text-slate-500">Conforme Providencia 00071</span>
                        </div>

                        <!-- Hoja de papel simulada -->
                        <div class="bg-white text-slate-900 rounded-xl p-5 shadow-2xl border border-slate-200 text-xs font-sans space-y-3.5">
                            
                            <!-- Membrete con Logo y Datos SENIAT -->
                            <div class="text-center pb-3 border-b border-slate-300">
                                @if($logo)
                                    <div class="mb-2 flex justify-center">
                                        <img src="{{ $logo->temporaryUrl() }}" alt="Logo" class="h-14 max-w-[180px] object-contain">
                                    </div>
                                @elseif($logoActualUrl)
                                    <div class="mb-2 flex justify-center">
                                        <img src="{{ $logoActualUrl }}" alt="Logo Actual" class="h-14 max-w-[180px] object-contain">
                                    </div>
                                @endif

                                <h3 class="text-xs font-black tracking-wider uppercase text-slate-900 leading-snug">
                                    {{ $nombreRazonSocial ?: 'NOMBRE DE LA EMPRESA' }}
                                </h3>

                                @if($nombreComercial)
                                    <p class="text-[11px] font-bold text-indigo-700">"{{ $nombreComercial }}"</p>
                                @endif

                                <p class="text-[10px] font-bold text-slate-800 mt-0.5">
                                    RIF: <span class="font-mono">{{ $identificacionFiscal ?: 'J-00000000-0' }}</span>
                                    &bull; <span class="text-indigo-900 font-semibold">{{ $condicionSeniat }}</span>
                                </p>

                                @if(str_contains(strtolower($condicionSeniat ?? ''), 'formal'))
                                    <div class="mt-1 py-0.5 px-2 bg-amber-50 border border-amber-300 rounded text-amber-900 font-bold text-[9px] tracking-wide uppercase inline-block">
                                        CONTRIBUYENTE FORMAL DEL IVA - NO SUJETO AL COBRO NI RETENCIÓN DEL IMPUESTO AL VALOR AGREGADO (ART. 8 LEY DEL IVA)
                                    </div>
                                @endif

                                @if($propietarioRepresentante)
                                    <p class="text-[9px] text-slate-600">Representante: {{ $propietarioRepresentante }}</p>
                                @endif

                                <p class="text-[9px] text-slate-600 mt-0.5 leading-tight">
                                    {{ $direccion ?: 'Domicilio Fiscal del Establecimiento' }}
                                    @if($ciudad) &bull; {{ $ciudad }} @endif
                                </p>

                                @if($telefonoPrincipal || $telefonoSecundario)
                                    <p class="text-[9px] text-slate-600 mt-0.5">
                                        Teléfonos: {{ $telefonoPrincipal }} {{ $telefonoSecundario ? '/ ' . $telefonoSecundario : '' }}
                                    </p>
                                @endif

                                @if($slogan)
                                    <p class="text-[9px] italic text-slate-500 font-medium mt-1">"{{ $slogan }}"</p>
                                @endif
                            </div>

                            <!-- Cabecera de Factura y Control Fiscal -->
                            <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 text-[10px] space-y-1">
                                <div class="flex justify-between font-bold text-slate-900">
                                    <span>FACTURA FISCAL N°: <span class="font-mono text-indigo-700">FAC-00000001</span></span>
                                    <span>N° CONTROL: <span class="font-mono text-slate-800">00-00000001</span></span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>FECHA: {{ date('d/m/Y h:i A') }}</span>
                                    <span>CONDICIÓN: CONTADO</span>
                                </div>
                                <div class="pt-1 border-t border-slate-200/80 flex justify-between text-slate-700">
                                    <span>CLIENTE: CLIENTE GENERAL MOSTRADOR</span>
                                    <span>RIF/C.I.: V-00000000</span>
                                </div>
                            </div>

                            <!-- Renglones de Factura con Alícuotas Fiscales (E, G, R) -->
                            <table class="w-full text-[9px] border-collapse">
                                <thead class="border-b border-slate-300 font-bold text-slate-700 text-left">
                                    <tr>
                                        <th class="py-1">Cant.</th>
                                        <th class="py-1">Descripción</th>
                                        <th class="py-1 text-center">Alíc.</th>
                                        <th class="py-1 text-right">P. Unit</th>
                                        <th class="py-1 text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-600">
                                    <tr>
                                        <td class="py-1">1.00</td>
                                        <td class="py-1">Artículo Gravado General</td>
                                        <td class="py-1 text-center font-bold text-indigo-700">(G) 16%</td>
                                        <td class="py-1 text-right font-mono">100.00 Bs.</td>
                                        <td class="py-1 text-right font-mono font-bold">100.00 Bs.</td>
                                    </tr>
                                    <tr>
                                        <td class="py-1">1.00</td>
                                        <td class="py-1">Alimento de Canasta Básica</td>
                                        <td class="py-1 text-center font-bold text-emerald-700">(E) 0%</td>
                                        <td class="py-1 text-right font-mono">50.00 Bs.</td>
                                        <td class="py-1 text-right font-mono font-bold">50.00 Bs.</td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Desglose de Bases Imponibles Fiscales SENIAT -->
                            <div class="border-t border-slate-200 pt-2 text-[9px] space-y-0.5 text-slate-600">
                                <div class="flex justify-between">
                                    <span>Total Ventas Exentas (E):</span>
                                    <span class="font-mono">50.00 Bs.</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Base Imponible General (16%):</span>
                                    <span class="font-mono">100.00 Bs.</span>
                                </div>
                                <div class="flex justify-between font-bold text-slate-800">
                                    <span>IVA General (16%):</span>
                                    <span class="font-mono">16.00 Bs.</span>
                                </div>
                                @if($aplicaIgtfDivisas)
                                    <div class="flex justify-between font-bold text-amber-800 bg-amber-50 px-1 py-0.5 rounded">
                                        <span>Percepción IGTF Divisas ({{ number_format($porcentajeIgtf, 2) }}%):</span>
                                        <span class="font-mono">3.00 Bs.</span>
                                    </div>
                                @endif
                                <div class="border-t border-slate-300 pt-1 flex justify-between items-baseline font-black text-slate-900 text-xs">
                                    <span>TOTAL GENERAL A PAGAR:</span>
                                    <span class="text-sm text-indigo-800 font-mono">166.00 Bs.</span>
                                </div>
                                <div class="flex justify-between text-[9px] text-slate-500 pt-0.5 font-mono">
                                    <span>TASA OFICIAL BCV: 1 USD = 45.50 Bs.</span>
                                    <span>EQUI. REF: $3.65 USD</span>
                                </div>
                            </div>

                            <!-- Pie Legal Fiscal SENIAT -->
                            <div class="pt-2 border-t border-slate-200 text-center text-[8px] text-slate-500 space-y-0.5 leading-tight">
                                <p class="font-bold text-slate-700">DOCUMENTO EMITIDO CONFORME A LA PROVIDENCIA ADMINISTRATIVA N° {{ $numeroProvidenciaSeniat ?: 'SNAT/2011/00071' }}</p>
                                @if($datosImprentaAutorizada)
                                    <p>{{ $datosImprentaAutorizada }}</p>
                                @endif
                                @if($rangoControlAsignado)
                                    <p>{{ $rangoControlAsignado }}</p>
                                @endif
                                <p>{{ $pieFactura ?: 'Conserve esta factura para cualquier reclamo o garantía legal.' }}</p>
                                <p class="font-bold text-slate-400 mt-0.5">ORIGINAL: CLIENTE &bull; COPIA: CONTABILIDAD</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>
