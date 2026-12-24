<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VersionPrograma extends Model
{
    use HasFactory;

    protected $table = 'versiones_programa';

    protected $fillable = [
        'programa_id',
        'numero_version',
        'titulo_lanzamiento',
        'changelog',
        'ruta_archivo_local',
        'nombre_archivo_descarga',
        'url_externa',
        'tamano_bytes',
        'hash_sha256',
        'es_actual',
        'descargas',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'programa_id' => 'integer',
            'tamano_bytes' => 'integer',
            'es_actual' => 'boolean',
            'descargas' => 'integer',
            'publicado_en' => 'datetime',
            'usuario_id' => 'integer',
        ];
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class, 'programa_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function registrosDescarga(): HasMany
    {
        return $this->hasMany(DescargaPrograma::class, 'version_programa_id');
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
        if ($bytes > 0) {
            return $bytes.' B';
        }

        return 'Enlace externo';
    }
}
