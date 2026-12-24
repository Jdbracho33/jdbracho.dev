<x-layouts.publico :titulo="$articulo->seo_titulo ?: $articulo->titulo" :descripcion="$articulo->seo_descripcion ?: $articulo->extracto" :imagenOg="$articulo->imagen_portada">
    <article class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <a href="{{ route('blog.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">← Volver al Blog Técnico</a>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-8">
                <header class="space-y-4 border-b border-slate-200 dark:border-slate-800 pb-6">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if($articulo->categoria) <x-ui.badge color="sky">{{ $articulo->categoria->nombre }}</x-ui.badge> @endif
                        @if($articulo->autor)
                            <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $articulo->autor->nombre }}</span>
                            <span class="text-slate-400">·</span>
                        @endif
                        @if($articulo->publicado_en)
                            <time datetime="{{ $articulo->publicado_en->toDateString() }}" class="text-slate-500 dark:text-slate-400">{{ $articulo->publicado_en->format('d/m/Y') }}</time>
                            <span class="text-slate-400">·</span>
                        @endif
                        <span class="text-slate-500 dark:text-slate-400">{{ $articulo->tiempo_lectura_min }} min de lectura</span>
                        <span class="text-slate-400">·</span>
                        <span class="text-slate-500 dark:text-slate-400">{{ number_format($articulo->vistas) }} vistas</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">{{ $articulo->titulo }}</h1>
                    <p class="text-base text-slate-600 dark:text-slate-400 leading-relaxed">{{ $articulo->extracto }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach($articulo->etiquetas as $et)
                            <x-ui.badge color="slate">#{{ $et->nombre }}</x-ui.badge>
                        @endforeach
                    </div>
                </header>

                @if($articulo->imagen_portada && \App\Models\Leccion::resolverUrlPublica($articulo->imagen_portada))
                    <figure class="rounded-3xl overflow-hidden bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg">
                        <img src="{{ \App\Models\Leccion::resolverUrlPublica($articulo->imagen_portada) }}" alt="{{ $articulo->titulo }}" loading="lazy" class="w-full max-h-[420px] object-cover">
                    </figure>
                @endif

                {{-- Contenido Markdown con botones de copiado automático en bloques <pre> --}}
                @if(trim((string) $articulo->contenido_markdown) !== '')
                    <div x-data="{
                            init() {
                                this.$el.querySelectorAll('pre').forEach((pre) => {
                                    if (pre.parentElement?.dataset?.copyWrapper) return;
                                    const wrapper = document.createElement('div');
                                    wrapper.dataset.copyWrapper = '1';
                                    wrapper.className = 'relative group';
                                    pre.parentNode.insertBefore(wrapper, pre);
                                    wrapper.appendChild(pre);
                                    pre.classList.add('pr-20');

                                    const btn = document.createElement('button');
                                    btn.type = 'button';
                                    btn.dataset.copyBtn = '1';
                                    btn.textContent = 'Copiar';
                                    btn.setAttribute('aria-label', 'Copiar código al portapapeles');
                                    btn.className = 'absolute top-2.5 right-2.5 z-10 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-indigo-600 text-slate-200 text-[11px] font-bold transition cursor-pointer';
                                    let timer = null;
                                    btn.addEventListener('click', async () => {
                                        const codeEl = pre.querySelector('code');
                                        const code = codeEl ? codeEl.innerText : pre.innerText;
                                        const ok = window.copiarAlPortapapeles
                                            ? await window.copiarAlPortapapeles(code)
                                            : false;
                                        if (!ok) return;
                                        btn.textContent = 'Copiado ✓';
                                        if (timer) clearTimeout(timer);
                                        timer = setTimeout(() => { btn.textContent = 'Copiar'; }, 1800);
                                    });
                                    wrapper.appendChild(btn);
                                });
                            }
                         }"
                         class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-9 contenido-prose text-slate-800 dark:text-slate-200">
                        {!! $htmlContenido !!}
                    </div>
                @endif

                {{-- Bloques Multimedia (Foto, Video, Texto, Enlace y Quiz por Etapas) --}}
                <x-publico.visor-etapas-multimedia
                    :etapas="$articulo->etapasNormalizadas()"
                    titulo-seccion="Contenido Multimedia y Recursos del Artículo"
                    :tipo-modelo="\App\Models\Articulo::class"
                    :modelo-id="$articulo->id" />

                {{-- Comentarios Polimórficos --}}
                <livewire:publico.caja-comentarios
                    :tipoModelo="\App\Models\Articulo::class"
                    :modeloId="$articulo->id" />
            </div>

            {{-- Tabla de Contenidos --}}
            <aside class="lg:col-span-4 space-y-5">
                @if($tablaContenidos !== [])
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 space-y-3 lg:sticky lg:top-24">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500">Tabla de contenidos</h2>
                        <nav class="space-y-1.5 text-xs">
                            @foreach($tablaContenidos as $item)
                                <a href="#{{ $item['ancla'] }}"
                                   class="block py-1 hover:text-indigo-600 dark:hover:text-indigo-400 transition {{ $item['nivel'] === 3 ? 'pl-4 text-slate-500 dark:text-slate-400' : 'font-bold text-slate-800 dark:text-slate-200' }}">
                                    {{ $item['texto'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                @endif
            </aside>
        </div>
    </article>
</x-layouts.publico>
