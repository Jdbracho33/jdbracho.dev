<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPublicacionEnum;
use App\Models\Carpeta;
use App\Models\ConfiguracionSitio;
use App\Models\Pagina;
use App\Models\Usuario;
use App\Services\ServicioSanitizadorHtml;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PaginaDinamicaController extends Controller
{
    public function __construct(
        private readonly ServicioVisibilidadContenido $servicioVisibilidad,
        private readonly ServicioSanitizadorHtml $sanitizador
    ) {}

    public function resolver(Request $request, string $ruta): View|RedirectResponse
    {
        $rutaLimpia = strtolower(trim($ruta, '/'));
        if ($rutaLimpia === '') {
            abort(404);
        }

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        // 1. Intentar resolver una carpeta (activa o vista previa editorial)
        $carpeta = Carpeta::query()
            ->where('ruta_completa', $rutaLimpia)
            ->when(! $esEditorial, fn ($q) => $q->where('activa', true))
            ->first();

        if ($carpeta !== null) {
            return $this->renderizarCarpeta($carpeta, $usuario);
        }

        // 2. Intentar resolver una página
        $pagina = Pagina::query()
            ->with(['carpeta', 'bloquesVisibles', 'autor'])
            ->where('ruta_completa', $rutaLimpia)
            ->first();

        if ($pagina !== null) {
            return $this->renderizarPagina($request, $pagina, $usuario);
        }

        abort(404);
    }

    private function renderizarCarpeta(Carpeta $carpeta, ?Usuario $usuario): View|RedirectResponse
    {
        $migas = $carpeta->migasDePan();
        if ($respuesta = $this->verificarCadenaCarpetas($migas, $usuario)) {
            return $respuesta;
        }

        $visibilidades = $this->servicioVisibilidad->visibilidadesPermitidas($usuario);

        $subcarpetas = $carpeta->subcarpetas()
            ->where('activa', true)
            ->whereIn('visibilidad_id', $visibilidades)
            ->withCount([
                'subcarpetas' => fn ($q) => $q->where('activa', true)->whereIn('visibilidad_id', $visibilidades),
                'paginas' => fn ($q) => $q->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)->whereIn('visibilidad_id', $visibilidades),
            ])
            ->get();

        $paginas = $carpeta->paginas()
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->whereIn('visibilidad_id', $visibilidades)
            ->get();

        return view('publico.cms.carpeta', [
            'carpeta' => $carpeta,
            'migas' => $migas,
            'subcarpetas' => $subcarpetas,
            'paginas' => $paginas,
        ]);
    }

    private function renderizarPagina(Request $request, Pagina $pagina, ?Usuario $usuario): View|RedirectResponse
    {
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        if (! $pagina->estaPublicada() && ! $esEditorial) {
            abort(404);
        }

        $migas = $pagina->carpeta ? $pagina->carpeta->migasDePan() : collect();
        if ($migas->isNotEmpty() && ($respuesta = $this->verificarCadenaCarpetas($migas, $usuario))) {
            return $respuesta;
        }

        if (! $this->servicioVisibilidad->puedeAcceder($pagina->visibilidad_id, $usuario)) {
            if ($usuario === null && $this->servicioVisibilidad->requiereAutenticacion($pagina->visibilidad_id)) {
                return redirect()->guest(route('login'));
            }
            abort(403, 'No tienes autorización para ver esta página.');
        }

        // Contabilizar vistas una sola vez por sesión del visitante
        $claveSesion = "cms_vista_pagina_{$pagina->id}";
        if ($pagina->estaPublicada() && ! $request->session()->has($claveSesion)) {
            Pagina::query()->whereKey($pagina->id)->increment('vistas');
            $pagina->vistas = $pagina->vistas + 1;
            $request->session()->put($claveSesion, true);
        }

        $paginasHermanas = collect();
        if ($pagina->plantilla === 'documentacion' && $pagina->carpeta_id !== null) {
            $visibilidades = $this->servicioVisibilidad->visibilidadesPermitidas($usuario);
            $paginasHermanas = Pagina::query()
                ->where('carpeta_id', $pagina->carpeta_id)
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades)
                ->orderBy('orden')
                ->orderBy('titulo')
                ->get();
        }

        return view('publico.cms.pagina', [
            'pagina' => $pagina,
            'migas' => $migas,
            'paginasHermanas' => $paginasHermanas,
            'sanitizador' => $this->sanitizador,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }

    /**
     * Valida que toda la jerarquía de carpetas ancestras esté activa y sea visible para el usuario.
     *
     * @param  Collection<int, Carpeta>  $migas
     */
    private function verificarCadenaCarpetas($migas, ?Usuario $usuario): ?RedirectResponse
    {
        $esEditorial = $usuario !== null && $usuario->esEquipoEditorialActivo();

        foreach ($migas as $ancestro) {
            if (! $ancestro->activa && ! $esEditorial) {
                abort(404);
            }

            if (! $this->servicioVisibilidad->puedeAcceder($ancestro->visibilidad_id, $usuario)) {
                if ($usuario === null && $this->servicioVisibilidad->requiereAutenticacion($ancestro->visibilidad_id)) {
                    return redirect()->guest(route('login'));
                }
                abort(403, 'No tienes permisos para acceder a esta sección.');
            }
        }

        return null;
    }
}
