<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\InmutableFinanciero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    use HasFactory, Auditable, InmutableFinanciero;

    protected $table = 'compras';

    protected $fillable = [
        'numero_factura_proveedor',
        'numero_control_proveedor',
        'proveedor_id',
        'deposito_id',
        'moneda_id',
        'tasa_cambio',
        'fecha_emision',
        'fecha_registro',
        'subtotal_neto',
        'monto_exento',
        'base_imponible_general',
        'impuesto_general',
        'base_imponible_reducida',
        'impuesto_reducido',
        'total_neto_moneda_base',
        'total_neto_moneda_referencia',
        'estado_id',
        'estado',
        'comprobante_diario_id',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'tasa_cambio' => 'decimal:4',
            'fecha_emision' => 'date',
            'fecha_registro' => 'date',
            'subtotal_neto' => 'decimal:2',
            'monto_exento' => 'decimal:2',
            'base_imponible_general' => 'decimal:2',
            'impuesto_general' => 'decimal:2',
            'base_imponible_reducida' => 'decimal:2',
            'impuesto_reducido' => 'decimal:2',
            'total_neto_moneda_base' => 'decimal:2',
            'total_neto_moneda_referencia' => 'decimal:2',
            'estado_id' => 'integer',
        ];
    }

    public function setEstadoAttribute(mixed $value): void
    {
        $enum = \App\Enums\EstadoFacturaEnum::desdeTexto($value);
        $this->attributes['estado'] = $enum->name;
        $this->attributes['estado_id'] = $enum->value;
    }

    public function getEstadoEnumAttribute(): \App\Enums\EstadoFacturaEnum
    {
        return \App\Enums\EstadoFacturaEnum::desdeTexto($this->estado_id ?? $this->attributes['estado'] ?? 1);
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_id');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'compra_id');
    }

    public function cuentaPorPagar(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CuentaPorPagar::class, 'compra_id');
    }
}
