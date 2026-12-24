<x-layouts.publico :titulo="$proyecto->titulo" :descripcion="$proyecto->resumen" :imagenOg="$proyecto->urlImagenPortada()">
    <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <a href="{{ route('portafolio.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
            ← Volver al Portafolio
        </a>

        <header class="space-y-4 border-b border-slate-200 dark:border-slate-800 pb-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge color="indigo">{{ $proyecto->categoria }}</x-ui.badge>
                @if($proyecto->cliente) <x-ui.badge color="slate">Cliente: {{ $proyecto->cliente }}</x-ui.badge> @endif
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">{{ $proyecto->titulo }}</h1>
            <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed">{{ $proyecto->resumen }}</p>

            @if(!empty($proyecto->tecnologias_json))
                <div class="flex flex-wrap gap-2">
                    @foreach($proyecto->tecnologias_json as $tech)
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300">{{ $tech }}</span>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap gap-3 pt-2">
                @if(\App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($proyecto->url_demo, false))
                    <a href="{{ $proyecto->url_demo }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">Ver demostración ↗</a>
                @endif
                @if(\App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($proyecto->url_repositorio, false))
                    <a href="{{ $proyecto->url_repositorio }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">Ver código fuente ↗</a>
                @endif
            </div>
        </header>

        @if($proyecto->urlImagenPortada())
            <figure class="rounded-3xl overflow-hidden bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg">
                <img src="{{ $proyecto->urlImagenPortada() }}" alt="{{ $proyecto->titulo }}" loading="lazy" class="w-full max-h-[480px] object-cover">
            </figure>
        @endif

        @if($proyecto->descripcion_markdown)
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 contenido-prose">
                {!! $sanitizador->markdownSeguro($proyecto->descripcion_markdown) !!}
            </div>
        @endif

        <x-publico.visor-etapas-multimedia
            :etapas="$proyecto->etapasNormalizadas()"
            titulo-seccion="Recorrido Visual y Multimedia del Proyecto"
            :tipo-modelo="\App\Models\ProyectoPortafolio::class"
            :modelo-id="$proyecto->id" />

        <livewire:publico.caja-comentarios
            :tipoModelo="\App\Models\ProyectoPortafolio::class"
            :modeloId="$proyecto->id" />
    </article>
</x-layouts.publico>
