<?php

namespace Database\Seeders;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\ServicioAgencia;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Siembra proyectos de portafolio, servicios de agencia y programas distribuibles de demostración.
 */
class PortafolioYProgramasDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los seeders de demostración están bloqueados en entorno de producción.');
        }

        if (Programa::query()->exists() || ProyectoPortafolio::query()->exists() || ServicioAgencia::query()->exists()) {
            return;
        }

        $autor = Usuario::query()->first();

        // 1. Servicios de Agencia
        $servicios = [
            [
                'nombre' => 'Desarrollo Web Laravel & Livewire',
                'slug' => 'desarrollo-web-laravel-livewire',
                'descripcion_corta' => 'Construcción de plataformas web a medida, portales administrativos y SaaS modernos.',
                'precio_desde_usd' => 650,
                'periodo_facturacion' => 'proyecto',
                'caracteristicas_json' => ['Laravel 12 + Livewire 3', 'RBAC granular y seguridad', 'Pruebas automatizadas'],
                'destacado' => true,
                'activo' => true,
                'orden' => 1,
            ],
            [
                'nombre' => 'Implementación ERP & POS Fiscal',
                'slug' => 'implementacion-erp-pos-fiscal',
                'descripcion_corta' => 'Despliegue local o nube de sistemas administrativos, facturación bimoneda e inventario.',
                'precio_desde_usd' => 450,
                'periodo_facturacion' => 'implementación',
                'caracteristicas_json' => ['Facturación multimoneda', 'Capacitación al personal', 'Respaldos automatizados'],
                'destacado' => true,
                'activo' => true,
                'orden' => 2,
            ],
            [
                'nombre' => 'Auditoría de Arquitectura & SQL',
                'slug' => 'auditoria-arquitectura-sql',
                'descripcion_corta' => 'Optimización de consultas N+1, índices compuestos, seguridad XSS/CSRF y despliegue.',
                'precio_desde_usd' => 220,
                'periodo_facturacion' => 'auditoría',
                'caracteristicas_json' => ['Eliminación de cuellos de botella', 'Hardening de rutas', 'Informe técnico accionable'],
                'destacado' => false,
                'activo' => true,
                'orden' => 3,
            ],
            [
                'nombre' => 'Mentoría y Formación para Equipos',
                'slug' => 'mentoria-formacion-equipos',
                'descripcion_corta' => 'Acompañamiento técnico semanal para equipos PHP, Laravel, Tailwind y buenas prácticas.',
                'precio_desde_usd' => 180,
                'periodo_facturacion' => 'mes',
                'caracteristicas_json' => ['Revisión de código en vivo', 'Estándares de arquitectura', 'Acceso a guías internas'],
                'destacado' => false,
                'activo' => true,
                'orden' => 4,
            ],
        ];
        foreach ($servicios as $servicio) {
            ServicioAgencia::query()->create($servicio);
        }

        // 2. Proyectos de Portafolio
        $proyectos = [
            [
                'titulo' => 'Suite ERP & Punto de Venta Multimoneda',
                'slug' => 'suite-erp-pos-multimoneda',
                'cliente' => 'Empresas Comerciales & Retail',
                'categoria' => 'ERP / Finanzas',
                'resumen' => 'Sistema administrativo con facturación fiscal, inventario multidepósito, contabilidad automática y operación 100 % offline.',
                'descripcion_markdown' => "## Reto Técnico\n\nDiseñar un sistema resiliente capaz de operar sin internet en red local con cálculo bimoneda exacto.\n\n## Solución Implementada\n\n- Correlativos atómicos con bloqueo pesimista.\n- Asientos contables automáticos con partida doble estricta.\n- Interfaz reactiva en Livewire 3 y Tailwind CSS v4.",
                'tecnologias_json' => ['Laravel 12', 'Livewire 3', 'MySQL 8', 'Tailwind CSS v4'],
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacado' => true,
                'orden' => 1,
                'publicado_en' => now()->subDays(12),
                'usuario_id' => $autor?->id,
            ],
            [
                'titulo' => 'Academia LMS Corporativa con Certificados UUID',
                'slug' => 'academia-lms-corporativa',
                'cliente' => 'Instituto Tecnológico Regional',
                'categoria' => 'Educación / LMS',
                'resumen' => 'Plataforma de formación online con rutas de aprendizaje, progreso por lección en vivo y verificador público de certificados.',
                'descripcion_markdown' => "## Arquitectura\n\nConstruida con módulos desacoplados, control de progreso transaccional y verificación pública de diplomas mediante código único UUID.",
                'tecnologias_json' => ['PHP 8.3', 'Laravel 12', 'Alpine.js', 'PostgreSQL'],
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacado' => true,
                'orden' => 2,
                'publicado_en' => now()->subDays(8),
                'usuario_id' => $autor?->id,
            ],
            [
                'titulo' => 'Portal CMS Jerárquico de Documentación Viva',
                'slug' => 'portal-cms-documentacion-viva',
                'cliente' => 'Equipo de Ingeniería Interna',
                'categoria' => 'CMS / Web',
                'resumen' => 'Gestor recursivo de carpetas y constructor modular por bloques con sanitización anti-XSS y visibilidad por rol.',
                'descripcion_markdown' => "## Beneficios\n\nPermite reorganizar carpetas completas recalculando rutas en cascada sin romper enlaces ni perder SEO.",
                'tecnologias_json' => ['Laravel 12', 'Livewire 3', 'Vite 7', 'Tailwind CSS v4'],
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacado' => true,
                'orden' => 3,
                'publicado_en' => now()->subDays(3),
                'usuario_id' => $autor?->id,
            ],
        ];
        foreach ($proyectos as $proy) {
            ProyectoPortafolio::query()->create($proy);
        }

        // 3. Programas Distribuibles (incluyendo Producto Estrella + archivos reales en disco privado local)
        $erp = Programa::query()->create([
            'nombre' => 'ERP & POS Multimoneda Fiscal Pro',
            'slug' => 'erp-pos-multimoneda-pro',
            'categoria' => 'ERP / Empresarial',
            'resumen' => 'Solución integral de facturación, inventario multidepósito, cajas, contabilidad automática y operación offline en LAN.',
            'descripcion_markdown' => "## ¿Por qué elegir ERP & POS Fiscal Pro?\n\n- Operación rápida en red local y despliegue SaaS.\n- Gestión bimoneda USD / Bs. con control de márgenes.\n- Actualizaciones verificadas con firma SHA-256.",
            'plataformas_json' => ['Windows', 'Linux', 'Docker', 'Web LAN'],
            'requisitos_sistema' => 'PHP 8.2+, MySQL 8 / MariaDB 10.6+, 2 GB RAM mínimo.',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 199.00,
            'es_producto_estrella' => true,
            'destacado' => true,
            'descargas_totales' => 42,
            'orden' => 1,
            'publicado_en' => now()->subDays(15),
            'usuario_id' => $autor?->id,
        ]);

        $discoProgramas = (string) config('plataforma.disco_programas', 'local');
        $rutaErp = "programas/{$erp->id}/erp-pos-pro-v3.2.0.txt";
        $contenidoErp = "Paquete de demostración ERP & POS Multimoneda Fiscal Pro v3.2.0\nVerificado por DevStudio Hub.\n";
        Storage::disk($discoProgramas)->put($rutaErp, $contenidoErp);

        VersionPrograma::query()->create([
            'programa_id' => $erp->id,
            'numero_version' => 'v3.2.0',
            'titulo_lanzamiento' => 'Edición Estable Multimoneda',
            'changelog' => "- Optimización de rendimiento en cierre de caja.\n- Mejoras en reportes fiscales y exportación.\n- Compatibilidad completa con PHP 8.3.",
            'ruta_archivo_local' => $rutaErp,
            'nombre_archivo_descarga' => 'erp-pos-pro-v3.2.0.txt',
            'tamano_bytes' => strlen($contenidoErp),
            'hash_sha256' => hash('sha256', $contenidoErp),
            'es_actual' => true,
            'descargas' => 42,
            'publicado_en' => now()->subDays(2),
            'usuario_id' => $autor?->id,
        ]);

        $utilidad = Programa::query()->create([
            'nombre' => 'Laravel Env & Backup Auditor CLI',
            'slug' => 'laravel-env-backup-auditor',
            'categoria' => 'Herramientas Dev',
            'resumen' => 'Utilidad gratuita para auditar variables de entorno, verificar salud de respaldos y validar integridad de proyectos Laravel.',
            'descripcion_markdown' => "## Características\n\n- Verifica claves faltantes en `.env` contra `.env.example`.\n- Comprueba hashes SHA-256 de respaldos comprimidos.\n- 100 % gratuito para toda la comunidad.",
            'plataformas_json' => ['Linux', 'macOS', 'Windows'],
            'requisitos_sistema' => 'PHP 8.2 o superior en línea de comandos.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 0,
            'es_producto_estrella' => false,
            'destacado' => true,
            'descargas_totales' => 128,
            'orden' => 2,
            'publicado_en' => now()->subDays(5),
            'usuario_id' => $autor?->id,
        ]);

        $rutaCli = "programas/{$utilidad->id}/laravel-auditor-cli-v1.4.0.txt";
        $contenidoCli = "Laravel Env & Backup Auditor CLI v1.4.0\nLicencia MIT — Descarga gratuita.\n";
        Storage::disk($discoProgramas)->put($rutaCli, $contenidoCli);

        VersionPrograma::query()->create([
            'programa_id' => $utilidad->id,
            'numero_version' => 'v1.4.0',
            'titulo_lanzamiento' => 'Soporte Laravel 12',
            'changelog' => "- Soporte completo para Laravel 12.\n- Salida en formato JSON para CI/CD.",
            'ruta_archivo_local' => $rutaCli,
            'nombre_archivo_descarga' => 'laravel-auditor-cli-v1.4.0.txt',
            'tamano_bytes' => strlen($contenidoCli),
            'hash_sha256' => hash('sha256', $contenidoCli),
            'es_actual' => true,
            'descargas' => 128,
            'publicado_en' => now()->subDay(),
            'usuario_id' => $autor?->id,
        ]);
    }
}
