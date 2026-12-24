<x-layouts.publico :titulo="'Comprobante '.$pago->referencia_local">
    <section class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-6">
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-9 shadow-xl space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
                <div class="space-y-1">
                    <x-ui.badge :color="$pago->estado_pago_id->color()">{{ $pago->estado_pago_id->etiqueta() }}</x-ui.badge>
                    <h1 class="text-2xl font-black text-slate-900 dark:text-white pt-1">Comprobante de Pago</h1>
                    <p class="text-xs font-mono text-slate-500">Ref: {{ $pago->referencia_local }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-slate-500">{{ $pago->tipo_pago_id->etiqueta() }}</p>
                    <p class="text-3xl font-black text-emerald-600 dark:text-emerald-400">{{ $pago->montoFormateado() }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Pagador</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $pago->pagador_nombre ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Correo</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $pago->pagador_correo ?: '—' }}</dd>
                </div>
                @if($pago->pagador_telefono)
                    <div>
                        <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Teléfono</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $pago->pagador_telefono }}</dd>
                    </div>
                @endif
                @if($pago->pagador_pais)
                    <div>
                        <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">País</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $pago->pagador_pais }}</dd>
                    </div>
                @endif
                @if($pago->pagador_documento)
                    <div>
                        <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Documento / ID</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $pago->pagador_documento }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Método</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $pago->etiquetaMetodo() }}</dd>
                </div>
                <div>
                    <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Fecha</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ ($pago->pagado_en ?? $pago->created_at)?->format('d/m/Y H:i') }}</dd>
                </div>
                @if($pago->paypal_capture_id || $pago->paypal_order_id)
                    <div class="sm:col-span-2">
                        <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">ID Transacción PayPal</dt>
                        <dd class="font-mono text-slate-700 dark:text-slate-300 mt-0.5 break-all">{{ $pago->paypal_capture_id ?: $pago->paypal_order_id }}</dd>
                    </div>
                @endif
                @if($pago->curso)
                    <div class="sm:col-span-2">
                        <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Curso adquirido</dt>
                        <dd class="font-bold text-indigo-600 dark:text-indigo-400 mt-0.5">{{ $pago->curso->titulo }}</dd>
                    </div>
                @endif
                @if($pago->mensaje_donacion)
                    <div class="sm:col-span-2">
                        <dt class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Mensaje</dt>
                        <dd class="text-slate-700 dark:text-slate-300 mt-0.5 italic">"{{ $pago->mensaje_donacion }}"</dd>
                    </div>
                @endif
            </dl>

            <div class="pt-5 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-3 print:hidden">
                @if($pago->estaCompletado() && $pago->curso)
                    <a href="{{ route('aula.ver', ['curso' => $pago->curso->slug]) }}"
                       class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition">
                        Entrar al Aula Virtual →
                    </a>
                @endif
                <button type="button" onclick="window.print()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    Imprimir comprobante
                </button>
                <a href="{{ route('inicio') }}"
                   class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                    Volver al inicio
                </a>
            </div>
        </div>
    </section>
</x-layouts.publico>
