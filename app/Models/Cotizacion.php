<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cotizacion extends Model
{
    use HasFactory;

    protected $table = 'cotizaciones';

    protected $fillable = [
        'numero_cotizacion',
        'cliente_id',
        'deposito_id',
        'usuario_id',
        'tasa_cambio',
        'fecha_emision',
        'fecha_vencimiento',
        'dias_vigencia',
        'dias_validez',
        'subtotal_neto',
        'subtotal',
        'monto_exento',
        'base_imponible',
        'descuento',
        'impuesto_iva',
        'impuesto',
        'total_neto_moneda_base',
        'total_neto_moneda_referencia',
        'total_bs',
        'total_usd',
        'observaciones',
        'notas',
        'estado',
        'factura_id',
    ];

    protected function casts(): array
    {
        return [
            'tasa_cambio' => 'decimal:4',
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'dias_vigencia' => 'integer',
            'dias_validez' => 'integer',
            'subtotal_neto' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'monto_exento' => 'decimal:2',
            'base_imponible' => 'decimal:2',
            'descuento' => 'decimal:2',
            'impuesto_iva' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'total_neto_moneda_base' => 'decimal:2',
            'total_neto_moneda_referencia' => 'decimal:2',
            'total_bs' => 'decimal:2',
            'total_usd' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'cotizacion_id');
    }

    public function estaVencida(): bool
    {
        return $this->estado === 'PENDIENTE' && $this->fecha_vencimiento < now()->startOfDay();
    }
}
