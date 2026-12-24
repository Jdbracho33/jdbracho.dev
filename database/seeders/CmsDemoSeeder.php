<?php

namespace Database\Seeders;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Carpeta;
use App\Models\Usuario;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Siembra demostración del CMS jerárquico: carpetas anidadas, páginas y bloques modulares.
 */
class CmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los seeders de demostración están bloqueados en entorno de producción.');
        }

        if (Carpeta::query()->exists()) {
            return;
        }

        $servicioCarpetas = app(ServicioCarpetas::class);
        $servicioPaginas = app(ServicioPaginas::class);
        $autor = Usuario::query()->first();

        $carpetaDocs = $servicioCarpetas->crear([
            'nombre' => 'Documentación',
            'slug' => 'documentacion',
            'descripcion' => 'Guías técnicas oficiales, estándares de arquitectura y manuales paso a paso.',
            'color' => 'indigo',
            'orden' => 1,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'mostrar_en_menu' => true,
            'mostrar_en_portada' => true,
            'activa' => true,
        ], $autor);

        $carpetaLaravel = $servicioCarpetas->crear([
            'carpeta_padre_id' => $carpetaDocs->id,
            'nombre' => 'Guías Laravel 12',
            'slug' => 'guias-laravel-12',
            'descripcion' => 'Patrones modernos con Laravel 12, Livewire 3, Eloquent estricto y Tailwind CSS v4.',
            'color' => 'emerald',
            'orden' => 1,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'mostrar_en_menu' => false,
            'mostrar_en_portada' => false,
            'activa' => true,
        ], $autor);

        $carpetaRecursos = $servicioCarpetas->crear([
            'nombre' => 'Recursos y Planes',
            'slug' => 'recursos',
            'descripcion' => 'Comparativa de licencias, preguntas frecuentes y recursos técnicos.',
            'color' => 'violet',
            'orden' => 2,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'mostrar_en_menu' => true,
            'mostrar_en_portada' => true,
            'activa' => true,
        ], $autor);

        // Página 1: Guía técnica en subcarpeta con Markdown + Código + FAQ
        $paginaGuia = $servicioPaginas->crear([
            'carpeta_id' => $carpetaLaravel->id,
            'titulo' => 'Arquitectura Limpia en Laravel 12 y Livewire 3',
            'slug' => 'arquitectura-limpia-laravel-12',
            'extracto' => 'Cómo estructurar enums enteros, servicios transaccionales, RBAC granular y modo estricto en proyectos reales.',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'plantilla' => 'documentacion',
            'seo_titulo' => 'Arquitectura Limpia en Laravel 12 y Livewire 3',
            'seo_descripcion' => 'Guía práctica de arquitectura profesional con Laravel 12 y Livewire 3.',
        ], $autor);

        $servicioPaginas->agregarBloque($paginaGuia, TipoBloquePaginaEnum::TEXTO_MARKDOWN, 'Principios clave', [
            'markdown' => "## Estándares obligatorios\n\nToda aplicación mantenible en **Laravel 12** debe apoyarse en:\n\n- `Model::shouldBeStrict(!app()->isProduction())` para erradicar consultas N+1.\n- **Enums respaldados por enteros** para estados, visibilidades y tipos.\n- **Servicios transaccionales** (`DB::transaction`) en operaciones compuestas.",
        ]);

        $servicioPaginas->agregarBloque($paginaGuia, TipoBloquePaginaEnum::CODIGO, 'Activación en AppServiceProvider', [
            'lenguaje' => 'php',
            'archivo' => 'app/Providers/AppServiceProvider.php',
            'codigo' => "<?php\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\npublic function boot(): void\n{\n    Model::shouldBeStrict(!app()->isProduction());\n}",
        ]);

        $servicioPaginas->agregarBloque($paginaGuia, TipoBloquePaginaEnum::FAQ, 'Preguntas Frecuentes', [
            'preguntas' => [
                [
                    'pregunta' => '¿Por qué usar carpetas recursivas con ruta_completa?',
                    'respuesta' => 'Permite resolver cualquier profundidad de URL en una sola consulta indexada sin joins recursivos por petición.',
                ],
                [
                    'pregunta' => '¿Qué ocurre si renombro una carpeta padre?',
                    'respuesta' => 'ServicioCarpetas recalcula automáticamente todas las rutas hijas y páginas dentro de una transacción SQL.',
                ],
            ],
        ]);

        // Página 2: Landing de planes dentro de Recursos
        $paginaPlanes = $servicioPaginas->crear([
            'carpeta_id' => $carpetaRecursos->id,
            'titulo' => 'Planes, Membresías y Licencias',
            'slug' => 'planes-y-licencias',
            'extracto' => 'Conoce las opciones disponibles para estudiantes, desarrolladores y empresas.',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'plantilla' => 'landing',
        ], $autor);

        $servicioPaginas->agregarBloque($paginaPlanes, TipoBloquePaginaEnum::HERO, 'Portada Planes', [
            'insignia' => 'Membresías & Licencias',
            'titulo' => 'Impulsa tu carrera y tu empresa con software profesional',
            'subtitulo' => 'Accede a la academia práctica, actualizaciones de programas y soporte técnico directo.',
            'boton_primario_texto' => 'Crear cuenta',
            'boton_primario_url' => '/registro',
            'boton_secundario_texto' => 'Ver programas',
            'boton_secundario_url' => '/programas',
            'imagen_url' => '',
        ]);

        $servicioPaginas->agregarBloque($paginaPlanes, TipoBloquePaginaEnum::TARJETAS_PLANES, 'Nuestros Planes');
        $servicioPaginas->agregarBloque($paginaPlanes, TipoBloquePaginaEnum::CTA_CONTACTO, 'Asesoría');
    }
}
