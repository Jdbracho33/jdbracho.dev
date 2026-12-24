<div class="space-y-6">
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-black text-slate-900 dark:text-white">Registro Inmutable de Actividad</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Trazabilidad automática de cambios en usuarios, roles, configuración, licencias y contenido crítico.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <input type="search" wire:model.live.debounce.300ms="busqueda" aria-label="Buscar en bitácora" placeholder="Buscar acción, usuario, descripción o IP..."
                   class="w-full sm:w-64 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder-slate-400">
            <select wire:model.live="filtroAccion" aria-label="Filtrar por acción"
                    class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white">
                <option value="">Todas las acciones</option>
                @foreach($acciones as $acc)
                    <option value="{{ $acc }}">{{ $acc }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-950/70 text-[11px] uppercase text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <x-th-ordenable columna="created_at" :ordenColumna="$ordenColumna" :ordenDireccion="$ordenDireccion" class="px-4 py-3">Fecha</x-th-ordenable>
                        <th class="px-4 py-3">Actor</th>
                        <x-th-ordenable columna="accion" :ordenColumna="$ordenColumna" :ordenDireccion="$ordenDireccion" class="px-4 py-3">Acción</x-th-ordenable>
                        <th class="px-4 py-3">Descripción y Detalle</th>
                        <x-th-ordenable columna="direccion_ip" :ordenColumna="$ordenColumna" :ordenDireccion="$ordenDireccion" class="px-4 py-3">IP</x-th-ordenable>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($registros as $reg)
                        <tr wire:key="audit-row-{{ $reg->id }}" class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $reg->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $reg->usuario?->nombre ?? 'Sistema / CLI' }}</p>
                                @if($reg->usuario?->email)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $reg->usuario->email }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-ui.badge color="indigo">{{ $reg->accion }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 space-y-1.5">
                                <p class="text-slate-800 dark:text-slate-200 font-medium">{{ $reg->descripcion }}</p>
                                @if(! empty($reg->cambios_json))
                                    <details class="text-[11px]">
                                        <summary class="cursor-pointer font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Ver cambios JSON</summary>
                                        <pre class="mt-1.5 p-2.5 rounded-lg bg-slate-950 text-emerald-300 font-mono text-[10px] overflow-x-auto max-w-md">{{ json_encode($reg->cambios_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $reg->direccion_ip ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                Aún no hay eventos registrados en la bitácora de auditoría.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registros->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $registros->links() }}</div>
        @endif
    </div>
</div>
