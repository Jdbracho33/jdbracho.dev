<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use App\Services\ServicioSanitizadorHtml;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function mostrar(
        Request $request,
        string $slug,
        ServicioSanitizadorHtml $sanitizador,
        ServicioAcademia $servicioAcademia,
        ServicioVisibilidadContenido $servicioVisibilidad
    ): View|RedirectResponse {
        $articulo = Articulo::query()
            ->with(['categoria', 'autor', 'etiquetas'])
            ->where('slug', $slug)
            ->firstOrFail();

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        if (! $articulo->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        if (! $servicioVisibilidad->puedeAcceder($articulo->visibilidad_id, $usuario)) {
            if ($usuario === null && $servicioVisibilidad->requiereAutenticacion($articulo->visibilidad_id)) {
                return redirect()->guest(route('login'));
            }
            abort(403, 'No tienes permisos para leer este artículo.');
        }

        $claveSesion = "blog_vista_articulo_{$articulo->id}";
        if ($articulo->estaPublicado() && ! $request->session()->has($claveSesion)) {
            Articulo::query()->whereKey($articulo->id)->increment('vistas');
            $articulo->vistas = $articulo->vistas + 1;
            $request->session()->put($claveSesion, true);
        }

        $htmlContenido = $servicioAcademia->agregarAnclasEncabezados(
            $sanitizador->markdownSeguro($articulo->contenido_markdown)
        );
        $tablaContenidos = $servicioAcademia->extraerTablaContenidos($articulo->contenido_markdown);

        return view('publico.blog.mostrar', [
            'articulo' => $articulo,
            'htmlContenido' => $htmlContenido,
            'tablaContenidos' => $tablaContenidos,
        ]);
    }
}
