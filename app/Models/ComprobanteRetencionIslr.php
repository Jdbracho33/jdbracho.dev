<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteRetencionIslr extends Model
{
    use HasFactory;

    protected $table = 'comprobantes_retencion_islr';

    protected $fillable = [
        'numero_comprobante',
        'periodo_fiscal',
        'fecha_emision',
        'proveedor_id',
        'proveedor_rif',
        'proveedor_nombre',
        'compra_id',
        'numero_factura_afectada',
        'numero_control_afectada',
        'codigo_concepto_seniat',
        'descripcion_concepto',
        'base_imponible',
        'porcentaje_retencion',
        'sustraendo_bs',
        'monto_retenido',
        'estado',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'datetime',
            'base_imponible' => 'decimal:2',
            'porcentaje_retencion' => 'decimal:2',
            'sustraendo_bs' => 'decimal:2',
            'monto_retenido' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
