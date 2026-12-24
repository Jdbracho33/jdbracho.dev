<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\ArchivoMedia;
use App\Models\BloquePagina;
use App\Models\Pagina;
use App\Models\Usuario;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use App\Services\ServicioSanitizadorHtml;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin', ['titulo' => 'Constructor Visual de Página', 'moduloActivo' => 'explorador'])]
class EditorPagina extends Component
{
    #[Locked]
    public int $paginaId;

    // Metadatos y SEO de la página
    public ?int $carpeta_id = null;

    public string $titulo = '';

    public string $slug = '';

    public string $extracto = '';

    public string $imagen_portada = '';

    public int $estado_id = 1;

    public int $visibilidad_id = 1;

    public string $plantilla = 'estandar';

    public bool $mostrar_en_menu = false;

    public bool $es_pagina_inicio = false;

    public string $seo_titulo = '';

    public string $seo_descripcion = '';

    // Estado del editor de bloque activo
    #[Locked]
    public ?int $bloqueEditandoId = null;

    public string $bloqueTitulo = '';

    public bool $bloqueVisible = true;

    public array $bloqueContenido = [];

    public int $tipoNuevoBloque = 2;

    // Selector visual de Biblioteca Media
    public bool $mostrarPickerMedia = false;

    #[Locked]
    public string $destinoPickerMedia = 'portada';

    public string $busquedaMedia = '';

    public function abrirPickerMedia(string $destino): void
    {
        $this->autorizarGestion();
        $this->destinoPickerMedia = $destino;
        $this->busquedaMedia = '';
        $this->mostrarPickerMedia = true;
    }

    public function seleccionarMedia(int $archivoId): void
    {
        $this->autorizarGestion();
        $archivo = ArchivoMedia::query()->findOrFail($archivoId);
        $url = $archivo->url();
        $alt = trim((string) ($archivo->alt_texto ?: $archivo->nombre_original));

        if ($this->destinoPickerMedia === 'portada') {
            $this->imagen_portada = $url;
        } elseif ($this->destinoPickerMedia === 'hero') {
            $this->bloqueContenido['imagen_url'] = $url;
        } elseif ($this->destinoPickerMedia === 'markdown') {
            $actual = (string) ($this->bloqueContenido['markdown'] ?? '');
            $altSeguro = str_replace(['[', ']'], ['\\[', '\\]'], $alt);
            $insercion = "\n\n![{$altSeguro}]({$url})\n";
            $this->bloqueContenido['markdown'] = rtrim($actual).$insercion;
        } elseif (str_starts_with($this->destinoPickerMedia, 'galeria:')) {
            $idx = (int) substr($this->destinoPickerMedia, 8);
            if (isset($this->bloqueContenido['imagenes'][$idx])) {
                $this->bloqueContenido['imagenes'][$idx]['url'] = $url;
                if (trim((string) ($this->bloqueContenido['imagenes'][$idx]['leyenda'] ?? '')) === '') {
                    $this->bloqueContenido['imagenes'][$idx]['leyenda'] = $alt;
                }
            }
        }

        $this->mostrarPickerMedia = false;
        $this->dispatch('alerta', mensaje: 'Imagen insertada desde la Biblioteca Media.', tipo: 'info');
    }

    public function mount(Pagina $pagina): void
    {
        $this->autorizarGestion();

        $this->paginaId = $pagina->id;
        $this->cargarMetadatos($pagina);
    }

    private function cargarMetadatos(Pagina $pagina): void
    {
        $this->carpeta_id = $pagina->carpeta_id;
        $this->titulo = $pagina->titulo;
        $this->slug = $pagina->slug;
        $this->extracto = (string) ($pagina->extracto ?? '');
        $this->imagen_portada = (string) ($pagina->imagen_portada ?? '');
        $this->estado_id = $pagina->estado_id->value;
        $this->visibilidad_id = $pagina->visibilidad_id->value;
        $this->plantilla = (string) ($pagina->plantilla ?: 'estandar');
        $this->mostrar_en_menu = (bool) $pagina->mostrar_en_menu;
        $this->es_pagina_inicio = (bool) $pagina->es_pagina_inicio;
        $this->seo_titulo = (string) ($pagina->seo_titulo ?? '');
        $this->seo_descripcion = (string) ($pagina->seo_descripcion ?? '');
    }

    public function guardarMetadatos(ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $datos = $this->validate([
            'carpeta_id' => ['nullable', 'integer', 'exists:carpetas,id'],
            'titulo' => ['required', 'string', 'min:2', 'max:180'],
            'slug' => ['required', 'string', 'max:140'],
            'extracto' => ['nullable', 'string', 'max:600'],
            'imagen_portada' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $url = is_scalar($value) ? trim((string) $value) : '';
                    if ($url !== '' && (str_starts_with($url, '#') || ! ServicioSanitizadorHtml::esUrlHttpORelativa($url, true))) {
                        $fail('La URL de la imagen de portada debe ser http(s) o una ruta relativa segura.');
                    }
                },
            ],
            'estado_id' => ['required', 'integer', 'in:1,2,3'],
            'visibilidad_id' => ['required', 'integer', 'in:1,2,3,4'],
            'plantilla' => ['required', 'string', 'in:estandar,landing,documentacion,ancho_completo'],
            'mostrar_en_menu' => ['boolean'],
            'es_pagina_inicio' => ['boolean'],
            'seo_titulo' => ['nullable', 'string', 'max:160'],
            'seo_descripcion' => ['nullable', 'string', 'max:300'],
        ]);

        $pagina = Pagina::query()->findOrFail($this->paginaId);

        try {
            $actualizada = $servicioPaginas->actualizar($pagina, $datos);
            $this->cargarMetadatos($actualizada);
            $this->dispatch('alerta', mensaje: 'Propiedades y SEO de la página guardados.', tipo: 'success');
        } catch (DomainException $e) {
            $this->addError('slug', $e->getMessage());
        }
    }

    public function agregarBloque(ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $tipo = TipoBloquePaginaEnum::tryFrom($this->tipoNuevoBloque);
        if ($tipo === null) {
            return;
        }

        $pagina = Pagina::query()->findOrFail($this->paginaId);
        $bloque = $servicioPaginas->agregarBloque($pagina, $tipo);
        $this->editarBloque($bloque->id);
        $this->dispatch('alerta', mensaje: "Bloque '{$tipo->etiqueta()}' añadido.", tipo: 'success');
    }

    public function editarBloque(int $bloqueId): void
    {
        $this->autorizarGestion();

        $bloque = BloquePagina::query()
            ->where('pagina_id', $this->paginaId)
            ->findOrFail($bloqueId);

        $this->resetValidation();
        $this->bloqueEditandoId = $bloque->id;
        $this->bloqueTitulo = (string) ($bloque->titulo ?? '');
        $this->bloqueVisible = $bloque->visible;
        $this->bloqueContenido = is_array($bloque->contenido_json) ? $bloque->contenido_json : [];
    }

    public function cerrarEditorBloque(): void
    {
        $this->resetValidation();
        $this->bloqueEditandoId = null;
        $this->bloqueTitulo = '';
        $this->bloqueContenido = [];
    }

    public function guardarBloque(ServicioSanitizadorHtml $sanitizador): void
    {
        $this->autorizarGestion();

        if ($this->bloqueEditandoId === null) {
            return;
        }

        $this->validate([
            'bloqueTitulo' => ['nullable', 'string', 'max:180'],
            'bloqueVisible' => ['boolean'],
            'bloqueContenido' => ['array', 'max:30'],
            'bloqueContenido.html' => ['nullable', 'string', 'max:65535'],
            'bloqueContenido.markdown' => ['nullable', 'string', 'max:65535'],
            'bloqueContenido.codigo' => ['nullable', 'string', 'max:65535'],
            'bloqueContenido.imagenes' => ['nullable', 'array', 'max:30'],
            'bloqueContenido.preguntas' => ['nullable', 'array', 'max:30'],
            'bloqueContenido.planes' => ['nullable', 'array', 'max:12'],
        ]);

        $bloque = BloquePagina::query()
            ->where('pagina_id', $this->paginaId)
            ->findOrFail($this->bloqueEditandoId);

        $contenido = $this->sanitizarContenidoBloque($bloque->tipo_bloque_id, $this->bloqueContenido, $sanitizador);

        $bloque->update([
            'titulo' => trim($this->bloqueTitulo) !== '' ? trim($this->bloqueTitulo) : $bloque->tipo_bloque_id->etiqueta(),
            'visible' => $this->bloqueVisible,
            'contenido_json' => $contenido,
        ]);

        $this->cerrarEditorBloque();
        $this->dispatch('alerta', mensaje: 'Bloque actualizado correctamente.', tipo: 'success');
    }

    public function agregarItemLista(string $campo): void
    {
        $this->autorizarGestion();

        if ($campo === 'imagenes') {
            $this->bloqueContenido['imagenes'][] = ['url' => '', 'leyenda' => ''];
        } elseif ($campo === 'preguntas') {
            $this->bloqueContenido['preguntas'][] = ['pregunta' => '', 'respuesta' => ''];
        } elseif ($campo === 'planes') {
            $this->bloqueContenido['planes'][] = [
                'nombre' => 'Nuevo Plan',
                'precio_usd' => 49,
                'periodo' => 'mes',
                'destacado' => false,
                'caracteristicas' => "Característica 1\nCaracterística 2",
                'boton_texto' => 'Seleccionar',
                'boton_url' => '/registro',
            ];
        }
    }

    public function quitarItemLista(string $campo, int $indice): void
    {
        $this->autorizarGestion();

        if (isset($this->bloqueContenido[$campo][$indice])) {
            unset($this->bloqueContenido[$campo][$indice]);
            $this->bloqueContenido[$campo] = array_values($this->bloqueContenido[$campo]);
        }
    }

    public function moverBloque(int $bloqueId, string $direccion, ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $bloque = BloquePagina::query()
            ->where('pagina_id', $this->paginaId)
            ->findOrFail($bloqueId);

        $servicioPaginas->moverBloque($bloque, $direccion);
    }

    public function alternarVisibilidadBloque(int $bloqueId): void
    {
        $this->autorizarGestion();

        $bloque = BloquePagina::query()
            ->where('pagina_id', $this->paginaId)
            ->findOrFail($bloqueId);

        $bloque->update(['visible' => ! $bloque->visible]);
    }

    public function duplicarBloque(int $bloqueId, ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $bloque = BloquePagina::query()
            ->where('pagina_id', $this->paginaId)
            ->findOrFail($bloqueId);

        $servicioPaginas->duplicarBloque($bloque);
        $this->dispatch('alerta', mensaje: 'Bloque duplicado.', tipo: 'info');
    }

    public function eliminarBloque(int $bloqueId): void
    {
        $this->autorizarGestion();

        DB::transaction(function () use ($bloqueId): void {
            $bloque = BloquePagina::query()
                ->where('pagina_id', $this->paginaId)
                ->findOrFail($bloqueId);

            if ($this->bloqueEditandoId === $bloque->id) {
                $this->cerrarEditorBloque();
            }

            $bloque->delete();
        });

        $this->dispatch('alerta', mensaje: 'Bloque eliminado.', tipo: 'info');
    }

    public function duplicarPaginaActual(ServicioPaginas $servicioPaginas): void
    {
        $this->autorizarGestion();

        $pagina = Pagina::query()->findOrFail($this->paginaId);
        /** @var Usuario $autor */
        $autor = Auth::user();

        try {
            $copia = $servicioPaginas->duplicar($pagina, $autor);
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage(), tipo: 'error');

            return;
        }

        $this->redirectRoute('admin.paginas.editar', ['pagina' => $copia->id], navigate: false);
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('explorador.gestionar')) {
            abort(403, 'No tienes permisos para editar páginas o bloques.');
        }
    }

    private function sanitizarContenidoBloque(TipoBloquePaginaEnum $tipo, array $contenido, ServicioSanitizadorHtml $sanitizador): array
    {
        $aTexto = static fn (mixed $valor): string => is_scalar($valor) ? (string) $valor : '';
        $limpiarUrl = static function (mixed $valor, bool $permitirRelativa = true, bool $permitirAncla = true) use ($aTexto): string {
            $url = trim($aTexto($valor));
            if ($url === '') {
                return '';
            }
            if (! $permitirAncla && str_starts_with($url, '#')) {
                return '';
            }

            return ServicioSanitizadorHtml::esUrlHttpORelativa($url, $permitirRelativa) ? $url : '';
        };

        return match ($tipo) {
            TipoBloquePaginaEnum::HTML_SEGURO => [
                'html' => $sanitizador->sanitizarHtml($aTexto($contenido['html'] ?? '')),
            ],
            TipoBloquePaginaEnum::HERO => [
                'insignia' => trim($aTexto($contenido['insignia'] ?? '')),
                'titulo' => trim($aTexto($contenido['titulo'] ?? '')),
                'subtitulo' => trim($aTexto($contenido['subtitulo'] ?? '')),
                'boton_primario_texto' => trim($aTexto($contenido['boton_primario_texto'] ?? '')),
                'boton_primario_url' => $limpiarUrl($contenido['boton_primario_url'] ?? ''),
                'boton_secundario_texto' => trim($aTexto($contenido['boton_secundario_texto'] ?? '')),
                'boton_secundario_url' => $limpiarUrl($contenido['boton_secundario_url'] ?? ''),
                'imagen_url' => $limpiarUrl($contenido['imagen_url'] ?? '', true, false),
            ],
            TipoBloquePaginaEnum::TEXTO_MARKDOWN => [
                'markdown' => $aTexto($contenido['markdown'] ?? ''),
            ],
            TipoBloquePaginaEnum::CODIGO => [
                'lenguaje' => trim($aTexto($contenido['lenguaje'] ?? 'code')),
                'archivo' => trim($aTexto($contenido['archivo'] ?? '')),
                'codigo' => $aTexto($contenido['codigo'] ?? ''),
            ],
            TipoBloquePaginaEnum::VIDEO => [
                'url' => $limpiarUrl($contenido['url'] ?? '', false, false),
                'descripcion' => trim($aTexto($contenido['descripcion'] ?? '')),
            ],
            TipoBloquePaginaEnum::DESCARGA_PROGRAMA => [
                'nombre_programa' => trim($aTexto($contenido['nombre_programa'] ?? '')),
                'version' => trim($aTexto($contenido['version'] ?? '')),
                'tamano' => trim($aTexto($contenido['tamano'] ?? '')),
                'descripcion' => trim($aTexto($contenido['descripcion'] ?? '')),
                'boton_texto' => trim($aTexto($contenido['boton_texto'] ?? '')),
                'url_descarga' => $limpiarUrl($contenido['url_descarga'] ?? '', true, false),
            ],
            TipoBloquePaginaEnum::CTA_CONTACTO => [
                'titulo' => trim($aTexto($contenido['titulo'] ?? '')),
                'descripcion' => trim($aTexto($contenido['descripcion'] ?? '')),
                'boton_texto' => trim($aTexto($contenido['boton_texto'] ?? '')),
                'boton_url' => $limpiarUrl($contenido['boton_url'] ?? ''),
            ],
            TipoBloquePaginaEnum::GALERIA => [
                'imagenes' => array_values(array_map(
                    fn ($item) => [
                        'url' => is_array($item) ? $limpiarUrl($item['url'] ?? '', true, false) : '',
                        'leyenda' => is_array($item) ? trim($aTexto($item['leyenda'] ?? '')) : '',
                    ],
                    is_array($contenido['imagenes'] ?? null) ? $contenido['imagenes'] : []
                )),
            ],
            TipoBloquePaginaEnum::FAQ => [
                'preguntas' => array_values(array_map(
                    fn ($item) => [
                        'pregunta' => is_array($item) ? trim($aTexto($item['pregunta'] ?? '')) : '',
                        'respuesta' => is_array($item) ? trim($aTexto($item['respuesta'] ?? '')) : '',
                    ],
                    is_array($contenido['preguntas'] ?? null) ? $contenido['preguntas'] : []
                )),
            ],
            TipoBloquePaginaEnum::TARJETAS_PLANES => [
                'planes' => array_values(array_map(
                    fn ($plan) => [
                        'nombre' => is_array($plan) ? trim($aTexto($plan['nombre'] ?? '')) : '',
                        'precio_usd' => is_array($plan) && is_numeric($plan['precio_usd'] ?? null) ? max(0, (float) $plan['precio_usd']) : 0,
                        'periodo' => is_array($plan) ? trim($aTexto($plan['periodo'] ?? '')) : '',
                        'destacado' => is_array($plan) && (bool) ($plan['destacado'] ?? false),
                        'caracteristicas' => is_array($plan) ? $aTexto($plan['caracteristicas'] ?? '') : '',
                        'boton_texto' => is_array($plan) ? trim($aTexto($plan['boton_texto'] ?? '')) : '',
                        'boton_url' => is_array($plan) ? $limpiarUrl($plan['boton_url'] ?? '') : '',
                    ],
                    is_array($contenido['planes'] ?? null) ? $contenido['planes'] : []
                )),
            ],
        };
    }

    public function render(ServicioCarpetas $servicioCarpetas)
    {
        /** @var Usuario|null $usuarioActual */
        $usuarioActual = Auth::user();
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('explorador.gestionar')) {
            abort(403, 'No tienes permisos para editar páginas.');
        }

        $pagina = Pagina::query()
            ->with(['carpeta', 'bloques'])
            ->findOrFail($this->paginaId);

        $bloqueEditando = $this->bloqueEditandoId
            ? $pagina->bloques->firstWhere('id', $this->bloqueEditandoId)
            : null;

        $terminoMedia = trim($this->busquedaMedia);
        $terminoMediaSeguro = addcslashes($terminoMedia, '%_\\');
        $archivosMediaPicker = $this->mostrarPickerMedia
            ? ArchivoMedia::query()
                ->whereLike('tipo_mime', 'image/%')
                ->when($terminoMedia !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('nombre_original', "%{$terminoMediaSeguro}%")->orWhereLike('alt_texto', "%{$terminoMediaSeguro}%")))
                ->latest('id')
                ->limit(24)
                ->get()
            : collect();

        return view('livewire.admin.editor-pagina', [
            'pagina' => $pagina,
            'bloques' => $pagina->bloques,
            'bloqueEditando' => $bloqueEditando,
            'archivosMediaPicker' => $archivosMediaPicker,
            'carpetasOpciones' => $servicioCarpetas->obtenerListaPlanaConNivel(),
            'tiposBloque' => TipoBloquePaginaEnum::cases(),
            'estados' => EstadoPublicacionEnum::opciones(),
            'visibilidades' => VisibilidadContenidoEnum::opciones(),
            'plantillas' => Pagina::PLANTILLAS,
        ]);
    }
}
