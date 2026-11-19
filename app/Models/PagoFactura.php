<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoFactura extends Model
{
    use HasFactory;

    protected $table = 'pagos_factura';

    protected $fillable = [
        'factura_id',
        'metodo_pago_id',
        'moneda_id',
        'tasa_cambio_pago',
        'monto_en_moneda',
        'monto_equivalente_base',
        'es_divisa',
        'genera_igtf',
        'monto_igtf_percibido_base',
        'monto_igtf_percibido_ref',
        'referencia_operacion',
        'banco_origen',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'tasa_cambio_pago' => 'decimal:4',
            'monto_en_moneda' => 'decimal:2',
            'monto_equivalente_base' => 'decimal:2',
            'es_divisa' => 'boolean',
            'genera_igtf' => 'boolean',
            'monto_igtf_percibido_base' => 'decimal:2',
            'monto_igtf_percibido_ref' => 'decimal:2',
        ];
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_id');
    }
}
