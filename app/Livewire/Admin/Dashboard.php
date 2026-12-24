<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\EstadoSolicitudLicenciaEnum;
use App\Models\ArchivoMedia;
use App\Models\Articulo;
use App\Models\BloquePagina;
use App\Models\Carpeta;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\Pagina;
use App\Models\Permiso;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use App\Models\Rol;
use App\Models\ServicioAgencia;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Services\ServicioCachePlataforma;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin', ['titulo' => 'Dashboard Principal', 'moduloActivo' => 'dashboard'])]
class Dashboard extends Component
{
    public function render()
    {
        /** @var Usuario|null $usuarioActual */
        $usuarioActual = Auth::user();
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('dashboard.ver')) {
            abort(403, 'No tienes permisos para acceder al dashboard.');
        }

        $rolesConConteo = Rol::query()
            ->withCount('usuarios')
            ->withCount('permisos')
            ->orderBy('id')
            ->get();

        $ultimosUsuarios = Usuario::query()
            ->with('roles')
            ->latest('id')
            ->limit(6)
            ->get();

        $calcularKpis = function () use ($rolesConConteo): array {
            $totalUsuarios = Usuario::query()->count();
            $usuariosActivos = Usuario::query()->where('activo', true)->count();

            return [
                'total_usuarios' => $totalUsuarios,
                'usuarios_activos' => $usuariosActivos,
                'usuarios_inactivos' => $totalUsuarios - $usuariosActivos,
                'total_roles' => $rolesConConteo->count(),
                'total_permisos' => Permiso::query()->count(),
                'total_carpetas' => Carpeta::query()->count(),
                'total_paginas' => Pagina::query()->count(),
                'paginas_publicadas' => Pagina::query()->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)->count(),
                'total_bloques' => BloquePagina::query()->count(),
                'total_media' => ArchivoMedia::query()->count(),
                'total_proyectos' => ProyectoPortafolio::query()->count(),
                'total_servicios' => ServicioAgencia::query()->where('activo', true)->count(),
                'total_programas' => Programa::query()->count(),
                'total_descargas' => (int) Programa::query()->sum('descargas_totales'),
                'solicitudes_pendientes' => SolicitudLicencia::query()
                    ->where('estado_solicitud_id', EstadoSolicitudLicenciaEnum::PENDIENTE->value)
                    ->count(),
                'total_cursos' => Curso::query()->count(),
                'total_inscripciones' => InscripcionCurso::query()->count(),
                'total_certificados' => Certificado::query()->count(),
                'total_articulos' => Articulo::query()->count(),
                'total_canal' => PublicacionCanal::query()->count(),
            ];
        };

        $kpis = Cache::remember(ServicioCachePlataforma::CLAVE_DASHBOARD_KPIS, 180, $calcularKpis);

        return view('livewire.admin.dashboard', [
            'config' => ConfiguracionSitio::obtener(),
            'kpis' => $kpis,
            'rolesConConteo' => $rolesConConteo,
            'ultimosUsuarios' => $ultimosUsuarios,
        ]);
    }
}
