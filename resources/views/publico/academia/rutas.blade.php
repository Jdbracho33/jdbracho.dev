<x-layouts.publico titulo="Rutas de Aprendizaje">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        <div class="space-y-2">
            <a href="{{ route('cursos.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">← Volver a Cursos</a>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white tracking-tight">Rutas de Aprendizaje</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">Secuencias guiadas paso a paso para dominar el stack completo desde cero hasta producción.</p>
        </div>

        <div class="space-y-6">
            @forelse($rutas as $ruta)
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <x-ui.badge :color="$ruta->nivel_id->color()">{{ $ruta->nivel_id->etiqueta() }}</x-ui.badge>
                        <span class="text-xs font-bold text-slate-500">{{ $ruta->cursos->count() }} cursos en secuencia</span>
                    </div>
                    <div class="space-y-1">
                        <h2 class="text-2xl font-black text-slate-900 dark:text-white">{{ $ruta->nombre }}</h2>
                        @if($ruta->descripcion)
                            <p class="text-sm text-slate-600 dark:text-slate-400">{{ $ruta->descripcion }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($ruta->cursos as $indice => $curso)
                            <a href="{{ route('cursos.mostrar', ['slug' => $curso->slug]) }}"
                               class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 hover:border-indigo-400 transition space-y-2">
                                <span class="text-[11px] font-black text-indigo-600 dark:text-indigo-400 uppercase">Paso {{ $indice + 1 }}</span>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $curso->titulo }}</h3>
                                <p class="text-xs text-slate-500">{{ $curso->lecciones_count }} lecciones</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500">
                    Próximamente publicaremos nuevas rutas guiadas.
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.publico>
