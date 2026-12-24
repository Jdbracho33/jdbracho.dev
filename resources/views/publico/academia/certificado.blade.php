<x-layouts.publico titulo="Verificación de Certificado">
    <section class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-5">
        <div class="print:hidden flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-emerald-50/90 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm text-emerald-900 dark:text-emerald-200">
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white font-black text-xs">✓</span>
                <span>
                    <strong>Credencial auténtica y vigente.</strong>
                    Registrada el {{ $certificado->emitido_en->format('d/m/Y') }}.
                </span>
            </div>
            @if($certificado->curso->estaPublicado())
                <a href="{{ route('cursos.mostrar', ['slug' => $certificado->curso->slug]) }}"
                   class="shrink-0 inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-500/40 text-xs font-bold text-emerald-800 dark:text-emerald-200 hover:bg-emerald-100/70 dark:hover:bg-emerald-900/40 transition">
                    Ver curso →
                </a>
            @endif
        </div>

        <x-ui.diploma-certificado
            :config="$config"
            :nombreEstudiante="$certificado->usuario->nombre"
            :tituloCurso="$certificado->curso->titulo"
            :nombreInstructor="$certificado->curso->instructor?->nombre"
            :nivelCurso="$certificado->curso->nivel_id?->etiqueta()"
            :duracionMinutos="$certificado->curso->duracion_estimada_min"
            :fechaEmision="$certificado->emitido_en->format('d/m/Y')"
            :codigoVerificacion="$certificado->codigo_verificacion" />
    </section>
</x-layouts.publico>
