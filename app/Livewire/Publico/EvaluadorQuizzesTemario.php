<?php

namespace App\Livewire\Publico;

use App\Models\Articulo;
use App\Models\IntentoQuizTemario;
use App\Models\Leccion;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use App\Models\ServicioAgencia;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioBloquesMultimedia;
use App\Services\ServicioVisibilidadContenido;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EvaluadorQuizzesTemario extends Component
{
    /** @var list<class-string<Model>> */
    public const MODELOS_PERMITIDOS = [
        ProyectoPortafolio::class,
        ServicioAgencia::class,
        Programa::class,
        Articulo::class,
        PublicacionCanal::class,
        Leccion::class,
    ];

    #[Locked]
    public string $tipoModelo;

    #[Locked]
    public int $modeloId;

    /** @var array<string, array<string, int|string>> */
    public array $respuestas = [];

    /** @var array<string, array<string, mixed>> */
    #[Locked]
    public array $ultimoResultado = [];

    public function mount(string $tipoModelo, int $modeloId): void
    {
        abort_unless(in_array($tipoModelo, self::MODELOS_PERMITIDOS, true), 400);
        $this->tipoModelo = $tipoModelo;
        $this->modeloId = $modeloId;
        $this->verificarAccesoRecurso();
    }

    public function calificarQuiz(string $etapaId, ServicioBloquesMultimedia $servicio): void
    {
        $recurso = $this->verificarAccesoRecurso();
        /** @var Usuario|null $actor */
        $actor = Auth::user();
        $identificador = $actor ? 'u:'.$actor->id : 'ip:'.request()->ip();
        $modeloCorto = class_basename($this->tipoModelo);
        $claveThrottle = "quiz-temario:{$identificador}:{$modeloCorto}:{$this->modeloId}:{$etapaId}";
        if (RateLimiter::tooManyAttempts($claveThrottle, 15)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->dispatch('alerta', mensaje: "Has enviado demasiados intentos de este quiz. Espera {$segundos} segundos.", tipo: 'warning');

            return;
        }

        $etapasCrudas = is_array($recurso->etapas_json ?? null) ? $recurso->etapas_json : [];

        $etapaQuiz = null;
        foreach (array_values($etapasCrudas) as $idx => $et) {
            if (! is_array($et) || ($et['tipo'] ?? '') !== 'quiz') {
                continue;
            }
            $id = (string) ($et['id'] ?? 'etapa_'.($idx + 1));
            if ($id === $etapaId) {
                $etapaQuiz = $et;
                break;
            }
        }

        if (! $etapaQuiz || empty($etapaQuiz['quiz_preguntas'])) {
            $this->dispatch('alerta', mensaje: 'El quiz seleccionado no se encuentra disponible.', tipo: 'error');

            return;
        }

        $respuestasQuiz = is_array($this->respuestas[$etapaId] ?? null) ? $this->respuestas[$etapaId] : [];
        $totalPreguntas = count($etapaQuiz['quiz_preguntas']);
        if (count($respuestasQuiz) < $totalPreguntas) {
            $this->dispatch('alerta', mensaje: 'Responde todas las preguntas de este quiz antes de calificar.', tipo: 'warning');

            return;
        }

        RateLimiter::hit($claveThrottle, 300);

        try {
            $calificacion = $servicio->calificarQuizEtapa($etapaQuiz, $respuestasQuiz);
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage(), tipo: 'error');

            return;
        }

        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        $sesionClave = $usuario ? null : (string) session()->getId();

        IntentoQuizTemario::query()->create([
            'evaluable_type' => $this->tipoModelo,
            'evaluable_id' => $this->modeloId,
            'etapa_id' => $etapaId,
            'usuario_id' => $usuario?->id,
            'sesion_clave' => $sesionClave,
            'respuestas_json' => $calificacion['respuestas_limpias'],
            'correctas' => $calificacion['correctas'],
            'total_preguntas' => $calificacion['total'],
            'puntaje_porcentaje' => $calificacion['porcentaje'],
            'completado_en' => now(),
        ]);

        $resumen = $servicio->calcularResumenQuizzes($etapasCrudas, $this->obtenerMejoresPorcentajes());
        $pesoQuiz = (float) ($resumen['detalle'][$etapaId]['peso_puntos'] ?? 0.0);
        $puntosAporte = round($pesoQuiz * ($calificacion['porcentaje'] / 100.0), 1);

        $this->ultimoResultado[$etapaId] = [
            'correctas' => $calificacion['correctas'],
            'total' => $calificacion['total'],
            'porcentaje' => $calificacion['porcentaje'],
            'puntos_aporte' => $puntosAporte,
            'peso_puntos' => $pesoQuiz,
        ];

        if ($this->tipoModelo === Leccion::class) {
            $this->dispatch('quiz-temario-calificado');
        }

        if ($resumen['aprobado']) {
            $this->dispatch(
                'alerta',
                mensaje: "Quiz calificado (+{$puntosAporte} pts). ¡Puntaje acumulado: {$resumen['puntos_acumulados']} / 100 pts (Aprobado ≥ 50/100)!",
                tipo: 'success'
            );
        } else {
            $this->dispatch(
                'alerta',
                mensaje: "Quiz calificado (+{$puntosAporte} pts). Acumulado: {$resumen['puntos_acumulados']} / 100 pts (faltan {$resumen['puntos_faltantes']} pts para el mínimo de 50/100).",
                tipo: 'info'
            );
        }
    }

    /**
     * @return array<string, int> Mapa [etapa_id => mejor_porcentaje]
     */
    private function obtenerMejoresPorcentajes(): array
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        $consulta = IntentoQuizTemario::query()
            ->where('evaluable_type', $this->tipoModelo)
            ->where('evaluable_id', $this->modeloId);

        if ($usuario instanceof Usuario) {
            $consulta->where('usuario_id', $usuario->id);
        } else {
            $sesion = (string) session()->getId();
            if ($sesion === '') {
                return [];
            }
            $consulta->whereNull('usuario_id')->where('sesion_clave', $sesion);
        }

        return $consulta
            ->selectRaw('etapa_id, MAX(puntaje_porcentaje) as mejor')
            ->groupBy('etapa_id')
            ->pluck('mejor', 'etapa_id')
            ->map(static fn ($v): int => (int) $v)
            ->all();
    }

    private function verificarAccesoRecurso(): Model
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        $esEditorial = $usuario instanceof Usuario && $usuario->esEquipoEditorialActivo();

        if ($this->tipoModelo === ProyectoPortafolio::class) {
            $proyecto = ProyectoPortafolio::query()->find($this->modeloId);
            if (! $proyecto || (! $proyecto->estaPublicado() && ! $esEditorial)) {
                abort(404);
            }

            return $proyecto;
        }

        if ($this->tipoModelo === ServicioAgencia::class) {
            $servicio = ServicioAgencia::query()->find($this->modeloId);
            if (! $servicio || (! $servicio->activo && ! $esEditorial)) {
                abort(404);
            }

            return $servicio;
        }

        if ($this->tipoModelo === Programa::class) {
            $programa = Programa::query()->find($this->modeloId);
            if (! $programa || (! $programa->estaPublicado() && ! $esEditorial)) {
                abort(404);
            }
            if (! app(ServicioVisibilidadContenido::class)->puedeAcceder($programa->visibilidad_id, $usuario)) {
                abort(403, 'No tienes autorización para acceder a este programa.');
            }

            return $programa;
        }

        if ($this->tipoModelo === Articulo::class) {
            $articulo = Articulo::query()->find($this->modeloId);
            if (! $articulo || (! $articulo->estaPublicado() && ! $esEditorial)) {
                abort(404);
            }
            if (! app(ServicioVisibilidadContenido::class)->puedeAcceder($articulo->visibilidad_id, $usuario)) {
                abort(403, 'No tienes autorización para acceder a este artículo.');
            }

            return $articulo;
        }

        if ($this->tipoModelo === PublicacionCanal::class) {
            $pub = PublicacionCanal::query()->find($this->modeloId);
            if (! $pub || (! $pub->estaPublicada() && ! $esEditorial)) {
                abort(404);
            }

            return $pub;
        }

        $leccion = Leccion::query()->with('modulo.curso')->find($this->modeloId);
        $curso = $leccion?->modulo?->curso;
        if (! $leccion || ! $curso || ((! $leccion->publicada || ! $curso->estaPublicado()) && ! $esEditorial)) {
            abort(404);
        }
        if (! $esEditorial && ($usuario === null || ! $usuario->activo || ! $usuario->tienePermiso('cursos.estudiar'))) {
            abort(403, 'No tienes autorización para responder los quizzes de esta lección.');
        }
        if (! $esEditorial && ! app(ServicioAcademia::class)->puedeAccederCurso($usuario, $curso)) {
            abort(403, 'No tienes autorización para responder los quizzes de este curso de pago.');
        }

        return $leccion;
    }

    public function render(ServicioBloquesMultimedia $servicio)
    {
        $recurso = $this->verificarAccesoRecurso();
        $etapasCrudas = is_array($recurso->etapas_json ?? null) ? $recurso->etapas_json : [];
        $etapasNormalizadas = $servicio->normalizarEtapas($etapasCrudas);
        $quizzes = array_values(array_filter(
            $etapasNormalizadas,
            static fn (array $et): bool => ($et['tipo'] ?? '') === 'quiz' && ! empty($et['quiz_preguntas'])
        ));

        $resumen = $servicio->calcularResumenQuizzes($etapasCrudas, $this->obtenerMejoresPorcentajes());

        return view('livewire.publico.evaluador-quizzes-temario', [
            'quizzes' => $quizzes,
            'resumen' => $resumen,
        ]);
    }
}
