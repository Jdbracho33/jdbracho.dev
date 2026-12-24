@props([
    'etiqueta',
    'valor',
    'detalle' => null,
    'color' => 'indigo',
])

@php
    $acento = match ($color) {
        'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        'amber' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
        'sky' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border-sky-500/20',
        'violet' => 'bg-violet-500/10 text-violet-600 dark:text-violet-400 border-violet-500/20',
        default => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20',
    };
@endphp

<div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-xs hover:shadow-md transition">
    <div class="flex items-start justify-between gap-3">
        <div class="space-y-1 min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $etiqueta }}</p>
            <p class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ $valor }}</p>
        </div>
        @isset($icono)
            <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $acento }}">
                {{ $icono }}
            </div>
        @endisset
    </div>
    @if($detalle)
        <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">{{ $detalle }}</p>
    @endif
</div>
