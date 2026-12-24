@props([
    'columna',
    'ordenColumna' => '',
    'ordenDireccion' => 'asc',
    'pagina' => null,
    'align' => 'left',
])
@php
    $activo = ($ordenColumna === $columna);
    $alignClass = match ($align) {
        'right' => 'justify-end text-right',
        'center' => 'justify-center text-center',
        default => 'justify-start text-left',
    };
    $accion = ($pagina !== null && $pagina !== '')
        ? "ordenarPor('{$columna}', '{$pagina}')"
        : "ordenarPor('{$columna}')";
@endphp
<th {{ $attributes->merge(['class' => 'select-none']) }} data-server-sort="true" aria-sort="{{ $activo ? ($ordenDireccion === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <div class="inline-flex items-center gap-1 w-full {{ $alignClass }}">
        <button type="button"
                wire:click="{{ $accion }}"
                class="inline-flex items-center gap-1 font-semibold uppercase tracking-wider hover:text-indigo-600 dark:hover:text-indigo-400 transition cursor-pointer group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 rounded">
            <span>{{ $slot }}</span>
            <span class="no-print text-[10px] leading-none shrink-0 {{ $activo ? 'text-indigo-600 dark:text-indigo-400 font-black' : 'text-slate-500/70 dark:text-slate-400/70 group-hover:text-indigo-500 dark:group-hover:text-indigo-300' }}" aria-hidden="true">
                @if($activo)
                    {{ $ordenDireccion === 'asc' ? '▲' : '▼' }}
                @else
                    ⇅
                @endif
            </span>
        </button>
        @isset($extra)
            {{ $extra }}
        @endisset
    </div>
</th>
