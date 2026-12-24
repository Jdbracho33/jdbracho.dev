<?php

namespace App\Livewire\Publico;

use App\Enums\EstadoComentarioEnum;
use App\Models\Articulo;
use App\Models\Comentario;
use App\Models\ConfiguracionSitio;
use App\Models\Leccion;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioAuditoria;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CajaComentarios extends Component
{
    /** @var list<class-string<Model>> */
    public const MODELOS_PERMITIDOS = [
        Articulo::class,
        Leccion::class,
        ProyectoPortafolio::class,
        Programa::class,
        PublicacionCanal::class,
    ];

    #[Locked]
    public string $tipoModelo;

    #[Locked]
    public int $modeloId;

    public string $autor_nombre = '';

    public string $autor_correo = '';

    public string $contenido = '';

    public function mount(string $tipoModelo, int $modeloId): void
    {
        abort_unless(in_array($tipoModelo, self::MODELOS_PERMITIDOS, true), 400);
        $this->tipoModelo = $tipoModelo;
        $this->modeloId = $modeloId;
        $this->verificarAccesoComentable();

        if ($usuario = Auth::user()) {
            $this->autor_nombre = $usuario->nombre;
            $this->autor_correo = $usuario->email;
        }
    }

    public function publicarComentario(): void
    {
        $recurso = $this->verificarAccesoComentable();

        if (! $this->comentariosEstanActivosEn($recurso)) {
            $this->addError('contenido', 'Los comentarios se encuentran desactivados en esta publicación.');

            return;
        }

        $claveThrottle = 'comentario:'.request()->ip();
        if (RateLimiter::tooManyAttempts($claveThrottle, 6)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            throw ValidationException::withMessages([
                'contenido' => "Has comentado varias veces seguidas. Espera {$segundos} segundos.",
            ]);
        }

        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if ($usuario instanceof Usuario) {
            // Para usuarios autenticados, la identidad siempre proviene del servidor (evita suplantación)
            $this->autor_nombre = $usuario->nombre;
            $this->autor_correo = $usuario->email;
        }

        $datos = $this->validate([
            'autor_nombre' => ['required', 'string', 'min:2', 'max:120'],
            'autor_correo' => ['nullable', 'email', 'max:150'],
            'contenido' => ['required', 'string', 'min:4', 'max:1500'],
        ], [
            'contenido.required' => 'Escribe tu comentario o pregunta antes de enviar.',
        ]);

        $contenidoLimpio = trim(strip_tags($datos['contenido']));
        if (mb_strlen($contenidoLimpio) < 4) {
            $this->addError('contenido', 'El comentario debe contener al menos 4 caracteres de texto válido.');

            return;
        }

        RateLimiter::hit($claveThrottle, 120);

        $esUsuarioSuspendido = $usuario instanceof Usuario && ! $usuario->activo;
        $esEditorialActivo = $usuario instanceof Usuario && $usuario->esEquipoEditorialActivo();
        $autoAprobado = ! $esUsuarioSuspendido
            && (ConfiguracionSitio::obtener()->comentariosAutoaprobados() || $esEditorialActivo);

        $nombreAutor = $usuario instanceof Usuario ? $usuario->nombre : trim($datos['autor_nombre']);
        $correoAutor = $usuario instanceof Usuario
            ? $usuario->email
            : (trim((string) ($datos['autor_correo'] ?? '')) !== '' ? trim((string) $datos['autor_correo']) : null);

        Comentario::query()->create([
            'comentable_type' => $this->tipoModelo,
            'comentable_id' => $this->modeloId,
            'usuario_id' => $usuario?->id,
            'autor_nombre' => $nombreAutor,
            'autor_correo' => $correoAutor,
            'contenido' => $contenidoLimpio,
            'estado_comentario_id' => $autoAprobado
                ? EstadoComentarioEnum::APROBADO->value
                : EstadoComentarioEnum::PENDIENTE->value,
        ]);

        $this->resetValidation();
        $this->reset(['contenido']);
        $this->dispatch(
            'alerta',
            mensaje: $autoAprobado ? 'Comentario publicado.' : 'Comentario recibido y pendiente de moderación.',
            tipo: 'success'
        );
    }

    public function alternarComentariosRecurso(): void
    {
        $this->autorizarModeracion();
        $recurso = $this->verificarAccesoComentable();

        $actual = (bool) ($recurso->getAttributes()['comentarios_habilitados'] ?? true);
        $nuevo = ! $actual;
        $recurso->update(['comentarios_habilitados' => $nuevo]);

        ServicioAuditoria::registrar(
            'comentario.estado_recurso_actualizado',
            ($nuevo ? 'Activó' : 'Desactivó').' los comentarios en '.class_basename($this->tipoModelo)." #{$this->modeloId}.",
            $this->tipoModelo,
            $this->modeloId
        );

        $this->dispatch(
            'alerta',
            mensaje: $nuevo ? 'Comentarios activados en esta publicación.' : 'Comentarios desactivados en esta publicación.',
            tipo: 'info'
        );
    }

    public function desactivarComentario(int $comentarioId): void
    {
        $this->autorizarModeracion();

        $comentario = Comentario::query()
            ->where('comentable_type', $this->tipoModelo)
            ->where('comentable_id', $this->modeloId)
            ->findOrFail($comentarioId);

        $comentario->update(['estado_comentario_id' => EstadoComentarioEnum::RECHAZADO->value]);

        ServicioAuditoria::registrar(
            'comentario.desactivado',
            "Desactivó/ocultó el comentario #{$comentario->id} ({$comentario->autor_nombre}).",
            Comentario::class,
            $comentario->id
        );

        $this->dispatch('alerta', mensaje: 'Comentario desactivado y ocultado del público.', tipo: 'info');
    }

    public function eliminarComentario(int $comentarioId): void
    {
        $this->autorizarModeracion();

        $comentario = Comentario::query()
            ->where('comentable_type', $this->tipoModelo)
            ->where('comentable_id', $this->modeloId)
            ->findOrFail($comentarioId);

        $autor = $comentario->autor_nombre;
        $comentario->delete();

        ServicioAuditoria::registrar(
            'comentario.eliminado',
            "Eliminó permanentemente el comentario #{$comentarioId} ({$autor}).",
            Comentario::class,
            $comentarioId
        );

        $this->dispatch('alerta', mensaje: 'Comentario eliminado permanentemente.', tipo: 'info');
    }

    private function puedeModerar(): bool
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! ($usuario instanceof Usuario) || ! $usuario->activo) {
            return false;
        }

        if ($usuario->esSuperAdmin() || $usuario->tienePermiso('blog.gestionar') || $usuario->tienePermiso('configuracion.gestionar')) {
            return true;
        }

        $permisoModulo = match ($this->tipoModelo) {
            ProyectoPortafolio::class => 'portafolio.gestionar',
            Programa::class => 'programas.gestionar',
            Leccion::class => 'cursos.gestionar',
            PublicacionCanal::class => 'canal.gestionar',
            default => 'blog.gestionar',
        };

        return $usuario->tienePermiso($permisoModulo);
    }

    private function autorizarModeracion(): void
    {
        if (! $this->puedeModerar()) {
            abort(403, 'No tienes permisos para administrar comentarios.');
        }
    }

    private function comentariosEstanActivosEn(Model $recurso): bool
    {
        if (! ConfiguracionSitio::obtener()->comentariosHabilitadosGlobal()) {
            return false;
        }

        $habilitadoRecurso = (bool) ($recurso->getAttributes()['comentarios_habilitados'] ?? true);
        if (! $habilitadoRecurso) {
            return false;
        }

        if ($recurso instanceof Leccion) {
            $curso = $recurso->relationLoaded('modulo') ? $recurso->modulo?->curso : $recurso->modulo()->with('curso')->first()?->curso;
            if ($curso && ! (bool) ($curso->getAttributes()['comentarios_habilitados'] ?? true)) {
                return false;
            }
        }

        return true;
    }

    private function verificarAccesoComentable(): Model
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        $esEditorial = $usuario instanceof Usuario && $usuario->esEquipoEditorialActivo();

        if ($this->tipoModelo === Articulo::class) {
            $articulo = Articulo::query()->find($this->modeloId);
            if (! $articulo || (! $articulo->estaPublicado() && ! $esEditorial)) {
                abort(404);
            }
            if (! app(ServicioVisibilidadContenido::class)->puedeAcceder($articulo->visibilidad_id, $usuario)) {
                abort(403, 'No tienes autorización para comentar en este artículo.');
            }

            return $articulo;
        }

        if ($this->tipoModelo === Leccion::class) {
            $leccion = Leccion::query()->with('modulo.curso')->find($this->modeloId);
            $curso = $leccion?->modulo?->curso;
            if (! $leccion || ! $curso || ((! $leccion->publicada || ! $curso->estaPublicado()) && ! $esEditorial)) {
                abort(404);
            }
            if (! $esEditorial && ($usuario === null || ! $usuario->activo || ! $usuario->tienePermiso('cursos.estudiar'))) {
                abort(403, 'No tienes autorización para comentar en esta lección.');
            }
            if (! $esEditorial && ! app(ServicioAcademia::class)->puedeAccederCurso($usuario, $curso)) {
                abort(403, 'No tienes autorización para comentar en este curso de pago.');
            }

            return $leccion;
        }

        if ($this->tipoModelo === ProyectoPortafolio::class) {
            $proyecto = ProyectoPortafolio::query()->find($this->modeloId);
            if (! $proyecto || (! $proyecto->estaPublicado() && ! $esEditorial)) {
                abort(404);
            }

            return $proyecto;
        }

        if ($this->tipoModelo === Programa::class) {
            $programa = Programa::query()->find($this->modeloId);
            if (! $programa || (! $programa->estaPublicado() && ! $esEditorial)) {
                abort(404);
            }
            if (! app(ServicioVisibilidadContenido::class)->puedeAcceder($programa->visibilidad_id, $usuario)) {
                abort(403, 'No tienes autorización para comentar en este programa.');
            }

            return $programa;
        }

        $publicacion = PublicacionCanal::query()->find($this->modeloId);
        if (! $publicacion || (! $publicacion->estaPublicada() && ! $esEditorial)) {
            abort(404);
        }

        return $publicacion;
    }

    public function render()
    {
        $recurso = $this->verificarAccesoComentable();
        $config = ConfiguracionSitio::obtener();
        $comentariosGlobalActivos = $config->comentariosHabilitadosGlobal();
        $comentariosRecursoActivos = (bool) ($recurso->getAttributes()['comentarios_habilitados'] ?? true);
        $comentariosActivos = $this->comentariosEstanActivosEn($recurso);

        $consultaBase = Comentario::query()
            ->where('comentable_type', $this->tipoModelo)
            ->where('comentable_id', $this->modeloId)
            ->where('estado_comentario_id', EstadoComentarioEnum::APROBADO->value);

        $totalComentarios = (clone $consultaBase)->count();
        $comentarios = $consultaBase
            ->with('usuario')
            ->latest('id')
            ->limit(30)
            ->get();

        return view('livewire.publico.caja-comentarios', [
            'comentarios' => $comentarios,
            'totalComentarios' => $totalComentarios,
            'comentariosActivos' => $comentariosActivos,
            'comentariosGlobalActivos' => $comentariosGlobalActivos,
            'comentariosRecursoActivos' => $comentariosRecursoActivos,
            'puedeModerar' => $this->puedeModerar(),
        ]);
    }
}
