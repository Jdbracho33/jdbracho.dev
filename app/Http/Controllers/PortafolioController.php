<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPublicacionEnum;
use App\Models\ConfiguracionSitio;
use App\Models\ProyectoPortafolio;
use App\Models\ServicioAgencia;
use App\Services\ServicioSanitizadorHtml;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortafolioController extends Controller
{
    public function index(Request $request): View
    {
        $categoriaCruda = $request->query('categoria');
        $categoria = is_scalar($categoriaCruda) ? trim((string) $categoriaCruda) : '';

        $proyectos = ProyectoPortafolio::query()
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->when($categoria !== '', fn ($q) => $q->where('categoria', $categoria))
            ->orderByDesc('destacado')
            ->orderBy('orden')
            ->latest('publicado_en')
            ->paginate(12)
            ->withQueryString();

        $categorias = ProyectoPortafolio::query()
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->select('categoria')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria');

        $servicios = ServicioAgencia::query()
            ->where('activo', true)
            ->orderByDesc('destacado')
            ->orderBy('orden')
            ->get();

        return view('publico.portafolio.index', [
            'proyectos' => $proyectos,
            'categorias' => $categorias,
            'categoriaActiva' => $categoria,
            'servicios' => $servicios,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    public function mostrar(Request $request, string $slug, ServicioSanitizadorHtml $sanitizador): View
    {
        $proyecto = ProyectoPortafolio::query()
            ->with('autor')
            ->where('slug', $slug)
            ->firstOrFail();

        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();
        if (! $proyecto->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        return view('publico.portafolio.mostrar', [
            'proyecto' => $proyecto,
            'sanitizador' => $sanitizador,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }
}
