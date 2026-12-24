<?php

namespace App\Services;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\BloquePagina;
use App\Models\Carpeta;
use App\Models\Pagina;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio transaccional para creación, actualización, movimiento, duplicación
 * y gestión de bloques modulares de páginas del CMS.
 */
class ServicioPaginas
{
    public function __construct(
        private readonly ServicioCarpetas $servicioCarpetas
    ) {}

    public function crear(array $datos, ?Usuario $autor = null): Pagina
    {
        return Cache::lock('cms:rutas', 5)->block(5, fn (): Pagina => DB::transaction(function () use ($datos, $autor): Pagina {
            $titulo = trim((string) ($datos['titulo'] ?? ''));
            if ($titulo === '') {
                throw new DomainException('El título de la página es obligatorio.');
            }

            $carpetaId = ! empty($datos['carpeta_id']) ? (int) $datos['carpeta_id'] : null;
            if ($carpetaId !== null) {
                Carpeta::query()->whereKey($carpetaId)->lockForUpdate()->firstOrFail();
            }
            $slugFuente = trim((string) ($datos['slug'] ?? ''));
            $slug = $this->servicioCarpetas->normalizarSlug($slugFuente !== '' ? $slugFuente : $titulo, 140);
            $rutaCompleta = $this->servicioCarpetas->construirRutaCompleta($carpetaId, $slug, 140);

            $this->servicioCarpetas->validarRutaDisponible($rutaCompleta);

            $estadoId = (int) ($datos['estado_id'] ?? EstadoPublicacionEnum::BORRADOR->value);
            if (EstadoPublicacionEnum::tryFrom($estadoId) === null) {
                throw new DomainException('El estado de publicación seleccionado no es válido.');
            }

            $visibilidadId = (int) ($datos['visibilidad_id'] ?? VisibilidadContenidoEnum::PUBLICA->value);
            if (VisibilidadContenidoEnum::tryFrom($visibilidadId) === null) {
                throw new DomainException('La visibilidad seleccionada no es válida.');
            }

            $plantilla = (string) ($datos['plantilla'] ?? 'estandar');
            if (! array_key_exists($plantilla, Pagina::PLANTILLAS)) {
                throw new DomainException('La plantilla seleccionada no es válida.');
            }

            $esInicio = (bool) ($datos['es_pagina_inicio'] ?? false);
            if ($esInicio) {
                Pagina::query()->where('es_pagina_inicio', true)->update(['es_pagina_inicio' => false]);
            }

            $orden = isset($datos['orden'])
                ? (int) $datos['orden']
                : ((int) Pagina::query()->where('carpeta_id', $carpetaId)->max('orden') + 1);

            $publicadoEn = null;
            if ($estadoId === EstadoPublicacionEnum::PUBLICADO->value) {
                $publicadoEn = $datos['publicado_en'] ?? now();
            }

            return Pagina::query()->create([
                'carpeta_id' => $carpetaId,
                'titulo' => $titulo,
                'slug' => $slug,
                'ruta_completa' => $rutaCompleta,
                'extracto' => isset($datos['extracto']) && trim((string) $datos['extracto']) !== '' ? trim((string) $datos['extracto']) : null,
                'imagen_portada' => isset($datos['imagen_portada']) && trim((string) $datos['imagen_portada']) !== '' ? trim((string) $datos['imagen_portada']) : null,
                'estado_id' => $estadoId,
                'visibilidad_id' => $visibilidadId,
                'plantilla' => $plantilla,
                'mostrar_en_menu' => (bool) ($datos['mostrar_en_menu'] ?? false),
                'es_pagina_inicio' => $esInicio,
                'orden' => $orden,
                'seo_titulo' => isset($datos['seo_titulo']) && trim((string) $datos['seo_titulo']) !== '' ? trim((string) $datos['seo_titulo']) : null,
                'seo_descripcion' => isset($datos['seo_descripcion']) && trim((string) $datos['seo_descripcion']) !== '' ? trim((string) $datos['seo_descripcion']) : null,
                'publicado_en' => $publicadoEn,
                'usuario_id' => $autor?->id,
            ]);
        }));
    }

    public function actualizar(Pagina $pagina, array $datos): Pagina
    {
        return Cache::lock('cms:rutas', 5)->block(5, fn (): Pagina => DB::transaction(function () use ($pagina, $datos): Pagina {
            $pagina = Pagina::query()->lockForUpdate()->findOrFail($pagina->id);

            $titulo = trim((string) ($datos['titulo'] ?? $pagina->titulo));
            if ($titulo === '') {
                throw new DomainException('El título de la página es obligatorio.');
            }

            $carpetaId = array_key_exists('carpeta_id', $datos)
                ? (! empty($datos['carpeta_id']) ? (int) $datos['carpeta_id'] : null)
                : $pagina->carpeta_id;

            $slugEntrada = array_key_exists('slug', $datos) ? trim((string) $datos['slug']) : $pagina->slug;
            $slug = $this->servicioCarpetas->normalizarSlug($slugEntrada !== '' ? $slugEntrada : $titulo, 140);
            $nuevaRuta = $this->servicioCarpetas->construirRutaCompleta($carpetaId, $slug, 140);

            if ($nuevaRuta !== $pagina->ruta_completa) {
                $this->servicioCarpetas->validarRutaDisponible($nuevaRuta, ignorarPaginaId: $pagina->id);
            }

            $estadoId = isset($datos['estado_id']) ? (int) $datos['estado_id'] : $pagina->estado_id->value;
            if (EstadoPublicacionEnum::tryFrom($estadoId) === null) {
                throw new DomainException('El estado de publicación seleccionado no es válido.');
            }

            $visibilidadId = isset($datos['visibilidad_id']) ? (int) $datos['visibilidad_id'] : $pagina->visibilidad_id->value;
            if (VisibilidadContenidoEnum::tryFrom($visibilidadId) === null) {
                throw new DomainException('La visibilidad seleccionada no es válida.');
            }

            $plantilla = (string) ($datos['plantilla'] ?? $pagina->plantilla);
            if (! array_key_exists($plantilla, Pagina::PLANTILLAS)) {
                throw new DomainException('La plantilla seleccionada no es válida.');
            }

            $esInicio = array_key_exists('es_pagina_inicio', $datos)
                ? (bool) $datos['es_pagina_inicio']
                : $pagina->es_pagina_inicio;

            if ($esInicio && ! $pagina->es_pagina_inicio) {
                Pagina::query()
                    ->where('id', '!=', $pagina->id)
                    ->where('es_pagina_inicio', true)
                    ->update(['es_pagina_inicio' => false]);
            }

            $publicadoEn = $pagina->publicado_en;
            if ($estadoId === EstadoPublicacionEnum::PUBLICADO->value && $publicadoEn === null) {
                $publicadoEn = now();
            }

            $pagina->update([
                'carpeta_id' => $carpetaId,
                'titulo' => $titulo,
                'slug' => $slug,
                'ruta_completa' => $nuevaRuta,
                'extracto' => array_key_exists('extracto', $datos)
                    ? (trim((string) $datos['extracto']) !== '' ? trim((string) $datos['extracto']) : null)
                    : $pagina->extracto,
                'imagen_portada' => array_key_exists('imagen_portada', $datos)
                    ? (trim((string) $datos['imagen_portada']) !== '' ? trim((string) $datos['imagen_portada']) : null)
                    : $pagina->imagen_portada,
                'estado_id' => $estadoId,
                'visibilidad_id' => $visibilidadId,
                'plantilla' => $plantilla,
                'mostrar_en_menu' => array_key_exists('mostrar_en_menu', $datos) ? (bool) $datos['mostrar_en_menu'] : $pagina->mostrar_en_menu,
                'es_pagina_inicio' => $esInicio,
                'orden' => isset($datos['orden']) ? (int) $datos['orden'] : $pagina->orden,
                'seo_titulo' => array_key_exists('seo_titulo', $datos)
                    ? (trim((string) $datos['seo_titulo']) !== '' ? trim((string) $datos['seo_titulo']) : null)
                    : $pagina->seo_titulo,
                'seo_descripcion' => array_key_exists('seo_descripcion', $datos)
                    ? (trim((string) $datos['seo_descripcion']) !== '' ? trim((string) $datos['seo_descripcion']) : null)
                    : $pagina->seo_descripcion,
                'publicado_en' => $publicadoEn,
            ]);

            return $pagina->fresh();
        }));
    }

    public function moverACarpeta(Pagina $pagina, ?int $carpetaId): Pagina
    {
        return $this->actualizar($pagina, ['carpeta_id' => $carpetaId]);
    }

    /**
     * Duplica una página completa junto con todos sus bloques en una transacción atómica.
     */
    public function duplicar(Pagina $pagina, ?Usuario $autor = null): Pagina
    {
        return DB::transaction(function () use ($pagina, $autor): Pagina {
            $pagina->loadMissing('bloques');
            $autorCopia = $autor;
            if ($autorCopia === null && $pagina->usuario_id !== null) {
                $autorCopia = $pagina->relationLoaded('autor')
                    ? $pagina->autor
                    : Usuario::query()->find($pagina->usuario_id);
            }

            $longitudPrefijo = $pagina->carpeta_id !== null
                ? strlen(trim((string) Carpeta::query()->whereKey($pagina->carpeta_id)->value('ruta_completa'), '/')) + 1
                : 0;
            $espacioDisponible = 255 - $longitudPrefijo;
            if ($espacioDisponible < 10) {
                throw new DomainException('La carpeta padre tiene una ruta demasiado larga para duplicar páginas dentro de ella.');
            }
            $maxBase = max(1, min(110, $espacioDisponible - 12));
            $slugBaseLimpio = rtrim(substr($pagina->slug, 0, $maxBase), '-') ?: 'p';
            $baseSlug = $slugBaseLimpio.'-copia';
            $slug = $baseSlug;
            $contador = 2;

            while ($contador <= 1000) {
                $rutaCandidata = $this->servicioCarpetas->construirRutaCompleta($pagina->carpeta_id, $slug, 140);
                if (strlen($rutaCandidata) > 255) {
                    throw new DomainException('No se pudo generar una ruta única dentro del límite de 255 caracteres.');
                }
                $existe = Pagina::query()->where('ruta_completa', $rutaCandidata)->exists()
                    || Carpeta::query()->where('ruta_completa', $rutaCandidata)->exists();

                if (! $existe) {
                    break;
                }
                $slug = $baseSlug.'-'.$contador;
                $contador++;
            }

            $copia = $this->crear([
                'carpeta_id' => $pagina->carpeta_id,
                'titulo' => Str::limit($pagina->titulo, 170, '').' (Copia)',
                'slug' => $slug,
                'extracto' => $pagina->extracto,
                'imagen_portada' => $pagina->imagen_portada,
                'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
                'visibilidad_id' => $pagina->visibilidad_id->value,
                'plantilla' => $pagina->plantilla,
                'mostrar_en_menu' => false,
                'es_pagina_inicio' => false,
                'seo_titulo' => $pagina->seo_titulo,
                'seo_descripcion' => $pagina->seo_descripcion,
            ], $autorCopia);

            foreach ($pagina->bloques as $bloque) {
                BloquePagina::query()->create([
                    'pagina_id' => $copia->id,
                    'tipo_bloque_id' => $bloque->tipo_bloque_id->value,
                    'titulo' => $bloque->titulo,
                    'contenido_json' => $bloque->contenido_json,
                    'orden' => $bloque->orden,
                    'visible' => $bloque->visible,
                ]);
            }

            return $copia->fresh('bloques');
        });
    }

    public function agregarBloque(Pagina $pagina, TipoBloquePaginaEnum $tipo, ?string $titulo = null, ?array $contenido = null): BloquePagina
    {
        return DB::transaction(function () use ($pagina, $tipo, $titulo, $contenido): BloquePagina {
            $siguienteOrden = ((int) $pagina->bloques()->max('orden')) + 1;

            return BloquePagina::query()->create([
                'pagina_id' => $pagina->id,
                'tipo_bloque_id' => $tipo->value,
                'titulo' => $titulo ?? $tipo->etiqueta(),
                'contenido_json' => $contenido ?? $this->plantillaContenidoPorDefecto($tipo),
                'orden' => $siguienteOrden,
                'visible' => true,
            ]);
        });
    }

    public function duplicarBloque(BloquePagina $bloque): BloquePagina
    {
        return DB::transaction(function () use ($bloque): BloquePagina {
            $siguienteOrden = ((int) BloquePagina::query()->where('pagina_id', $bloque->pagina_id)->max('orden')) + 1;

            return BloquePagina::query()->create([
                'pagina_id' => $bloque->pagina_id,
                'tipo_bloque_id' => $bloque->tipo_bloque_id->value,
                'titulo' => Str::limit($bloque->titulo ?: $bloque->tipo_bloque_id->etiqueta(), 170, '').' (Copia)',
                'contenido_json' => $bloque->contenido_json,
                'orden' => $siguienteOrden,
                'visible' => $bloque->visible,
            ]);
        });
    }

    public function moverBloque(BloquePagina $bloque, string $direccion): void
    {
        if (! in_array($direccion, ['arriba', 'abajo'], true)) {
            return;
        }

        DB::transaction(function () use ($bloque, $direccion): void {
            $bloques = BloquePagina::query()
                ->where('pagina_id', $bloque->pagina_id)
                ->lockForUpdate()
                ->orderBy('orden')
                ->orderBy('id')
                ->get()
                ->values();

            $indice = $bloques->search(fn (BloquePagina $b) => $b->id === $bloque->id);
            if ($indice === false) {
                return;
            }

            $destino = $direccion === 'arriba' ? $indice - 1 : $indice + 1;
            if ($destino < 0 || $destino >= $bloques->count()) {
                return;
            }

            $arreglo = $bloques->all();
            [$arreglo[$indice], $arreglo[$destino]] = [$arreglo[$destino], $arreglo[$indice]];

            foreach ($arreglo as $posicion => $item) {
                $item->update(['orden' => $posicion + 1]);
            }
        });
    }

    public function plantillaContenidoPorDefecto(TipoBloquePaginaEnum $tipo): array
    {
        return match ($tipo) {
            TipoBloquePaginaEnum::HERO => [
                'insignia' => 'Destacado',
                'titulo' => 'Título principal de alto impacto',
                'subtitulo' => 'Describe el valor clave de esta sección con claridad y enfoque profesional.',
                'boton_primario_texto' => 'Comenzar ahora',
                'boton_primario_url' => '/cursos',
                'boton_secundario_texto' => 'Explorar programas',
                'boton_secundario_url' => '/programas',
                'imagen_url' => '',
            ],
            TipoBloquePaginaEnum::TEXTO_MARKDOWN => [
                'markdown' => "## Sección informativa\n\nEscribe contenido enriquecido en **Markdown** con listas, enlaces y citas seguras.\n\n- Punto clave 1\n- Punto clave 2",
            ],
            TipoBloquePaginaEnum::CODIGO => [
                'lenguaje' => 'php',
                'archivo' => 'routes/web.php',
                'codigo' => "<?php\n\nRoute::get('/ejemplo', [EjemploController::class, 'index']);",
            ],
            TipoBloquePaginaEnum::VIDEO => [
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'descripcion' => 'Video explicativo paso a paso.',
            ],
            TipoBloquePaginaEnum::DESCARGA_PROGRAMA => [
                'nombre_programa' => 'Suite Profesional ERP',
                'version' => 'v2.4.0',
                'tamano' => '48 MB',
                'descripcion' => 'Instalador verificado con notas de versión y soporte multiplataforma.',
                'boton_texto' => 'Ir al centro de descargas',
                'url_descarga' => '/programas',
            ],
            TipoBloquePaginaEnum::GALERIA => [
                'imagenes' => [
                    ['url' => '', 'leyenda' => 'Captura principal de la interfaz'],
                ],
            ],
            TipoBloquePaginaEnum::FAQ => [
                'preguntas' => [
                    [
                        'pregunta' => '¿Cómo accedo al contenido protegido?',
                        'respuesta' => 'Solo necesitas iniciar sesión con una cuenta activa acorde al nivel de visibilidad configurado.',
                    ],
                ],
            ],
            TipoBloquePaginaEnum::TARJETAS_PLANES => [
                'planes' => [
                    [
                        'nombre' => 'Plan Inicial',
                        'precio_usd' => 29,
                        'periodo' => 'mes',
                        'destacado' => false,
                        'caracteristicas' => "Acceso a guías base\nSoporte por comunidad",
                        'boton_texto' => 'Elegir plan',
                        'boton_url' => '/registro',
                    ],
                    [
                        'nombre' => 'Plan Profesional',
                        'precio_usd' => 79,
                        'periodo' => 'mes',
                        'destacado' => true,
                        'caracteristicas' => "Acceso total a cursos y programas\nActualizaciones prioritarias\nSoporte directo",
                        'boton_texto' => 'Empezar Pro',
                        'boton_url' => '/registro',
                    ],
                ],
            ],
            TipoBloquePaginaEnum::CTA_CONTACTO => [
                'titulo' => '¿Tienes un proyecto o necesitas asesoría técnica?',
                'descripcion' => 'Conversemos sobre tu arquitectura, software empresarial o capacitación para tu equipo.',
                'boton_texto' => 'Contactar ahora',
                'boton_url' => '/portafolio',
            ],
            TipoBloquePaginaEnum::HTML_SEGURO => [
                'html' => '<div class="p-4 rounded-xl bg-indigo-50 dark:bg-indigo-950/40"><p><strong>Bloque HTML sanitizado:</strong> seguro contra XSS.</p></div>',
            ],
        };
    }
}
