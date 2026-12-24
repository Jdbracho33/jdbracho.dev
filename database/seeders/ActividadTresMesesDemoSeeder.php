<?php

namespace Database\Seeders;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\EstadoSolicitudLicenciaEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\TipoContenidoLeccionEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\ArchivoMedia;
use App\Models\Articulo;
use App\Models\CampanaCorreo;
use App\Models\Carpeta;
use App\Models\CategoriaContenido;
use App\Models\Certificado;
use App\Models\Comentario;
use App\Models\Curso;
use App\Models\DescargaPrograma;
use App\Models\Etiqueta;
use App\Models\EvaluacionModulo;
use App\Models\InscripcionCurso;
use App\Models\IntentoEvaluacion;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Pagina;
use App\Models\Programa;
use App\Models\ProgresoLeccion;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use App\Models\RegistroAuditoria;
use App\Models\Rol;
use App\Models\RutaAprendizaje;
use App\Models\ServicioAgencia;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioAcademia;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeder idempotente que simula ~3 meses de operación real en todos los módulos:
 * usuarios, archivos locales en Biblioteca Media (PNG/PDF/MD/TXT), CMS, Portafolio,
 * Hub de Programas con versiones SHA-256/descargas/licencias, Academia LMS con etapas,
 * quizzes y certificados UUID, 12 artículos de Blog con comentarios, Canal, Auditoría y Campañas.
 */
class ActividadTresMesesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Los seeders de demostración están bloqueados en entorno de producción.');
        }

        // Guardia idempotente principal: evita duplicar datos en ejecuciones repetidas
        if (Articulo::query()->where('slug', 'optimizacion-mysql-indices-compuestos-produccion')->exists()) {
            return;
        }

        $superAdmin = Usuario::query()->whereHas('roles', fn ($q) => $q->where('clave', Rol::CLAVE_SUPER_ADMIN))->first()
            ?? Usuario::query()->firstOrFail();

        $rolEditor = Rol::query()->where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->first();
        $rolEstudiante = Rol::query()->where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->first();

        // 1. Comunidad de usuarios repartida en los últimos 90 días
        $usuariosComunidad = $this->sembrarUsuariosTresMeses($rolEditor, $rolEstudiante);
        $editorPrincipal = Usuario::query()->where('email', 'instructor@plataforma.local')->first() ?? $superAdmin;
        $editorSecundario = $usuariosComunidad['editores'][0] ?? $editorPrincipal;
        $estudiantes = $usuariosComunidad['estudiantes'];
        $clientesPremium = $usuariosComunidad['premium'];

        // 2. Biblioteca Media con imágenes PNG reales (GD) y documentos PDF/MD/TXT reales
        $media = $this->sembrarBibliotecaMedia($superAdmin);

        // 3. CMS Jerárquico enriquecido (carpetas adicionales + páginas con bloques + galería real)
        $this->sembrarCmsTresMeses($superAdmin, $media);

        // 4. Portafolio y Servicios con portadas PNG locales reales
        $this->sembrarPortafolioYServicios($superAdmin, $media);

        // 5. Hub de Programas, múltiples versiones con SHA-256 real, descargas de 3 meses y licencias
        $this->sembrarProgramasDescargasYLicencias($superAdmin, $estudiantes, $clientesPremium, $media);

        // 6. Academia LMS: cursos, etapas multimedia, quizzes, inscripciones, progreso y certificados UUID
        $this->sembrarAcademiaQuizzesYCertificados($editorPrincipal, $editorSecundario, $estudiantes, $clientesPremium, $media);

        // 7. Blog Técnico (12 artículos en 3 meses + categorías + etiquetas + 18 comentarios)
        $this->sembrarBlogYComentarios($editorPrincipal, $editorSecundario, $estudiantes, $media);

        // 8. Canal y Comunidad (8 publicaciones en 3 meses)
        $this->sembrarCanalTresMeses($editorPrincipal, $editorSecundario);

        // 9. Bitácora de Auditoría (24 eventos en 3 meses) e Historial de Campañas de Correo
        $this->sembrarAuditoriaYCampanas($superAdmin, $editorPrincipal);

        // 10. Etapas multimedia de muestra en Portafolio, Programas, Blog, Canal y Servicios
        self::enriquecerEtapasMultimediaExistente($media);
    }

    /**
     * @return array{editores: list<Usuario>, estudiantes: list<Usuario>, premium: list<Usuario>}
     */
    private function sembrarUsuariosTresMeses(?Rol $rolEditor, ?Rol $rolEstudiante): array
    {
        $editores = [];
        $datosEditores = [
            ['nombre' => 'Lucía Herrera', 'email' => 'lucia.herrera@plataforma.local', 'titulo' => 'Arquitecta Frontend & Tailwind CSS', 'dias' => 86],
            ['nombre' => 'Andrés Castillo', 'email' => 'andres.castillo@plataforma.local', 'titulo' => 'Especialista DevOps, Docker & Seguridad', 'dias' => 79],
        ];

        foreach ($datosEditores as $item) {
            $u = Usuario::query()->firstOrNew(['email' => $item['email']]);
            if (! $u->exists) {
                $fecha = now()->subDays($item['dias']);
                $u->fill([
                    'nombre' => $item['nombre'],
                    'titulo_profesional' => $item['titulo'],
                    'telefono' => '+58 414 555 '.str_pad((string) $item['dias'], 4, '0', STR_PAD_LEFT),
                    'biografia' => 'Autora y mentora técnica en la plataforma desde hace 3 meses.',
                    'password' => Hash::make('Editor2026!'),
                    'activo' => true,
                    'email_verificado_en' => $fecha,
                ]);
                $u->created_at = $fecha;
                $u->updated_at = $fecha;
                $u->save();
            }
            if ($rolEditor) {
                $u->roles()->syncWithoutDetaching([$rolEditor->id]);
            }
            $editores[] = $u;
        }

        $datosEstudiantes = [
            ['nombre' => 'Sofía Morales', 'email' => 'sofia.morales@ejemplo.local', 'titulo' => 'Ingeniera de Software', 'dias' => 84, 'verificado' => true, 'premium' => true, 'activo' => true],
            ['nombre' => 'Gabriel Delgado', 'email' => 'gabriel.delgado@ejemplo.local', 'titulo' => 'Desarrollador PHP Backend', 'dias' => 78, 'verificado' => true, 'premium' => true, 'activo' => true],
            ['nombre' => 'Valentina Suárez', 'email' => 'valentina.suarez@ejemplo.local', 'titulo' => 'Gerente de Operaciones Retail', 'dias' => 72, 'verificado' => true, 'premium' => true, 'activo' => true],
            ['nombre' => 'Mateo Ramírez', 'email' => 'mateo.ramirez@ejemplo.local', 'titulo' => 'Analista Full-Stack', 'dias' => 65, 'verificado' => true, 'premium' => false, 'activo' => true],
            ['nombre' => 'Camila Paredes', 'email' => 'camila.paredes@ejemplo.local', 'titulo' => 'Estudiante de Informática', 'dias' => 58, 'verificado' => true, 'premium' => false, 'activo' => true],
            ['nombre' => 'Diego Navarro', 'email' => 'diego.navarro@ejemplo.local', 'titulo' => 'Consultor ERP & Finanzas', 'dias' => 51, 'verificado' => true, 'premium' => false, 'activo' => true],
            ['nombre' => 'Isabella Mendoza', 'email' => 'isabella.mendoza@ejemplo.local', 'titulo' => 'Diseñadora UI / Frontend', 'dias' => 44, 'verificado' => true, 'premium' => false, 'activo' => true],
            ['nombre' => 'Sebastián Ortiz', 'email' => 'sebastian.ortiz@ejemplo.local', 'titulo' => 'Administrador de Sistemas Linux', 'dias' => 36, 'verificado' => true, 'premium' => false, 'activo' => true],
            ['nombre' => 'Paula Romero', 'email' => 'paula.romero@ejemplo.local', 'titulo' => 'Desarrolladora Junior Laravel', 'dias' => 27, 'verificado' => false, 'premium' => false, 'activo' => true],
            ['nombre' => 'Ricardo Vega', 'email' => 'ricardo.vega@ejemplo.local', 'titulo' => 'Emprendedor Tecnológico', 'dias' => 19, 'verificado' => false, 'premium' => false, 'activo' => true],
            ['nombre' => 'Elena Cordero', 'email' => 'elena.cordero@ejemplo.local', 'titulo' => 'QA Automation Engineer', 'dias' => 9, 'verificado' => false, 'premium' => false, 'activo' => true],
            ['nombre' => 'Cuenta Prueba Suspendida', 'email' => 'suspendido.demo@ejemplo.local', 'titulo' => 'Cuenta inactiva histórica', 'dias' => 42, 'verificado' => true, 'premium' => false, 'activo' => false],
        ];

        $estudiantes = [];
        $premium = [];

        foreach ($datosEstudiantes as $item) {
            $u = Usuario::query()->firstOrNew(['email' => $item['email']]);
            if (! $u->exists) {
                $fecha = now()->subDays($item['dias']);
                $u->fill([
                    'nombre' => $item['nombre'],
                    'titulo_profesional' => $item['titulo'],
                    'telefono' => '+58 412 555 '.str_pad((string) $item['dias'], 4, '0', STR_PAD_LEFT),
                    'password' => Hash::make('Estudiante2026!'),
                    'activo' => $item['activo'],
                    'email_verificado_en' => $item['verificado'] ? $fecha : null,
                ]);
                $u->created_at = $fecha;
                $u->updated_at = $fecha;
                $u->save();
            }
            if ($rolEstudiante) {
                $u->roles()->syncWithoutDetaching([$rolEstudiante->id]);
            }
            if ($item['premium']) {
                $u->otorgarPermisoDirecto('programas.descargar_premium');
                $u->otorgarPermisoDirecto('cursos.acceder_premium');
                $premium[] = $u;
            }
            if ($item['activo']) {
                $estudiantes[] = $u;
            }
        }

        // Asegurar estudiante base en lista activa
        $estBase = Usuario::query()->where('email', 'estudiante@plataforma.local')->first();
        if ($estBase) {
            array_unshift($estudiantes, $estBase);
        }

        return [
            'editores' => $editores,
            'estudiantes' => $estudiantes,
            'premium' => $premium,
        ];
    }

    /**
     * @return array<string, ArchivoMedia>
     */
    private function sembrarBibliotecaMedia(Usuario $autor): array
    {
        $carpetaDocs = Carpeta::query()->where('slug', 'documentacion')->first();

        $imagenes = [
            'erp' => ['archivo' => 'portada-erp-pos.png', 'titulo' => 'ERP & POS Multimoneda', 'sub' => 'Facturación · Inventario · Offline LAN', 'c1' => [30, 41, 99], 'c2' => [79, 70, 229], 'dias' => 84],
            'lms' => ['archivo' => 'portada-academia-lms.png', 'titulo' => 'Academia LMS Pro', 'sub' => 'Cursos · Quizzes · Certificados UUID', 'c1' => [6, 78, 59], 'c2' => [16, 185, 129], 'dias' => 76],
            'cms' => ['archivo' => 'portada-cms-bloques.png', 'titulo' => 'CMS Modular 10 Bloques', 'sub' => 'Carpetas Recursivas · SEO Dinámico', 'c1' => [76, 29, 149], 'c2' => [139, 92, 246], 'dias' => 68],
            'fintech' => ['archivo' => 'portada-fintech-api.png', 'titulo' => 'Pasarela Multi-Banco API', 'sub' => 'Webhooks · Conciliación Automática', 'c1' => [12, 74, 110], 'c2' => [14, 165, 233], 'dias' => 54],
            'devops' => ['archivo' => 'portada-devops-docker.png', 'titulo' => 'Docker + Redis + Nginx', 'sub' => 'Alta Disponibilidad · CI/CD', 'c1' => [127, 29, 29], 'c2' => [225, 29, 72], 'dias' => 38],
            'pwa' => ['archivo' => 'portada-app-inventario.png', 'titulo' => 'PWA Inventario QR', 'sub' => 'Sincronización en Tiempo Real', 'c1' => [120, 53, 15], 'c2' => [245, 158, 11], 'dias' => 19],
        ];

        $resultado = [];
        foreach ($imagenes as $clave => $cfg) {
            $ruta = 'media/demo/'.$cfg['archivo'];
            if (! Storage::disk('public')->exists($ruta)) {
                $png = $this->generarBannerPng($cfg['titulo'], $cfg['sub'], $cfg['c1'], $cfg['c2']);
                Storage::disk('public')->put($ruta, $png);
            }
            $tamano = (int) Storage::disk('public')->size($ruta);
            $fecha = now()->subDays($cfg['dias']);

            $registro = ArchivoMedia::query()->firstOrNew(['ruta' => $ruta]);
            if (! $registro->exists) {
                $registro->fill([
                    'carpeta_id' => $carpetaDocs?->id,
                    'nombre_original' => $cfg['archivo'],
                    'nombre_archivo' => $cfg['archivo'],
                    'disco' => 'public',
                    'tipo_mime' => 'image/png',
                    'tamano_bytes' => $tamano,
                    'alt_texto' => $cfg['titulo'].' — '.$cfg['sub'],
                    'usuario_id' => $autor->id,
                ]);
                $registro->created_at = $fecha;
                $registro->updated_at = $fecha;
                $registro->save();
            }
            $resultado[$clave] = $registro;
        }

        // Documentos reales en Biblioteca Media (PDF, Markdown y TXT)
        $documentos = [
            'guia_pdf' => [
                'archivo' => 'guia-arquitectura-laravel-12.pdf',
                'mime' => 'application/pdf',
                'alt' => 'Guía PDF de Arquitectura Limpia en Laravel 12',
                'contenido' => $this->generarPdfSimple('Guia de Arquitectura Limpia Laravel 12', 'Enums enteros, Servicios ACID, RBAC granular y Zero-CDN.'),
                'dias' => 70,
            ],
            'owasp_md' => [
                'archivo' => 'checklist-seguridad-owasp-2026.md',
                'mime' => 'text/markdown',
                'alt' => 'Checklist OWASP Top 10 para aplicaciones Laravel + Livewire',
                'contenido' => "# Checklist Seguridad OWASP 2026\n\n- [x] Protección `#[Locked]` en IDs de Livewire.\n- [x] Sanitización estricta HTML anti-XSS y bloqueo de SVG.\n- [x] Rate limiting en autenticación, recuperación y descargas.\n- [x] Cabeceras CSP, HSTS, X-Frame-Options y Permissions-Policy.\n",
                'dias' => 49,
            ],
            'docker_txt' => [
                'archivo' => 'guia-despliegue-docker-redis.txt',
                'mime' => 'text/plain',
                'alt' => 'Guía rápida de despliegue Docker Compose con Nginx, PHP 8.3 y Redis',
                'contenido' => "DESPLIEGUE PRODUCCION DOCKER + REDIS\n====================================\n1. Configurar .env (DB_PASSWORD, DB_ROOT_PASSWORD, SEED_SUPERADMIN_*)\n2. docker compose -f docker-compose.prod.yml up -d --build\n3. docker compose -f docker-compose.prod.yml exec app php artisan migrate --force\n4. docker compose -f docker-compose.prod.yml exec app php artisan plataforma:mantenimiento\n",
                'dias' => 28,
            ],
            'manual_pdf' => [
                'archivo' => 'manual-usuario-plataforma.pdf',
                'mime' => 'application/pdf',
                'alt' => 'Manual operativo para administradores y clientes',
                'contenido' => $this->generarPdfSimple('Manual Operativo de la Plataforma', 'Gestion de CMS, Portafolio, Software SHA-256, Academia LMS y Comunicaciones.'),
                'dias' => 14,
            ],
        ];

        foreach ($documentos as $clave => $doc) {
            $ruta = 'media/demo/'.$doc['archivo'];
            if (! Storage::disk('public')->exists($ruta)) {
                Storage::disk('public')->put($ruta, $doc['contenido']);
            }
            $tamano = (int) Storage::disk('public')->size($ruta);
            $fecha = now()->subDays($doc['dias']);

            $registro = ArchivoMedia::query()->firstOrNew(['ruta' => $ruta]);
            if (! $registro->exists) {
                $registro->fill([
                    'carpeta_id' => $carpetaDocs?->id,
                    'nombre_original' => $doc['archivo'],
                    'nombre_archivo' => $doc['archivo'],
                    'disco' => 'public',
                    'tipo_mime' => $doc['mime'],
                    'tamano_bytes' => $tamano,
                    'alt_texto' => $doc['alt'],
                    'usuario_id' => $autor->id,
                ]);
                $registro->created_at = $fecha;
                $registro->updated_at = $fecha;
                $registro->save();
            }
            $resultado[$clave] = $registro;
        }

        return $resultado;
    }

    /**
     * @param  array<string, ArchivoMedia>  $media
     */
    private function sembrarCmsTresMeses(Usuario $autor, array $media): void
    {
        $servicioCarpetas = app(ServicioCarpetas::class);
        $servicioPaginas = app(ServicioPaginas::class);

        $carpetaDocs = Carpeta::query()->where('ruta_completa', 'documentacion')->first();

        $carpetaDevops = Carpeta::query()->where('ruta_completa', 'documentacion/despliegue-devops')->first()
            ?? $servicioCarpetas->crear([
                'carpeta_padre_id' => $carpetaDocs?->id,
                'nombre' => 'Despliegue y DevOps',
                'slug' => 'despliegue-devops',
                'descripcion' => 'Guías de Docker multi-stage, Nginx, MariaDB ACID, Redis y respaldos automatizados.',
                'color' => 'rose',
                'orden' => 2,
                'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
                'mostrar_en_menu' => false,
                'mostrar_en_portada' => false,
                'activa' => true,
            ], $autor);

        $carpetaCasos = Carpeta::query()->where('ruta_completa', 'casos-de-exito')->first()
            ?? $servicioCarpetas->crear([
                'nombre' => 'Casos de Éxito',
                'slug' => 'casos-de-exito',
                'descripcion' => 'Implementaciones reales, métricas de rendimiento y resultados obtenidos por nuestros clientes.',
                'color' => 'amber',
                'orden' => 3,
                'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
                'mostrar_en_menu' => true,
                'mostrar_en_portada' => true,
                'activa' => true,
            ], $autor);

        $carpetaVip = Carpeta::query()->where('ruta_completa', 'clientes-vip')->first()
            ?? $servicioCarpetas->crear([
                'nombre' => 'Área Clientes VIP',
                'slug' => 'clientes-vip',
                'descripcion' => 'Documentación reservada para clientes con licencia comercial activa.',
                'color' => 'sky',
                'orden' => 4,
                'visibilidad_id' => VisibilidadContenidoEnum::PREMIUM_CLIENTE->value,
                'mostrar_en_menu' => true,
                'mostrar_en_portada' => false,
                'activa' => true,
            ], $autor);

        // Página DevOps con código + descarga + galería
        if (! Pagina::query()->where('ruta_completa', 'documentacion/despliegue-devops/docker-redis-produccion')->exists()) {
            $pag = $servicioPaginas->crear([
                'carpeta_id' => $carpetaDevops->id,
                'titulo' => 'Guía de Despliegue con Docker, Nginx y Redis',
                'slug' => 'docker-redis-produccion',
                'extracto' => 'Arquitectura lista para producción con contenedores aislados, colas Redis y cero CDNs.',
                'imagen_portada' => $media['devops']->url(),
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
                'plantilla' => 'documentacion',
            ], $autor);
            $pag->forceFill(['vistas' => 412, 'created_at' => now()->subDays(52), 'publicado_en' => now()->subDays(52)])->save();

            $servicioPaginas->agregarBloque($pag, TipoBloquePaginaEnum::TEXTO_MARKDOWN, 'Arquitectura de Contenedores', [
                'markdown' => "## Servicios incluidos\n\n- **Nginx 1.27 Alpine** con activos estáticos compilados.\n- **PHP 8.3-FPM** con `opcache` y `phpredis`.\n- **MariaDB 10.11** en modo estricto ACID.\n- **Redis 7** para caché, sesiones y colas de correo.\n- **Worker + Scheduler** dedicados para envíos y auditoría SHA-256.",
            ]);
            $servicioPaginas->agregarBloque($pag, TipoBloquePaginaEnum::CODIGO, 'Comandos de puesta en marcha', [
                'lenguaje' => 'bash',
                'archivo' => 'docker-compose.prod.yml',
                'codigo' => "docker compose -f docker-compose.prod.yml up -d --build\ndocker compose -f docker-compose.prod.yml exec app php artisan migrate --force\ndocker compose -f docker-compose.prod.yml exec app php artisan plataforma:mantenimiento",
            ]);
            $servicioPaginas->agregarBloque($pag, TipoBloquePaginaEnum::DESCARGA_PROGRAMA, 'Manual de Despliegue', [
                'nombre_programa' => 'Guía Rápida Docker + Redis',
                'version' => 'v2026.1',
                'tamano' => $media['docker_txt']->tamanoFormateado(),
                'descripcion' => 'Archivo de referencia con el paso a paso de despliegue y mantenimiento.',
                'boton_texto' => 'Descargar guía',
                'url_descarga' => $media['docker_txt']->url(),
            ]);
        }

        // Página Casos de Éxito con Galería de imágenes reales locales
        if (! Pagina::query()->where('ruta_completa', 'casos-de-exito/transformacion-digital-retail')->exists()) {
            $pag = $servicioPaginas->crear([
                'carpeta_id' => $carpetaCasos->id,
                'titulo' => 'Transformación Digital en Cadena Retail Multisede',
                'slug' => 'transformacion-digital-retail',
                'extracto' => 'Cómo redujimos en un 74 % el tiempo de cierre diario usando operación offline LAN y sincronización.',
                'imagen_portada' => $media['erp']->url(),
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
                'plantilla' => 'landing',
                'mostrar_en_menu' => true,
            ], $autor);
            $pag->forceFill(['vistas' => 638, 'created_at' => now()->subDays(34), 'publicado_en' => now()->subDays(34)])->save();

            $servicioPaginas->agregarBloque($pag, TipoBloquePaginaEnum::HERO, 'Caso Destacado', [
                'insignia' => 'Caso de Éxito · 2026',
                'titulo' => '12 sucursales operando sin caídas en red local y nube',
                'subtitulo' => 'Implementación integral de ERP bimoneda, inventario QR y capacitación en Academia LMS interna.',
                'boton_primario_texto' => 'Ver proyectos',
                'boton_primario_url' => '/portafolio',
                'boton_secundario_texto' => 'Explorar ERP Pro',
                'boton_secundario_url' => '/programas/erp-pos-multimoneda-pro',
                'imagen_url' => $media['erp']->url(),
            ]);
            $servicioPaginas->agregarBloque($pag, TipoBloquePaginaEnum::GALERIA, 'Capturas del Ecosistema', [
                'imagenes' => [
                    ['url' => $media['erp']->url(), 'leyenda' => 'Módulo ERP & POS Multimoneda'],
                    ['url' => $media['lms']->url(), 'leyenda' => 'Capacitación del personal en Academia LMS'],
                    ['url' => $media['pwa']->url(), 'leyenda' => 'Control de inventario con escáner QR'],
                ],
            ]);
            $servicioPaginas->agregarBloque($pag, TipoBloquePaginaEnum::CTA_CONTACTO, 'Solicita tu diagnóstico');
        }

        // Página exclusiva para clientes premium
        if (! Pagina::query()->where('ruta_completa', 'clientes-vip/hoja-de-ruta-soporte-prioritario')->exists()) {
            $pagVip = $servicioPaginas->crear([
                'carpeta_id' => $carpetaVip->id,
                'titulo' => 'Hoja de Ruta y Soporte Prioritario VIP',
                'slug' => 'hoja-de-ruta-soporte-prioritario',
                'extracto' => 'Guía de canales de soporte, ventana de actualizaciones y descargas anticipadas para clientes licenciados.',
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'visibilidad_id' => VisibilidadContenidoEnum::PREMIUM_CLIENTE->value,
                'plantilla' => 'documentacion',
            ], $autor);
            $pagVip->forceFill(['vistas' => 94, 'created_at' => now()->subDays(22), 'publicado_en' => now()->subDays(22)])->save();
            $servicioPaginas->agregarBloque($pagVip, TipoBloquePaginaEnum::TEXTO_MARKDOWN, 'Beneficios de tu licencia', [
                'markdown' => "## Acceso Prioritario\n\nComo cliente licenciado cuentas con:\n\n- Descargas directas verificadas con **SHA-256**.\n- Soporte directo por correo y WhatsApp corporativo.\n- Acceso anticipado a versiones beta y cursos avanzados.",
            ]);
        }

        // Enriquecer páginas previas con vistas realistas y portada
        Pagina::query()->where('slug', 'arquitectura-limpia-laravel-12')->update([
            'imagen_portada' => $media['cms']->url(),
            'vistas' => 785,
            'created_at' => now()->subDays(82),
            'publicado_en' => now()->subDays(82),
        ]);
        Pagina::query()->where('slug', 'planes-y-licencias')->update([
            'vistas' => 520,
            'created_at' => now()->subDays(75),
            'publicado_en' => now()->subDays(75),
        ]);
    }

    /**
     * @param  array<string, ArchivoMedia>  $media
     */
    private function sembrarPortafolioYServicios(Usuario $autor, array $media): void
    {
        // Asignar portadas reales a proyectos base existentes
        ProyectoPortafolio::query()->where('slug', 'suite-erp-pos-multimoneda')->update([
            'imagen_portada' => $media['erp']->url(),
            'publicado_en' => now()->subDays(83),
            'created_at' => now()->subDays(83),
        ]);
        ProyectoPortafolio::query()->where('slug', 'academia-lms-corporativa')->update([
            'imagen_portada' => $media['lms']->url(),
            'publicado_en' => now()->subDays(69),
            'created_at' => now()->subDays(69),
        ]);
        ProyectoPortafolio::query()->where('slug', 'portal-cms-documentacion-viva')->update([
            'imagen_portada' => $media['cms']->url(),
            'publicado_en' => now()->subDays(55),
            'created_at' => now()->subDays(55),
        ]);

        $nuevosProyectos = [
            [
                'titulo' => 'Pasarela de Pagos Multi-Banco & Conciliación API',
                'slug' => 'pasarela-pagos-multibanco-api',
                'cliente' => 'FinTech Andina S.A.',
                'categoria' => 'FinTech / APIs',
                'resumen' => 'Motor de conciliación automática para transferencias y pago móvil con webhooks firmados HMAC-SHA256 y cola Redis.',
                'descripcion_markdown' => "## Desafío\n\nConciliar más de 15.000 pagos diarios con tolerancia cero a duplicados.\n\n## Arquitectura\n\n- Idempotencia garantizada por llave única en BD.\n- Reintentos exponenciales con Laravel Queue + Redis.\n- Panel de auditoría en tiempo real.",
                'imagen_portada' => $media['fintech']->url(),
                'tecnologias_json' => ['Laravel 12', 'Redis', 'PostgreSQL', 'HMAC-SHA256'],
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacado' => true,
                'orden' => 4,
                'dias' => 46,
            ],
            [
                'titulo' => 'Plataforma DevOps de Monitoreo y Respaldos Cifrados',
                'slug' => 'plataforma-devops-monitoreo-respaldos',
                'cliente' => 'CloudHosting Regional',
                'categoria' => 'DevOps / Infraestructura',
                'resumen' => 'Panel centralizado para respaldos incrementales cifrados en R2/S3, alertas de latencia y verificación automática de integridad.',
                'descripcion_markdown' => "## Resultados\n\n- 99.98 % de disponibilidad verificada en los últimos 3 meses.\n- Verificación automática SHA-256 cada madrugada.\n- Despliegue reproducible con Docker multi-stage.",
                'imagen_portada' => $media['devops']->url(),
                'tecnologias_json' => ['Docker', 'Nginx', 'MariaDB', 'S3 / R2'],
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacado' => false,
                'orden' => 5,
                'dias' => 31,
            ],
            [
                'titulo' => 'App PWA de Inventario y Despacho con Escáner QR',
                'slug' => 'pwa-inventario-despacho-qr',
                'cliente' => 'Distribuidora LogiExpress',
                'categoria' => 'Logística / Web App',
                'resumen' => 'Aplicación web instalable para conteo cíclico de almacenes, lectura rápida de códigos QR y trazabilidad de lotes.',
                'descripcion_markdown' => "## Impacto\n\nRedujo los errores de despacho en un 62 % y eliminó las planillas manuales en almacén.",
                'imagen_portada' => $media['pwa']->url(),
                'tecnologias_json' => ['Livewire 3', 'Alpine.js', 'Tailwind CSS v4', 'MySQL 8'],
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacado' => true,
                'orden' => 6,
                'dias' => 14,
            ],
        ];

        foreach ($nuevosProyectos as $proy) {
            $fecha = now()->subDays($proy['dias']);
            unset($proy['dias']);
            $modelo = ProyectoPortafolio::query()->firstOrNew(['slug' => $proy['slug']]);
            if (! $modelo->exists) {
                $modelo->fill(array_merge($proy, [
                    'publicado_en' => $fecha,
                    'usuario_id' => $autor->id,
                ]));
                $modelo->created_at = $fecha;
                $modelo->updated_at = $fecha;
                $modelo->save();
            }
        }

        $nuevosServicios = [
            [
                'nombre' => 'Despliegue VPS con Docker, Nginx, Redis y SSL',
                'slug' => 'despliegue-vps-docker-redis-ssl',
                'descripcion_corta' => 'Configuración integral de servidor productivo con contenedores endurecidos, backups diarios y monitoreo.',
                'precio_desde_usd' => 280,
                'periodo_facturacion' => 'implementación',
                'caracteristicas_json' => ['Docker Compose multi-stage', 'Redis para caché y colas', 'Certificados SSL y firewall'],
                'destacado' => false,
                'activo' => true,
                'orden' => 5,
            ],
            [
                'nombre' => 'Integración de APIs, Pasarelas y Automatizaciones',
                'slug' => 'integracion-apis-pasarelas-automatizaciones',
                'descripcion_corta' => 'Conexión segura entre tu software actual, pasarelas de pago, WhatsApp y notificaciones SMTP.',
                'precio_desde_usd' => 320,
                'periodo_facturacion' => 'proyecto',
                'caracteristicas_json' => ['Webhooks verificados', 'Colas con reintentos seguros', 'Documentación de endpoints'],
                'destacado' => false,
                'activo' => true,
                'orden' => 6,
            ],
        ];

        foreach ($nuevosServicios as $serv) {
            ServicioAgencia::query()->firstOrCreate(['slug' => $serv['slug']], $serv);
        }
    }

    /**
     * @param  list<Usuario>  $estudiantes
     * @param  list<Usuario>  $clientesPremium
     * @param  array<string, ArchivoMedia>  $media
     */
    private function sembrarProgramasDescargasYLicencias(Usuario $autor, array $estudiantes, array $clientesPremium, array $media): void
    {
        $disco = (string) config('plataforma.disco_programas', 'local');

        // Añadir versiones históricas al ERP existente y asignar portada real
        $erp = Programa::query()->where('slug', 'erp-pos-multimoneda-pro')->first();
        if ($erp) {
            $erp->forceFill([
                'imagen_portada' => $media['erp']->url(),
                'publicado_en' => now()->subDays(86),
                'created_at' => now()->subDays(86),
            ])->save();
            $versionesPreviasErp = [
                ['num' => 'v3.0.0', 'titulo' => 'Arquitectura Multimoneda Base', 'dias' => 84, 'descargas' => 29, 'log' => "- Lanzamiento de motor bimoneda USD/Bs.\n- Soporte de inventario multidepósito."],
                ['num' => 'v3.1.0', 'titulo' => 'Módulo de Reportes Fiscales y Cajas', 'dias' => 47, 'descargas' => 38, 'log' => "- Cierre de caja por turno.\n- Exportación rápida de libros."],
            ];
            foreach ($versionesPreviasErp as $vp) {
                if (! VersionPrograma::query()->where('programa_id', $erp->id)->where('numero_version', $vp['num'])->exists()) {
                    $ruta = "programas/{$erp->id}/erp-pos-pro-{$vp['num']}.txt";
                    $contenido = "ERP & POS Multimoneda Fiscal Pro {$vp['num']}\nCompilacion historica verificada.\n";
                    Storage::disk($disco)->put($ruta, $contenido);
                    $fecha = now()->subDays($vp['dias']);
                    $v = new VersionPrograma([
                        'programa_id' => $erp->id,
                        'numero_version' => $vp['num'],
                        'titulo_lanzamiento' => $vp['titulo'],
                        'changelog' => $vp['log'],
                        'ruta_archivo_local' => $ruta,
                        'nombre_archivo_descarga' => "erp-pos-pro-{$vp['num']}.txt",
                        'tamano_bytes' => strlen($contenido),
                        'hash_sha256' => hash('sha256', $contenido),
                        'es_actual' => false,
                        'descargas' => $vp['descargas'],
                        'publicado_en' => $fecha,
                        'usuario_id' => $autor->id,
                    ]);
                    $v->created_at = $fecha;
                    $v->updated_at = $fecha;
                    $v->save();
                }
            }
            $erp->update(['descargas_totales' => (int) VersionPrograma::query()->where('programa_id', $erp->id)->sum('descargas')]);
        }

        // 3 Programas nuevos (2 gratuitos + 1 de pago)
        $programasNuevos = [
            [
                'nombre' => 'DB Snapshot & Integrity Manager',
                'slug' => 'db-snapshot-integrity-manager',
                'categoria' => 'DevOps / BD',
                'resumen' => 'Herramienta gratuita de respaldo cifrado para MySQL, MariaDB y PostgreSQL con rotación automática y chequeo SHA-256.',
                'descripcion_markdown' => "## Características\n\n- Snapshots programados con compresión gzip.\n- Verificación automática de checksums.\n- Compatible con Linux, macOS y Docker.",
                'plataformas_json' => ['Linux', 'Docker', 'macOS'],
                'requisitos_sistema' => 'PHP 8.2+ y cliente mysqldump / pg_dump.',
                'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
                'precio_usd' => 0,
                'orden' => 3,
                'dias' => 64,
                'versiones' => [
                    ['num' => 'v1.0.0', 'titulo' => 'Primera edición pública', 'dias' => 64, 'actual' => false, 'descargas' => 54],
                    ['num' => 'v1.2.0', 'titulo' => 'Soporte MariaDB 10.11 y S3', 'dias' => 16, 'actual' => true, 'descargas' => 91],
                ],
            ],
            [
                'nombre' => 'Invoice PDF Vector Engine Pro',
                'slug' => 'invoice-pdf-vector-engine-pro',
                'categoria' => 'Empresarial',
                'resumen' => 'Motor PHP 100 % offline para generación ultrarrápida de facturas, recibos y diplomas PDF vectoriales con sellos digitales.',
                'descripcion_markdown' => "## Ideal para alto volumen\n\n- Cero dependencias de Chrome headless.\n- Genera 1.000 PDFs en menos de 4 segundos.\n- Licencia comercial con actualizaciones por 1 año.",
                'plataformas_json' => ['PHP 8.2+', 'Laravel 12', 'Linux', 'Windows'],
                'requisitos_sistema' => 'PHP 8.2 o superior (sin extensiones propietarias).',
                'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
                'precio_usd' => 89.00,
                'orden' => 4,
                'dias' => 41,
                'versiones' => [
                    ['num' => 'v2.0.0', 'titulo' => 'Motor Vectorial 1.4', 'dias' => 41, 'actual' => false, 'descargas' => 18],
                    ['num' => 'v2.1.0', 'titulo' => 'Soporte WinAnsi UTF-8 y Sellos QR', 'dias' => 8, 'actual' => true, 'descargas' => 27],
                ],
            ],
            [
                'nombre' => 'Tailwind v4 DarkMode & A11y Starter',
                'slug' => 'tailwind-v4-darkmode-starter',
                'categoria' => 'Frontend / UI',
                'resumen' => 'Kit gratuito de componentes Blade + Alpine.js + Tailwind CSS v4 sin CDNs externos, con soporte dark mode e impresión.',
                'descripcion_markdown' => "## Incluye\n\n- Modales accesibles `aria-modal`.\n- Tablas ordenables y toasts reactivos.\n- Variables CSS dinámicas de color de marca.",
                'plataformas_json' => ['Web', 'Laravel 12', 'Vite 7'],
                'requisitos_sistema' => 'Node 20+ y Tailwind CSS v4.',
                'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
                'precio_usd' => 0,
                'orden' => 5,
                'dias' => 21,
                'versiones' => [
                    ['num' => 'v1.1.0', 'titulo' => 'Estable Tailwind 4.3', 'dias' => 21, 'actual' => true, 'descargas' => 76],
                ],
            ],
        ];

        $todosProgramas = Programa::query()->with('versiones')->get();
        foreach ($programasNuevos as $item) {
            $versionesDef = $item['versiones'];
            $dias = $item['dias'];
            unset($item['versiones'], $item['dias']);

            $prog = Programa::query()->firstOrNew(['slug' => $item['slug']]);
            $portadaMapa = [
                'db-snapshot-integrity-manager' => $media['devops']->url(),
                'invoice-pdf-vector-engine-pro' => $media['fintech']->url(),
                'tailwind-v4-darkmode-starter' => $media['cms']->url(),
            ];
            if (! $prog->exists) {
                $fecha = now()->subDays($dias);
                $prog->fill(array_merge($item, [
                    'imagen_portada' => $portadaMapa[$item['slug']] ?? $media['erp']->url(),
                    'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
                    'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                    'es_producto_estrella' => false,
                    'destacado' => true,
                    'descargas_totales' => array_sum(array_column($versionesDef, 'descargas')),
                    'publicado_en' => $fecha,
                    'usuario_id' => $autor->id,
                ]));
                $prog->created_at = $fecha;
                $prog->updated_at = $fecha;
                $prog->save();

                foreach ($versionesDef as $vd) {
                    $ruta = "programas/{$prog->id}/{$prog->slug}-{$vd['num']}.txt";
                    $contenido = "{$prog->nombre} {$vd['num']}\nLanzamiento: {$vd['titulo']}\nIntegridad verificada SHA-256.\n";
                    Storage::disk($disco)->put($ruta, $contenido);
                    $fVer = now()->subDays($vd['dias']);
                    $ver = new VersionPrograma([
                        'programa_id' => $prog->id,
                        'numero_version' => $vd['num'],
                        'titulo_lanzamiento' => $vd['titulo'],
                        'changelog' => "- {$vd['titulo']}.\n- Mejoras de estabilidad y pruebas automatizadas.",
                        'ruta_archivo_local' => $ruta,
                        'nombre_archivo_descarga' => "{$prog->slug}-{$vd['num']}.txt",
                        'tamano_bytes' => strlen($contenido),
                        'hash_sha256' => hash('sha256', $contenido),
                        'es_actual' => $vd['actual'],
                        'descargas' => $vd['descargas'],
                        'publicado_en' => $fVer,
                        'usuario_id' => $autor->id,
                    ]);
                    $ver->created_at = $fVer;
                    $ver->updated_at = $fVer;
                    $ver->save();
                }
            } else {
                $prog->update(['imagen_portada' => $portadaMapa[$item['slug']] ?? $prog->imagen_portada]);
            }
            $todosProgramas->push($prog->fresh('versiones'));
        }

        // Portada real también para programa gratuito base si existe
        Programa::query()->where('slug', 'laravel-env-backup-auditor')->update([
            'imagen_portada' => $media['pwa']->url(),
        ]);

        // Historial realista de descargas de los últimos 90 días (si aún hay < 10 registros)
        if (DescargaPrograma::query()->count() < 10) {
            $agentes = [
                'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130.0',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Edge/130.0',
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) Gecko/20100101 Firefox/131.0',
            ];
            $versionesTodas = VersionPrograma::query()->with('programa')->get();
            for ($i = 0; $i < 48; $i++) {
                $ver = $versionesTodas[$i % max(1, $versionesTodas->count())] ?? null;
                if (! $ver) {
                    break;
                }
                $u = ($i % 3 === 0) ? null : ($estudiantes[$i % max(1, count($estudiantes))] ?? null);
                DescargaPrograma::query()->create([
                    'programa_id' => $ver->programa_id,
                    'version_programa_id' => $ver->id,
                    'usuario_id' => $u?->id,
                    'direccion_ip' => '190.202.'.(10 + ($i % 90)).'.'.(20 + ($i * 3) % 200),
                    'agente_usuario' => $agentes[$i % count($agentes)],
                    'created_at' => now()->subDays(max(1, 88 - ($i * 2)))->subHours($i % 12),
                ]);
            }
        }

        // Solicitudes de licencia variadas en los últimos 3 meses
        if (! SolicitudLicencia::query()->where('correo', 'sofia.morales@ejemplo.local')->exists() && $erp) {
            $pdfEngine = Programa::query()->where('slug', 'invoice-pdf-vector-engine-pro')->first() ?? $erp;
            $solicitudes = [
                ['prog' => $erp, 'u' => $clientesPremium[0] ?? null, 'nombre' => 'Sofía Morales', 'empresa' => 'Inversiones Morales C.A.', 'rif' => 'J-40123456-1', 'correo' => 'sofia.morales@ejemplo.local', 'wa' => '+584125550084', 'plan' => 'Licencia Multisede', 'msg' => 'Necesitamos 4 cajas conectadas en LAN con reportes fiscales.', 'estado' => EstadoSolicitudLicenciaEnum::APROBADA, 'notas' => 'Pago verificado. Permiso premium activado.', 'dias' => 75],
                ['prog' => $erp, 'u' => $clientesPremium[1] ?? null, 'nombre' => 'Gabriel Delgado', 'empresa' => 'TecnoSoluciones GD', 'rif' => 'J-40987123-4', 'correo' => 'gabriel.delgado@ejemplo.local', 'wa' => '+584125550078', 'plan' => 'Licencia Comercial Estándar', 'msg' => 'Despliegue para distribuidora de repuestos.', 'estado' => EstadoSolicitudLicenciaEnum::APROBADA, 'notas' => 'Licencia emitida y entregada.', 'dias' => 59],
                ['prog' => $pdfEngine, 'u' => $clientesPremium[2] ?? null, 'nombre' => 'Valentina Suárez', 'empresa' => 'Grupo Retail Andino', 'rif' => 'J-31222444-8', 'correo' => 'valentina.suarez@ejemplo.local', 'wa' => '+584125550072', 'plan' => 'Licencia Comercial Anual', 'msg' => 'Queremos integrar el motor PDF en nuestro portal de facturas.', 'estado' => EstadoSolicitudLicenciaEnum::APROBADA, 'notas' => 'Aprobada tras demo técnica.', 'dias' => 33],
                ['prog' => $erp, 'u' => null, 'nombre' => 'Luis Fernando Gil', 'empresa' => 'Ferretería El Progreso', 'rif' => 'J-29876543-0', 'correo' => 'compras@ferreprogreso.local', 'wa' => '+584145551122', 'plan' => 'Licencia Comercial Estándar', 'msg' => '¿Incluye migración de catálogo desde Excel?', 'estado' => EstadoSolicitudLicenciaEnum::CONTACTADA, 'notas' => 'Demo agendada para esta semana.', 'dias' => 11],
                ['prog' => $pdfEngine, 'u' => null, 'nombre' => 'Mariana Blanco', 'empresa' => 'Estudio Contable MB', 'rif' => 'V-18456789-2', 'correo' => 'mariana@estudiomb.local', 'wa' => '+584245553344', 'plan' => 'Licencia Comercial Anual', 'msg' => 'Requerimos emitir comprobantes de retención en PDF.', 'estado' => EstadoSolicitudLicenciaEnum::CONTACTADA, 'notas' => 'Enviada cotización formal.', 'dias' => 7],
                ['prog' => $erp, 'u' => null, 'nombre' => 'Pedro Alcántara', 'empresa' => 'Automercado Central', 'rif' => 'J-41112223-9', 'correo' => 'gerencia@autocentral.local', 'wa' => '+584165558899', 'plan' => 'Licencia Multisede', 'msg' => 'Interesados en cotizar 6 puntos de venta con lector de códigos.', 'estado' => EstadoSolicitudLicenciaEnum::PENDIENTE, 'notas' => null, 'dias' => 3],
                ['prog' => $pdfEngine, 'u' => null, 'nombre' => 'Carla Jiménez', 'empresa' => 'Clínica Salud Total', 'rif' => 'J-30555666-7', 'correo' => 'ti@saludtotal.local', 'wa' => '+584125559900', 'plan' => 'Licencia Corporativa', 'msg' => 'Necesitamos emitir informes médicos PDF desde Laravel 12.', 'estado' => EstadoSolicitudLicenciaEnum::PENDIENTE, 'notas' => null, 'dias' => 1],
                ['prog' => $erp, 'u' => null, 'nombre' => 'Solicitud Duplicada Prueba', 'empresa' => 'Demo Test', 'rif' => null, 'correo' => 'descartada@ejemplo.local', 'wa' => '+584120001111', 'plan' => 'Licencia Estándar', 'msg' => 'Prueba de presupuesto cancelada por el cliente.', 'estado' => EstadoSolicitudLicenciaEnum::RECHAZADA, 'notas' => 'Cliente pospuso proyecto para próximo trimestre.', 'dias' => 48],
            ];

            foreach ($solicitudes as $sol) {
                $f = now()->subDays($sol['dias']);
                $s = new SolicitudLicencia([
                    'programa_id' => $sol['prog']->id,
                    'usuario_id' => $sol['u']?->id,
                    'nombre' => $sol['nombre'],
                    'empresa' => $sol['empresa'],
                    'rif' => $sol['rif'],
                    'correo' => $sol['correo'],
                    'whatsapp' => $sol['wa'],
                    'plan_solicitado' => $sol['plan'],
                    'mensaje' => $sol['msg'],
                    'estado_solicitud_id' => $sol['estado']->value,
                    'notas_internas' => $sol['notas'],
                ]);
                $s->created_at = $f;
                $s->updated_at = $f;
                $s->save();
            }
        }
    }

    /**
     * @param  list<Usuario>  $estudiantes
     * @param  list<Usuario>  $clientesPremium
     * @param  array<string, ArchivoMedia>  $media
     */
    private function sembrarAcademiaQuizzesYCertificados(
        Usuario $editor1,
        Usuario $editor2,
        array $estudiantes,
        array $clientesPremium,
        array $media
    ): void {
        $catLaravel = CategoriaContenido::query()->firstOrCreate(
            ['slug' => 'laravel-y-backend'],
            ['nombre' => 'Laravel & Backend', 'tipo' => 'general', 'color' => 'indigo', 'orden' => 1, 'activa' => true]
        );
        $catDevops = CategoriaContenido::query()->firstOrCreate(
            ['slug' => 'devops-y-seguridad'],
            ['nombre' => 'DevOps & Seguridad', 'tipo' => 'general', 'color' => 'rose', 'orden' => 4, 'activa' => true]
        );
        $catFrontend = CategoriaContenido::query()->firstOrCreate(
            ['slug' => 'livewire-y-tailwind'],
            ['nombre' => 'Livewire & Tailwind', 'tipo' => 'cursos', 'color' => 'emerald', 'orden' => 2, 'activa' => true]
        );

        // Enriquecer curso gratuito base con una lección por Etapas + Quiz opcional
        $cursoBase = Curso::query()->where('slug', 'laravel-12-livewire-3-desde-cero')->with('modulos')->first();
        if ($cursoBase) {
            $cursoBase->forceFill([
                'imagen_portada' => $media['lms']->url(),
                'publicado_en' => now()->subDays(80),
                'created_at' => now()->subDays(80),
            ])->save();
            $mod2 = $cursoBase->modulos->last();
            if ($mod2 && ! Leccion::query()->where('modulo_curso_id', $mod2->id)->where('slug', 'laboratorio-completo-por-etapas')->exists()) {
                Leccion::query()->create([
                    'modulo_curso_id' => $mod2->id,
                    'titulo' => 'Laboratorio Guiado por Etapas: Despliegue Seguro',
                    'slug' => 'laboratorio-completo-por-etapas',
                    'resumen' => 'Recorrido interactivo paso a paso combinando arquitectura, diagrama visual y recursos.',
                    'tipo_contenido_id' => TipoContenidoLeccionEnum::ETAPAS->value,
                    'etapas_json' => [
                        [
                            'id' => 'etapa_lab_1',
                            'tipo' => 'escrito',
                            'titulo' => 'Preparación del entorno y variables',
                            'contenido' => "### Paso 1\n\nVerifica que `APP_DEBUG=false` en producción y activa el almacenamiento en caché con `php artisan optimize`.",
                        ],
                        [
                            'id' => 'etapa_lab_2',
                            'tipo' => 'vinculado',
                            'titulo' => 'Diagrama de despliegue Docker + Redis',
                            'contenido' => 'Observa cómo Nginx sirve los assets locales compilados mientras PHP-FPM procesa las peticiones Livewire.',
                            'imagen' => $media['devops']->url(),
                            'imagen_leyenda' => 'Topología recomendada con Nginx, PHP 8.3-FPM, MariaDB y Redis',
                        ],
                        [
                            'id' => 'etapa_lab_3',
                            'tipo' => 'enlace',
                            'titulo' => 'Documentación oficial del proyecto',
                            'enlace_url' => url('/documentacion/despliegue-devops/docker-redis-produccion'),
                            'enlace_titulo' => 'Abrir guía completa de Docker + Redis',
                        ],
                    ],
                    'duracion_minutos' => 20,
                    'es_gratuita' => true,
                    'orden' => 2,
                    'publicada' => true,
                ]);

                // Quiz opcional del módulo 2
                $eval = EvaluacionModulo::query()->firstOrCreate(
                    ['modulo_curso_id' => $mod2->id],
                    [
                        'titulo' => 'Evaluación Práctica: Seguridad Livewire 3',
                        'descripcion' => 'Valida los conceptos fundamentales de seguridad y rendimiento.',
                        'puntaje_minimo' => 70,
                        'obligatoria' => false,
                        'activa' => true,
                    ]
                );
                if ($eval->preguntas()->count() === 0) {
                    $eval->preguntas()->createMany([
                        [
                            'enunciado' => '¿Qué atributo protege una propiedad Livewire contra manipulación desde el cliente?',
                            'opciones_json' => ['#[Locked]', '#[Public]', '#[Computed]', '#[Renderless]'],
                            'indice_correcto' => 0,
                            'orden' => 1,
                        ],
                        [
                            'enunciado' => '¿Qué directiva detecta consultas N+1 durante el desarrollo en Laravel 12?',
                            'opciones_json' => ['Model::shouldBeStrict()', 'DB::disableQueryLog()', 'Cache::flush()', 'Route::fallback()'],
                            'indice_correcto' => 0,
                            'orden' => 2,
                        ],
                    ]);
                }
            }
        }

        // Poblar módulos del curso de pago existente para que tenga temario completo
        $cursoPro = Curso::query()->where('slug', 'diseno-sistemas-erp-saas-laravel-12')->first();
        if ($cursoPro && $cursoPro->modulos()->count() === 0) {
            $cursoPro->forceFill([
                'imagen_portada' => $media['erp']->url(),
                'publicado_en' => now()->subDays(58),
                'created_at' => now()->subDays(58),
            ])->save();
            $mErp1 = ModuloCurso::query()->create(['curso_id' => $cursoPro->id, 'titulo' => 'Transacciones ACID y Concurrencia', 'orden' => 1]);
            Leccion::query()->create([
                'modulo_curso_id' => $mErp1->id,
                'titulo' => 'Bloqueo Pesimista con lockForUpdate() en Correlativos',
                'slug' => 'bloqueo-pesimista-lockforupdate-correlativos',
                'contenido_markdown' => "## Cero colisiones\n\nAprende a emitir facturas y secuencias contables sin duplicados bajo alta concurrencia.",
                'duracion_minutos' => 35,
                'es_gratuita' => true,
                'orden' => 1,
                'publicada' => true,
            ]);
            Leccion::query()->create([
                'modulo_curso_id' => $mErp1->id,
                'titulo' => 'Contabilidad Automática y Partida Doble en PHP',
                'slug' => 'contabilidad-automatica-partida-doble-php',
                'contenido_markdown' => "## Integridad financiera\n\nCada documento comercial genera su asiento cuadrado dentro de la misma transacción SQL.",
                'duracion_minutos' => 45,
                'es_gratuita' => false,
                'orden' => 2,
                'publicada' => true,
            ]);
        }

        // 2 Cursos adicionales completos (1 gratuito de Seguridad AppSec con Quiz obligatorio + 1 gratuito de Tailwind v4)
        $cursoSeguridad = Curso::query()->firstOrNew(['slug' => 'seguridad-appsec-owasp-laravel']);
        if (! $cursoSeguridad->exists) {
            $fSec = now()->subDays(45);
            $cursoSeguridad->fill([
                'categoria_id' => $catDevops->id,
                'titulo' => 'Seguridad Web & AppSec OWASP para Desarrolladores Laravel',
                'subtitulo' => 'Previene XSS, CSRF, SSRF, Path Traversal y escalada de privilegios RBAC con pruebas reales.',
                'descripcion_markdown' => "## Enfocado a producción\n\nCada vulnerabilidad se analiza con un caso práctico y su respectiva prueba automatizada en PHPUnit.",
                'imagen_portada' => $media['devops']->url(),
                'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
                'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'precio_usd' => 0,
                'duracion_estimada_min' => 75,
                'destacado' => true,
                'publicado_en' => $fSec,
                'usuario_id' => $editor2->id,
            ]);
            $cursoSeguridad->created_at = $fSec;
            $cursoSeguridad->updated_at = $fSec;
            $cursoSeguridad->save();

            $mSec1 = ModuloCurso::query()->create(['curso_id' => $cursoSeguridad->id, 'titulo' => 'Defensa contra XSS, mXSS y Archivos Maliciosos', 'orden' => 1]);
            Leccion::query()->create([
                'modulo_curso_id' => $mSec1->id,
                'titulo' => 'Sanitización HTML con DOMDocument y Bloqueo de SVG',
                'slug' => 'sanitizacion-html-domdocument-bloqueo-svg',
                'contenido_markdown' => "## Por qué rechazar SVG en subidas públicas\n\nLos archivos SVG pueden contener `<script>` y `onload`. Usa listas blancas de MIME reales.",
                'duracion_minutos' => 25,
                'es_gratuita' => true,
                'orden' => 1,
                'publicada' => true,
            ]);
            Leccion::query()->create([
                'modulo_curso_id' => $mSec1->id,
                'titulo' => 'Cabeceras CSP, HSTS y Middleware de Sesión Activa',
                'slug' => 'cabeceras-csp-hsts-sesion-activa',
                'contenido_markdown' => "## Defensa en profundidad\n\nAplica `Content-Security-Policy`, `Permissions-Policy` y revocación instantánea de cuentas suspendidas.",
                'duracion_minutos' => 25,
                'es_gratuita' => true,
                'orden' => 2,
                'publicada' => true,
            ]);

            $evalSec = EvaluacionModulo::query()->create([
                'modulo_curso_id' => $mSec1->id,
                'titulo' => 'Examen Obligatorio AppSec OWASP',
                'descripcion' => 'Aprueba con al menos 75 % para desbloquear tu certificado verificable UUID.',
                'puntaje_minimo' => 75,
                'obligatoria' => true,
                'activa' => true,
            ]);
            $evalSec->preguntas()->createMany([
                [
                    'enunciado' => '¿Por qué es riesgoso permitir subidas de archivos .svg de usuarios no confiables?',
                    'opciones_json' => ['Pueden ejecutar JavaScript embebido (XSS)', 'Ocupan más de 50 MB siempre', 'No son compatibles con Linux', 'Rompen la base de datos SQL'],
                    'indice_correcto' => 0,
                    'orden' => 1,
                ],
                [
                    'enunciado' => '¿Qué cabecera HTTP impide que tu sitio sea incrustado en un iframe malicioso (Clickjacking)?',
                    'opciones_json' => ['X-Frame-Options: SAMEORIGIN', 'Accept-Ranges: bytes', 'Content-Length', 'ETag'],
                    'indice_correcto' => 0,
                    'orden' => 2,
                ],
                [
                    'enunciado' => '¿Cuál es la forma segura de evitar inyección SQL en búsquedas dinámicas con LIKE?',
                    'opciones_json' => ['Parámetros enlazados + escape de comodines % y _', 'Concatenar strings directamente en DB::raw()', 'Usar eval() sobre la consulta', 'Desactivar Strict Mode'],
                    'indice_correcto' => 0,
                    'orden' => 3,
                ],
            ]);
        }

        $cursoTailwind = Curso::query()->firstOrNew(['slug' => 'interfaces-profesionales-tailwind-v4-alpine']);
        if (! $cursoTailwind->exists) {
            $fTw = now()->subDays(22);
            $cursoTailwind->fill([
                'categoria_id' => $catFrontend->id,
                'titulo' => 'Interfaces Profesionales con Tailwind CSS v4 y Alpine.js',
                'subtitulo' => 'Modo oscuro sin parpadeos, accesibilidad ARIA, impresión limpia y diseño responsivo real.',
                'descripcion_markdown' => "## Diseño de alto nivel sin CDNs\n\nCompila tus estilos localmente con Vite 7 y crea dashboards veloces y accesibles.",
                'imagen_portada' => $media['cms']->url(),
                'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
                'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'precio_usd' => 0,
                'duracion_estimada_min' => 50,
                'destacado' => false,
                'publicado_en' => $fTw,
                'usuario_id' => $editor2->id,
            ]);
            $cursoTailwind->created_at = $fTw;
            $cursoTailwind->updated_at = $fTw;
            $cursoTailwind->save();

            $mTw1 = ModuloCurso::query()->create(['curso_id' => $cursoTailwind->id, 'titulo' => 'Arquitectura CSS Moderna con Vite 7', 'orden' => 1]);
            Leccion::query()->create([
                'modulo_curso_id' => $mTw1->id,
                'titulo' => 'Variables de Marca Dinámicas y Dark Mode con @custom-variant',
                'slug' => 'variables-marca-darkmode-custom-variant',
                'tipo_contenido_id' => TipoContenidoLeccionEnum::IMAGEN->value,
                'ruta_imagen' => $media['lms']->url(),
                'contenido_markdown' => 'Usa `--color-marca` en `:root` para adaptar toda la plataforma al color corporativo del administrador.',
                'duracion_minutos' => 25,
                'es_gratuita' => true,
                'orden' => 1,
                'publicada' => true,
            ]);
            Leccion::query()->create([
                'modulo_curso_id' => $mTw1->id,
                'titulo' => 'Accesibilidad Real: Modales ARIA, Foco Visible e Impresión',
                'slug' => 'accesibilidad-modales-aria-foco-impresion',
                'contenido_markdown' => 'Implementa `role="dialog"`, `aria-modal="true"`, cierre con `Escape` y clases `print:hidden`.',
                'duracion_minutos' => 25,
                'es_gratuita' => true,
                'orden' => 2,
                'publicada' => true,
            ]);
        }

        // Segunda Ruta de Aprendizaje
        $rutaSeguridad = RutaAprendizaje::query()->firstOrNew(['slug' => 'ruta-arquitectura-seguridad-produccion']);
        if (! $rutaSeguridad->exists) {
            $rutaSeguridad->fill([
                'nombre' => 'Ruta Seguridad AppSec & Despliegue Profesional',
                'descripcion' => 'Domina la seguridad OWASP, endurecimiento de servidores y arquitecturas empresariales escalables.',
                'nivel_id' => NivelCursoEnum::AVANZADO->value,
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'destacada' => true,
                'orden' => 2,
                'usuario_id' => $editor2->id,
            ]);
            $rutaSeguridad->created_at = now()->subDays(40);
            $rutaSeguridad->save();
            $idsRuta = array_values(array_filter([$cursoSeguridad->id, $cursoPro?->id]));
            $sync = [];
            foreach ($idsRuta as $idx => $cid) {
                $sync[$cid] = ['orden' => $idx + 1];
            }
            $rutaSeguridad->cursos()->sync($sync);
        }

        // Inscripciones, progreso, intentos de quiz y 5 Certificados UUID reales emitidos en 3 meses
        if (! Certificado::query()->whereHas('usuario', fn ($q) => $q->where('email', 'sofia.morales@ejemplo.local'))->exists() && $cursoBase) {
            $leccionesBase = $cursoBase->lecciones()->where('lecciones.publicada', true)->get();
            $leccionesSec = $cursoSeguridad->lecciones()->where('lecciones.publicada', true)->get();
            $evalSec = EvaluacionModulo::query()->whereHas('modulo', fn ($q) => $q->where('curso_id', $cursoSeguridad->id))->first();

            // 3 estudiantes completaron el curso base y obtuvieron certificado UUID
            foreach (array_slice($estudiantes, 0, 3) as $idx => $est) {
                $fechaComp = now()->subDays(60 - ($idx * 14));
                $insc = InscripcionCurso::query()->firstOrCreate(
                    ['usuario_id' => $est->id, 'curso_id' => $cursoBase->id],
                    ['progreso_porcentaje' => 100, 'completado_en' => $fechaComp]
                );
                $insc->forceFill(['progreso_porcentaje' => 100, 'completado_en' => $fechaComp, 'created_at' => $fechaComp->copy()->subDays(10)])->save();
                foreach ($leccionesBase as $lec) {
                    ProgresoLeccion::query()->updateOrCreate(
                        ['usuario_id' => $est->id, 'leccion_id' => $lec->id],
                        ['inscripcion_curso_id' => $insc->id, 'completada' => true, 'completada_en' => $fechaComp]
                    );
                }
                Certificado::query()->firstOrCreate(
                    ['usuario_id' => $est->id, 'curso_id' => $cursoBase->id],
                    ['codigo_verificacion' => (string) Str::uuid(), 'emitido_en' => $fechaComp]
                );
            }

            // 2 estudiantes completaron el curso AppSec + aprobaron el examen obligatorio -> certificado UUID
            foreach (array_slice($estudiantes, 1, 2) as $idx => $est) {
                $fechaComp = now()->subDays(28 - ($idx * 10));
                $insc = InscripcionCurso::query()->firstOrCreate(
                    ['usuario_id' => $est->id, 'curso_id' => $cursoSeguridad->id],
                    ['progreso_porcentaje' => 100, 'completado_en' => $fechaComp]
                );
                foreach ($leccionesSec as $lec) {
                    ProgresoLeccion::query()->updateOrCreate(
                        ['usuario_id' => $est->id, 'leccion_id' => $lec->id],
                        ['inscripcion_curso_id' => $insc->id, 'completada' => true, 'completada_en' => $fechaComp]
                    );
                }
                if ($evalSec) {
                    $idsPreguntasSec = $evalSec->preguntas()->orderBy('orden')->pluck('id')->all();
                    $respuestasSec = [];
                    foreach ($idsPreguntasSec as $pregId) {
                        $respuestasSec[$pregId] = 0;
                    }
                    IntentoEvaluacion::query()->create([
                        'evaluacion_modulo_id' => $evalSec->id,
                        'usuario_id' => $est->id,
                        'respuestas_json' => $respuestasSec,
                        'puntaje_porcentaje' => 100,
                        'aprobado' => true,
                        'completado_en' => $fechaComp,
                    ]);
                }
                Certificado::query()->firstOrCreate(
                    ['usuario_id' => $est->id, 'curso_id' => $cursoSeguridad->id],
                    ['codigo_verificacion' => (string) Str::uuid(), 'emitido_en' => $fechaComp]
                );
            }

            // 6 inscripciones en curso (progreso parcial 25%–75%) para darle vida real al dashboard
            foreach (array_slice($estudiantes, 3, 6) as $idx => $est) {
                $cursoObjetivo = ($idx % 2 === 0) ? $cursoBase : $cursoTailwind;
                $lecs = $cursoObjetivo->lecciones()->where('lecciones.publicada', true)->get();
                $primera = $lecs->first();
                $fechaIn = now()->subDays(35 - ($idx * 4));
                $insc = InscripcionCurso::query()->firstOrCreate(
                    ['usuario_id' => $est->id, 'curso_id' => $cursoObjetivo->id],
                    ['progreso_porcentaje' => $lecs->count() > 1 ? 50 : 0, 'completado_en' => null]
                );
                $insc->forceFill(['created_at' => $fechaIn])->save();
                if ($primera && $lecs->count() > 1) {
                    ProgresoLeccion::query()->updateOrCreate(
                        ['usuario_id' => $est->id, 'leccion_id' => $primera->id],
                        ['inscripcion_curso_id' => $insc->id, 'completada' => true, 'completada_en' => $fechaIn->copy()->addDays(2)]
                    );
                }
            }

            // Inscripciones de clientes premium en el curso de pago
            if ($cursoPro) {
                foreach ($clientesPremium as $idx => $cli) {
                    $insc = InscripcionCurso::query()->firstOrCreate(
                        ['usuario_id' => $cli->id, 'curso_id' => $cursoPro->id],
                        ['progreso_porcentaje' => 50, 'completado_en' => null]
                    );
                    $insc->forceFill(['created_at' => now()->subDays(25 - ($idx * 6))])->save();
                }
            }

            // Comentario/duda en la primera lección
            $primeraLeccion = $leccionesBase->first();
            if ($primeraLeccion && isset($estudiantes[3])) {
                $fechaLecCom = now()->subDays(16);
                $comLec = new Comentario([
                    'comentable_type' => Leccion::class,
                    'comentable_id' => $primeraLeccion->id,
                    'usuario_id' => $estudiantes[3]->id,
                    'autor_nombre' => $estudiantes[3]->nombre,
                    'autor_correo' => $estudiantes[3]->email,
                    'contenido' => '¿Recomiendan mantener Model::shouldBeStrict() activo también en staging o únicamente en local y testing?',
                    'estado_comentario_id' => EstadoComentarioEnum::APROBADO->value,
                ]);
                $comLec->created_at = $fechaLecCom;
                $comLec->updated_at = $fechaLecCom;
                $comLec->save();
            }
        }
    }

    /**
     * @param  list<Usuario>  $estudiantes
     * @param  array<string, ArchivoMedia>  $media
     */
    private function sembrarBlogYComentarios(Usuario $editor1, Usuario $editor2, array $estudiantes, array $media): void
    {
        $servicioAcademia = app(ServicioAcademia::class);

        $catArq = CategoriaContenido::query()->firstOrCreate(['slug' => 'arquitectura-y-sql'], ['nombre' => 'Arquitectura & SQL', 'tipo' => 'blog', 'color' => 'sky', 'orden' => 3, 'activa' => true]);
        $catLaravel = CategoriaContenido::query()->firstOrCreate(['slug' => 'laravel-y-backend'], ['nombre' => 'Laravel & Backend', 'tipo' => 'general', 'color' => 'indigo', 'orden' => 1, 'activa' => true]);
        $catDevops = CategoriaContenido::query()->firstOrCreate(['slug' => 'devops-y-seguridad'], ['nombre' => 'DevOps & Seguridad', 'tipo' => 'general', 'color' => 'rose', 'orden' => 4, 'activa' => true]);
        $catUi = CategoriaContenido::query()->firstOrCreate(['slug' => 'diseno-ux-frontend'], ['nombre' => 'Diseño UX & Frontend', 'tipo' => 'blog', 'color' => 'amber', 'orden' => 5, 'activa' => true]);

        $etiquetas = [];
        foreach ([
            'laravel-12' => 'Laravel 12',
            'livewire-3' => 'Livewire 3',
            'seguridad' => 'Seguridad',
            'mysql' => 'MySQL / MariaDB',
            'docker' => 'Docker',
            'redis' => 'Redis',
            'tailwind-v4' => 'Tailwind v4',
            'phpunit' => 'PHPUnit',
            'rendimiento' => 'Rendimiento',
            'devops' => 'DevOps',
        ] as $slug => $nombre) {
            $etiquetas[$slug] = Etiqueta::query()->firstOrCreate(['slug' => $slug], ['nombre' => $nombre]);
        }

        // Actualizar fechas/vistas/portadas de los 2 artículos base
        Articulo::query()->where('slug', 'erradicar-consultas-n1-laravel-12-modo-estricto')->update([
            'imagen_portada' => $media['cms']->url(),
            'vistas' => 1184,
            'publicado_en' => now()->subDays(86),
            'created_at' => now()->subDays(86),
        ]);
        Articulo::query()->where('slug', 'checklist-seguridad-livewire-3-locked-rbac')->update([
            'imagen_portada' => $media['devops']->url(),
            'vistas' => 942,
            'publicado_en' => now()->subDays(77),
            'created_at' => now()->subDays(77),
        ]);

        $articulosNuevos = [
            [
                'cat' => $catArq->id,
                'autor' => $editor1->id,
                'titulo' => 'Optimización de MySQL y MariaDB con Índices Compuestos en Producción',
                'slug' => 'optimizacion-mysql-indices-compuestos-produccion',
                'extracto' => 'Cómo reducir consultas de 900 ms a menos de 4 ms diseñando índices compuestos según cardinalidad y ORDER BY.',
                'md' => "## Regla de oro de los índices compuestos\n\nUn índice `(estado_id, visibilidad_id, publicado_en)` acelera simultáneamente los filtros de igualdad y el orden descendente.\n\n### Analizando con EXPLAIN\n\n```sql\nEXPLAIN SELECT id, titulo FROM articulos\nWHERE estado_id = 2 AND visibilidad_id = 1\nORDER BY publicado_en DESC LIMIT 12;\n```\n\n## Errores comunes que anulan tu índice\n\n- Aplicar funciones SQL como `LOWER(email)` sobre la columna indexada.\n- Usar comodines al inicio (`%texto`) sin índice `FULLTEXT`.",
                'vistas' => 1420,
                'destacado' => true,
                'dias' => 69,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['mysql', 'rendimiento', 'laravel-12'],
            ],
            [
                'cat' => $catDevops->id,
                'autor' => $editor2->id,
                'titulo' => 'Docker Multi-Stage para Laravel 12 + Nginx + Redis sin dependencias externas',
                'slug' => 'docker-multistage-laravel-12-nginx-redis',
                'extracto' => 'Empaqueta tus assets compilados con Vite 7, PHP 8.3-FPM y Nginx en imágenes livianas, rápidas y seguras.',
                'md' => "## Por qué usar 3 etapas en tu Dockerfile\n\nSeparar la compilación de Node.js del runtime PHP-FPM evita instalar `npm` en producción y reduce la superficie de ataque.\n\n### Caché, sesiones y colas en Redis\n\n```yaml\nCACHE_STORE: redis\nSESSION_DRIVER: redis\nQUEUE_CONNECTION: redis\n```\n\n## Verificación de salud (Healthchecks)\n\nConfigura `depends_on` con `condition: service_healthy` para garantizar arranques determinísticos.",
                'vistas' => 876,
                'destacado' => true,
                'dias' => 61,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['docker', 'redis', 'devops'],
            ],
            [
                'cat' => $catLaravel->id,
                'autor' => $editor1->id,
                'titulo' => 'Descargas Seguras de Software con Verificación SHA-256 y Cabeceras HTTP Range',
                'slug' => 'descargas-seguras-sha256-http-range-laravel',
                'extracto' => 'Cómo servir instaladores privados desde disco local o S3/R2 con URLs firmadas y descargas reanudables.',
                'md' => "## Nunca expongas binarios comerciales en public/\n\nGuarda los instaladores en almacenamiento privado (`storage/app/private`) y valida permisos antes de abrir el stream.\n\n### Integridad verificable\n\n```php\n\$hash = hash_file('sha256', \$rutaAbsoluta);\n```\n\n## Descargas reanudables\n\nResponder con `BinaryFileResponse` y `Accept-Ranges: bytes` permite pausar y reanudar archivos grandes sin consumir RAM de PHP.",
                'vistas' => 734,
                'destacado' => false,
                'dias' => 53,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['laravel-12', 'seguridad', 'rendimiento'],
            ],
            [
                'cat' => $catUi->id,
                'autor' => $editor2->id,
                'titulo' => 'Diseño de Modo Oscuro Real en Tailwind CSS v4 sin Parpadeos ni CDNs',
                'slug' => 'modo-oscuro-real-tailwind-v4-sin-parpadeos',
                'extracto' => 'Guía técnica de @custom-variant dark, variables de marca dinámicas y soporte de impresión limpio.',
                'md' => "## Eliminando el destello blanco (FOUC)\n\nUn script ligero en `<head>` lee `localStorage` antes del primer pintado y aplica la clase `.dark` sobre `<html>`.\n\n### Color de marca dinámico\n\n```css\n:root { --color-marca: #4f46e5; }\n```\n\n## Hojas de estilo para impresión\n\nAplica `print:hidden` en navegación y sidebars para obtener diplomas y reportes impecables en `Ctrl+P`.",
                'vistas' => 689,
                'destacado' => false,
                'dias' => 45,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['tailwind-v4', 'livewire-3'],
            ],
            [
                'cat' => $catLaravel->id,
                'autor' => $editor1->id,
                'titulo' => 'Patrones de Transacciones ACID y lockForUpdate() en PHP 8.3',
                'slug' => 'patrones-transacciones-acid-lockforupdate-php',
                'extracto' => 'Evita condiciones de carrera al mover carpetas jerárquicas, calcular progreso LMS o degradar administradores.',
                'md' => "## El problema del Read-Modify-Write\n\nDos peticiones paralelas pueden leer el mismo saldo o contador antes de guardar. El bloqueo pesimista serializa el acceso crítico.\n\n### Ejemplo en Eloquent\n\n```php\nDB::transaction(function () use (\$id) {\n    \$registro = Usuario::query()->lockForUpdate()->findOrFail(\$id);\n    // Validación y actualización atómica\n});\n```\n\n## Prevención de deadlocks\n\nAdquiere siempre los bloqueos en orden ascendente determinístico (`orderBy('id')`).",
                'vistas' => 612,
                'destacado' => false,
                'dias' => 38,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['laravel-12', 'mysql', 'seguridad'],
            ],
            [
                'cat' => $catDevops->id,
                'autor' => $editor2->id,
                'titulo' => 'Bitácora Inmutable de Auditoría y Cabeceras CSP en Aplicaciones Laravel',
                'slug' => 'bitacora-inmutable-auditoria-cabeceras-csp-laravel',
                'extracto' => 'Registra cada acción administrativa sensible con IP y difs JSON mientras blindas el navegador con CSP y HSTS.',
                'md' => "## Trazabilidad forense\n\nToda operación sobre roles, configuración global, licencias y borrados debe persistir actor, entidad, cambios e IP.\n\n### Cabeceras recomendadas\n\n- `X-Frame-Options: SAMEORIGIN`\n- `X-Content-Type-Options: nosniff`\n- `Permissions-Policy: camera=(), microphone=(), geolocation=()`",
                'vistas' => 540,
                'destacado' => false,
                'dias' => 30,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['seguridad', 'devops', 'laravel-12'],
            ],
            [
                'cat' => $catLaravel->id,
                'autor' => $editor1->id,
                'titulo' => 'Pruebas Automatizadas en Livewire 3 con PHPUnit 11: Guía Práctica',
                'slug' => 'pruebas-automatizadas-livewire-3-phpunit-11',
                'extracto' => 'Cómo diseñar una suite rápida de más de 90 pruebas cubriendo RBAC, subidas, XSS, correos y regresiones.',
                'md' => "## Por qué probar permisos en cada acción\n\nOcultar un botón en Blade no impide invocar un método público de Livewire. Cada prueba debe verificar el código `403` para usuarios no autorizados.\n\n### Probando correos sin salir a internet\n\n```php\nMail::fake();\nMail::assertQueued(ComunicadoPlataformaMail::class);\n```",
                'vistas' => 488,
                'destacado' => false,
                'dias' => 22,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['phpunit', 'livewire-3', 'seguridad'],
            ],
            [
                'cat' => $catArq->id,
                'autor' => $editor1->id,
                'titulo' => 'Generación Nativa de Certificados PDF Vectoriales en PHP Puro (Cero Dependencias)',
                'slug' => 'generacion-nativa-certificados-pdf-vectoriales-php',
                'extracto' => 'Cómo construir documentos PDF 1.4 livianos con codificación WinAnsi, marcos corporativos y sellos criptográficos.',
                'md' => "## Sin Chrome headless ni librerías pesadas\n\nUn generador PDF 1.4 puro produce diplomas A4 nítidos de apenas 4 KB en menos de 2 milisegundos.\n\n### Sello criptográfico verificable\n\nCombinando el código UUID con un hash SHA-256 dibujamos una matriz determinística tanto en SVG inline como en primitivas vectoriales PDF.",
                'vistas' => 415,
                'destacado' => true,
                'dias' => 15,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['laravel-12', 'rendimiento'],
            ],
            [
                'cat' => $catDevops->id,
                'autor' => $editor2->id,
                'titulo' => 'Envío de Correos Transaccionales y Masivos con SMTP Cifrado y Colas en Laravel',
                'slug' => 'envio-correos-transaccionales-masivos-smtp-colas-laravel',
                'extracto' => 'Cómo almacenar contraseñas SMTP cifradas con APP_KEY, recargar el mailer en Queue::before y evitar bloqueos.',
                'md' => "## Seguridad de credenciales SMTP\n\nCifra las contraseñas con `Crypt::encryptString()` y ocúltalas en `\$hidden` para que jamás viajen al navegador.\n\n### Segmentación y personalización\n\nEnviar comunicados en cola con variables `{nombre}` y `{marca}` mantiene tiempos de respuesta instantáneos en el panel administrativo.",
                'vistas' => 295,
                'destacado' => false,
                'dias' => 6,
                'estado' => EstadoPublicacionEnum::PUBLICADO->value,
                'tags' => ['laravel-12', 'redis', 'seguridad'],
            ],
            [
                'cat' => $catUi->id,
                'autor' => $editor2->id,
                'titulo' => 'Borrador Editorial: Guía de Migración a PHP 8.4 y Nuevos Hooks de Propiedades',
                'slug' => 'borrador-guia-migracion-php-84-property-hooks',
                'extracto' => 'Artículo en preparación sobre las novedades de PHP 8.4 aplicadas a modelos y DTOs de dominio.',
                'md' => "## En preparación\n\nPróximamente añadiremos benchmarks comparativos entre PHP 8.3 y PHP 8.4 con OPcache JIT.",
                'vistas' => 0,
                'destacado' => false,
                'dias' => 2,
                'estado' => EstadoPublicacionEnum::BORRADOR->value,
                'tags' => ['laravel-12', 'rendimiento'],
            ],
        ];

        $clavesMediaBlog = ['fintech', 'devops', 'erp', 'cms', 'fintech', 'devops', 'lms', 'pwa', 'erp', 'cms'];
        $articulosCreados = [];
        foreach ($articulosNuevos as $idxArt => $art) {
            $fecha = now()->subDays($art['dias']);
            $modelo = Articulo::query()->firstOrNew(['slug' => $art['slug']]);
            if (! $modelo->exists) {
                $claveImg = $clavesMediaBlog[$idxArt % count($clavesMediaBlog)];
                $modelo->fill([
                    'categoria_id' => $art['cat'],
                    'titulo' => $art['titulo'],
                    'extracto' => $art['extracto'],
                    'contenido_markdown' => $art['md'],
                    'imagen_portada' => isset($media[$claveImg]) ? $media[$claveImg]->url() : null,
                    'estado_id' => $art['estado'],
                    'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
                    'tiempo_lectura_min' => $servicioAcademia->calcularTiempoLectura($art['md']),
                    'vistas' => $art['vistas'],
                    'destacado' => $art['destacado'],
                    'publicado_en' => $art['estado'] === EstadoPublicacionEnum::PUBLICADO->value ? $fecha : null,
                    'usuario_id' => $art['autor'],
                ]);
                $modelo->created_at = $fecha;
                $modelo->updated_at = $fecha;
                $modelo->save();

                $tagIds = array_map(static fn (string $k) => $etiquetas[$k]->id, $art['tags']);
                $modelo->etiquetas()->sync($tagIds);
            }
            if ($modelo->estado_id === EstadoPublicacionEnum::PUBLICADO) {
                $articulosCreados[] = $modelo;
            }
        }

        // Sembrar 14 comentarios adicionales (aprobados, pendientes de moderación y 1 rechazado)
        if (! Comentario::query()->where('contenido', 'like', '%índice compuesto en nuestra tabla de facturas%')->exists() && count($articulosCreados) >= 4) {
            $listaComentarios = [
                ['art' => 0, 'u' => $estudiantes[0] ?? null, 'txt' => 'Aplicamos el índice compuesto en nuestra tabla de facturas y el tiempo cayó de 1.2s a 8ms. ¡Brutal aporte!', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 64],
                ['art' => 0, 'u' => $estudiantes[1] ?? null, 'txt' => '¿Este mismo orden de columnas funciona igual en PostgreSQL 16?', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 60],
                ['art' => 1, 'u' => $estudiantes[2] ?? null, 'txt' => 'La etapa separada para Nginx con los assets compilados nos resolvió el 404 en producción.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 56],
                ['art' => 1, 'u' => $estudiantes[4] ?? null, 'txt' => 'Excelente guía, configurar Redis como driver de colas hizo el panel muchísimo más fluido.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 50],
                ['art' => 2, 'u' => $estudiantes[5] ?? null, 'txt' => 'El soporte de Accept-Ranges es clave para clientes con conexiones inestables.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 46],
                ['art' => 3, 'u' => $estudiantes[6] ?? null, 'txt' => 'El modo oscuro sin parpadeo y los estilos print:hidden para certificados quedaron impecables.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 39],
                ['art' => 4, 'u' => $estudiantes[7] ?? null, 'txt' => 'Muy claro el ejemplo de lockForUpdate() ordenado por ID para prevenir deadlocks.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 32],
                ['art' => 5, 'u' => $estudiantes[3] ?? null, 'txt' => 'Tener la bitácora inmutable con diffs JSON nos ayudó muchísimo en nuestra auditoría interna.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 24],
                ['art' => 6, 'u' => $estudiantes[8] ?? null, 'txt' => 'Gracias por los ejemplos de Livewire::actingAs() con PHPUnit 11.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 18],
                ['art' => 7, 'u' => $estudiantes[0] ?? null, 'txt' => 'Acabo de descargar mi diploma en PDF vectorial y pesa poquísimo. Gran trabajo técnico.', 'est' => EstadoComentarioEnum::APROBADO, 'dias' => 11],
                ['art' => 8, 'u' => $estudiantes[9] ?? null, 'txt' => '¿Puedo usar Proton Mail o Brevo en lugar de Gmail desde la configuración SMTP?', 'est' => EstadoComentarioEnum::PENDIENTE, 'dias' => 4],
                ['art' => 7, 'u' => null, 'nombre' => 'Visitante Curioso', 'correo' => 'curioso@ejemplo.local', 'txt' => '¿Publicarán un curso sobre generación de facturas PDF con código QR?', 'est' => EstadoComentarioEnum::PENDIENTE, 'dias' => 2],
                ['art' => 0, 'u' => null, 'nombre' => 'Roberto Salas', 'correo' => 'rsalas@ejemplo.local', 'txt' => 'Muy buena explicación de EXPLAIN, ¿tienen guía para índices JSON?', 'est' => EstadoComentarioEnum::PENDIENTE, 'dias' => 1],
                ['art' => 2, 'u' => null, 'nombre' => 'Spam Bot Demo', 'correo' => 'spam@ejemplo.local', 'txt' => 'Comentario promocional rechazado en moderación.', 'est' => EstadoComentarioEnum::RECHAZADO, 'dias' => 29],
            ];

            foreach ($listaComentarios as $c) {
                $articulo = $articulosCreados[$c['art'] % count($articulosCreados)];
                $f = now()->subDays($c['dias']);
                $autorCom = $c['u'];
                $com = new Comentario([
                    'comentable_type' => Articulo::class,
                    'comentable_id' => $articulo->id,
                    'usuario_id' => $autorCom?->id,
                    'autor_nombre' => $autorCom?->nombre ?? ($c['nombre'] ?? 'Visitante'),
                    'autor_correo' => $autorCom?->email ?? ($c['correo'] ?? null),
                    'contenido' => $c['txt'],
                    'estado_comentario_id' => $c['est']->value,
                ]);
                $com->created_at = $f;
                $com->updated_at = $f;
                $com->save();
            }
        }
    }

    private function sembrarCanalTresMeses(Usuario $editor1, Usuario $editor2): void
    {
        PublicacionCanal::query()->where('slug', 'tour-cms-carpetas-recursivas-laravel-12')->update([
            'publicado_en' => now()->subDays(74),
            'created_at' => now()->subDays(74),
        ]);
        PublicacionCanal::query()->where('slug', 'tip-modo-oscuro-tailwind-v4')->update([
            'publicado_en' => now()->subDays(62),
            'created_at' => now()->subDays(62),
        ]);

        $publicaciones = [
            [
                'titulo' => 'Demo en Vivo: ERP & POS Multimoneda trabajando 100 % Offline',
                'slug' => 'demo-vivo-erp-pos-multimoneda-offline',
                'tipo' => TipoPublicacionCanalEnum::YOUTUBE->value,
                'resumen' => 'Mostramos facturación bimoneda, arqueo de caja y sincronización automática en red local.',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'duracion' => '22:10',
                'destacada' => true,
                'dias' => 52,
                'autor' => $editor1->id,
            ],
            [
                'titulo' => 'Lanzamiento v3.2.0 + Nuevos Quizzes y Certificados PDF en la Academia',
                'slug' => 'lanzamiento-v320-quizzes-certificados-pdf',
                'tipo' => TipoPublicacionCanalEnum::ANUNCIO->value,
                'resumen' => 'Ya puedes presentar evaluaciones por módulo, verificar diplomas UUID con sello digital y descargar PDF vectorial.',
                'url' => null,
                'duracion' => null,
                'destacada' => true,
                'dias' => 35,
                'autor' => $editor1->id,
            ],
            [
                'titulo' => 'Short Técnico: Blindando Livewire 3 contra manipulación de IDs con #[Locked]',
                'slug' => 'short-blindando-livewire-3-locked',
                'tipo' => TipoPublicacionCanalEnum::TUTORIAL_CORTO->value,
                'resumen' => 'En menos de 5 minutos demostramos por qué cada ID en edición debe ir protegido en servidor.',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'duracion' => '04:50',
                'destacada' => false,
                'dias' => 24,
                'autor' => $editor2->id,
            ],
            [
                'titulo' => 'Arquitectura Docker + Redis + Scheduler en un VPS de 2 GB RAM',
                'slug' => 'arquitectura-docker-redis-scheduler-vps',
                'tipo' => TipoPublicacionCanalEnum::YOUTUBE->value,
                'resumen' => 'Desplegamos la plataforma desde cero con colas Redis, monitoreo y verificación nocturna SHA-256.',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'duracion' => '16:30',
                'destacada' => false,
                'dias' => 13,
                'autor' => $editor2->id,
            ],
            [
                'titulo' => 'Abierta la convocatoria de Mentorías Técnicas para el próximo trimestre',
                'slug' => 'convocatoria-mentorias-tecnicas-trimestre',
                'tipo' => TipoPublicacionCanalEnum::ANUNCIO->value,
                'resumen' => 'Cupos disponibles para auditoría de arquitectura, optimización SQL y formación de equipos Laravel.',
                'url' => null,
                'duracion' => null,
                'destacada' => false,
                'dias' => 4,
                'autor' => $editor1->id,
            ],
        ];

        foreach ($publicaciones as $pub) {
            if (! PublicacionCanal::query()->where('slug', $pub['slug'])->exists()) {
                $f = now()->subDays($pub['dias']);
                $m = new PublicacionCanal([
                    'titulo' => $pub['titulo'],
                    'slug' => $pub['slug'],
                    'tipo_publicacion_id' => $pub['tipo'],
                    'resumen' => $pub['resumen'],
                    'url_video' => $pub['url'],
                    'duracion_texto' => $pub['duracion'],
                    'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                    'destacada' => $pub['destacada'],
                    'publicado_en' => $f,
                    'usuario_id' => $pub['autor'],
                ]);
                $m->created_at = $f;
                $m->updated_at = $f;
                $m->save();
            }
        }
    }

    private function sembrarAuditoriaYCampanas(Usuario $superAdmin, Usuario $editor): void
    {
        if (! RegistroAuditoria::query()->where('descripcion', 'like', '%lucia.herrera@plataforma.local%')->exists()) {
            $eventos = [
                ['u' => $superAdmin, 'accion' => 'configuracion.actualizada', 'desc' => 'Configuración inicial de identidad de marca, SEO y tasa referencial.', 'dias' => 88],
                ['u' => $superAdmin, 'accion' => 'usuario.creado', 'desc' => 'Creó la cuenta lucia.herrera@plataforma.local con rol Editor / Instructor.', 'dias' => 86],
                ['u' => $superAdmin, 'accion' => 'programa.version_publicada', 'desc' => 'Publicó la versión v3.0.0 de ERP & POS Multimoneda Fiscal Pro.', 'dias' => 84],
                ['u' => $superAdmin, 'accion' => 'usuario.creado', 'desc' => 'Creó la cuenta andres.castillo@plataforma.local con rol Editor / Instructor.', 'dias' => 79],
                ['u' => $superAdmin, 'accion' => 'licencia.solicitud_actualizada', 'desc' => 'Aprobó solicitud de licencia para sofia.morales@ejemplo.local y activó acceso premium.', 'dias' => 75],
                ['u' => $editor, 'accion' => 'programa.version_publicada', 'desc' => 'Publicó la versión v1.0.0 de DB Snapshot & Integrity Manager.', 'dias' => 64],
                ['u' => $superAdmin, 'accion' => 'licencia.solicitud_actualizada', 'desc' => 'Aprobó solicitud de licencia para gabriel.delgado@ejemplo.local.', 'dias' => 59],
                ['u' => $superAdmin, 'accion' => 'mantenimiento.ejecutado', 'desc' => 'Mantenimiento automático: 14 temp, 32 sesiones, 6 SHA-256 OK, 0 faltantes, 0 corruptos.', 'dias' => 50],
                ['u' => $editor, 'accion' => 'programa.version_publicada', 'desc' => 'Publicó la versión v3.1.0 de ERP & POS Multimoneda Fiscal Pro.', 'dias' => 47],
                ['u' => $superAdmin, 'accion' => 'usuario.suspendido', 'desc' => 'Suspendió la cuenta suspendido.demo@ejemplo.local por inactividad.', 'dias' => 42],
                ['u' => $editor, 'accion' => 'curso.evaluacion_guardada', 'desc' => 'Guardó evaluación obligatoria Examen AppSec OWASP (3 preguntas).', 'dias' => 41],
                ['u' => $superAdmin, 'accion' => 'licencia.solicitud_actualizada', 'desc' => 'Aprobó solicitud de licencia para valentina.suarez@ejemplo.local.', 'dias' => 33],
                ['u' => $superAdmin, 'accion' => 'comunicaciones.campana_enviada', 'desc' => 'Despachó comunicado de novedades mensuales a todos los usuarios activos.', 'dias' => 30],
                ['u' => $superAdmin, 'accion' => 'mantenimiento.ejecutado', 'desc' => 'Mantenimiento automático: 9 temp, 41 sesiones, 9 SHA-256 OK, 0 faltantes, 0 corruptos.', 'dias' => 20],
                ['u' => $editor, 'accion' => 'programa.version_publicada', 'desc' => 'Publicó la versión v2.1.0 de Invoice PDF Vector Engine Pro.', 'dias' => 8],
                ['u' => $superAdmin, 'accion' => 'mantenimiento.ejecutado', 'desc' => 'Mantenimiento automático: 4 temp, 19 sesiones, 10 SHA-256 OK, 0 faltantes, 0 corruptos.', 'dias' => 1],
            ];

            foreach ($eventos as $idx => $ev) {
                RegistroAuditoria::query()->create([
                    'usuario_id' => $ev['u']->id,
                    'accion' => $ev['accion'],
                    'descripcion' => $ev['desc'],
                    'cambios_json' => ['origen' => 'historial_3_meses'],
                    'direccion_ip' => '127.0.0.1',
                    'agente_usuario' => 'Plataforma/2026',
                    'created_at' => now()->subDays($ev['dias'])->subHours($idx % 6),
                ]);
            }
        }

        if (! CampanaCorreo::query()->where('asunto', 'Bienvenidos al nuevo ecosistema de Portafolio, Software y Academia LMS')->exists()) {
            $campanas = [
                [
                    'asunto' => 'Bienvenidos al nuevo ecosistema de Portafolio, Software y Academia LMS',
                    'contenido' => "Hola **{nombre}**,\n\nIniciamos oficialmente el trimestre con nuevos proyectos documentados, programas con verificación SHA-256 y cursos gratuitos en **{marca}**.",
                    'cta_texto' => 'Explorar la plataforma',
                    'cta_url' => '/',
                    'segmento' => 'todos',
                    'total' => 9,
                    'enviados' => 9,
                    'estado' => 'completada',
                    'dias' => 75,
                ],
                [
                    'asunto' => 'Nuevo curso gratuito disponible: Seguridad AppSec OWASP para Laravel',
                    'contenido' => "Hola **{nombre}**,\n\nYa está publicado nuestro nuevo curso práctico con examen obligatorio y certificado oficial descargable en PDF vectorial.",
                    'cta_texto' => 'Ver curso AppSec',
                    'cta_url' => '/cursos/seguridad-appsec-owasp-laravel',
                    'segmento' => 'rol',
                    'total' => 12,
                    'enviados' => 12,
                    'estado' => 'completada',
                    'dias' => 44,
                ],
                [
                    'asunto' => 'Actualización exclusiva para clientes licenciados: v3.2.0 y v2.1.0',
                    'contenido' => "Hola **{nombre}**,\n\nYa tienes disponibles en el Hub las nuevas versiones optimizadas con mejoras de rendimiento y descarga reanudable.",
                    'cta_texto' => 'Ir a Descargas',
                    'cta_url' => '/programas',
                    'segmento' => 'premium',
                    'total' => 3,
                    'enviados' => 3,
                    'estado' => 'completada',
                    'dias' => 12,
                ],
                [
                    'asunto' => 'Recordatorio: confirma tu correo en {marca}',
                    'contenido' => "Hola **{nombre}**,\n\nConfirma tu dirección (**{email}**) desde Mi Cuenta para recibir notificaciones de certificados y actualizaciones.",
                    'cta_texto' => 'Ir a Mi Cuenta',
                    'cta_url' => '/mi-cuenta',
                    'segmento' => 'sin_verificar',
                    'total' => 3,
                    'enviados' => 3,
                    'estado' => 'completada',
                    'dias' => 3,
                ],
            ];

            foreach ($campanas as $c) {
                $f = now()->subDays($c['dias']);
                $modelo = new CampanaCorreo([
                    'usuario_id' => $superAdmin->id,
                    'asunto' => $c['asunto'],
                    'contenido_markdown' => $c['contenido'],
                    'cta_texto' => $c['cta_texto'],
                    'cta_url' => $c['cta_url'],
                    'segmento_tipo' => $c['segmento'],
                    'filtros_json' => ['origen' => 'historial_3_meses'],
                    'destinatarios_json' => ['sofia.morales@ejemplo.local', 'gabriel.delgado@ejemplo.local'],
                    'total_destinatarios' => $c['total'],
                    'enviados_count' => $c['enviados'],
                    'fallidos_count' => 0,
                    'estado' => $c['estado'],
                    'enviado_en' => $f,
                ]);
                $modelo->created_at = $f;
                $modelo->updated_at = $f;
                $modelo->save();
            }
        }
    }

    /**
     * Genera un banner PNG local 960x540 nítido usando GD (100 % offline, cero CDNs).
     *
     * @param  array{0: int, 1: int, 2: int}  $colorInicio
     * @param  array{0: int, 1: int, 2: int}  $colorFin
     */
    private function generarBannerPng(string $titulo, string $subtitulo, array $colorInicio, array $colorFin): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            // PNG válido mínimo 1x1 si GD no estuviera disponible
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=') ?: '';
        }

        $w = 960;
        $h = 540;
        $img = imagecreatetruecolor($w, $h);

        // Gradiente horizontal/diagonal limpio
        for ($y = 0; $y < $h; $y++) {
            $ratio = $y / max(1, $h - 1);
            $r = (int) round($colorInicio[0] + ($colorFin[0] - $colorInicio[0]) * $ratio);
            $g = (int) round($colorInicio[1] + ($colorFin[1] - $colorInicio[1]) * $ratio);
            $b = (int) round($colorInicio[2] + ($colorFin[2] - $colorInicio[2]) * $ratio);
            $col = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $w, $y, $col);
        }

        // Formas geométricas translúcidas decorativas
        imagealphablending($img, true);
        $velo = imagecolorallocatealpha($img, 255, 255, 255, 112);
        imagefilledellipse($img, 810, 120, 320, 320, $velo);
        imagefilledellipse($img, 140, 460, 260, 260, $velo);

        $borde = imagecolorallocatealpha($img, 255, 255, 255, 85);
        imagerectangle($img, 36, 36, $w - 36, $h - 36, $borde);

        // Texto ASCII limpio con fuentes integradas GD
        $blanco = imagecolorallocate($img, 255, 255, 255);
        $suave = imagecolorallocate($img, 226, 232, 240);
        $tituloAscii = Str::ascii($titulo);
        $subAscii = Str::ascii($subtitulo);

        imagestring($img, 5, 76, 195, strtoupper($tituloAscii), $blanco);
        imagestring($img, 4, 76, 235, $subAscii, $suave);
        imagestring($img, 3, 76, 468, 'PLATAFORMA INTEGRAL · PORTAFOLIO, SOFTWARE & ACADEMIA LMS', $suave);

        ob_start();
        imagepng($img, null, 6);
        $binario = (string) ob_get_clean();
        imagedestroy($img);

        return $binario;
    }

    private function generarPdfSimple(string $titulo, string $subtitulo): string
    {
        $t = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($titulo));
        $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($subtitulo));
        $stream = "BT /F2 20 Tf 60 720 Td ({$t}) Tj ET\nBT /F1 12 Tf 60 685 Td ({$s}) Tj ET\n";

        $objs = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            6 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $n => $body) {
            $offsets[$n] = strlen($pdf);
            $pdf .= "{$n} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 7\n0000000000 65535 f \n";
        for ($i = 1; $i <= 6; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $pdf."trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    /**
     * Enriquecer contenido demo con bloques/etapas multimedia (foto, video, texto, enlace) en todos los módulos.
     *
     * @param  array<string, ArchivoMedia>  $media
     */
    public static function enriquecerEtapasMultimediaExistente(array $media = []): void
    {
        $urlMedia = static function (string $clave, string $archivo) use ($media): string {
            if (isset($media[$clave])) {
                return $media[$clave]->url();
            }

            return '/storage/media/demo/'.$archivo;
        };

        $proy = ProyectoPortafolio::query()->where('slug', 'suite-erp-pos-multimoneda')->first();
        if ($proy && empty($proy->etapas_json)) {
            $proy->update([
                'etapas_json' => [
                    [
                        'id' => 'etapa_proy_1',
                        'tipo' => 'vinculado',
                        'titulo' => 'Arquitectura del módulo ERP & POS',
                        'contenido' => "### Operación híbrida LAN + Nube\n\nCada sucursal factura sin depender de internet y sincroniza sus cierres contables mediante transacciones ACID.",
                        'imagen' => $urlMedia('erp', 'portada-erp-pos.png'),
                        'imagen_leyenda' => 'Panel principal multimoneda USD / Bs. con control de inventario',
                        'video_url' => null,
                        'video_archivo' => null,
                        'enlace_url' => '/programas/erp-pos-multimoneda-pro',
                        'enlace_titulo' => 'Ver ficha del programa ERP Pro',
                    ],
                    [
                        'id' => 'etapa_proy_2',
                        'tipo' => 'video',
                        'titulo' => 'Demostración en video del flujo de caja',
                        'contenido' => '',
                        'imagen' => null,
                        'imagen_leyenda' => '',
                        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'video_archivo' => null,
                        'enlace_url' => null,
                        'enlace_titulo' => '',
                    ],
                ],
            ]);
        }

        $prog = Programa::query()->where('slug', 'erp-pos-multimoneda-pro')->first();
        if ($prog && empty($prog->etapas_json)) {
            $prog->update([
                'etapas_json' => [
                    [
                        'id' => 'etapa_prog_1',
                        'tipo' => 'imagen',
                        'titulo' => 'Captura del tablero operativo',
                        'contenido' => '',
                        'imagen' => $urlMedia('erp', 'portada-erp-pos.png'),
                        'imagen_leyenda' => 'Interfaz optimizada para punto de venta táctil y teclado',
                        'video_url' => null,
                        'video_archivo' => null,
                        'enlace_url' => null,
                        'enlace_titulo' => '',
                    ],
                    [
                        'id' => 'etapa_prog_2',
                        'tipo' => 'escrito',
                        'titulo' => 'Guía rápida de instalación',
                        'contenido' => "## Puesta en marcha en 3 pasos\n\n1. Descarga el paquete verificado con **SHA-256**.\n2. Configura tus parámetros de moneda e impuestos.\n3. Activa tu licencia comercial desde el panel.",
                        'imagen' => null,
                        'imagen_leyenda' => '',
                        'video_url' => null,
                        'video_archivo' => null,
                        'enlace_url' => null,
                        'enlace_titulo' => '',
                    ],
                ],
            ]);
        }

        $art = Articulo::query()->where('slug', 'optimizacion-mysql-indices-compuestos-produccion')->first();
        if ($art) {
            $etapasArt = is_array($art->etapas_json) ? $art->etapas_json : [];
            $tieneQuizArt = collect($etapasArt)->contains(fn ($e) => is_array($e) && ($e['tipo'] ?? '') === 'quiz');
            if (! $tieneQuizArt) {
                if ($etapasArt === []) {
                    $etapasArt[] = [
                        'id' => 'etapa_art_1',
                        'tipo' => 'vinculado',
                        'titulo' => 'Diagrama de índices compuestos y guía descargable',
                        'contenido' => 'Descarga la guía de arquitectura en PDF para aplicar estos patrones en tus migraciones de Laravel 12.',
                        'imagen' => $urlMedia('fintech', 'portada-fintech-api.png'),
                        'imagen_leyenda' => 'Comparativa de latencia con índice compuesto vs. Full Table Scan',
                        'video_url' => null,
                        'video_archivo' => null,
                        'enlace_url' => $urlMedia('guia_pdf', 'guia-arquitectura-laravel-12.pdf'),
                        'enlace_titulo' => 'Descargar Guía PDF de Arquitectura Laravel 12',
                    ];
                }
                $etapasArt[] = [
                    'id' => 'etapa_art_quiz_1',
                    'tipo' => 'quiz',
                    'titulo' => 'Quiz 1: Fundamentos de Índices Compuestos',
                    'contenido' => 'Aporta 50 de 100 puntos al puntaje acumulado del temario.',
                    'imagen' => null,
                    'imagen_leyenda' => '',
                    'video_url' => null,
                    'video_archivo' => null,
                    'enlace_url' => null,
                    'enlace_titulo' => '',
                    'quiz_puntos' => 0,
                    'quiz_preguntas' => [
                        [
                            'id' => 'preg_sql_1',
                            'enunciado' => '¿Qué comando SQL permite inspeccionar si una consulta está aprovechando un índice?',
                            'opciones' => ['EXPLAIN', 'TRUNCATE', 'FLUSH TABLES', 'GRANT'],
                            'indice_correcto' => 0,
                        ],
                        [
                            'id' => 'preg_sql_2',
                            'enunciado' => '¿Qué práctica suele anular el uso de un índice B-Tree estándar?',
                            'opciones' => ['Aplicar funciones como LOWER() sobre la columna indexada', 'Filtrar por igualdad exacta', 'Usar enteros como llave foránea', 'Ordenar por la última columna del índice'],
                            'indice_correcto' => 0,
                        ],
                    ],
                ];
                $etapasArt[] = [
                    'id' => 'etapa_art_quiz_2',
                    'tipo' => 'quiz',
                    'titulo' => 'Quiz 2: Optimización en Producción',
                    'contenido' => 'Suma otros 50 puntos (total 100 pts; mínimo aprobatorio acumulado: 50 / 100 pts).',
                    'imagen' => null,
                    'imagen_leyenda' => '',
                    'video_url' => null,
                    'video_archivo' => null,
                    'enlace_url' => null,
                    'enlace_titulo' => '',
                    'quiz_puntos' => 0,
                    'quiz_preguntas' => [
                        [
                            'id' => 'preg_sql_3',
                            'enunciado' => '¿Dónde deben ubicarse las columnas de igualdad (=) en un índice compuesto?',
                            'opciones' => ['Antes de la columna de rango u ORDER BY', 'Siempre al final', 'No importa el orden', 'Solo en tablas temporales'],
                            'indice_correcto' => 0,
                        ],
                    ],
                ];
                $art->update(['etapas_json' => $etapasArt]);
            }
        }

        $pub = PublicacionCanal::query()->where('slug', 'demo-vivo-erp-pos-multimoneda-offline')->first();
        if ($pub && empty($pub->etapas_json)) {
            $pub->update([
                'etapas_json' => [
                    [
                        'id' => 'etapa_canal_1',
                        'tipo' => 'vinculado',
                        'titulo' => 'Resumen visual y recursos de la transmisión',
                        'contenido' => "### Temas cubiertos en el directo\n\n- Facturación bimoneda instantánea.\n- Arqueo de caja por turno.\n- Verificación de integridad de respaldos.",
                        'imagen' => $urlMedia('devops', 'portada-devops-docker.png'),
                        'imagen_leyenda' => 'Topología de despliegue LAN y respaldo cifrado',
                        'video_url' => null,
                        'video_archivo' => null,
                        'enlace_url' => '/portafolio/suite-erp-pos-multimoneda',
                        'enlace_titulo' => 'Ver caso de estudio completo',
                    ],
                ],
            ]);
        }

        $serv = ServicioAgencia::query()->where('slug', 'despliegue-vps-docker-redis-ssl')->first();
        if ($serv && empty($serv->etapas_json)) {
            $serv->update([
                'etapas_json' => [
                    [
                        'id' => 'etapa_serv_1',
                        'tipo' => 'vinculado',
                        'titulo' => 'Arquitectura entregada al cliente',
                        'contenido' => 'Entregamos un stack reproducible en contenedores Docker con **Nginx**, **PHP 8.3-FPM**, **Redis 7**, **MariaDB ACID** y respaldos automatizados.',
                        'imagen' => $urlMedia('devops', 'portada-devops-docker.png'),
                        'imagen_leyenda' => 'Infraestructura de producción con SSL automático y monitoreo',
                        'video_url' => null,
                        'video_archivo' => null,
                        'enlace_url' => '/documentacion/despliegue-devops/docker-redis-produccion',
                        'enlace_titulo' => 'Leer guía técnica de despliegue',
                    ],
                ],
            ]);
        }
    }
}
