<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ArchivoMedia extends Model
{
    use HasFactory;

    protected $table = 'archivos_media';

    protected $fillable = [
        'carpeta_id',
        'nombre_original',
        'nombre_archivo',
        'ruta',
        'disco',
        'tipo_mime',
        'tamano_bytes',
        'alt_texto',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'carpeta_id' => 'integer',
            'tamano_bytes' => 'integer',
            'usuario_id' => 'integer',
        ];
    }

    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(Carpeta::class, 'carpeta_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function url(): string
    {
        return Storage::disk($this->disco ?: 'public')->url($this->ruta);
    }

    public function esImagen(): bool
    {
        return str_starts_with((string) $this->tipo_mime, 'image/');
    }

    public function tamanoFormateado(): string
    {
        $bytes = (int) $this->tamano_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
