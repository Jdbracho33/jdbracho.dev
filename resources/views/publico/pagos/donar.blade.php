<x-layouts.publico :titulo="$config->donaciones_titulo ?: 'Apoya el proyecto'" :descripcion="$config->donaciones_descripcion ?: 'Contribuye con PayPal o tarjeta de crédito/débito.'">
    @php
        $paypalActivo = $config->paypalOperativo();
        $clientId = $config->paypalClientIdEfectivo();
        $moneda = $config->paypalMonedaEfectiva();
        $tarjetas = (bool) $config->paypal_tarjetas_habilitadas;
        $fundingParam = $tarjetas ? '&enable-funding=card' : '&disable-funding=card';
        $primerMonto = $montosSugeridos[1] ?? $montosSugeridos[0] ?? 10;
    @endphp

    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <div class="text-center space-y-3 max-w-2xl mx-auto">
            <x-ui.badge color="violet">Donaciones y Aportes Seguros</x-ui.badge>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight">
                {{ $config->donaciones_titulo ?: 'Apoya este proyecto' }}
            </h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">
                {{ $config->donaciones_descripcion ?: 'Tu aporte impulsa el desarrollo continuo, el hosting y la creación de contenido técnico abierto.' }}
            </p>
        </div>

        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-xl space-y-6"
             x-data="{
                monto: {{ number_format((float) $primerMonto, 2, '.', '') }},
                nombre: @js($usuario?->nombre ?? ''),
                correo: @js($usuario?->email ?? ''),
                telefono: @js($usuario?->telefono ?? ''),
                pais: '',
                documento: '',
                mensaje: '',
                error: '',
                procesando: false,
                validarDatos() {
                    this.error = '';
                    const m = parseFloat(this.monto);
                    if (isNaN(m) || m < 1 || m > 10000) {
                        this.error = 'Ingresa un monto válido entre 1.00 y 10,000.00 {{ $moneda }}.';
                        return false;
                    }
                    if (!this.nombre || this.nombre.trim().length < 3) {
                        this.error = 'Ingresa tu nombre completo (mínimo 3 caracteres).';
                        return false;
                    }
                    if (!this.correo || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.correo.trim())) {
                        this.error = 'Ingresa un correo electrónico válido para tu comprobante.';
                        return false;
                    }
                    return true;
                }
             }"
             id="modulo-donacion-paypal">

            {{-- Selector de montos --}}
            <div class="space-y-3">
                <label for="donacion_monto_personalizado" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    1. Elige el monto ({{ $moneda }})
                </label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach($montosSugeridos as $sugerido)
                        <button type="button"
                                @click="monto = {{ number_format((float) $sugerido, 2, '.', '') }}"
                                :class="parseFloat(monto) === {{ number_format((float) $sugerido, 2, '.', '') }} ? 'bg-indigo-600 text-white border-indigo-600 shadow-md shadow-indigo-600/20' : 'bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-indigo-400'"
                                class="py-3 rounded-2xl border text-sm font-black transition cursor-pointer">
                            ${{ number_format((float) $sugerido, 2) }}
                        </button>
                    @endforeach
                </div>

                <div class="pt-1 flex items-center gap-3">
                    <div class="relative flex-1 max-w-xs">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">$</span>
                        <input id="donacion_monto_personalizado"
                               type="number"
                               min="1"
                               max="10000"
                               step="0.01"
                               x-model="monto"
                               placeholder="Otro monto"
                               class="w-full pl-8 pr-16 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm font-bold text-slate-900 dark:text-white">
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">{{ $moneda }}</span>
                    </div>
                    @if($config->mostrar_referencia_bs && (float) $config->tasa_referencia_bs > 0)
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            Ref: Bs. <span x-text="((parseFloat(monto) || 0) * {{ (float) $config->tasa_referencia_bs }}).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Datos del donante --}}
            <div class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    2. Tus datos para el comprobante
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                    <div class="space-y-1">
                        <label for="don_nombre" class="block font-bold text-slate-700 dark:text-slate-300">Nombre completo *</label>
                        <input id="don_nombre" type="text" x-model="nombre" maxlength="160" required
                               placeholder="Ej. María González"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    </div>

                    <div class="space-y-1">
                        <label for="don_correo" class="block font-bold text-slate-700 dark:text-slate-300">Correo electrónico *</label>
                        <input id="don_correo" type="email" x-model="correo" maxlength="180" required
                               placeholder="tu@correo.com"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    </div>

                    <div class="space-y-1">
                        <label for="don_telefono" class="block font-bold text-slate-700 dark:text-slate-300">Teléfono / WhatsApp (opcional)</label>
                        <input id="don_telefono" type="text" x-model="telefono" maxlength="40"
                               placeholder="+58 412 000 0000"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    </div>

                    <div class="space-y-1">
                        <label for="don_pais" class="block font-bold text-slate-700 dark:text-slate-300">País (opcional)</label>
                        <input id="don_pais" type="text" x-model="pais" maxlength="80"
                               placeholder="Ej. Venezuela, España, México"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label for="don_documento" class="block font-bold text-slate-700 dark:text-slate-300">Documento / Identificación / Empresa (opcional)</label>
                        <input id="don_documento" type="text" x-model="documento" maxlength="60"
                               placeholder="Cédula, DNI, RIF o nombre de organización"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label for="don_mensaje" class="block font-bold text-slate-700 dark:text-slate-300">Mensaje de apoyo (opcional)</label>
                        <textarea id="don_mensaje" rows="2" x-model="mensaje" maxlength="500"
                                  placeholder="¡Gracias por el contenido!"
                                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white"></textarea>
                    </div>
                </div>
            </div>

            {{-- Mensaje de error / procesamiento --}}
            <div x-show="error" x-cloak role="alert"
                 class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-xs font-semibold text-rose-700 dark:text-rose-300"
                 x-text="error"></div>

            <div x-show="procesando" x-cloak
                 class="p-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                Confirmando transacción de forma segura con PayPal...
            </div>

            {{-- Pasarela PayPal + Tarjetas --}}
            <div class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    3. Método de pago seguro ({{ $tarjetas ? 'PayPal o Tarjeta de Débito/Crédito' : 'Cuenta PayPal' }})
                </p>

                @if($paypalActivo)
                    <div id="paypal-buttons-donacion" class="min-h-[110px]"></div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 text-center">
                        Los datos de tu tarjeta son procesados directamente por PayPal con cifrado PCI-DSS. Este sitio nunca almacena números de tarjeta ni CVV.
                    </p>
                @else
                    <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-5 text-xs text-amber-800 dark:text-amber-200 space-y-1.5">
                        <p class="font-extrabold">Pasarela PayPal aún no configurada</p>
                        <p>El administrador debe ingresar el <strong>Client ID</strong> y <strong>Client Secret</strong> y activar PayPal en <code>/admin/configuracion</code> para habilitar los botones de PayPal y tarjeta.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if($paypalActivo && $clientId)
        <script src="https://www.paypal.com/sdk/js?client-id={{ urlencode($clientId) }}&currency={{ urlencode($moneda) }}&intent=capture{!! $fundingParam !!}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof paypal === 'undefined') return;
                const root = document.getElementById('modulo-donacion-paypal');
                const getData = () => Alpine.$data(root);
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                paypal.Buttons({
                    style: {
                        layout: 'vertical',
                        shape: 'rect',
                        label: 'donate',
                    },
                    onClick(data, actions) {
                        return getData().validarDatos() ? actions.resolve() : actions.reject();
                    },
                    async createOrder() {
                        const d = getData();
                        const res = await fetch(@json(route('pagos.paypal.crear-orden')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({
                                tipo: 'donacion',
                                monto: parseFloat(d.monto),
                                pagador_nombre: d.nombre,
                                pagador_correo: d.correo,
                                pagador_telefono: d.telefono,
                                pagador_pais: d.pais,
                                pagador_documento: d.documento,
                                mensaje_donacion: d.mensaje,
                            }),
                        });
                        const json = await res.json();
                        if (!res.ok || !json.ok) {
                            d.error = json.mensaje || 'No se pudo iniciar el pago.';
                            throw new Error(d.error);
                        }
                        return json.id;
                    },
                    async onApprove(data) {
                        const d = getData();
                        d.procesando = true;
                        d.error = '';
                        const res = await fetch(@json(route('pagos.paypal.capturar-orden')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({ order_id: data.orderID }),
                        });
                        const json = await res.json();
                        d.procesando = false;
                        if (!res.ok || !json.ok) {
                            d.error = json.mensaje || 'No se pudo confirmar el pago.';
                            return;
                        }
                        window.location.href = json.redirect_url;
                    },
                    onError() {
                        const d = getData();
                        d.procesando = false;
                        d.error = 'Ocurrió un error al comunicarse con PayPal. Intenta nuevamente.';
                    },
                }).render('#paypal-buttons-donacion');
            });
        </script>
    @endif
</x-layouts.publico>
