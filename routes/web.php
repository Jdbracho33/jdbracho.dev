<?php

use App\Http\Controllers\AcademiaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CanalPublicoController;
use App\Http\Controllers\InicioPublicoController;
use App\Http\Controllers\PaginaDinamicaController;
use App\Http\Controllers\PagoPaypalController;
use App\Http\Controllers\PortafolioController;
use App\Http\Controllers\ProgramaPublicoController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\VerificacionCorreoController;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\BitacoraAuditoria;
use App\Livewire\Admin\BlocNotasPrivado;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\EditorPagina;
use App\Livewire\Admin\ExploradorCms;
use App\Livewire\Admin\GestionBlog;
use App\Livewire\Admin\GestionCanal;
use App\Livewire\Admin\GestionComunicaciones;
use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Livewire\Admin\GestionCursos;
use App\Livewire\Admin\GestionPagos;
use App\Livewire\Admin\GestionPortafolio;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\OlvideContrasena;
use App\Livewire\Auth\Registro;
use App\Livewire\Auth\RestablecerContrasena;
use App\Livewire\Cuenta\PerfilUsuario;
use App\Livewire\Publico\GaleriaCanal;
use App\Livewire\Publico\ListaBlog;
use Illuminate\Support\Facades\Route;

// Rutas Públicas Principales
Route::get('/', [InicioPublicoController::class, 'inicio'])->name('inicio');
Route::get('/buscar', [InicioPublicoController::class, 'buscar'])
    ->middleware('throttle:30,1')
    ->name('buscar');

// Portafolio Profesional y Servicios (Fase 3)
Route::get('/portafolio', [PortafolioController::class, 'index'])->name('portafolio.index');
Route::get('/portafolio/{slug}', [PortafolioController::class, 'mostrar'])->name('portafolio.mostrar');

// Hub de Distribución de Programas y Descargas Seguras (Fase 3)
Route::get('/programas', [ProgramaPublicoController::class, 'index'])->name('programas.index');
Route::get('/programas/{slug}', [ProgramaPublicoController::class, 'mostrar'])->name('programas.mostrar');
Route::get('/programas/{slug}/descargar/{versionId?}', [ProgramaPublicoController::class, 'descargar'])
    ->whereNumber('versionId')
    ->name('programas.descargar');

// Academia LMS, Rutas de Aprendizaje, Aula Virtual y Verificador de Certificados (Fase 4)
Route::get('/cursos', [AcademiaController::class, 'index'])->name('cursos.index');
Route::get('/cursos/{slug}', [AcademiaController::class, 'mostrar'])->name('cursos.mostrar');
Route::post('/cursos/{slug}/inscribir', [AcademiaController::class, 'inscribir'])
    ->middleware('auth')
    ->name('cursos.inscribir');
Route::get('/rutas', [AcademiaController::class, 'rutas'])->name('rutas.index');
Route::get('/aula/{curso}/{leccion?}', AulaVirtual::class)
    ->middleware('auth')
    ->name('aula.ver');
Route::get('/certificados/{codigo}/pdf', [AcademiaController::class, 'descargarCertificadoPdf'])
    ->middleware('throttle:20,1')
    ->name('certificados.pdf');
Route::get('/certificados/{codigo}', [AcademiaController::class, 'verificarCertificado'])
    ->middleware('throttle:20,1')
    ->name('certificados.verificar');

// Blog Técnico Reactivo y Artículos (Fase 4)
Route::get('/blog', ListaBlog::class)->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'mostrar'])->name('blog.mostrar');

// Canal y Comunidad (Fase 4)
Route::get('/canal', GaleriaCanal::class)->name('canal.index');
Route::get('/canal/{slug}', [CanalPublicoController::class, 'mostrar'])->name('canal.mostrar');

// Donaciones y Pagos con PayPal / Tarjetas (REST API v2 + JS SDK)
Route::get('/donar', [PagoPaypalController::class, 'donar'])->name('pagos.donar');
Route::post('/pagos/paypal/crear-orden', [PagoPaypalController::class, 'crearOrden'])
    ->middleware('throttle:20,1')
    ->name('pagos.paypal.crear-orden');
Route::post('/pagos/paypal/capturar-orden', [PagoPaypalController::class, 'capturarOrden'])
    ->middleware('throttle:20,1')
    ->name('pagos.paypal.capturar-orden');
Route::get('/pagos/recibo/{referencia}', [PagoPaypalController::class, 'recibo'])
    ->name('pagos.recibo');

// Autenticación Pública
Route::middleware('guest')->group(function () {
    Route::get('/ingresar', Login::class)->name('login');
    Route::get('/registro', Registro::class)->name('registro');
    Route::get('/olvide-contrasena', OlvideContrasena::class)->name('password.request');
    Route::get('/restablecer-contrasena/{token}', RestablecerContrasena::class)->name('password.reset');
});

Route::get('/verificar-correo/{id}/{hash}', [VerificacionCorreoController::class, 'verificar'])
    ->whereNumber('id')
    ->middleware(['signed', 'throttle:10,1'])
    ->name('verificacion.verificar');

Route::post('/salir', [AuthController::class, 'cerrarSesion'])
    ->middleware('auth')
    ->name('logout');

// Área de Cuenta Autenticada (Todos los roles)
Route::middleware('auth')->group(function () {
    Route::get('/mi-cuenta', PerfilUsuario::class)->name('cuenta.perfil');
});

// Panel Administrativo (Protegido por RBAC granular con VerificarPermisoRuta)
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('/', Dashboard::class)
        ->middleware('permiso:dashboard.ver')
        ->name('dashboard');

    Route::get('/explorador', ExploradorCms::class)
        ->middleware('permiso:explorador.ver')
        ->name('explorador');

    Route::get('/paginas/{pagina}/editar', EditorPagina::class)
        ->middleware('permiso:explorador.gestionar')
        ->name('paginas.editar');

    Route::get('/portafolio', GestionPortafolio::class)
        ->middleware('permiso:portafolio.ver')
        ->name('portafolio');

    Route::get('/programas', GestionProgramas::class)
        ->middleware('permiso:programas.ver')
        ->name('programas');

    Route::get('/cursos', GestionCursos::class)
        ->middleware('permiso:cursos.ver')
        ->name('cursos');

    Route::get('/blog', GestionBlog::class)
        ->middleware('permiso:blog.ver')
        ->name('blog');

    Route::get('/canal', GestionCanal::class)
        ->middleware('permiso:canal.ver')
        ->name('canal');

    Route::get('/usuarios', GestionUsuarios::class)
        ->middleware('permiso:usuarios.ver')
        ->name('usuarios');

    Route::get('/auditoria', BitacoraAuditoria::class)
        ->middleware('permiso:usuarios.ver')
        ->name('auditoria');

    Route::get('/comunicaciones', GestionComunicaciones::class)
        ->middleware('permiso:rol:super_admin')
        ->name('comunicaciones');

    Route::get('/configuracion', GestionConfiguracionSitio::class)
        ->middleware('permiso:configuracion.ver')
        ->name('configuracion');

    Route::get('/pagos', GestionPagos::class)
        ->middleware('permiso:configuracion.ver')
        ->name('pagos');

    Route::get('/notas-privadas', BlocNotasPrivado::class)
        ->middleware('permiso:rol:super_admin')
        ->name('notas-privadas');
});

// SEO Técnico (Sitemap XML y Robots TXT dinámicos)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');

// Renderizador Dinámico del CMS (Carpetas recursivas y Páginas por ruta_completa)
Route::get('/{ruta}', [PaginaDinamicaController::class, 'resolver'])
    ->where('ruta', '^(?!api(?:/|$)|livewire(?:/|$)|storage(?:/|$)|build(?:/|$)|up$).*$')
    ->name('cms.resolver');
