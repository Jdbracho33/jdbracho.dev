<x-layouts.publico :titulo="$curso->titulo" :descripcion="$curso->subtitulo">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        <a href="{{ route('cursos.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">← Volver al catálogo de cursos</a>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-6">
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-7 space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge :color="$curso->nivel_id->color()">{{ $curso->nivel_id->etiqueta() }}</x-ui.badge>
                        <x-ui.badge :color="$curso->tipo_acceso_id->color()">{{ $curso->tipo_acceso_id->etiqueta() }}</x-ui.badge>
                        @if($curso->categoria) <x-ui.badge color="slate">{{ $curso->categoria->nombre }}</x-ui.badge> @endif
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white">{{ $curso->titulo }}</h1>
                    @if($curso->subtitulo)
                        <p class="text-base text-slate-600 dark:text-slate-400">{{ $curso->subtitulo }}</p>
                    @endif
                    <p class="text-xs text-slate-500">
                        Instructor: <strong>{{ $curso->instructor?->nombre ?? 'Equipo Académico' }}</strong> · {{ $curso->inscripciones_count }} estudiantes inscritos
                    </p>
                </div>

                @if($curso->descripcion_markdown)
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 contenido-prose">
                        {!! $sanitizador->markdownSeguro($curso->descripcion_markdown) !!}
                    </div>
                @endif

                {{-- Temario --}}
                @php $esEditorial = $esEditorial ?? (auth()->user()?->esEquipoEditorialActivo() ?? false); @endphp
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
                    <h2 class="text-xl font-black text-slate-900 dark:text-white">Temario del Curso</h2>
                    <div class="space-y-3">
                        @forelse($curso->modulos as $modulo)
                            @php
                                $leccionesVisibles = $esEditorial
                                    ? $modulo->lecciones
                                    : $modulo->lecciones->where('publicada', true);
                            @endphp
                            <div class="rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $modulo->orden }}. {{ $modulo->titulo }}</h3>
                                <ul class="divide-y divide-slate-200/70 dark:divide-slate-800 text-xs">
                                    @forelse($leccionesVisibles as $lec)
                                        @php
                                            $tipoLec = $lec->tipoContenido();
                                            $numEtapas = is_array($lec->etapas_json) ? count($lec->etapas_json) : 0;
                                        @endphp
                                        <li class="py-2 flex flex-wrap items-center justify-between gap-2 text-slate-700 dark:text-slate-300">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span>{{ $lec->orden }}. {{ $lec->titulo }}</span>
                                                <x-ui.badge :color="$tipoLec->color()">
                                                    {{ $tipoLec->etiqueta() }}@if($numEtapas > 0) · {{ $numEtapas }}@endif
                                                </x-ui.badge>
                                                @if(! $lec->publicada)
                                                    <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400">(Borrador)</span>
                                                @endif
                                            </span>
                                            <span class="text-slate-500 dark:text-slate-400 shrink-0">{{ $lec->duracion_minutos }} min</span>
                                        </li>
                                    @empty
                                        <li class="py-2 text-slate-500 dark:text-slate-400">Aún no hay lecciones publicadas en este módulo.</li>
                                    @endforelse
                                </ul>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 dark:text-slate-400">El temario estará disponible próximamente.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Tarjeta de Inscripción / Aula --}}
            <aside class="lg:col-span-4 space-y-4">
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4 sticky top-24 shadow-lg">
                    <div>
                        @if((float) $curso->precio_usd > 0)
                            <p class="text-3xl font-black text-slate-900 dark:text-white">${{ number_format((float) $curso->precio_usd, 2) }} USD</p>
                            @if($config->mostrar_referencia_bs)
                                <p class="text-xs text-slate-500">Ref: Bs. {{ number_format($config->convertirUsdABs((float) $curso->precio_usd), 2, ',', '.') }}</p>
                            @endif
                        @else
                            <p class="text-3xl font-black text-emerald-600 dark:text-emerald-400">Gratuito</p>
                        @endif
                    </div>

                    @auth
                        @if($inscripcion)
                            <div class="space-y-2">
                                <div class="flex justify-between text-xs font-bold">
                                    <span>Tu progreso</span>
                                    <span class="text-indigo-600 dark:text-indigo-400">{{ $inscripcion->progreso_porcentaje }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                    <div class="h-2 bg-emerald-500 rounded-full" style="width: {{ $inscripcion->progreso_porcentaje }}%"></div>
                                </div>
                            </div>
                            <a href="{{ route('aula.ver', ['curso' => $curso->slug]) }}"
                               class="block w-full text-center py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition">
                                Continuar en el Aula Virtual →
                            </a>
                            @if($certificado)
                                <a href="{{ route('certificados.verificar', ['codigo' => $certificado->codigo_verificacion]) }}"
                                   class="block w-full text-center py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 text-xs font-bold">
                                    Ver mi Certificado Verificado ✓
                                </a>
                            @endif
                        @elseif($puedeAccederPago ?? true)
                            <form method="POST"
                                  action="{{ route('cursos.inscribir', ['slug' => $curso->slug]) }}"
                                  x-data="{ enviando: false }"
                                  @submit="enviando = true">
                                @csrf
                                <button type="submit"
                                        :disabled="enviando"
                                        class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 text-white text-xs font-extrabold cursor-pointer transition">
                                    <span x-show="!enviando">Inscribirme y comenzar ahora</span>
                                    <span x-show="enviando" x-cloak>Inscribiendo...</span>
                                </button>
                            </form>
                        @else
                            @if($config->paypalOperativo() && (float) $curso->precio_usd > 0)
                                @php
                                    $ppClientId = $config->paypalClientIdEfectivo();
                                    $ppMoneda = $config->paypalMonedaEfectiva();
                                    $ppFunding = $config->paypal_tarjetas_habilitadas ? '&enable-funding=card' : '&disable-funding=card';
                                @endphp
                                <div id="checkout-curso-paypal"
                                     class="space-y-3"
                                     x-data="{
                                        nombre: @js(auth()->user()->nombre),
                                        correo: @js(auth()->user()->email),
                                        telefono: @js(auth()->user()->telefono ?? ''),
                                        pais: '',
                                        error: '',
                                        procesando: false,
                                        validarDatos() {
                                            this.error = '';
                                            if (!this.nombre || this.nombre.trim().length < 3) {
                                                this.error = 'Ingresa tu nombre completo.';
                                                return false;
                                            }
                                            if (!this.correo || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.correo.trim())) {
                                                this.error = 'Ingresa un correo electrónico válido.';
                                                return false;
                                            }
                                            return true;
                                        }
                                     }">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-200">Pagar con PayPal o Tarjeta</p>
                                    <div class="space-y-2 text-xs">
                                        <input type="text" aria-label="Nombre completo" x-model="nombre" placeholder="Nombre completo *" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                        <input type="email" aria-label="Correo electrónico" x-model="correo" placeholder="Correo electrónico *" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="text" aria-label="Teléfono opcional" x-model="telefono" placeholder="Teléfono (opcional)" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                            <input type="text" aria-label="País opcional" x-model="pais" placeholder="País (opcional)" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
                                        </div>
                                    </div>
                                    <div x-show="error" x-cloak role="alert" class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-[11px] font-semibold text-rose-700 dark:text-rose-300" x-text="error"></div>
                                    <div x-show="procesando" x-cloak class="p-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-[11px] font-semibold text-indigo-700 dark:text-indigo-300">Confirmando compra y activando tu acceso...</div>
                                    <div id="paypal-buttons-curso" class="min-h-[95px]"></div>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400">Acceso inmediato al completar el pago. Procesado de forma segura por PayPal (sin almacenar tarjetas).</p>
                                </div>
                                <script src="https://www.paypal.com/sdk/js?client-id={{ urlencode($ppClientId) }}&currency={{ urlencode($ppMoneda) }}&intent=capture{!! $ppFunding !!}"></script>
                                <script>
                                    document.addEventListener('DOMContentLoaded', () => {
                                        if (typeof paypal === 'undefined') return;
                                        const root = document.getElementById('checkout-curso-paypal');
                                        const getData = () => Alpine.$data(root);
                                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                                        paypal.Buttons({
                                            style: { layout: 'vertical', shape: 'rect', label: 'pay' },
                                            onClick(data, actions) {
                                                return getData().validarDatos() ? actions.resolve() : actions.reject();
                                            },
                                            async createOrder() {
                                                const d = getData();
                                                const res = await fetch(@json(route('pagos.paypal.crear-orden')), {
                                                    method: 'POST',
                                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                                    body: JSON.stringify({
                                                        tipo: 'curso',
                                                        curso_id: {{ (int) $curso->id }},
                                                        pagador_nombre: d.nombre,
                                                        pagador_correo: d.correo,
                                                        pagador_telefono: d.telefono,
                                                        pagador_pais: d.pais,
                                                    }),
                                                });
                                                const json = await res.json();
                                                if (!res.ok || !json.ok) {
                                                    d.error = json.mensaje || 'No se pudo iniciar el pago.';
                                                    if (json.redirect_url) window.location.href = json.redirect_url;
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
                                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                                    body: JSON.stringify({ order_id: data.orderID }),
                                                });
                                                const json = await res.json();
                                                d.procesando = false;
                                                if (!res.ok || !json.ok) {
                                                    d.error = json.mensaje || 'No se pudo confirmar el cobro.';
                                                    return;
                                                }
                                                window.location.href = json.redirect_url;
                                            },
                                            onError() {
                                                const d = getData();
                                                d.procesando = false;
                                                d.error = 'Ocurrió un error al comunicarse con PayPal.';
                                            },
                                        }).render('#paypal-buttons-curso');
                                    });
                                </script>
                            @endif

                            <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-4 space-y-2.5 text-xs">
                                <p class="font-extrabold text-amber-800 dark:text-amber-200">Curso Premium — Requiere licencia activa</p>
                                <p class="text-amber-700/90 dark:text-amber-300/90 leading-relaxed">
                                    {{ $config->paypalOperativo() ? '¿Prefieres pagar por otro medio? Solicita activación manual con nuestro equipo.' : 'Tu cuenta actual no tiene acceso habilitado a cursos de pago. Solicita activación con nuestro equipo.' }}
                                </p>
                                @if($config->urlWhatsapp())
                                    <a href="{{ $config->urlWhatsapp('Hola, deseo adquirir acceso al curso: '.$curso->titulo) }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="block w-full text-center py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold transition">
                                        Solicitar acceso por WhatsApp ↗
                                    </a>
                                @elseif($config->email_contacto)
                                    <a href="mailto:{{ $config->email_contacto }}?subject={{ rawurlencode('Acceso al curso: '.$curso->titulo) }}"
                                       class="block w-full text-center py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold transition">
                                        Solicitar acceso por correo
                                    </a>
                                @endif
                            </div>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="block w-full text-center py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold">
                            Inicia sesión para inscribirte
                        </a>
                    @endauth

                    <ul class="text-xs text-slate-600 dark:text-slate-400 space-y-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <li>✓ {{ $curso->modulos->count() }} módulos organizados</li>
                        <li>✓ Progreso guardado en tiempo real</li>
                        <li>✓ Certificado verificable con código UUID</li>
                    </ul>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.publico>
