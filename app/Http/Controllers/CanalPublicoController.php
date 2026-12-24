<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionSitio;
use App\Models\PublicacionCanal;
use App\Models\Usuario;
use App\Services\ServicioSanitizadorHtml;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CanalPublicoController extends Controller
{
    public function mostrar(Request $request, string $slug, ServicioSanitizadorHtml $sanitizador): View
    {
        $publicacion = PublicacionCanal::query()
            ->with('autor')
            ->where('slug', $slug)
            ->firstOrFail();

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();
        if (! $publicacion->estaPublicada() && ! $esEditorial) {
            abort(404);
        }

        return view('publico.canal.mostrar', [
            'publicacion' => $publicacion,
            'sanitizador' => $sanitizador,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }
}
