<?php

namespace App\Models;

use App\Enums\TipoBloquePaginaEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloquePagina extends Model
{
    use HasFactory;

    protected $table = 'bloques_pagina';

    protected $fillable = [
        'pagina_id',
        'tipo_bloque_id',
        'titulo',
        'contenido_json',
        'orden',
        'visible',
    ];

    protected function casts(): array
    {
        return [
            'pagina_id' => 'integer',
            'tipo_bloque_id' => TipoBloquePaginaEnum::class,
            'contenido_json' => 'array',
            'orden' => 'integer',
            'visible' => 'boolean',
        ];
    }

    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_id');
    }
}
