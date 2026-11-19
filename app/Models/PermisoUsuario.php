<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo de Excepciones Individuales de Permisos por Operador.
 * Permite conceder o revocar permisos específicos a un usuario sin alterar su rol base.
 */
class PermisoUsuario extends Model
{
    use HasFactory;

    protected $table = 'permiso_usuario';

    protected $fillable = [
        'usuario_id',
        'permiso_id',
        'concedido',
    ];

    protected function casts(): array
    {
        return [
            'concedido' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function permiso(): BelongsTo
    {
        return $this->belongsTo(Permiso::class, 'permiso_id');
    }
}
