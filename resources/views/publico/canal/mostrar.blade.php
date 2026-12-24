<x-layouts.publico :titulo="$publicacion->titulo" :descripcion="$publicacion->resumen" :imagenOg="\App\Models\Leccion::resolverUrlPublica($publicacion->imagen_portada)">
    <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <a href="{{ route('canal.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
            ← Volver al Canal y Comunidad
        </a>

        <header class="space-y-4 border-b border-slate-200 dark:border-slate-800 pb-6">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <x-ui.badge :color="$publicacion->tipo_publicacion_id->color()">{{ $publicacion->tipo_publicacion_id->etiqueta() }}</x-ui.badge>
                @if($publicacion->duracion_texto)
                    <span class="font-mono text-slate-500 dark:text-slate-400">{{ $publicacion->duracion_texto }}</span>
                    <span class="text-slate-400">·</span>
                @endif
                @if($publicacion->publicado_en)
                    <time datetime="{{ $publicacion->publicado_en->toDateString() }}" class="text-slate-500 dark:text-slate-400">{{ $publicacion->publicado_en->format('d/m/Y') }}</time>
                @endif
                @if($publicacion->autor)
                    <span class="text-slate-400">·</span>
                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $publicacion->autor->nombre }}</span>
                @endif
            </div>

            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">{{ $publicacion->titulo }}</h1>
            <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed">{{ $publicacion->resumen }}</p>

            @if(\App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($publicacion->url_recurso, false))
                <div class="pt-1">
                    <a href="{{ $publicacion->url_recurso }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                        Abrir recurso asociado ↗
                    </a>
                </div>
            @endif
        </header>

        @if($publicacion->urlVideoEmbed())
            <div class="aspect-video rounded-3xl overflow-hidden bg-slate-950 border border-slate-200 dark:border-slate-800 shadow-lg">
                <iframe src="{{ $publicacion->urlVideoEmbed() }}" title="{{ $publicacion->titulo }}" class="w-full h-full" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        @elseif($publicacion->urlVideoDirecto())
            <video controls class="w-full aspect-video rounded-3xl bg-black border border-slate-200 dark:border-slate-800 shadow-lg" preload="metadata">
                <source src="{{ $publicacion->urlVideoDirecto() }}">
            </video>
        @elseif($publicacion->urlVideoExternoNoEmbed())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/70 p-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-bold text-rose-900 dark:text-rose-200">Video disponible en plataforma externa</p>
                <a href="{{ $publicacion->urlVideoExternoNoEmbed() }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold transition">
                    Ver video externo ↗
                </a>
            </div>
        @endif

        @if($publicacion->contenido_markdown)
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 contenido-prose">
                {!! $sanitizador->markdownSeguro($publicacion->contenido_markdown) !!}
            </div>
        @endif

        <x-publico.visor-etapas-multimedia
            :etapas="$publicacion->etapasNormalizadas()"
            titulo-seccion="Contenido Multimedia de la Publicación"
            :tipo-modelo="\App\Models\PublicacionCanal::class"
            :modelo-id="$publicacion->id" />

        <livewire:publico.caja-comentarios
            :tipoModelo="\App\Models\PublicacionCanal::class"
            :modeloId="$publicacion->id" />
    </article>
</x-layouts.publico>
