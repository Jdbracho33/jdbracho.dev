<?php

namespace Database\Seeders;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Articulo;
use App\Models\CategoriaContenido;
use App\Models\Comentario;
use App\Models\Curso;
use App\Models\Etiqueta;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\PublicacionCanal;
use App\Models\RutaAprendizaje;
use App\Models\Usuario;
use App\Services\ServicioAcademia;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Siembra demostración de Academia LMS, Blog Técnico y Canal de Contenido.
 */
class AcademiaBlogCanalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los seeders de demostración están bloqueados en entorno de producción.');
        }

        if (Curso::query()->exists() || Articulo::query()->exists() || PublicacionCanal::query()->exists() || RutaAprendizaje::query()->exists()) {
            return;
        }

        $autor = Usuario::query()->where('email', 'instructor@plataforma.local')->first() ?? Usuario::query()->first();
        $servicioAcademia = app(ServicioAcademia::class);

        // 1. Categorías
        $catLaravel = CategoriaContenido::query()->firstOrCreate(
            ['slug' => 'laravel-y-backend'],
            ['nombre' => 'Laravel & Backend', 'tipo' => 'general', 'color' => 'indigo', 'orden' => 1, 'activa' => true]
        );
        $catFrontend = CategoriaContenido::query()->firstOrCreate(
            ['slug' => 'livewire-y-tailwind'],
            ['nombre' => 'Livewire & Tailwind', 'tipo' => 'cursos', 'color' => 'emerald', 'orden' => 2, 'activa' => true]
        );
        $catArquitectura = CategoriaContenido::query()->firstOrCreate(
            ['slug' => 'arquitectura-y-sql'],
            ['nombre' => 'Arquitectura & SQL', 'tipo' => 'blog', 'color' => 'sky', 'orden' => 3, 'activa' => true]
        );

        // 2. Cursos, Módulos, Lecciones y Ruta de Aprendizaje
        $cursoGratis = Curso::query()->create([
            'categoria_id' => $catLaravel->id,
            'titulo' => 'Laravel 12 y Livewire 3 desde Cero hasta Producción',
            'slug' => 'laravel-12-livewire-3-desde-cero',
            'subtitulo' => 'Domina Eloquent estricto, RBAC granular, Tailwind CSS v4 y pruebas PHPUnit paso a paso.',
            'descripcion_markdown' => "## Qué construirás\n\nAprenderás la metodología práctica para diseñar aplicaciones modulares limpias, rápidas y seguras en PHP 8.3 y Laravel 12.",
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 0,
            'duracion_estimada_min' => 45,
            'destacado' => true,
            'publicado_en' => now()->subDays(7),
            'usuario_id' => $autor?->id,
        ]);

        $mod1 = ModuloCurso::query()->create([
            'curso_id' => $cursoGratis->id,
            'titulo' => 'Fundamentos y Arquitectura Moderna',
            'orden' => 1,
        ]);
        Leccion::query()->create([
            'modulo_curso_id' => $mod1->id,
            'titulo' => 'Configuración de Laravel 12 con Modo Estricto',
            'slug' => 'configuracion-laravel-12-modo-estricto',
            'contenido_markdown' => "## Objetivo\n\nActiva `Model::shouldBeStrict()` en `AppServiceProvider` para prevenir consultas N+1 desde el primer día.",
            'url_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duracion_minutos' => 15,
            'es_gratuita' => true,
            'orden' => 1,
            'publicada' => true,
        ]);
        Leccion::query()->create([
            'modulo_curso_id' => $mod1->id,
            'titulo' => 'Enums Enteros y Migraciones Multi-Motor SQL',
            'slug' => 'enums-enteros-migraciones-multimotor',
            'contenido_markdown' => "## Buenas prácticas\n\nUsa `unsignedTinyInteger` respaldado por Backed Enums en PHP para mantener consultas veloces e índices compactos.",
            'duracion_minutos' => 15,
            'es_gratuita' => true,
            'orden' => 2,
            'publicada' => true,
        ]);

        $mod2 = ModuloCurso::query()->create([
            'curso_id' => $cursoGratis->id,
            'titulo' => 'Componentes Reactivos con Livewire 3 y Seguridad',
            'orden' => 2,
        ]);
        Leccion::query()->create([
            'modulo_curso_id' => $mod2->id,
            'titulo' => 'Protección con #[Locked], RBAC y PHPUnit Feature Tests',
            'slug' => 'proteccion-locked-rbac-phpunit',
            'contenido_markdown' => "## Blindaje Real\n\nProtege todos los identificadores editables con `#[Locked]` y valida autorización en cada acción.",
            'duracion_minutos' => 15,
            'es_gratuita' => true,
            'orden' => 1,
            'publicada' => true,
        ]);

        $cursoPro = Curso::query()->create([
            'categoria_id' => $catFrontend->id,
            'titulo' => 'Diseño de Sistemas ERP & SaaS en Laravel 12',
            'slug' => 'diseno-sistemas-erp-saas-laravel-12',
            'subtitulo' => 'Transacciones ACID, facturación, inventario multidepósito y despliegue Docker resiliente.',
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 69.00,
            'duracion_estimada_min' => 180,
            'destacado' => true,
            'publicado_en' => now()->subDays(3),
            'usuario_id' => $autor?->id,
        ]);

        $ruta = RutaAprendizaje::query()->create([
            'nombre' => 'Ruta Full-Stack Laravel 12 & Livewire 3',
            'slug' => 'ruta-fullstack-laravel-12-livewire-3',
            'descripcion' => 'De los fundamentos de arquitectura limpia hasta desplegar plataformas comerciales y LMS en producción.',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'destacada' => true,
            'orden' => 1,
            'usuario_id' => $autor?->id,
        ]);
        $ruta->cursos()->sync([
            $cursoGratis->id => ['orden' => 1],
            $cursoPro->id => ['orden' => 2],
        ]);

        // 3. Artículos del Blog Técnico + Etiquetas + Comentario de muestra
        $etLaravel = Etiqueta::query()->firstOrCreate(['slug' => 'laravel-12'], ['nombre' => 'Laravel 12']);
        $etLivewire = Etiqueta::query()->firstOrCreate(['slug' => 'livewire-3'], ['nombre' => 'Livewire 3']);
        $etSeguridad = Etiqueta::query()->firstOrCreate(['slug' => 'seguridad'], ['nombre' => 'Seguridad']);

        $md1 = "## Por qué eliminar las consultas N+1\n\nEn Laravel 12 activar `Model::shouldBeStrict()` detecta instantáneamente carga perezosa accidental.\n\n### Ejemplo práctico\n\n```php\n\$cursos = Curso::query()->with(['categoria', 'instructor'])->get();\n```\n\n## Índices compuestos recomendados\n\nAlinea siempre el orden de columnas de tus índices compuestos con tus cláusulas `WHERE` y `ORDER BY`.";
        $art1 = Articulo::query()->create([
            'categoria_id' => $catArquitectura->id,
            'titulo' => 'Cómo erradicar consultas N+1 en Laravel 12 con Modo Estricto',
            'slug' => 'erradicar-consultas-n1-laravel-12-modo-estricto',
            'extracto' => 'Guía directa con ejemplos reales para blindar Eloquent, optimizar relaciones y acelerar dashboards.',
            'contenido_markdown' => $md1,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'tiempo_lectura_min' => $servicioAcademia->calcularTiempoLectura($md1),
            'vistas' => 84,
            'destacado' => true,
            'publicado_en' => now()->subDays(4),
            'usuario_id' => $autor?->id,
        ]);
        $art1->etiquetas()->sync([$etLaravel->id, $etSeguridad->id]);

        Comentario::query()->create([
            'comentable_type' => Articulo::class,
            'comentable_id' => $art1->id,
            'usuario_id' => null,
            'autor_nombre' => 'Diego Navarro',
            'contenido' => 'Excelente explicación, activar shouldBeStrict() nos ahorró varios bugs en producción.',
            'estado_comentario_id' => EstadoComentarioEnum::APROBADO->value,
        ]);

        $md2 = "## Seguridad en componentes Livewire 3\n\nToda propiedad que almacene IDs de registros en edición debe llevar el atributo `#[Locked]`.\n\n### Validación en servidor\n\nNunca confíes únicamente en ocultar botones en Blade; valida permisos en cada método público.";
        $art2 = Articulo::query()->create([
            'categoria_id' => $catLaravel->id,
            'titulo' => 'Checklist de Seguridad en Livewire 3: #[Locked], RBAC y Anti-XSS',
            'slug' => 'checklist-seguridad-livewire-3-locked-rbac',
            'extracto' => 'Las 5 defensas esenciales para blindar paneles administrativos y formularios públicos en Livewire 3.',
            'contenido_markdown' => $md2,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'tiempo_lectura_min' => $servicioAcademia->calcularTiempoLectura($md2),
            'vistas' => 61,
            'destacado' => true,
            'publicado_en' => now()->subDays(2),
            'usuario_id' => $autor?->id,
        ]);
        $art2->etiquetas()->sync([$etLivewire->id, $etSeguridad->id]);

        // 4. Publicaciones del Canal
        PublicacionCanal::query()->create([
            'titulo' => 'Tour Completo: CMS de Carpetas Recursivas en Laravel 12',
            'slug' => 'tour-cms-carpetas-recursivas-laravel-12',
            'tipo_publicacion_id' => TipoPublicacionCanalEnum::YOUTUBE->value,
            'resumen' => 'Recorrido en video construyendo un explorador de carpetas ilimitadas y editor de 10 bloques.',
            'url_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duracion_texto' => '18:45',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'destacada' => true,
            'publicado_en' => now()->subDays(3),
            'usuario_id' => $autor?->id,
        ]);

        PublicacionCanal::query()->create([
            'titulo' => 'Tip Rápido: Modo Oscuro limpio en Tailwind CSS v4 sin CDN',
            'slug' => 'tip-modo-oscuro-tailwind-v4',
            'tipo_publicacion_id' => TipoPublicacionCanalEnum::TUTORIAL_CORTO->value,
            'resumen' => 'Cómo configurar @custom-variant dark con persistencia en localStorage sin parpadeos.',
            'duracion_texto' => '04:15',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'destacada' => false,
            'publicado_en' => now()->subDay(),
            'usuario_id' => $autor?->id,
        ]);
    }
}
