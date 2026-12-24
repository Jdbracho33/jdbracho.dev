@php
    $contenedorClase = match ($pagina->plantilla) {
        'ancho_completo' => 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8',
        'landing' => 'max-w-6xl mx-auto px-4 sm:px-6 lg:px-8',
        'documentacion' => 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8',
        default => 'max-w-4xl mx-auto px-4 sm:px-6 lg:px-8',
    };
@endphp

<x-layouts.publico
    :titulo="$pagina->seo_titulo ?: $pagina->titulo"
    :descripcion="$pagina->seo_descripcion ?: $pagina->extracto"
    :imagenOg="$pagina->urlImagenPortada()">

    <article class="{{ $contenedorClase }} py-10 sm:py-14 space-y-8">
        {{-- Aviso si es borrador previsualizado por el equipo --}}
        @if(! $pagina->estaPublicada())
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/15 border border-amber-300 dark:border-amber-500/40 px-4 py-3 text-xs font-bold text-amber-800 dark:text-amber-200 flex items-center justify-between gap-3">
                <span>Vista previa de {{ $pagina->estado_id->etiqueta() }} — Solo visible para administradores y editores.</span>
                <a href="{{ route('admin.paginas.editar', ['pagina' => $pagina->id]) }}" class="underline">Volver al editor</a>
            </div>
        @endif

        {{-- Breadcrumbs --}}
        <nav aria-label="Migas de pan" class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('inicio') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-semibold">Inicio</a>
            @foreach($migas as $miga)
                <span>/</span>
                <a href="{{ url('/'.$miga->ruta_completa) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-semibold">{{ $miga->nombre }}</a>
            @endforeach
            <span>/</span>
            <span class="font-bold text-slate-900 dark:text-white">{{ $pagina->titulo }}</span>
        </nav>

        <div class="{{ $pagina->plantilla === 'documentacion' && $paginasHermanas->isNotEmpty() ? 'grid grid-cols-1 lg:grid-cols-12 gap-8' : '' }}">
            {{-- Sidebar de Documentación --}}
            @if($pagina->plantilla === 'documentacion' && $paginasHermanas->isNotEmpty())
                <aside class="lg:col-span-3 space-y-2 h-fit lg:sticky lg:top-24 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4">
                    <p class="text-[11px] font-black uppercase tracking-wider text-slate-500 px-2 pb-1">
                        {{ $pagina->carpeta?->nombre ?? 'Documentación' }}
                    </p>
                    @foreach($paginasHermanas as $hermana)
                        <a href="{{ url('/'.$hermana->ruta_completa) }}"
                           class="block px-3 py-2 rounded-xl text-xs font-semibold transition {{ $hermana->id === $pagina->id ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            {{ $hermana->titulo }}
                        </a>
                    @endforeach
                </aside>
            @endif

            <div class="{{ $pagina->plantilla === 'documentacion' && $paginasHermanas->isNotEmpty() ? 'lg:col-span-9' : '' }} space-y-8">
                {{-- Encabezado salvo plantilla landing si ya inicia con bloque Hero --}}
                @php
                    $iniciaConHero = $pagina->plantilla === 'landing'
                        && $pagina->bloquesVisibles->first()?->tipo_bloque_id === \App\Enums\TipoBloquePaginaEnum::HERO;
                @endphp

                @if(! $iniciaConHero)
                    <header class="space-y-3 border-b border-slate-200 dark:border-slate-800 pb-6">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <x-ui.badge :color="$pagina->visibilidad_id->color()">{{ $pagina->visibilidad_id->etiqueta() }}</x-ui.badge>
                            <span class="text-slate-500">{{ number_format($pagina->vistas) }} vistas</span>
                            @if($pagina->publicado_en)
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-500">{{ $pagina->publicado_en->format('d/m/Y') }}</span>
                            @endif
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">{{ $pagina->titulo }}</h1>
                        @if($pagina->extracto)
                            <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed">{{ $pagina->extracto }}</p>
                        @endif
                    </header>
                @endif

                {{-- Renderizado de Bloques Visibles --}}
                <div class="space-y-8">
                    @foreach($pagina->bloquesVisibles as $bloque)
                        @include('publico.cms.partials.bloque', [
                            'bloque' => $bloque,
                            'sanitizador' => $sanitizador,
                            'config' => $config,
                            'esH1' => $iniciaConHero && $loop->first,
                        ])
                    @endforeach
                </div>
            </div>
        </div>
    </article>
</x-layouts.publico>
