<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificado extends Model
{
    protected $table = 'certificados';

    protected $fillable = [
        'codigo_verificacion',
        'usuario_id',
        'curso_id',
        'emitido_en',
    ];

    protected function casts(): array
    {
        return [
            'usuario_id' => 'integer',
            'curso_id' => 'integer',
            'emitido_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }
}
