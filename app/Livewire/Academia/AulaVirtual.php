<?php

namespace App\Livewire\Academia;

use App\Models\Certificado;
use App\Models\Curso;
use App\Models\EvaluacionModulo;
use App\Models\IntentoEvaluacion;
use App\Models\Leccion;
use App\Models\ProgresoLeccion;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioSanitizadorHtml;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.publico', ['titulo' => 'Aula Virtual'])]
class AulaVirtual extends Component
{
    #[Locked]
    public int $cursoId;

    #[Locked]
    public ?int $leccionActivaId = null;

    #[Locked]
    public int $progresoPorcentaje = 0;

    /** @var array<int> */
    #[Locked]
    public array $leccionesCompletadasIds = [];

    #[Locked]
    public ?string $codigoCertificado = null;

    public bool $autoAvanzar = false;

    // Evaluaciones / Quizzes del curso
    #[Locked]
    public ?int $evaluacionActivaId = null;

    /** @var array<int, int|string> */
    public array $respuestasEvaluacion = [];

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $resultadoEvaluacion = null;

    /** @var array<int> */
    #[Locked]
    public array $evaluacionesAprobadasIds = [];

    #[Locked]
    public int $evaluacionesPendientes = 0;

    public function mount(string $curso, ?string $leccion = null, ?ServicioAcademia $servicioAcademia = null): void
    {
        $usuario = $this->usuarioActivo();

        $modeloCurso = Curso::query()
            ->with(['modulos.lecciones'])
            ->where('slug', $curso)
            ->firstOrFail();

        $esEditorial = $usuario->esEquipoEditorialActivo();
        if (! $modeloCurso->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        $servicioAcademia = $servicioAcademia ?? app(ServicioAcademia::class);
        if (! $servicioAcademia->puedeAccederCurso($usuario, $modeloCurso)) {
            abort(403, 'Este curso es de pago y requiere licencia o autorización activa para acceder al aula.');
        }

        $inscripcion = $servicioAcademia->inscribir($usuario, $modeloCurso);

        $this->cursoId = $modeloCurso->id;
        $this->progresoPorcentaje = $inscripcion->progreso_porcentaje;

        $todasLecciones = $modeloCurso->modulos
            ->flatMap(fn ($m) => $esEditorial ? $m->lecciones : $m->lecciones->where('publicada', true))
            ->values();

        if ($leccion !== null) {
            $encontrada = $todasLecciones->firstWhere('slug', $leccion);
            $this->leccionActivaId = $encontrada?->id ?? $todasLecciones->first()?->id;
        } else {
            $this->leccionActivaId = $todasLecciones->first()?->id;
        }

        $this->sincronizarEstadoUsuario($usuario, $modeloCurso);
    }

    public function seleccionarLeccion(int $leccionId): void
    {
        $usuario = $this->usuarioActivo();
        $this->obtenerCursoAutorizado($usuario);
        $esEditorial = $usuario->esEquipoEditorialActivo();

        $pertenece = Leccion::query()
            ->whereKey($leccionId)
            ->when(! $esEditorial, fn ($q) => $q->where('publicada', true))
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $this->cursoId))
            ->exists();

        if ($pertenece) {
            $this->leccionActivaId = $leccionId;
            $this->evaluacionActivaId = null;
            $this->resultadoEvaluacion = null;
        }
    }

    public function irLeccionAnterior(): void
    {
        $usuario = $this->usuarioActivo();
        $this->obtenerCursoAutorizado($usuario);
        $ids = $this->idsLeccionesVisibles($usuario->esEquipoEditorialActivo());
        $pos = array_search($this->leccionActivaId, $ids, true);

        if ($pos !== false && $pos > 0) {
            $this->leccionActivaId = $ids[$pos - 1];
            $this->evaluacionActivaId = null;
            $this->resultadoEvaluacion = null;
        }
    }

    public function irLeccionSiguiente(): void
    {
        $usuario = $this->usuarioActivo();
        $this->obtenerCursoAutorizado($usuario);
        $ids = $this->idsLeccionesVisibles($usuario->esEquipoEditorialActivo());
        $pos = array_search($this->leccionActivaId, $ids, true);

        if ($pos !== false && isset($ids[$pos + 1])) {
            $this->leccionActivaId = $ids[$pos + 1];
            $this->evaluacionActivaId = null;
            $this->resultadoEvaluacion = null;
        }
    }

    public function abrirEvaluacion(int $evaluacionId): void
    {
        $usuario = $this->usuarioActivo();
        $this->obtenerCursoAutorizado($usuario);
        $eval = EvaluacionModulo::query()
            ->with('preguntas')
            ->whereKey($evaluacionId)
            ->where('activa', true)
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $this->cursoId))
            ->first();

        if (! $eval || $eval->preguntas->isEmpty()) {
            return;
        }

        $this->evaluacionActivaId = $eval->id;
        $this->respuestasEvaluacion = [];
        $this->resultadoEvaluacion = null;
    }

    #[On('quiz-temario-calificado')]
    public function refrescarTrasQuizTemario(ServicioAcademia $servicioAcademia): void
    {
        $usuario = $this->usuarioActivo();
        $curso = $this->obtenerCursoAutorizado($usuario, $servicioAcademia);
        $cert = $servicioAcademia->verificarYEmitirCertificadoSiCorresponde($usuario, $curso);
        $this->codigoCertificado = $cert?->codigo_verificacion;
        $this->sincronizarEstadoUsuario($usuario, $curso);
    }

    public function cerrarEvaluacion(): void
    {
        $this->evaluacionActivaId = null;
        $this->respuestasEvaluacion = [];
        $this->resultadoEvaluacion = null;
    }

    public function enviarEvaluacion(ServicioAcademia $servicioAcademia): void
    {
        $usuario = $this->usuarioActivo();
        if (! $this->evaluacionActivaId) {
            return;
        }

        $claveThrottle = "aula-eval:{$usuario->id}:{$this->evaluacionActivaId}";
        if (RateLimiter::tooManyAttempts($claveThrottle, 10)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->dispatch('alerta', mensaje: "Has enviado demasiados intentos. Espera {$segundos} segundos antes de reintentar.", tipo: 'warning');

            return;
        }

        $curso = $this->obtenerCursoAutorizado($usuario, $servicioAcademia);
        $evaluacion = EvaluacionModulo::query()
            ->with('preguntas')
            ->whereKey($this->evaluacionActivaId)
            ->where('activa', true)
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $this->cursoId))
            ->firstOrFail();

        if (count($this->respuestasEvaluacion) < $evaluacion->preguntas->count()) {
            $this->dispatch('alerta', mensaje: 'Responde todas las preguntas antes de enviar la evaluación.', tipo: 'warning');

            return;
        }

        RateLimiter::hit($claveThrottle, 300);

        try {
            $resultado = $servicioAcademia->registrarIntentoEvaluacion($usuario, $curso, $evaluacion, $this->respuestasEvaluacion);
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage(), tipo: 'error');

            return;
        }

        $this->codigoCertificado = $resultado['certificado']?->codigo_verificacion;
        $this->resultadoEvaluacion = [
            'aprobado' => $resultado['aprobado'],
            'puntaje' => $resultado['puntaje'],
            'correctas' => $resultado['correctas'],
            'total' => $resultado['total'],
            'minimo' => (int) $evaluacion->puntaje_minimo,
        ];
        $this->sincronizarEstadoUsuario($usuario, $curso);

        if ($resultado['aprobado'] && $this->codigoCertificado && $this->progresoPorcentaje >= 100) {
            $this->dispatch('alerta', mensaje: '¡Evaluación aprobada y certificado UUID emitido!', tipo: 'success');
        } elseif ($resultado['aprobado']) {
            $this->dispatch('alerta', mensaje: "¡Evaluación aprobada con {$resultado['puntaje']}%!", tipo: 'success');
        } else {
            $this->dispatch('alerta', mensaje: "Obtuviste {$resultado['puntaje']}%. Necesitas al menos {$evaluacion->puntaje_minimo}% para aprobar. ¡Puedes reintentar!", tipo: 'warning');
        }
    }

    public function alternarCompletada(ServicioAcademia $servicioAcademia): void
    {
        $usuario = $this->usuarioActivo();

        if (! $this->leccionActivaId) {
            return;
        }

        $curso = $this->obtenerCursoAutorizado($usuario, $servicioAcademia);

        $leccion = Leccion::query()
            ->whereKey($this->leccionActivaId)
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $this->cursoId))
            ->first();

        if (! $leccion instanceof Leccion) {
            abort(404);
        }

        if (! $leccion->publicada) {
            $this->dispatch('alerta', mensaje: 'Las lecciones en borrador no se pueden marcar como completadas.', tipo: 'warning');

            return;
        }

        try {
            $resultado = $servicioAcademia->alternarLeccionCompletada($usuario, $curso, $leccion);
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage(), tipo: 'error');

            return;
        }

        $this->progresoPorcentaje = $resultado['inscripcion']->progreso_porcentaje;
        $this->codigoCertificado = $resultado['certificado']?->codigo_verificacion;
        $this->sincronizarEstadoUsuario($usuario, $curso);

        if ($this->progresoPorcentaje >= 100 && $this->codigoCertificado) {
            $this->dispatch('alerta', mensaje: '¡Felicitaciones! Has completado el curso y emitido tu certificado verificable.', tipo: 'success');
        } elseif ($this->progresoPorcentaje >= 100 && ($resultado['evaluaciones_pendientes'] ?? 0) > 0) {
            $this->dispatch('alerta', mensaje: '¡Lecciones al 100%! Aprueba la(s) evaluación(es) obligatoria(s) del curso para emitir tu certificado UUID.', tipo: 'warning');
        } else {
            $this->dispatch('alerta', mensaje: $resultado['completada'] ? 'Lección marcada como completada.' : 'Lección desmarcada.', tipo: 'info');
        }

        if ($resultado['completada'] && $this->autoAvanzar) {
            $this->irLeccionSiguiente();
        }
    }

    /**
     * @return list<int>
     */
    private function idsLeccionesVisibles(bool $esEditorial): array
    {
        return Curso::query()
            ->with(['modulos.lecciones'])
            ->findOrFail($this->cursoId)
            ->modulos
            ->flatMap(fn ($m) => $esEditorial ? $m->lecciones : $m->lecciones->where('publicada', true))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function obtenerCursoAutorizado(Usuario $usuario, ?ServicioAcademia $servicioAcademia = null): Curso
    {
        $curso = Curso::query()->findOrFail($this->cursoId);
        if (! $curso->estaPublicado() && ! $usuario->esEquipoEditorialActivo()) {
            abort(404);
        }

        $servicioAcademia = $servicioAcademia ?? app(ServicioAcademia::class);
        if (! $servicioAcademia->puedeAccederCurso($usuario, $curso)) {
            abort(403, 'No tienes autorización activa para acceder a este curso de pago.');
        }

        return $curso;
    }

    private function usuarioActivo(): Usuario
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->activo) {
            abort(403, 'Tu cuenta se encuentra suspendida o inactiva.');
        }

        if (! $usuario->tienePermiso('cursos.estudiar')) {
            abort(403, 'Tu rol actual no tiene permiso para acceder al aula virtual.');
        }

        return $usuario;
    }

    private function sincronizarEstadoUsuario(Usuario $usuario, Curso $curso): void
    {
        $idsCurso = $curso->lecciones()->pluck('lecciones.id')->all();

        $this->leccionesCompletadasIds = $idsCurso !== []
            ? ProgresoLeccion::query()
                ->where('usuario_id', $usuario->id)
                ->whereIn('leccion_id', $idsCurso)
                ->where('completada', true)
                ->pluck('leccion_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $this->codigoCertificado = Certificado::query()
            ->where('usuario_id', $usuario->id)
            ->where('curso_id', $curso->id)
            ->value('codigo_verificacion');

        $idsEvalsCurso = EvaluacionModulo::query()
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $curso->id))
            ->pluck('id')
            ->all();

        $this->evaluacionesAprobadasIds = $idsEvalsCurso !== []
            ? IntentoEvaluacion::query()
                ->where('usuario_id', $usuario->id)
                ->whereIn('evaluacion_modulo_id', $idsEvalsCurso)
                ->where('aprobado', true)
                ->distinct('evaluacion_modulo_id')
                ->pluck('evaluacion_modulo_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $this->evaluacionesPendientes = app(ServicioAcademia::class)->evaluacionesObligatoriasPendientes($usuario, $curso);
    }

    public function render(ServicioSanitizadorHtml $sanitizador)
    {
        $usuario = $this->usuarioActivo();
        $esEditorial = $usuario->esEquipoEditorialActivo();

        $curso = Curso::query()
            ->with(['modulos.lecciones', 'modulos.evaluaciones.preguntas', 'instructor'])
            ->findOrFail($this->cursoId);

        if (! $curso->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        if (! app(ServicioAcademia::class)->puedeAccederCurso($usuario, $curso)) {
            abort(403, 'No tienes autorización activa para acceder a este curso de pago.');
        }

        $leccionesOrdenadas = $curso->modulos
            ->flatMap(fn ($m) => $esEditorial ? $m->lecciones : $m->lecciones->where('publicada', true))
            ->values();
        $idsOrdenados = $leccionesOrdenadas->pluck('id')->all();
        $posActual = $this->leccionActivaId !== null ? array_search($this->leccionActivaId, $idsOrdenados, true) : false;

        $leccionAnteriorId = ($posActual !== false && $posActual > 0) ? (int) $idsOrdenados[$posActual - 1] : null;
        $leccionSiguienteId = ($posActual !== false && isset($idsOrdenados[$posActual + 1])) ? (int) $idsOrdenados[$posActual + 1] : null;

        $leccionActiva = $this->leccionActivaId
            ? Leccion::query()
                ->with('modulo')
                ->whereKey($this->leccionActivaId)
                ->when(! $esEditorial, fn ($q) => $q->where('publicada', true))
                ->whereHas('modulo', fn ($q) => $q->where('curso_id', $this->cursoId))
                ->first()
            : null;

        $evaluacionActiva = $this->evaluacionActivaId
            ? EvaluacionModulo::query()
                ->with(['modulo', 'preguntas'])
                ->whereKey($this->evaluacionActivaId)
                ->where('activa', true)
                ->whereHas('modulo', fn ($q) => $q->where('curso_id', $this->cursoId))
                ->first()
            : null;

        $resumenQuizzesCurso = app(ServicioAcademia::class)->resumenQuizzesCurso($usuario, $curso);

        return view('livewire.academia.aula-virtual', [
            'curso' => $curso,
            'leccionActiva' => $leccionActiva,
            'evaluacionActiva' => $evaluacionActiva,
            'leccionAnteriorId' => $leccionAnteriorId,
            'leccionSiguienteId' => $leccionSiguienteId,
            'estaCompletada' => $leccionActiva && in_array($leccionActiva->id, $this->leccionesCompletadasIds, true),
            'esEditorial' => $esEditorial,
            'resumenQuizzesCurso' => $resumenQuizzesCurso,
            'sanitizador' => $sanitizador,
        ]);
    }
}
