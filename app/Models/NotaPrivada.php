<?php

namespace App\Models;

use App\Services\ServicioCifradoNotas;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaPrivada extends Model
{
    use HasFactory;

    protected $table = 'notas_privadas';

    /** @var array<string, string> */
    public const COLORES = [
        'slate' => 'Pizarra',
        'indigo' => 'Índigo',
        'emerald' => 'Esmeralda',
        'amber' => 'Ámbar',
        'rose' => 'Rosa',
        'violet' => 'Violeta',
    ];

    protected $fillable = [
        'usuario_id',
        'titulo_cifrado',
        'contenido_cifrado',
        'categoria_cifrada',
        'etiquetas_cifradas',
        'color',
        'fijada',
        'archivada',
        'cifrado_version',
    ];

    // Prevenir fuga accidental de blobs cifrados en serializaciones JSON/array
    protected $hidden = [
        'titulo_cifrado',
        'contenido_cifrado',
        'categoria_cifrada',
        'etiquetas_cifradas',
    ];

    protected function casts(): array
    {
        return [
            'usuario_id' => 'integer',
            'fijada' => 'boolean',
            'archivada' => 'boolean',
            'cifrado_version' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Descifra la nota únicamente para su propietario legítimo.
     *
     * @return array{
     *     id: int,
     *     titulo: string,
     *     contenido: string,
     *     categoria: string,
     *     etiquetas: list<string>,
     *     color: string,
     *     fijada: bool,
     *     archivada: bool,
     *     created_at: mixed,
     *     updated_at: mixed,
     *     error_descifrado: bool
     * }
     */
    public function descifrarPara(Usuario $dueno, ?ServicioCifradoNotas $servicio = null): array
    {
        if ((int) $this->usuario_id !== (int) $dueno->id) {
            throw new DomainException('No tienes autorización para descifrar una nota privada ajena.');
        }

        $servicio ??= app(ServicioCifradoNotas::class);

        $titulo = $servicio->descifrarTexto($dueno->id, $this->titulo_cifrado);
        $contenido = $servicio->descifrarTexto($dueno->id, $this->contenido_cifrado);
        $categoria = $this->categoria_cifrada !== null
            ? $servicio->descifrarTexto($dueno->id, $this->categoria_cifrada)
            : null;
        $etiquetas = $this->etiquetas_cifradas !== null
            ? $servicio->descifrarLista($dueno->id, $this->etiquetas_cifradas)
            : [];

        $error = $titulo === null || $contenido === null;

        return [
            'id' => (int) $this->id,
            'titulo' => $titulo ?? '[No se pudo descifrar el título — verifica APP_KEY]',
            'contenido' => $contenido ?? '',
            'categoria' => $categoria ?? '',
            'etiquetas' => $etiquetas,
            'color' => array_key_exists($this->color, self::COLORES) ? $this->color : 'slate',
            'fijada' => (bool) $this->fijada,
            'archivada' => (bool) $this->archivada,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'error_descifrado' => $error,
        ];
    }
}
