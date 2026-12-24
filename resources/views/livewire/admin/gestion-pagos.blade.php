<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Pagos y Donaciones</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Registro centralizado de donaciones y cobros de cursos procesados con PayPal y tarjetas.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pagos.donar') }}" target="_blank" rel="noopener noreferrer"
               class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                Ver página /donar ↗
            </a>
            <a href="{{ route('admin.configuracion') }}"
               class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition">
                Configurar PayPal
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Recaudado</p>
            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">${{ number_format($totalRecaudado, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pagos Completados</p>
            <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($conteoCompletados) }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Donaciones</p>
            <p class="text-2xl font-black text-violet-600 dark:text-violet-400 mt-1">${{ number_format($totalDonaciones, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Ventas de Cursos</p>
            <p class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">${{ number_format($totalCursos, 2) }}</p>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
        <div class="sm:col-span-2">
            <input type="search" aria-label="Buscar pagos" wire:model.live.debounce.300ms="busqueda"
                   placeholder="Buscar por referencia, nombre, correo o ID PayPal..."
                   class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
        </div>
        <select aria-label="Filtrar por tipo" wire:model.live="filtroTipo"
                class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
            <option value="">Todos los tipos</option>
            @foreach($tipos as $id => $etiqueta)
                <option value="{{ $id }}">{{ $etiqueta }}</option>
            @endforeach
        </select>
        <select aria-label="Filtrar por estado" wire:model.live="filtroEstado"
                class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white">
            <option value="">Todos los estados</option>
            @foreach($estados as $id => $etiqueta)
                <option value="{{ $id }}">{{ $etiqueta }}</option>
            @endforeach
        </select>
    </div>

    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] text-slate-500 uppercase border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Referencia</th>
                        <th class="px-4 py-3 font-semibold">Tipo / Concepto</th>
                        <th class="px-4 py-3 font-semibold">Pagador</th>
                        <th class="px-4 py-3 font-semibold">Método</th>
                        <th class="px-4 py-3 font-semibold">Monto</th>
                        <th class="px-4 py-3 font-semibold">Estado</th>
                        <th class="px-4 py-3 font-semibold">Fecha</th>
                        <th class="px-4 py-3 text-right font-semibold">Recibo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($pagos as $pago)
                        <tr wire:key="pago-admin-{{ $pago->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-700 dark:text-slate-300">
                                <div>{{ $pago->referencia_local }}</div>
                                @if($pago->paypal_capture_id)
                                    <div class="text-[10px] text-slate-400">CAP: {{ $pago->paypal_capture_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :color="$pago->tipo_pago_id->color()">{{ $pago->tipo_pago_id->etiqueta() }}</x-ui.badge>
                                @if($pago->curso)
                                    <p class="text-[11px] font-semibold text-slate-800 dark:text-slate-200 mt-1">{{ $pago->curso->titulo }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $pago->pagador_nombre ?: '—' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $pago->pagador_correo }}</p>
                                @if($pago->pagador_pais || $pago->pagador_telefono)
                                    <p class="text-[10px] text-slate-400">{{ collect([$pago->pagador_pais, $pago->pagador_telefono])->filter()->implode(' · ') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $pago->etiquetaMetodo() }}</td>
                            <td class="px-4 py-3 font-black text-slate-900 dark:text-white">{{ $pago->montoFormateado() }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :color="$pago->estado_pago_id->color()">{{ $pago->estado_pago_id->etiqueta() }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ ($pago->pagado_en ?? $pago->created_at)?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('pagos.recibo', ['referencia' => $pago->referencia_local]) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white font-bold transition">
                                    Ver ↗
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                Aún no se han registrado pagos ni donaciones.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pagos->hasPages())
            <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $pagos->links() }}</div>
        @endif
    </div>
</div>
