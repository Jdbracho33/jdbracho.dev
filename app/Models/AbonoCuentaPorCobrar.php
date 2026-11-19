<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbonoCuentaPorCobrar extends Model
{
    use HasFactory;

    protected $table = 'abonos_cuentas_por_cobrar';

    protected $fillable = [
        'cuenta_por_cobrar_id',
        'metodo_pago_id',
        'moneda_id',
        'monto',
        'monto_en_moneda',
        'tasa_cambio',
        'diferencial_cambiario',
        'fecha',
        'referencia',
        'notas',
        'usuario_id',
        'comprobante_diario_id',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'monto_en_moneda' => 'decimal:2',
            'tasa_cambio' => 'decimal:4',
            'diferencial_cambiario' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    public function cuentaPorCobrar(): BelongsTo
    {
        return $this->belongsTo(CuentaPorCobrar::class, 'cuenta_por_cobrar_id');
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function comprobanteDiario(): BelongsTo
    {
        return $this->belongsTo(ComprobanteDiario::class, 'comprobante_diario_id');
    }
}
