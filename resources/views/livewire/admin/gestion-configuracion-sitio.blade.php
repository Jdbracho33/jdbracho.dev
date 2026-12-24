<form wire:submit="guardar" class="space-y-6">
    {{-- Identidad de Marca --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Identidad de Marca, Logos e Ícono de Pestaña (Favicon)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Personaliza nombre comercial, eslogan, biografía, logo de la página, ícono de pestaña del navegador (Chrome, Brave, Edge, Firefox) y color primario.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()?->esSuperAdminActivo())
                    <a href="{{ route('admin.cursos', ['pestana' => 'certificados']) }}"
                       class="px-4 py-2.5 rounded-xl border border-violet-300 dark:border-violet-700 bg-violet-50 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 text-xs font-bold hover:bg-violet-100 dark:hover:bg-violet-500/25 transition">
                        Vista previa Certificados
                    </a>
                @endif
                @if($puedeEditar)
                    <button type="submit" wire:loading.attr="disabled" wire:target="guardar,archivoLogoClaro,archivoLogoOscuro,archivoFavicon,archivoSeoImagenOg"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <span wire:loading.remove wire:target="guardar,archivoLogoClaro,archivoLogoOscuro,archivoFavicon,archivoSeoImagenOg">Guardar configuración</span>
                        <span wire:loading wire:target="guardar,archivoLogoClaro,archivoLogoOscuro,archivoFavicon,archivoSeoImagenOg">Guardando...</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nombre de marca</label>
                <input type="text" wire:model="nombre_marca" @disabled(! $puedeEditar)
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                @error('nombre_marca') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Color primario (HEX)</label>
                <div class="flex items-center gap-2">
                    <input type="color" wire:model="color_primario" @disabled(! $puedeEditar) class="h-9 w-12 rounded-lg border border-slate-200 dark:border-slate-800 bg-transparent">
                    <input type="text" wire:model="color_primario" @disabled(! $puedeEditar) class="flex-1 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                </div>
                @error('color_primario') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Eslogan principal</label>
                <input type="text" wire:model="eslogan" @disabled(! $puedeEditar)
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                @error('eslogan') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Descripción corta</label>
                <textarea rows="2" wire:model="descripcion_corta" @disabled(! $puedeEditar)
                          class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white"></textarea>
                @error('descripcion_corta') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Biografía profesional / autor</label>
                <textarea rows="3" wire:model="biografia_autor" @disabled(! $puedeEditar)
                          class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white"></textarea>
                @error('biografia_autor') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 grid grid-cols-1 lg:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                {{-- Logo Principal (Modo Claro) --}}
                <div class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">Logo de la página (Principal / Claro)</label>
                        @if($puedeEditar && $logoClaroActual)
                            <button type="button" wire:click="eliminarImagenMarca('logo_claro')" wire:confirm="¿Quitar el logo principal?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar</button>
                        @endif
                    </div>
                    <div class="h-16 rounded-xl border border-slate-200 dark:border-slate-800 bg-white flex items-center justify-center p-2">
                        @if($archivoLogoClaro && method_exists($archivoLogoClaro, 'isPreviewable') && $archivoLogoClaro->isPreviewable())
                            <img src="{{ $archivoLogoClaro->temporaryUrl() }}" alt="Vista previa logo claro" class="max-h-12 object-contain">
                        @elseif($logoClaroActual)
                            <img src="{{ $logoClaroActual }}" alt="Logo claro" loading="lazy" class="max-h-12 object-contain">
                        @else
                            <span class="text-[11px] text-slate-400">Sin logo cargado (usa iniciales)</span>
                        @endif
                    </div>
                    <input type="file" wire:model="archivoLogoClaro" accept="image/png,image/jpeg,image/webp,image/gif" @disabled(! $puedeEditar) class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-500/20 file:text-indigo-700 dark:file:text-indigo-300">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Aparece en la barra superior, pie de página, panel y certificados. PNG, JPG, WEBP o GIF (máx. 2 MB).</p>
                    @error('archivoLogoClaro') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                {{-- Logo Modo Oscuro --}}
                <div class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">Logo Modo Oscuro (opcional)</label>
                        @if($puedeEditar && $logoOscuroActual)
                            <button type="button" wire:click="eliminarImagenMarca('logo_oscuro')" wire:confirm="¿Quitar el logo oscuro?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar</button>
                        @endif
                    </div>
                    <div class="h-16 rounded-xl border border-slate-700 bg-slate-900 flex items-center justify-center p-2">
                        @if($archivoLogoOscuro && method_exists($archivoLogoOscuro, 'isPreviewable') && $archivoLogoOscuro->isPreviewable())
                            <img src="{{ $archivoLogoOscuro->temporaryUrl() }}" alt="Vista previa logo oscuro" class="max-h-12 object-contain">
                        @elseif($logoOscuroActual)
                            <img src="{{ $logoOscuroActual }}" alt="Logo oscuro" loading="lazy" class="max-h-12 object-contain">
                        @elseif($logoClaroActual)
                            <img src="{{ $logoClaroActual }}" alt="Heredado de logo claro" loading="lazy" class="max-h-12 object-contain opacity-75">
                        @else
                            <span class="text-[11px] text-slate-400">Si se omite, usa el logo principal</span>
                        @endif
                    </div>
                    <input type="file" wire:model="archivoLogoOscuro" accept="image/png,image/jpeg,image/webp,image/gif" @disabled(! $puedeEditar) class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-500/20 file:text-indigo-700 dark:file:text-indigo-300">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Versión clara para fondos oscuros. PNG transparente recomendado (máx. 2 MB).</p>
                    @error('archivoLogoOscuro') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                {{-- Favicon / Ícono de Pestaña del Navegador (Chrome, Brave, Edge, Firefox) --}}
                <div class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-indigo-200/80 dark:border-indigo-900/60 p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">Ícono de pestaña (Favicon)</label>
                        @if($puedeEditar && $faviconActual)
                            <button type="button" wire:click="eliminarImagenMarca('favicon')" wire:confirm="¿Quitar el ícono de pestaña?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar</button>
                        @endif
                    </div>
                    {{-- Vista previa simulada de pestaña de Google Chrome / Brave --}}
                    <div class="h-16 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-200/70 dark:bg-slate-900 px-3 flex items-end">
                        <div class="w-full max-w-[220px] rounded-t-lg bg-white dark:bg-slate-800 border-t border-x border-slate-300 dark:border-slate-700 px-2.5 py-2 flex items-center gap-2 shadow-xs">
                            @php
                                $previewFav = ($archivoFavicon && method_exists($archivoFavicon, 'isPreviewable') && $archivoFavicon->isPreviewable())
                                    ? $archivoFavicon->temporaryUrl()
                                    : $faviconActual;
                            @endphp
                            @if($previewFav)
                                <img src="{{ $previewFav }}" alt="Favicon" class="w-4 h-4 rounded-xs object-contain shrink-0">
                            @else
                                <span class="w-4 h-4 rounded-xs bg-indigo-600 text-white text-[8px] font-black flex items-center justify-center shrink-0">
                                    {{ mb_strtoupper(mb_substr($nombre_marca ?: 'P', 0, 1)) }}
                                </span>
                            @endif
                            <span class="text-[11px] font-semibold text-slate-700 dark:text-slate-200 truncate">{{ $nombre_marca ?: 'Mi Plataforma' }}</span>
                            <span class="ml-auto text-[10px] text-slate-400">×</span>
                        </div>
                    </div>
                    <input type="file" wire:model="archivoFavicon" accept=".png,.ico,.webp,.jpg,.jpeg,.gif,image/png,image/x-icon,image/vnd.microsoft.icon,image/webp,image/jpeg,image/gif" @disabled(! $puedeEditar) class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 dark:file:bg-emerald-500/20 file:text-emerald-700 dark:file:text-emerald-300">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Aparece en la pestaña de Google Chrome, Brave, Edge, Firefox y marcadores. PNG o ICO cuadrado 64×64 / 128×128 px (máx. 1 MB).</p>
                    @error('archivoFavicon') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Contacto, Redes Sociales y Referencia USD/Bs. --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Contacto y Redes Sociales</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Agrega, personaliza, reordena o elimina los medios de contacto y redes que aparecerán en el sitio.</p>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                    {{ count($contactosRedes) }} / 30
                </span>
            </div>

            @if($puedeEditar)
                <div class="rounded-xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[11px] text-slate-600 dark:text-slate-400">
                        Escribe manualmente el nombre y el correo, número o enlace que desees.
                    </span>
                    <button type="button"
                            wire:click="agregarContactoRed"
                            wire:loading.attr="disabled"
                            wire:target="agregarContactoRed"
                            class="shrink-0 px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold transition cursor-pointer disabled:opacity-60">
                        + Agregar contacto o red
                    </button>
                </div>
            @endif

            @error('contactosRedes') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror

            <div class="space-y-2.5 max-h-[28rem] overflow-y-auto pr-1">
                @forelse($contactosRedes as $idx => $item)
                    <div wire:key="contacto-red-{{ $item['id'] ?? $idx }}"
                         class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-3 space-y-2 text-xs">
                        <div>
                            <label for="cr_etiqueta_{{ $idx }}" class="sr-only">Nombre o etiqueta</label>
                            <input id="cr_etiqueta_{{ $idx }}"
                                   type="text"
                                   wire:model="contactosRedes.{{ $idx }}.etiqueta"
                                   @disabled(! $puedeEditar)
                                   placeholder="Nombre / Etiqueta (ej. WhatsApp, Correo, GitHub, Teléfono)"
                                   class="w-full px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-semibold">
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <label for="cr_valor_{{ $idx }}" class="sr-only">Dato o enlace</label>
                            <input id="cr_valor_{{ $idx }}"
                                   type="text"
                                   wire:model="contactosRedes.{{ $idx }}.valor"
                                   @disabled(! $puedeEditar)
                                   placeholder="correo@ejemplo.com, +584120000000 o https://..."
                                   class="flex-1 min-w-0 px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 font-mono text-[11px]">

                            @if($puedeEditar)
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button"
                                            wire:click="moverContactoRed({{ $idx }}, 'arriba')"
                                            @disabled($idx === 0)
                                            aria-label="Subir elemento"
                                            class="px-2 py-1.5 rounded-lg bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold disabled:opacity-40 cursor-pointer">↑</button>
                                    <button type="button"
                                            wire:click="moverContactoRed({{ $idx }}, 'abajo')"
                                            @disabled($idx === count($contactosRedes) - 1)
                                            aria-label="Bajar elemento"
                                            class="px-2 py-1.5 rounded-lg bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold disabled:opacity-40 cursor-pointer">↓</button>
                                    <button type="button"
                                            wire:click="eliminarContactoRed({{ $idx }})"
                                            aria-label="Quitar elemento"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white font-bold transition cursor-pointer">Quitar</button>
                                </div>
                            @endif
                        </div>

                        @error("contactosRedes.{$idx}.etiqueta") <p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        @error("contactosRedes.{$idx}.valor") <p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Sin medios agregados. Pulsa <strong>+ Agregar contacto o red</strong> para crear tu lista manualmente.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Referencia Cambiaria (USD / Bs.) y SEO</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label for="cfg_tasa_bs" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Tasa referencial en Bs.</label>
                    <input id="cfg_tasa_bs" type="number" step="0.0001" wire:model="tasa_referencia_bs" @disabled(! $puedeEditar) class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                    @error('tasa_referencia_bs') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="cfg_moneda_ref" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Moneda base comercial</label>
                    <select id="cfg_moneda_ref" wire:model="moneda_referencia" @disabled(! $puedeEditar) class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                    </select>
                    @error('moneda_referencia') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Actualización automática vía API BCV --}}
            <div class="rounded-xl bg-emerald-50/50 dark:bg-emerald-950/15 border border-emerald-200/80 dark:border-emerald-900/50 p-3.5 space-y-3 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-extrabold text-emerald-900 dark:text-emerald-200">API para actualización automática (Tasa BCV)</p>
                    @if($bcvUltimaActualizacion)
                        <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">Última: {{ $bcvUltimaActualizacion }}</span>
                    @endif
                </div>

                <label class="inline-flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" wire:model="bcv_auto_habilitado" class="rounded text-emerald-600" @disabled(! $puedeEditar)>
                    <span>Actualizar automáticamente el dólar con la tasa BCV</span>
                </label>

                <div class="space-y-1">
                    <label for="cfg_bcv_url" class="block font-bold text-slate-700 dark:text-slate-300">URL de la API BCV</label>
                    <input id="cfg_bcv_url"
                           type="url"
                           wire:model="bcv_api_url"
                           @disabled(! $puedeEditar)
                           placeholder="https://ve.dolarapi.com/v1/dolares/oficial"
                           class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono text-[11px]">
                    @error('bcv_api_url') <p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label for="cfg_bcv_ruta" class="block font-bold text-slate-700 dark:text-slate-300">Ruta JSON (opcional)</label>
                        <input id="cfg_bcv_ruta"
                               type="text"
                               wire:model="bcv_api_ruta_json"
                               @disabled(! $puedeEditar)
                               placeholder="Auto (ej. promedio o monitors.bcv.price)"
                               class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono text-[11px]">
                        @error('bcv_api_ruta_json') <p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1">
                        <label for="cfg_bcv_intervalo" class="block font-bold text-slate-700 dark:text-slate-300">Frecuencia automática</label>
                        <select id="cfg_bcv_intervalo" wire:model="bcv_intervalo_minutos" @disabled(! $puedeEditar)
                                class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            <option value="15">Cada 15 minutos</option>
                            <option value="30">Cada 30 minutos</option>
                            <option value="60">Cada 1 hora</option>
                            <option value="180">Cada 3 horas</option>
                            <option value="360">Cada 6 horas</option>
                            <option value="720">Cada 12 horas</option>
                            <option value="1440">Cada 24 horas</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <label for="cfg_bcv_token" class="block font-bold text-slate-700 dark:text-slate-300">
                            Token / API Key (opcional) {{ $tieneBcvApiToken ? '— guardado cifrado' : '' }}
                        </label>
                        @if($puedeEditar && $tieneBcvApiToken)
                            <button type="button" wire:click="limpiarBcvApiToken" wire:confirm="¿Eliminar el token guardado de la API BCV?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                Quitar
                            </button>
                        @endif
                    </div>
                    <input id="cfg_bcv_token"
                           type="password"
                           wire:model="bcv_api_token_nuevo"
                           autocomplete="new-password"
                           @disabled(! $puedeEditar)
                           placeholder="{{ $tieneBcvApiToken ? '•••••••••••• (cifrado en BD)' : 'Solo si tu API requiere Bearer token' }}"
                           class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono text-[11px]">
                    @error('bcv_api_token_nuevo') <p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                @if($puedeEditar)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button"
                                wire:click="actualizarTasaBcvAhora"
                                wire:loading.attr="disabled"
                                wire:target="actualizarTasaBcvAhora"
                                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                            <span wire:loading.remove wire:target="actualizarTasaBcvAhora">Actualizar tasa ahora</span>
                            <span wire:loading wire:target="actualizarTasaBcvAhora">Consultando API...</span>
                        </button>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">
                            Se ejecuta automáticamente vía <code>schedule:work</code>.
                        </span>
                    </div>
                @endif

                @if($resultadoBcvMensaje)
                    <div class="rounded-lg p-2.5 text-[11px] font-semibold border {{ $resultadoBcvTipo === 'success' ? 'bg-emerald-100/70 dark:bg-emerald-950/40 border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200' : ($resultadoBcvTipo === 'warning' ? 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200' : 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200') }}">
                        {{ $resultadoBcvMensaje }}
                    </div>
                @elseif($bcvUltimoEstado)
                    <p class="text-[11px] text-slate-600 dark:text-slate-400">Estado: {{ $bcvUltimoEstado }}</p>
                @endif
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Título SEO por defecto</label>
                <input type="text" wire:model="seo_titulo_defecto" @disabled(! $puedeEditar) class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                @error('seo_titulo_defecto') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Meta descripción SEO por defecto</label>
                <textarea rows="2" wire:model="seo_descripcion_defecto" @disabled(! $puedeEditar) class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white"></textarea>
                @error('seo_descripcion_defecto') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-3.5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Imagen Open Graph por defecto (redes sociales)</label>
                    @if($puedeEditar && $seoImagenOgActual)
                        <button type="button" wire:click="eliminarImagenMarca('seo_imagen_og')" wire:confirm="¿Quitar la imagen Open Graph por defecto?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar</button>
                    @endif
                </div>
                @if($archivoSeoImagenOg && method_exists($archivoSeoImagenOg, 'isPreviewable') && $archivoSeoImagenOg->isPreviewable())
                    <img src="{{ $archivoSeoImagenOg->temporaryUrl() }}" alt="Vista previa Open Graph" class="max-h-24 rounded-lg border border-slate-200 dark:border-slate-800 object-cover">
                @elseif($seoImagenOgActual)
                    <img src="{{ $seoImagenOgActual }}" alt="Imagen Open Graph actual" loading="lazy" class="max-h-24 rounded-lg border border-slate-200 dark:border-slate-800 object-cover">
                @endif
                <input type="file" wire:model="archivoSeoImagenOg" accept="image/png,image/jpeg,image/webp" @disabled(! $puedeEditar) class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-500/20 file:text-indigo-700 dark:file:text-indigo-300">
                <p class="text-[10px] text-slate-500 dark:text-slate-400">Recomendado 1200×630 px en PNG, JPG o WEBP (máx. 3 MB).</p>
                @error('archivoSeoImagenOg') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-2 pt-1">
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" wire:model="mostrar_referencia_bs" @disabled(! $puedeEditar) class="rounded border-slate-300 text-indigo-600">
                    <span>Mostrar referencia cambiaria USD/Bs. en el sitio público</span>
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" wire:model="registro_publico_habilitado" @disabled(! $puedeEditar) class="rounded border-slate-300 text-indigo-600">
                    <span>Permitir registro público de nuevos estudiantes / clientes</span>
                </label>
                <div class="pt-2 mt-1 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <span class="block text-[11px] font-black uppercase tracking-wider text-slate-500">Comentarios de la Plataforma</span>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="comentarios_habilitados_global" @disabled(! $puedeEditar) class="rounded border-slate-300 text-emerald-600">
                        <span>Habilitar comentarios en Blog, Portafolio, Programas, Canal y Academia</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="comentarios_autoaprobados" @disabled(! $puedeEditar) class="rounded border-slate-300 text-indigo-600">
                        <span>Aprobar automáticamente todos los comentarios (recomendado — puedes desactivar o eliminar cualquiera cuando desees)</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    {{-- Apartado Exclusivo de Super Administrador: Correo Remitente y Envío de Mensajes a Usuarios --}}
    @if($esSuperAdmin)
        <div class="rounded-2xl bg-white dark:bg-slate-900 border-2 border-violet-200 dark:border-violet-900/60 p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Correo de Envío de Mensajes a Usuarios</h2>
                        <x-ui.badge color="violet">Control Super Administrador</x-ui.badge>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Define la dirección de correo electrónico desde la cual tu portafolio enviará todos los mensajes automáticos a tus usuarios (verificación de cuenta, restablecimiento de contraseña y aprobación de licencias).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="https://myaccount.google.com/apppasswords"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="Abrir Google App Passwords para generar o renovar el código de 16 letras"
                       class="px-3.5 py-2 rounded-xl border border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 text-xs font-bold hover:bg-sky-100 dark:hover:bg-sky-500/25 transition">
                        Solicitar código Gmail ↗
                    </a>
                    <a href="{{ route('admin.comunicaciones') }}"
                       class="px-3.5 py-2 rounded-xl border border-violet-300 dark:border-violet-700 bg-violet-50 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 text-xs font-bold hover:bg-violet-100 dark:hover:bg-violet-500/25 transition">
                        Enviar comunicados masivos →
                    </a>
                    <button type="submit" wire:loading.attr="disabled" wire:target="guardar"
                            class="px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 disabled:opacity-60 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        <span wire:loading.remove wire:target="guardar">Guardar correo de envío</span>
                        <span wire:loading wire:target="guardar">Guardando...</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="space-y-1">
                    <label for="mail_remitente_correo" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Correo electrónico remitente (Desde / From)</label>
                    <input id="mail_remitente_correo"
                           type="email"
                           wire:model="mail_remitente_correo"
                           placeholder="hola@tuportafolio.com"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Dirección que verán tus usuarios al recibir mensajes.</p>
                    @error('mail_remitente_correo') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="mail_remitente_nombre" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nombre visible del remitente</label>
                    <input id="mail_remitente_nombre"
                           type="text"
                           wire:model="mail_remitente_nombre"
                           placeholder="{{ $nombre_marca ?: 'Mi Portafolio' }}"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Si se deja vacío, usa el Nombre de Marca.</p>
                    @error('mail_remitente_nombre') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label for="mail_responder_a" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Correo para respuestas (Reply-To, opcional)</label>
                    <input id="mail_responder_a"
                           type="email"
                           wire:model="mail_responder_a"
                           placeholder="soporte@tuportafolio.com"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">A dónde llegarán las respuestas si un usuario contesta.</p>
                    @error('mail_responder_a') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Aviso claro si el transporte efectivo actual es LOG (no envía por internet) --}}
            @if(($driverCorreoEfectivo ?? 'log') === 'log' && ! in_array($mail_driver, ['smtp', 'gmail_script', 'brevo_api', 'resend_api'], true))
                <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="space-y-1 text-amber-900 dark:text-amber-200">
                        <p class="font-extrabold">Envío real desactivado (modo LOG activo en .env)</p>
                        <p class="text-[11px] leading-relaxed">
                            Ahora mismo tu servidor tiene <code>MAIL_MAILER=log</code>, por lo que los correos <strong>NO salen a bandejas reales</strong> (solo se escriben en <code>storage/logs/laravel.log</code>). Configura tu servidor SMTP para entregar correos reales a Gmail u otros destinatarios.
                        </p>
                    </div>
                    <button type="button"
                            wire:click="aplicarPlantillaSmtp('gmail')"
                            class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-extrabold shrink-0 cursor-pointer transition">
                        Configurar con Gmail →
                    </button>
                </div>
            @endif

            {{-- Selector de Transporte de Envío --}}
            <div class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <div class="md:col-span-5 space-y-1">
                        <label for="mail_driver" class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">Servidor / Modo de envío</label>
                        <select id="mail_driver" wire:model.live="mail_driver" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-semibold">
                            <option value="env">Usar transporte configurado en .env (Recomendado)</option>
                            <option value="gmail_script">Gmail directo vía Google Apps Script (HTTPS 443 · Gratis sin código postal · Render Free)</option>
                            <option value="brevo_api">Brevo API (HTTPS 443 · Gratis 300/día · Recomendado en Render Free)</option>
                            <option value="resend_api">Resend API (HTTPS 443 · Gratis 3.000/mes · Render Free)</option>
                            <option value="smtp">Configurar servidor SMTP personalizado aquí</option>
                            <option value="log">Modo simulación local (guardar en laravel.log)</option>
                        </select>
                        @error('mail_driver') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <p class="md:col-span-7 text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                        @if($mail_driver === 'gmail_script')
                            Envío directo desde tu cuenta <strong>Gmail</strong> por <strong>HTTPS (puerto 443)</strong> usando una Aplicación Web gratuita de Google Apps Script. No pide código postal, tarjeta ni dominio propio y funciona perfectamente en <strong>Render Free</strong>. La clave secreta se guarda cifrada con <code>APP_KEY</code>.
                        @elseif($mail_driver === 'brevo_api')
                            Envío por <strong>API HTTPS (puerto 443)</strong> compatible con <strong>Render Free</strong>. Permite usar tu propio correo <code>@gmail.com</code> verificado en Brevo (300 correos/día gratis). La API Key se guarda cifrada con <code>APP_KEY</code>.
                        @elseif($mail_driver === 'resend_api')
                            Envío por <strong>API HTTPS (puerto 443)</strong> compatible con <strong>Render Free</strong> (3.000 correos/mes gratis con dominio propio o pruebas). La API Key se guarda cifrada con <code>APP_KEY</code>.
                        @elseif($mail_driver === 'smtp')
                            Envío directo usando tu proveedor SMTP (Gmail con Contraseña de Aplicación, Zoho, Brevo, Mailgun, Resend o cPanel). <em>Nota: Render Free bloquea los puertos SMTP 25, 465 y 587.</em> La contraseña se guarda cifrada con <code>APP_KEY</code>.
                        @elseif($mail_driver === 'log')
                            Los correos no salen a internet; se escriben íntegramente en <code>storage/logs/laravel.log</code> para pruebas locales.
                        @else
                            Utiliza el transporte definido en el archivo <code>.env</code> del servidor, aplicando automáticamente el correo remitente y el nombre configurados arriba.
                        @endif
                    </p>
                </div>

                @if($mail_driver === 'gmail_script')
                    @php
                        $codigoAppsScript = <<<'JS'
const SECRET_TOKEN = 'CAMBIA_ESTA_CLAVE_SECRETA';

function doPost(e) {
  try {
    const data = JSON.parse(e.postData.contents || '{}');
    if (data.token !== SECRET_TOKEN) {
      return ContentService.createTextOutput(JSON.stringify({ ok: false, error: 'Token inválido' }))
        .setMimeType(ContentService.MimeType.JSON);
    }
    const opciones = {
      name: data.senderName || 'Plataforma',
      htmlBody: data.htmlBody || '',
    };
    if (data.cc) opciones.cc = data.cc;
    if (data.bcc) opciones.bcc = data.bcc;
    if (data.replyTo) opciones.replyTo = data.replyTo;
    if (Array.isArray(data.attachments) && data.attachments.length) {
      opciones.attachments = data.attachments.map(a =>
        Utilities.newBlob(Utilities.base64Decode(a.content), a.mimeType || 'application/octet-stream', a.name || 'adjunto')
      );
    }
    GmailApp.sendEmail(data.to, data.subject || '(Sin asunto)', data.textBody || '', opciones);
    return ContentService.createTextOutput(JSON.stringify({ ok: true }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: String(err) }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}
JS;
                    @endphp
                    <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="mail_gmail_script_url" class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">URL de la Aplicación Web de Apps Script *</label>
                                <input id="mail_gmail_script_url"
                                       type="text"
                                       wire:model="mail_usuario"
                                       autocomplete="off"
                                       placeholder="https://script.google.com/macros/s/.../exec"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                                @error('mail_usuario') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="mail_gmail_script_token" class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">Clave secreta del Script *</label>
                                    @if($tienePasswordSmtp)
                                        <button type="button" wire:click="limpiarPasswordSmtp" wire:confirm="¿Eliminar la clave secreta almacenada?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar guardada</button>
                                    @endif
                                </div>
                                <input id="mail_gmail_script_token"
                                       type="password"
                                       wire:model="mail_password_nueva"
                                       autocomplete="new-password"
                                       placeholder="{{ $tienePasswordSmtp ? '•••••••• (guardada cifrada — dejar vacío para mantener)' : 'Misma clave que SECRET_TOKEN en tu script' }}"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono placeholder-slate-400">
                                @if($tienePasswordSmtp)
                                    <p class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">✓ Clave secreta cifrada almacenada en base de datos.</p>
                                @endif
                                @error('mail_password_nueva') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <details {{ ! $tienePasswordSmtp ? 'open' : '' }} class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-3 text-[11px] text-slate-700 dark:text-slate-300 space-y-2">
                            <summary class="cursor-pointer font-extrabold text-indigo-600 dark:text-indigo-400">
                                Ver código de Google Apps Script y pasos de instalación (2 minutos)
                            </summary>
                            <ol class="list-decimal list-inside space-y-1 pt-2 leading-relaxed">
                                <li>Abre <a href="https://script.google.com" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-600 dark:text-sky-400 hover:underline">script.google.com ↗</a> con tu cuenta Gmail y pulsa <strong>Nuevo proyecto</strong>.</li>
                                <li>Pega el código de abajo y cambia <code>CAMBIA_ESTA_CLAVE_SECRETA</code> por una clave larga propia.</li>
                                <li>Pulsa <strong>Implementar → Nueva implementación → Tipo: Aplicación web</strong>, elige <strong>Ejecutar como: Yo</strong> y <strong>Quién tiene acceso: Cualquier persona</strong>, y autoriza permisos de Gmail.</li>
                                <li>Copia la URL generada (<code>https://script.google.com/macros/s/.../exec</code>) y tu clave secreta arriba, guarda y pulsa <strong>Enviar correo de prueba</strong>.</li>
                            </ol>
                            <div x-data="{ copiado: false }" class="space-y-1.5 pt-1">
                                <div class="flex justify-end">
                                    <button type="button"
                                            @click="navigator.clipboard?.writeText(@js($codigoAppsScript)).then(() => { copiado = true; setTimeout(() => copiado = false, 2000); })"
                                            class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold cursor-pointer">
                                        <span x-show="!copiado">Copiar script</span>
                                        <span x-show="copiado" x-cloak>Copiado ✓</span>
                                    </button>
                                </div>
                                <pre class="p-3 rounded-lg bg-slate-900 text-slate-100 text-[10px] leading-relaxed overflow-x-auto"><code>{{ $codigoAppsScript }}</code></pre>
                            </div>
                        </details>
                    </div>
                @elseif(in_array($mail_driver, ['brevo_api', 'resend_api'], true))
                    @php
                        $esBrevoApi = $mail_driver === 'brevo_api';
                    @endphp
                    <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="mail_api_key_nueva" class="block text-xs font-extrabold text-slate-800 dark:text-slate-200">
                                {{ $esBrevoApi ? 'API Key de Brevo (v3)' : 'API Key de Resend' }} *
                            </label>
                            @if($tienePasswordSmtp)
                                <button type="button" wire:click="limpiarPasswordSmtp" wire:confirm="¿Eliminar la API Key almacenada?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar guardada</button>
                            @endif
                        </div>
                        <input id="mail_api_key_nueva"
                               type="password"
                               wire:model="mail_password_nueva"
                               autocomplete="new-password"
                               placeholder="{{ $tienePasswordSmtp ? '•••••••• (guardada cifrada — dejar vacío para mantener)' : ($esBrevoApi ? 'xkeysib-...' : 're_...') }}"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono placeholder-slate-400">
                        @if($tienePasswordSmtp)
                            <p class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">✓ API Key cifrada almacenada en base de datos.</p>
                        @endif
                        <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                            @if($esBrevoApi)
                                Crea o copia tu clave en
                                <a href="https://app.brevo.com/settings/keys/api" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-600 dark:text-sky-400 hover:underline">Brevo → API Keys ↗</a>
                                y asegúrate de que el <strong>Correo remitente</strong> de arriba esté verificado en <em>Senders &amp; IP</em> en Brevo (funciona con tu cuenta <code>@gmail.com</code>).
                            @else
                                Crea o copia tu clave en
                                <a href="https://resend.com/api-keys" target="_blank" rel="noopener noreferrer" class="font-bold text-violet-600 dark:text-violet-400 hover:underline">Resend → API Keys ↗</a>
                                y verifica el dominio del <strong>Correo remitente</strong> configurado arriba (para pruebas puedes usar <code>onboarding@resend.dev</code>).
                            @endif
                        </p>
                        @error('mail_password_nueva') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                @elseif($mail_driver === 'smtp')
                    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-200 dark:border-slate-800 text-[11px]">
                        <span class="font-bold text-slate-500 dark:text-slate-400 mr-1">Plantillas rápidas:</span>
                        <button type="button" wire:click="aplicarPlantillaSmtp('gmail')" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-violet-400 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">Gmail (587)</button>
                        <button type="button" wire:click="aplicarPlantillaSmtp('protonmail')" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-violet-400 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">Proton Mail (587)</button>
                        <button type="button" wire:click="aplicarPlantillaSmtp('yahoo')" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-violet-400 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">Yahoo (465)</button>
                        <button type="button" wire:click="aplicarPlantillaSmtp('outlook')" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-violet-400 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">Outlook / 365</button>
                        <button type="button" wire:click="aplicarPlantillaSmtp('zoho')" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-violet-400 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">Zoho (465)</button>
                        <button type="button" wire:click="aplicarPlantillaSmtp('brevo')" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-violet-400 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">Brevo</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                        <div class="sm:col-span-2 space-y-1">
                            <label for="mail_host" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Servidor SMTP (Host) *</label>
                            <input id="mail_host" type="text" wire:model="mail_host" placeholder="smtp.gmail.com" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                            @error('mail_host') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="mail_puerto" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Puerto *</label>
                            <input id="mail_puerto" type="number" min="1" max="65535" wire:model="mail_puerto" placeholder="587" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white font-mono">
                            @error('mail_puerto') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="mail_esquema" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Seguridad / Cifrado</label>
                            <select id="mail_esquema" wire:model="mail_esquema" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                                <option value="tls">STARTTLS (Puerto 587)</option>
                                <option value="smtps">SSL / TLS (Puerto 465)</option>
                                <option value="ninguno">Sin cifrado (Local / 2525)</option>
                            </select>
                            @error('mail_esquema') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label for="mail_usuario" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Usuario SMTP</label>
                            <input id="mail_usuario" type="text" wire:model="mail_usuario" autocomplete="off" placeholder="tu@gmail.com o usuario SMTP" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                            @error('mail_usuario') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <label for="mail_password_nueva" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Contraseña SMTP / Clave de aplicación</label>
                                @if($tienePasswordSmtp)
                                    <button type="button" wire:click="limpiarPasswordSmtp" wire:confirm="¿Eliminar la contraseña SMTP almacenada?" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">Quitar guardada</button>
                                @endif
                            </div>
                            <input id="mail_password_nueva"
                                   type="password"
                                   wire:model="mail_password_nueva"
                                   autocomplete="new-password"
                                   placeholder="{{ $tienePasswordSmtp ? '•••••••• (guardada cifrada — dejar vacío para mantener)' : 'Ingresa la contraseña SMTP o App Password' }}"
                                   class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
                            @if($tienePasswordSmtp)
                                <p class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">✓ Contraseña SMTP cifrada almacenada en base de datos.</p>
                            @endif
                            <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                ¿Perdiste tu código o cambiaste de cuenta?
                                <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-600 dark:text-sky-400 hover:underline">Código Gmail ↗</a> ·
                                <a href="https://account.proton.me/u/0/mail/imap-smtp" target="_blank" rel="noopener noreferrer" class="font-bold text-violet-600 dark:text-violet-400 hover:underline">Token Proton Mail ↗</a> ·
                                <a href="https://login.yahoo.com/myaccount/security" target="_blank" rel="noopener noreferrer" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Código Yahoo ↗</a>
                            </p>
                            @error('mail_password_nueva') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </div>

            {{-- Guardado directo y prueba instantánea de envío --}}
            <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div class="flex-1 space-y-1">
                        <label for="correo_prueba_destino" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Enviar correo de prueba a <span class="font-normal text-slate-500 dark:text-slate-400">(guarda y envía en un clic)</span></label>
                        <input id="correo_prueba_destino"
                               type="email"
                               wire:model="correo_prueba_destino"
                               placeholder="destino@correo.com"
                               class="w-full sm:max-w-sm px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                        @error('correo_prueba_destino') <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                wire:click="guardarConfiguracionCorreo"
                                wire:loading.attr="disabled"
                                wire:target="guardarConfiguracionCorreo,enviarCorreoPrueba"
                                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                            <span wire:loading.remove wire:target="guardarConfiguracionCorreo">Guardar correo</span>
                            <span wire:loading wire:target="guardarConfiguracionCorreo">Guardando...</span>
                        </button>
                        <button type="button"
                                wire:click="enviarCorreoPrueba"
                                wire:loading.attr="disabled"
                                wire:target="enviarCorreoPrueba,guardarConfiguracionCorreo"
                                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                            <span wire:loading.remove wire:target="enviarCorreoPrueba">Enviar correo de prueba</span>
                            <span wire:loading wire:target="enviarCorreoPrueba">Enviando prueba...</span>
                        </button>
                    </div>
                </div>

                @if($resultadoPruebaMensaje)
                    <div class="rounded-xl p-3 text-xs font-semibold border {{ $resultadoPruebaTipo === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200' : ($resultadoPruebaTipo === 'warning' ? 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200' : 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200') }}">
                        {{ $resultadoPruebaMensaje }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Sección PayPal, Tarjetas y Donaciones --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-black text-slate-900 dark:text-white">Donaciones y Pagos (PayPal + Tarjetas)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Recibe donaciones en <code>/donar</code> y cobra cursos premium mediante PayPal y tarjetas de débito/crédito (sin almacenar tarjetas en tu servidor).
                </p>
            </div>
            <a href="{{ route('admin.pagos') }}" class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:underline">
                Ver historial de pagos →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300 cursor-pointer sm:col-span-2">
                <input type="checkbox" wire:model="donaciones_habilitadas" class="rounded text-indigo-600" @disabled(! $puedeEditar)>
                <span>Habilitar página pública de donaciones (<code>/donar</code>) y enlace en el menú</span>
            </label>

            <div class="space-y-1">
                <label for="cfg_don_titulo" class="block font-bold text-slate-700 dark:text-slate-300">Título de la página de donaciones</label>
                <input id="cfg_don_titulo" type="text" wire:model="donaciones_titulo" @disabled(! $puedeEditar)
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
            </div>

            <div class="space-y-1">
                <label for="cfg_don_montos" class="block font-bold text-slate-700 dark:text-slate-300">Montos sugeridos (separados por coma)</label>
                <input id="cfg_don_montos" type="text" wire:model="donaciones_montos_texto" @disabled(! $puedeEditar) placeholder="5, 10, 25, 50"
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
            </div>

            <div class="space-y-1 sm:col-span-2">
                <label for="cfg_don_desc" class="block font-bold text-slate-700 dark:text-slate-300">Descripción de donaciones</label>
                <textarea id="cfg_don_desc" rows="2" wire:model="donaciones_descripcion" @disabled(! $puedeEditar)
                          class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
            </div>
        </div>

        @if($esSuperAdmin)
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4 text-xs">
                {{-- Resumen de credenciales activas actualmente --}}
                <div class="rounded-2xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider">Credenciales activas actualmente</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $paypalOperativo ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300' : 'bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300' }}">
                            {{ $paypalOperativo ? 'Operativo' : 'Pendiente de activar / completar' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-slate-700 dark:text-slate-300">PayPal Client ID</span>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">{{ $paypalClientIdOrigen }}</span>
                                </div>
                                <p class="font-mono text-[11px] text-slate-800 dark:text-slate-200 break-all">
                                    {{ $paypalClientIdEfectivo ?: 'No configurado todavía' }}
                                </p>
                            </div>
                            @if($paypalClientIdEfectivo)
                                <button type="button"
                                        x-data="{ copiado: false }"
                                        @click="if (window.copiarAlPortapapeles && await window.copiarAlPortapapeles(@js($paypalClientIdEfectivo))) { copiado = true; setTimeout(() => copiado = false, 1800); }"
                                        class="shrink-0 px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white text-[11px] font-bold transition cursor-pointer">
                                    <span x-show="!copiado">Copiar</span>
                                    <span x-show="copiado" x-cloak>Copiado ✓</span>
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-slate-700 dark:text-slate-300">PayPal Client Secret</span>
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">{{ $paypalSecretOrigen }}</span>
                                </div>
                                <p class="font-mono text-[11px] text-slate-800 dark:text-slate-200 break-all">
                                    @if($mostrarSecretPaypalActual && $paypalSecretRevelado)
                                        {{ $paypalSecretRevelado }}
                                    @elseif($paypalSecretEnmascarado)
                                        {{ $paypalSecretEnmascarado }}
                                    @else
                                        No configurado todavía
                                    @endif
                                </p>
                            </div>
                            @if($paypalSecretEnmascarado)
                                <button type="button"
                                        wire:click="alternarVisibilidadPaypalSecret"
                                        wire:loading.attr="disabled"
                                        wire:target="alternarVisibilidadPaypalSecret"
                                        class="shrink-0 px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white text-[11px] font-bold transition cursor-pointer disabled:opacity-60">
                                    {{ $mostrarSecretPaypalActual ? 'Ocultar' : 'Ver actual' }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Guía clara de qué es cada credencial y dónde obtenerlas --}}
                <div class="rounded-2xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200/80 dark:border-sky-900/60 p-4 space-y-2.5 text-slate-700 dark:text-slate-300">
                    <p class="font-black text-sky-900 dark:text-sky-200">¿Qué son el Client ID y el Client Secret y dónde obtenerlos?</p>
                    <ul class="space-y-1 text-[11px] leading-relaxed">
                        <li><strong>PayPal Client ID:</strong> identificador público de tu aplicación/cuenta receptora de PayPal. Sirve para cargar el botón de PayPal y el formulario seguro de tarjetas en el navegador.</li>
                        <li><strong>PayPal Client Secret:</strong> clave privada secreta del servidor. Sirve para autenticar tu plataforma contra la API de PayPal, crear órdenes y confirmar los cobros reales (se guarda cifrada con <code>APP_KEY</code>; nunca se expone al público).</li>
                    </ul>
                    <ol class="list-decimal list-inside space-y-1 text-[11px] leading-relaxed pt-1 border-t border-sky-200/60 dark:border-sky-900/50">
                        <li>Entra a <a href="https://developer.paypal.com/dashboard/applications" target="_blank" rel="noopener noreferrer" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">PayPal Developer Dashboard → Apps &amp; Credentials ↗</a> e inicia sesión con tu cuenta Business/PayPal.</li>
                        <li>Elige la pestaña <strong>Sandbox</strong> (para pruebas sin dinero real) o <strong>Live</strong> (para cobros reales; las credenciales son distintas en cada entorno).</li>
                        <li>Pulsa <strong>Create App</strong>, ponle un nombre (ej. <em>{{ $nombre_marca ?: 'Mi Plataforma' }}</em>) y ábrela.</li>
                        <li>Copia los campos <strong>Client ID</strong> y <strong>Secret Key 1</strong> (Client Secret), pégalos aquí abajo, guarda y pulsa <strong>Probar conexión con PayPal</strong>.</li>
                    </ol>
                </div>

                <div class="flex flex-wrap gap-5">
                    <label class="inline-flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" wire:model="paypal_habilitado" class="rounded text-indigo-600">
                        <span>Activar pasarela PayPal</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" wire:model="paypal_tarjetas_habilitadas" class="rounded text-indigo-600">
                        <span>Habilitar pago con tarjetas de débito/crédito</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label for="cfg_pp_modo" class="block font-bold text-slate-700 dark:text-slate-300">Entorno PayPal</label>
                        <select id="cfg_pp_modo" wire:model="paypal_modo" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            <option value="sandbox">Sandbox (Pruebas)</option>
                            <option value="live">Live (Producción / Dinero real)</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="cfg_pp_moneda" class="block font-bold text-slate-700 dark:text-slate-300">Moneda de cobro</label>
                        <select id="cfg_pp_moneda" wire:model="paypal_moneda" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                            <option value="USD">USD — Dólar estadounidense</option>
                            <option value="EUR">EUR — Euro</option>
                            <option value="MXN">MXN — Peso mexicano</option>
                            <option value="COP">COP — Peso colombiano</option>
                            <option value="PEN">PEN — Sol peruano</option>
                            <option value="CLP">CLP — Peso chileno</option>
                            <option value="ARS">ARS — Peso argentino</option>
                            <option value="BRL">BRL — Real brasileño</option>
                            <option value="GBP">GBP — Libra esterlina</option>
                        </select>
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <label for="cfg_pp_client_id" class="block font-bold text-slate-700 dark:text-slate-300">PayPal Client ID</label>
                        <input id="cfg_pp_client_id" type="text" wire:model="paypal_client_id" placeholder="Ej. AZDxjDScFpQtjWTOUtWKbyN_bDt4OgqaF4eYXlewfBP4-8aqX3PiV8e1GWU6liB2CUXlkA59kJXE7M6R"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Identificador público de tu app en PayPal Developer (aparece como <em>Client ID</em> en Sandbox o Live). También puede definirse en <code>.env</code> como <code>PAYPAL_CLIENT_ID</code>.</p>
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="cfg_pp_secret" class="block font-bold text-slate-700 dark:text-slate-300">
                                PayPal Client Secret {{ $tienePaypalSecret ? '(ya guardado cifrado — deja vacío para conservar)' : '' }}
                            </label>
                            @if($tienePaypalSecret)
                                <button type="button" wire:click="limpiarPaypalSecret" wire:confirm="¿Eliminar el Client Secret guardado?" class="text-rose-600 dark:text-rose-400 font-bold hover:underline cursor-pointer">
                                    Eliminar guardado
                                </button>
                            @endif
                        </div>
                        <input id="cfg_pp_secret" type="password" wire:model="paypal_client_secret_nueva" autocomplete="new-password" placeholder="{{ $tienePaypalSecret ? '•••••••••••• (cifrado en BD)' : 'Pega aquí tu Client Secret' }}"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Clave privada de tu app en PayPal Developer (aparece como <em>Secret Key 1</em>). Se cifra automáticamente en BD; también puede definirse en <code>.env</code> como <code>PAYPAL_CLIENT_SECRET</code>.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button"
                            wire:click="probarConexionPaypal"
                            wire:loading.attr="disabled"
                            wire:target="probarConexionPaypal"
                            class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 disabled:opacity-60 text-white text-xs font-bold transition cursor-pointer">
                        <span wire:loading.remove wire:target="probarConexionPaypal">Probar conexión con PayPal</span>
                        <span wire:loading wire:target="probarConexionPaypal">Probando...</span>
                    </button>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Guarda los cambios primero antes de probar nuevas credenciales.</span>
                </div>

                @if($resultadoPaypalMensaje)
                    <div class="rounded-xl p-3 text-xs font-semibold border {{ $resultadoPaypalTipo === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200' : 'bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200' }}">
                        {{ $resultadoPaypalMensaje }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</form>
