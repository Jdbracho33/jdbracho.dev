<?php

namespace App\Services;

use App\Models\Leccion;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Servicio dedicado a la validación, importación de texto, almacenamiento atómico
 * y limpieza segura de archivos multimedia en lecciones de la Academia LMS.
 */
class ServicioMediaLecciones
{
    public const REGEX_RUTA_INTERNA = '#^(?:cursos/lecciones|contenido-multimedia/cursos)/(?:imagenes|videos)/[a-zA-Z0-9._-]+$#';

    public function esRutaInternaSegura(?string $ruta): bool
    {
        if (! is_string($ruta) || $ruta === '' || str_contains($ruta, '..')) {
            return false;
        }

        return (bool) preg_match(self::REGEX_RUTA_INTERNA, $ruta);
    }

    /**
     * @return list<string>
     */
    public function extraerRutasInternasLeccion(Leccion $leccion): array
    {
        $rutas = [];
        foreach ([$leccion->ruta_imagen, $leccion->ruta_video] as $ruta) {
            if ($this->esRutaInternaSegura($ruta)) {
                $rutas[] = (string) $ruta;
            }
        }
        if (is_array($leccion->etapas_json)) {
            foreach ($leccion->etapas_json as $etapa) {
                if (! is_array($etapa)) {
                    continue;
                }
                foreach ([$etapa['imagen'] ?? null, $etapa['video_archivo'] ?? null] as $rutaEtapa) {
                    if ($this->esRutaInternaSegura($rutaEtapa)) {
                        $rutas[] = (string) $rutaEtapa;
                    }
                }
            }
        }

        return array_values(array_unique($rutas));
    }

    /**
     * Valida MIME real, ausencia de bytes nulos y codificación UTF-8 al importar escritos .md/.txt.
     */
    public function leerArchivoTextoSeguro(UploadedFile $archivo): string
    {
        $mime = strtolower((string) $archivo->getMimeType());
        $mimesTexto = [
            'text/plain',
            'text/markdown',
            'text/x-markdown',
            'application/octet-stream',
            'inode/x-empty',
        ];
        if ($mime !== '' && ! str_starts_with($mime, 'text/') && ! in_array($mime, $mimesTexto, true)) {
            throw new DomainException('El archivo cargado no corresponde a un documento de texto plano o Markdown válido.');
        }

        $maxBytes = 2 * 1024 * 1024;
        $tamano = $archivo->getSize();
        if (! is_int($tamano) || $tamano <= 0 || $tamano > $maxBytes) {
            throw new DomainException('El archivo de texto está vacío, es ilegible o excede el límite máximo permitido de 2 MB.');
        }

        $rutaReal = $archivo->getRealPath();
        $contenido = $rutaReal ? @file_get_contents($rutaReal, false, null, 0, $maxBytes + 1) : false;
        if ($contenido === false || strlen($contenido) > $maxBytes || str_contains($contenido, "\0") || ! mb_check_encoding($contenido, 'UTF-8')) {
            throw new DomainException('El archivo debe contener texto plano UTF-8 sin contenido binario y pesar máximo 2 MB.');
        }

        return str_replace(["\r\n", "\r"], "\n", $contenido);
    }

    public function almacenarImagen(UploadedFile $archivo): string
    {
        return (string) $archivo->store('cursos/lecciones/imagenes', 'public');
    }

    public function almacenarVideo(UploadedFile $archivo): string
    {
        return (string) $archivo->store('cursos/lecciones/videos', 'public');
    }

    /**
     * @param  list<string>  $rutas
     */
    public function eliminarRutasSeguras(array $rutas): void
    {
        foreach (array_unique($rutas) as $ruta) {
            if ($this->esRutaInternaSegura($ruta)) {
                Storage::disk('public')->delete($ruta);
            }
        }
    }
}
