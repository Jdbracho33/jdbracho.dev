<?php

namespace App\Services;

use App\Enums\VisibilidadContenidoEnum;
use App\Models\Carpeta;
use App\Models\Pagina;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio transaccional para gestión recursiva de carpetas del CMS.
 * Garantiza prevención de ciclos infinitos, colisiones con rutas reservadas
 * y recálculo atómico en cascada de ruta_completa en subcarpetas y páginas.
 */
class ServicioCarpetas
{
    /** @var list<string> */
    public const RUTAS_RESERVADAS = [
        'admin',
        'ingresar',
        'login',
        'registro',
        'olvide-contrasena',
        'restablecer-contrasena',
        'verificar-correo',
        'salir',
        'logout',
        'mi-cuenta',
        'buscar',
        'portafolio',
        'programas',
        'descargas',
        'cursos',
        'rutas',
        'aula',
        'blog',
        'canal',
        'certificados',
        'donar',
        'pagos',
        'sitemap.xml',
        'robots.txt',
        'up',
        'livewire',
        'storage',
        'api',
        'build',
        'vendor',
        'favicon.ico',
    ];

    public function normalizarSlug(string $texto, int $maxLongitud = 120): string
    {
        $slug = Str::slug(trim($texto));
        if (strlen($slug) > $maxLongitud) {
            $slug = rtrim(substr($slug, 0, $maxLongitud), '-');
        }

        if ($slug === '') {
            throw new DomainException('El identificador (slug) no puede estar vacío.');
        }

        return $slug;
    }

    public function validarRutaDisponible(
        string $rutaCompleta,
        ?int $ignorarCarpetaId = null,
        ?int $ignorarPaginaId = null
    ): void {
        $rutaLimpia = strtolower(trim($rutaCompleta, '/'));
        if ($rutaLimpia === '') {
            throw new DomainException('La ruta completa no puede estar vacía.');
        }

        if (strlen($rutaLimpia) > 255) {
            throw new DomainException('La ruta completa excede el máximo permitido de 255 caracteres.');
        }

        $primerSegmento = explode('/', $rutaLimpia)[0];
        if (in_array($primerSegmento, self::RUTAS_RESERVADAS, true)) {
            throw new DomainException("La ruta '{$primerSegmento}' está reservada por un módulo del sistema.");
        }

        $existeCarpeta = Carpeta::query()
            ->where('ruta_completa', $rutaLimpia)
            ->when($ignorarCarpetaId !== null, fn ($q) => $q->where('id', '!=', $ignorarCarpetaId))
            ->exists();

        if ($existeCarpeta) {
            throw new DomainException("Ya existe una carpeta con la ruta '/{$rutaLimpia}'.");
        }

        $existePagina = Pagina::query()
            ->where('ruta_completa', $rutaLimpia)
            ->when($ignorarPaginaId !== null, fn ($q) => $q->where('id', '!=', $ignorarPaginaId))
            ->exists();

        if ($existePagina) {
            throw new DomainException("Ya existe una página con la ruta '/{$rutaLimpia}'.");
        }
    }

    public function construirRutaCompleta(?int $carpetaPadreId, string $slug, int $maxLongitudSlug = 120): string
    {
        $slugLimpio = $this->normalizarSlug($slug, $maxLongitudSlug);
        if ($carpetaPadreId === null) {
            return $slugLimpio;
        }

        $padre = Carpeta::query()->find($carpetaPadreId);
        if (! $padre instanceof Carpeta) {
            throw new DomainException('La carpeta padre seleccionada no existe.');
        }

        return trim($padre->ruta_completa, '/').'/'.$slugLimpio;
    }

    /**
     * @param  Collection<int, Carpeta>|null  $todasCarpetas
     */
    public function verificarSinCiclo(Carpeta $carpeta, ?int $nuevoPadreId, ?Collection $todasCarpetas = null): void
    {
        if ($nuevoPadreId === null) {
            return;
        }

        if ($nuevoPadreId === $carpeta->id) {
            throw new DomainException('Una carpeta no puede ser padre de sí misma.');
        }

        $todas = $todasCarpetas ?? Carpeta::query()->select(['id', 'carpeta_padre_id'])->get()->keyBy('id');
        $cursor = $todas->get($nuevoPadreId);
        $visitados = [];

        while ($cursor !== null) {
            if ($cursor->id === $carpeta->id) {
                throw new DomainException('No se puede mover una carpeta dentro de una de sus propias subcarpetas (ciclo detectado).');
            }
            if (in_array($cursor->id, $visitados, true)) {
                throw new DomainException('Se detectó una referencia circular en la jerarquía de carpetas.');
            }
            $visitados[] = $cursor->id;
            $cursor = $cursor->carpeta_padre_id ? $todas->get($cursor->carpeta_padre_id) : null;
        }
    }

    public function crear(array $datos, ?Usuario $autor = null): Carpeta
    {
        return Cache::lock('cms:rutas', 5)->block(5, fn (): Carpeta => DB::transaction(function () use ($datos, $autor): Carpeta {
            $nombre = trim((string) ($datos['nombre'] ?? ''));
            if ($nombre === '') {
                throw new DomainException('El nombre de la carpeta es obligatorio.');
            }

            $padreId = ! empty($datos['carpeta_padre_id']) ? (int) $datos['carpeta_padre_id'] : null;
            if ($padreId !== null && Carpeta::query()->whereKey($padreId)->lockForUpdate()->first() === null) {
                throw new DomainException('La carpeta padre indicada no existe.');
            }

            $slugFuente = trim((string) ($datos['slug'] ?? ''));
            $slug = $this->normalizarSlug($slugFuente !== '' ? $slugFuente : $nombre);
            $rutaCompleta = $this->construirRutaCompleta($padreId, $slug);

            $this->validarRutaDisponible($rutaCompleta);

            $visibilidadId = (int) ($datos['visibilidad_id'] ?? VisibilidadContenidoEnum::PUBLICA->value);
            if (VisibilidadContenidoEnum::tryFrom($visibilidadId) === null) {
                throw new DomainException('La visibilidad seleccionada no es válida.');
            }

            $orden = isset($datos['orden'])
                ? (int) $datos['orden']
                : ((int) Carpeta::query()->where('carpeta_padre_id', $padreId)->max('orden') + 1);

            return Carpeta::query()->create([
                'carpeta_padre_id' => $padreId,
                'nombre' => $nombre,
                'slug' => $slug,
                'ruta_completa' => $rutaCompleta,
                'descripcion' => isset($datos['descripcion']) && trim((string) $datos['descripcion']) !== '' ? trim((string) $datos['descripcion']) : null,
                'icono' => $datos['icono'] ?? 'folder',
                'color' => $datos['color'] ?? 'indigo',
                'orden' => $orden,
                'visibilidad_id' => $visibilidadId,
                'mostrar_en_menu' => (bool) ($datos['mostrar_en_menu'] ?? false),
                'mostrar_en_portada' => (bool) ($datos['mostrar_en_portada'] ?? false),
                'activa' => (bool) ($datos['activa'] ?? true),
                'usuario_id' => $autor?->id,
            ]);
        }));
    }

    public function actualizar(Carpeta $carpeta, array $datos): Carpeta
    {
        return Cache::lock('cms:rutas', 5)->block(5, fn (): Carpeta => DB::transaction(function () use ($carpeta, $datos): Carpeta {
            // Bloqueo en orden determinístico por ID para serializar movimientos concurrentes y evitar ciclos/deadlocks
            $todasBloqueadas = Carpeta::query()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            /** @var Carpeta|null $carpetaBloqueada */
            $carpetaBloqueada = $todasBloqueadas->get($carpeta->id);
            if (! $carpetaBloqueada instanceof Carpeta) {
                throw new DomainException('La carpeta indicada ya no existe.');
            }
            $carpeta = $carpetaBloqueada;

            $nombre = trim((string) ($datos['nombre'] ?? $carpeta->nombre));
            if ($nombre === '') {
                throw new DomainException('El nombre de la carpeta es obligatorio.');
            }

            $padreId = array_key_exists('carpeta_padre_id', $datos)
                ? (! empty($datos['carpeta_padre_id']) ? (int) $datos['carpeta_padre_id'] : null)
                : $carpeta->carpeta_padre_id;

            $this->verificarSinCiclo($carpeta, $padreId, $todasBloqueadas);

            $slugEntrada = array_key_exists('slug', $datos) ? trim((string) $datos['slug']) : $carpeta->slug;
            $slug = $this->normalizarSlug($slugEntrada !== '' ? $slugEntrada : $nombre);
            $nuevaRuta = $this->construirRutaCompleta($padreId, $slug);
            $rutaAnterior = $carpeta->ruta_completa;

            if ($nuevaRuta !== $rutaAnterior) {
                $this->validarRutaDisponible($nuevaRuta, ignorarCarpetaId: $carpeta->id);
            }

            $visibilidadId = isset($datos['visibilidad_id'])
                ? (int) $datos['visibilidad_id']
                : $carpeta->visibilidad_id->value;
            if (VisibilidadContenidoEnum::tryFrom($visibilidadId) === null) {
                throw new DomainException('La visibilidad seleccionada no es válida.');
            }

            $carpeta->update([
                'carpeta_padre_id' => $padreId,
                'nombre' => $nombre,
                'slug' => $slug,
                'ruta_completa' => $nuevaRuta,
                'descripcion' => array_key_exists('descripcion', $datos)
                    ? (trim((string) $datos['descripcion']) !== '' ? trim((string) $datos['descripcion']) : null)
                    : $carpeta->descripcion,
                'icono' => $datos['icono'] ?? $carpeta->icono,
                'color' => $datos['color'] ?? $carpeta->color,
                'orden' => isset($datos['orden']) ? (int) $datos['orden'] : $carpeta->orden,
                'visibilidad_id' => $visibilidadId,
                'mostrar_en_menu' => array_key_exists('mostrar_en_menu', $datos) ? (bool) $datos['mostrar_en_menu'] : $carpeta->mostrar_en_menu,
                'mostrar_en_portada' => array_key_exists('mostrar_en_portada', $datos) ? (bool) $datos['mostrar_en_portada'] : $carpeta->mostrar_en_portada,
                'activa' => array_key_exists('activa', $datos) ? (bool) $datos['activa'] : $carpeta->activa,
            ]);

            if ($nuevaRuta !== $rutaAnterior) {
                $this->recalcularRutasDescendientes($carpeta);
            }

            return $carpeta->fresh();
        }));
    }

    public function eliminar(Carpeta $carpeta): void
    {
        DB::transaction(function () use ($carpeta): void {
            $carpeta = Carpeta::query()->lockForUpdate()->findOrFail($carpeta->id);

            if ($carpeta->subcarpetas()->exists()) {
                throw new DomainException('No se puede eliminar la carpeta porque contiene subcarpetas. Muévelas o elimínalas primero.');
            }

            if ($carpeta->paginas()->exists()) {
                throw new DomainException('No se puede eliminar la carpeta porque contiene páginas. Muévelas o elimínalas primero.');
            }

            $carpeta->delete();
        });
    }

    /**
     * Recalcula transaccionalmente ruta_completa en todo el subárbol de carpetas y páginas hijas.
     */
    public function recalcularRutasDescendientes(Carpeta $raiz): void
    {
        DB::transaction(function () use ($raiz): void {
            $raizActual = $raiz->fresh();
            if (! $raizActual instanceof Carpeta) {
                return;
            }

            $todasCarpetas = Carpeta::query()->orderBy('id')->lockForUpdate()->get()->sortBy(['orden', 'id'])->values();
            $hijosPorPadre = $todasCarpetas->groupBy('carpeta_padre_id');

            $cola = [$raizActual];
            $carpetasAfectadasIds = [$raizActual->id];
            $mapaRutasCarpeta = [$raizActual->id => $raizActual->ruta_completa];

            while ($cola !== []) {
                /** @var Carpeta $actual */
                $actual = array_shift($cola);
                $hijos = $hijosPorPadre->get($actual->id, collect());

                foreach ($hijos as $hijo) {
                    $rutaHijo = trim($actual->ruta_completa, '/').'/'.$hijo->slug;
                    $this->validarRutaDisponible($rutaHijo, ignorarCarpetaId: $hijo->id);

                    if ($hijo->ruta_completa !== $rutaHijo) {
                        $hijo->update(['ruta_completa' => $rutaHijo]);
                    }

                    $mapaRutasCarpeta[$hijo->id] = $rutaHijo;
                    $carpetasAfectadasIds[] = $hijo->id;
                    $cola[] = $hijo;
                }
            }

            $paginasAfectadas = Pagina::query()
                ->whereIn('carpeta_id', $carpetasAfectadasIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($paginasAfectadas as $pagina) {
                $prefijo = $mapaRutasCarpeta[$pagina->carpeta_id] ?? null;
                if ($prefijo === null) {
                    continue;
                }

                $rutaPagina = trim($prefijo, '/').'/'.$pagina->slug;
                $this->validarRutaDisponible($rutaPagina, ignorarPaginaId: $pagina->id);

                if ($pagina->ruta_completa !== $rutaPagina) {
                    $pagina->update(['ruta_completa' => $rutaPagina]);
                }
            }
        });
    }

    /**
     * Construye el árbol completo de carpetas con nivel de profundidad en una única consulta SQL.
     *
     * @return Collection<int, array{carpeta: Carpeta, nivel: int}>
     */
    public function obtenerListaPlanaConNivel(?int $excluirSubarbolId = null): Collection
    {
        $todas = Carpeta::query()
            ->withCount(['subcarpetas', 'paginas'])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        $porPadre = $todas->groupBy('carpeta_padre_id');
        $resultado = collect();

        $recorrer = function (?int $padreId, int $nivel) use (&$recorrer, $porPadre, &$resultado, $excluirSubarbolId): void {
            foreach ($porPadre->get($padreId, collect()) as $carpeta) {
                if ($excluirSubarbolId !== null && $carpeta->id === $excluirSubarbolId) {
                    continue;
                }
                $resultado->push([
                    'carpeta' => $carpeta,
                    'nivel' => $nivel,
                ]);
                $recorrer($carpeta->id, $nivel + 1);
            }
        };

        $recorrer(null, 0);

        return $resultado;
    }
}
