<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DescargaPrograma extends Model
{
    protected $table = 'descargas_programa';

    public $timestamps = false;

    protected $fillable = [
        'programa_id',
        'version_programa_id',
        'usuario_id',
        'direccion_ip',
        'agente_usuario',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'programa_id' => 'integer',
            'version_programa_id' => 'integer',
            'usuario_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class, 'programa_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(VersionPrograma::class, 'version_programa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
