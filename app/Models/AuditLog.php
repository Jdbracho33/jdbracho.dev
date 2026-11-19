<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Inmutable de Auditoría Forense (AuditLog).
 * Registra cada cambio sensible de precios, costos, tasas, stock y seguridad.
 * Por principio forense estricto, ningún registro puede ser editado ni eliminado.
 */
class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'autorizado_por_id',
        'accion',
        'modelo',
        'registro_id',
        'valores_anteriores',
        'valores_nuevos',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'registro_id' => 'integer',
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Blindaje de inmutabilidad: Prohibido modificar o eliminar registros forenses.
     */
    protected static function booted(): void
    {
        static::creating(function (AuditLog $log) {
            $log->created_at ??= now();
        });

        static::updating(function () {
            throw new DomainException('Los registros de auditoría forense son inmutables y no pueden modificarse.');
        });

        static::deleting(function () {
            throw new DomainException('Los registros de auditoría forense son inmutables y no pueden eliminarse por normativa de cumplimiento.');
        });
    }

    public function setUserAgentAttribute($value): void
    {
        $this->attributes['user_agent'] = mb_substr(trim((string) $value), 0, 120);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'autorizado_por_id');
    }
}
