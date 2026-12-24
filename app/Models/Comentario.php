<?php

namespace App\Models;

use App\Enums\EstadoComentarioEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Comentario extends Model
{
    protected $table = 'comentarios';

    protected $fillable = [
        'comentable_type',
        'comentable_id',
        'usuario_id',
        'autor_nombre',
        'autor_correo',
        'contenido',
        'estado_comentario_id',
    ];

    protected function casts(): array
    {
        return [
            'comentable_id' => 'integer',
            'usuario_id' => 'integer',
            'estado_comentario_id' => EstadoComentarioEnum::class,
        ];
    }

    public function comentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
