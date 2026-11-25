<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\InmutableFinanciero;
use DomainException;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Factura extends Model
{
    use HasFactory, Auditable, InmutableFinanciero;

    protected $table = 'facturas';

    protected $fillable = [
        'numero_factura',
        'numero_control_fiscal',
        'codigo_seguridad_qr',
        'hash_fiscal_digital',
        'estado_imprenta_digital',
        'es_contingencia',
        'motivo_contingencia',
        'sincronizada_contingencia_en',
        'tipo_documento',
        'factura_origen_id',
        'factura_afectada_numero',
        'factura_afectada_control',
        'motivo_ajuste_fiscal',
        'cliente_id',
        'deposito_id',
        'caja_id',
        'caja_nombre',
        'vendedor_id',
        'vendedor_nombre',
        'moneda_id',
        'tasa_cambio',
        'fecha_emision',
        'fecha_vencimiento',
        'subtotal_neto',
        'monto_exento',
        'base_imponible_general',
        'impuesto_general',
        'base_imponible_reducida',
        'impuesto_reducido',
        'base_imponible_suntuaria',
        'impuesto_suntuario',
        'descuento_porcentaje',
        'descuento_monto',
        'aplica_igtf',
        'porcentaje_igtf',
        'base_igtf_base',
        'monto_igtf_base',
        'base_igtf_ref',
        'monto_igtf_ref',
        'total_bruto',
        'total_neto_moneda_base',
        'total_neto_moneda_referencia',
        'monto_recibido_base',
        'monto_recibido_ref',
        'monto_cambio_base',
        'monto_cambio_ref',
        'metodo_cambio',
        'estado_id',
        'condicion_pago_id',
        'estado',
        'motivo_anulacion',
        'comprobante_diario_id',
        'usuario_id',
    ];

    /**
     * Blindaje de Inmutabilidad Fiscal y Contable (SENIAT Providencia SNAT/2026/00093).
     * Impide legal y técnicamente el borrado (DELETE) y la alteración de importes (UPDATE)
     * una vez emitido el documento fiscal.
     */
    protected static function booted(): void
    {
        static::deleting(function (Factura $factura) {
            throw new Exception("Violación Fiscal SENIAT: Una factura fiscal emitida (#{$factura->numero_factura}) es legalmente inmutable y jamás puede ser eliminada de la base de datos.");
        });

        static::updating(function (Factura $factura) {
            $camposProtegidos = [
                'numero_factura',
                'numero_control_fiscal',
                'cliente_id',
                'deposito_id',
                'moneda_id',
                'tasa_cambio',
                'fecha_emision',
                'subtotal_neto',
                'monto_exento',
                'base_imponible_general',
                'impuesto_general',
                'base_imponible_reducida',
                'impuesto_reducido',
                'base_imponible_suntuaria',
                'impuesto_suntuario',
                'total_bruto',
                'total_neto_moneda_base',
                'total_neto_moneda_referencia',
                'aplica_igtf',
                'monto_igtf_base',
            ];

            if ($factura->isDirty($camposProtegidos) && $factura->exists) {
                throw new Exception("Violación Fiscal SENIAT: Los valores económicos, cliente, tasa BCV y correlativos de la factura #{$factura->numero_factura} son inmutables. Para realizar ajustes debe emitir una Nota de Crédito o Nota de Débito reglamentaria.");
            }
        });
    }

    protected function casts(): array
    {
        return [
            'tasa_cambio' => 'decimal:4',
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'subtotal_neto' => 'decimal:4',
            'monto_exento' => 'decimal:4',
            'base_imponible_general' => 'decimal:4',
            'impuesto_general' => 'decimal:4',
            'base_imponible_reducida' => 'decimal:4',
            'impuesto_reducido' => 'decimal:4',
            'base_imponible_suntuaria' => 'decimal:4',
            'impuesto_suntuario' => 'decimal:4',
            'descuento_porcentaje' => 'decimal:2',
            'descuento_monto' => 'decimal:4',
            'aplica_igtf' => 'boolean',
            'porcentaje_igtf' => 'decimal:2',
            'base_igtf_base' => 'decimal:4',
            'monto_igtf_base' => 'decimal:4',
            'base_igtf_ref' => 'decimal:4',
            'monto_igtf_ref' => 'decimal:4',
            'es_contingencia' => 'boolean',
            'sincronizada_contingencia_en' => 'datetime',
            'total_bruto' => 'decimal:4',
            'total_neto_moneda_base' => 'decimal:4',
            'total_neto_moneda_referencia' => 'decimal:4',
            'monto_recibido_base' => 'decimal:4',
            'monto_recibido_ref' => 'decimal:4',
            'monto_cambio_base' => 'decimal:4',
            'monto_cambio_ref' => 'decimal:4',
            'estado_id' => 'integer',
            'condicion_pago_id' => 'integer',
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

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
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

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Vendedor::class, 'vendedor_id');
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleFactura::class, 'factura_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoFactura::class, 'factura_id');
    }

    public function cuentaPorCobrar(): HasOne
    {
        return $this->hasOne(CuentaPorCobrar::class, 'factura_id');
    }

    public function comprobanteDiario(): BelongsTo
    {
        return $this->belongsTo(ComprobanteDiario::class, 'comprobante_diario_id');
    }

    public function facturaOrigen(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_origen_id');
    }

    public function notasAsociadas(): HasMany
    {
        return $this->hasMany(Factura::class, 'factura_origen_id');
    }

    public function esNotaCredito(): bool
    {
        return $this->tipo_documento === 'NOTA_CREDITO';
    }

    public function esNotaDebito(): bool
    {
        return $this->tipo_documento === 'NOTA_DEBITO';
    }

    public function esFacturaFiscal(): bool
    {
        return $this->tipo_documento === 'FACTURA';
    }

    public function getDenominacionDocumentoAttribute(): string
    {
        return match ($this->tipo_documento) {
            'FACTURA' => 'FACTURA FISCAL',
            'NOTA_CREDITO' => 'NOTA DE CRÉDITO',
            'NOTA_DEBITO' => 'NOTA DE DÉBITO',
            'NOTA_ENTREGA' => 'NOTA DE ENTREGA',
            default => $this->tipo_documento ?: 'FACTURA FISCAL',
        };
    }

    public function getFechaHoraEmisionCompletaAttribute(): string
    {
        return $this->created_at ? $this->created_at->format('d/m/Y h:i A') : now()->format('d/m/Y h:i A');
    }

    public function getNombreVendedorAttribute(): string
    {
        return $this->vendedor_nombre ?? $this->vendedor?->nombre ?? 'Vendedor General';
    }

    public function getMontoBaseImponibleAttribute(): float
    {
        return (float) ($this->base_imponible_general ?? $this->subtotal_neto ?? 0.0);
    }

    public function getMontoIvaAttribute(): float
    {
        return (float) ($this->impuesto_general ?? 0.0);
    }

    public function getAlicuotaIvaAttribute(): float
    {
        return 16.00;
    }

    public function getMontoIgtfAttribute(): float
    {
        return (float) ($this->monto_igtf_base ?? 0.0);
    }

    public function getMontoTotalAttribute(): float
    {
        return (float) ($this->total_neto_moneda_base ?? $this->total_bruto ?? 0.0);
    }

    public function getTotalUsdAttribute(): float
    {
        return (float) ($this->total_neto_moneda_referencia ?? 0.0);
    }
}
