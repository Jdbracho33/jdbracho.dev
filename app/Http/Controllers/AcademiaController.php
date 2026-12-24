<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Models\CategoriaContenido;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\RutaAprendizaje;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioDiplomaPdf;
use App\Services\ServicioSanitizadorHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AcademiaController extends Controller
{
    public function index(Request $request): View
    {
        $categoriaCruda = $request->query('categoria');
        $categoriaSlug = is_scalar($categoriaCruda) ? trim((string) $categoriaCruda) : '';
        $nivelCrudo = $request->query('nivel');
        $nivel = is_scalar($nivelCrudo) && ctype_digit(trim((string) $nivelCrudo)) && NivelCursoEnum::tryFrom((int) trim((string) $nivelCrudo)) !== null
            ? trim((string) $nivelCrudo)
            : null;

        $cursos = Curso::query()
            ->with(['categoria', 'instructor'])
            ->withCount(['modulos', 'lecciones' => fn ($q) => $q->where('lecciones.publicada', true)])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->when($categoriaSlug !== '', fn ($q) => $q->whereHas('categoria', fn ($c) => $c->where('slug', $categoriaSlug)))
            ->when($nivel !== null && $nivel !== '', fn ($q) => $q->where('nivel_id', (int) $nivel))
            ->orderByDesc('destacado')
            ->latest('publicado_en')
            ->paginate(12)
            ->withQueryString();

        $categorias = CategoriaContenido::query()
            ->where('activa', true)
            ->whereIn('tipo', ['cursos', 'general'])
            ->orderBy('nombre')
            ->get();

        return view('publico.academia.index', [
            'cursos' => $cursos,
            'categorias' => $categorias,
            'categoriaActiva' => $categoriaSlug,
            'nivelActivo' => $nivel,
            'niveles' => NivelCursoEnum::opciones(),
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    public function rutas(): View
    {
        $rutas = RutaAprendizaje::query()
            ->with(['cursos' => fn ($q) => $q->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)->withCount(['lecciones' => fn ($l) => $l->where('lecciones.publicada', true)])])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->orderBy('orden')
            ->get();

        return view('publico.academia.rutas', [
            'rutas' => $rutas,
        ]);
    }

    public function mostrar(Request $request, string $slug, ServicioSanitizadorHtml $sanitizador, ServicioAcademia $servicioAcademia): View
    {
        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        $curso = Curso::query()
            ->with([
                'categoria',
                'instructor',
                'modulos.lecciones' => fn ($q) => $esEditorial ? $q : $q->where('publicada', true),
            ])
            ->withCount('inscripciones')
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $curso->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        $inscripcion = $usuario
            ? InscripcionCurso::query()->where('usuario_id', $usuario->id)->where('curso_id', $curso->id)->first()
            : null;

        $certificado = $usuario
            ? Certificado::query()->where('usuario_id', $usuario->id)->where('curso_id', $curso->id)->first()
            : null;

        $puedeAccederPago = $servicioAcademia->puedeAccederCurso($usuario, $curso);

        return view('publico.academia.mostrar', [
            'curso' => $curso,
            'inscripcion' => $inscripcion,
            'certificado' => $certificado,
            'esEditorial' => $esEditorial,
            'puedeAccederPago' => $puedeAccederPago,
            'sanitizador' => $sanitizador,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    public function inscribir(Request $request, string $slug, ServicioAcademia $servicioAcademia): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        if (! $usuario->activo) {
            abort(403, 'Tu cuenta se encuentra suspendida o inactiva.');
        }

        if (! $usuario->tienePermiso('cursos.estudiar')) {
            abort(403, 'Tu rol actual no tiene permiso para inscribirse o estudiar en la academia.');
        }

        $curso = Curso::query()
            ->where('slug', $slug)
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->firstOrFail();

        if (! $servicioAcademia->puedeAccederCurso($usuario, $curso)) {
            abort(403, 'Este curso es de pago y requiere licencia o autorización activa.');
        }

        $servicioAcademia->inscribir($usuario, $curso);

        return new RedirectResponse(route('aula.ver', ['curso' => $curso->slug]));
    }

    public function verificarCertificado(string $codigo): View
    {
        $certificado = Certificado::query()
            ->with(['usuario', 'curso.instructor'])
            ->where('codigo_verificacion', $codigo)
            ->firstOrFail();

        return view('publico.academia.certificado', [
            'certificado' => $certificado,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    public function descargarCertificadoPdf(string $codigo, ServicioDiplomaPdf $servicioPdf): Response
    {
        $certificado = Certificado::query()
            ->with(['usuario', 'curso.instructor'])
            ->where('codigo_verificacion', $codigo)
            ->firstOrFail();

        $binarioPdf = $servicioPdf->generarPdf($certificado, ConfiguracionSitio::obtener());
        $codigoLimpio = preg_replace('/[^a-zA-Z0-9_-]/', '', $certificado->codigo_verificacion) ?: 'certificado';

        return response($binarioPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="certificado-'.$codigoLimpio.'.pdf"',
            'Content-Length' => (string) strlen($binarioPdf),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
