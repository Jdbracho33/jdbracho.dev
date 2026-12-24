<?php

namespace App\Models;

use App\Enums\EstadoPagoEnum;
use App\Enums\TipoPagoEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    use HasFactory;

    protected $table = 'pagos';

    protected $fillable = [
        'referencia_local',
        'usuario_id',
        'curso_id',
        'tipo_pago_id',
        'estado_pago_id',
        'proveedor',
        'metodo_pago',
        'paypal_order_id',
        'paypal_capture_id',
        'monto',
        'moneda',
        'pagador_nombre',
        'pagador_correo',
        'pagador_telefono',
        'pagador_pais',
        'pagador_documento',
        'mensaje_donacion',
        'respuesta_proveedor_json',
        'pagado_en',
    ];

    protected function casts(): array
    {
        return [
            'usuario_id' => 'integer',
            'curso_id' => 'integer',
            'tipo_pago_id' => TipoPagoEnum::class,
            'estado_pago_id' => EstadoPagoEnum::class,
            'monto' => 'decimal:2',
            'respuesta_proveedor_json' => 'array',
            'pagado_en' => 'datetime',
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

    public function estaCompletado(): bool
    {
        return $this->estado_pago_id === EstadoPagoEnum::COMPLETADO;
    }

    public function montoFormateado(): string
    {
        return number_format((float) $this->monto, 2).' '.strtoupper($this->moneda ?: 'USD');
    }

    public function etiquetaMetodo(): string
    {
        return match (strtolower((string) $this->metodo_pago)) {
            'card' => 'Tarjeta (vía PayPal)',
            'paypal' => 'Cuenta PayPal',
            'venmo' => 'Venmo',
            'paylater' => 'PayPal Pay Later',
            default => $this->metodo_pago ? ucfirst((string) $this->metodo_pago) : 'PayPal',
        };
    }
}
