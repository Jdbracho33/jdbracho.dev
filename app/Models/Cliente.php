<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre_razon_social',
        'direccion',
        'telefono',
        'email',
        'dias_credito',
        'limite_credito',
        'saldo_pendiente',
        'cuenta_contable_codigo',
        'ultimo_vendedor_id',
        'ultima_caja_id',
        'ultima_atencion_en',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'dias_credito' => 'integer',
            'limite_credito' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
            'ultima_atencion_en' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    public function ultimoVendedor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Vendedor::class, 'ultimo_vendedor_id');
    }

    public function ultimaCaja(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Caja::class, 'ultima_caja_id');
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'cliente_id');
    }

    public function cuentasPorCobrar(): HasMany
    {
        return $this->hasMany(CuentaPorCobrar::class, 'cliente_id');
    }

    /**
     * Obtener o crear el cliente por defecto para ventas de contado / consumidor final
     */
    public static function obtenerClienteContado(): self
    {
        return static::firstOrCreate(
            ['numero_documento' => 'V-99999999'],
            [
                'tipo_documento' => 'V',
                'nombre_razon_social' => 'CLIENTE CONTADO / CONSUMIDOR FINAL',
                'direccion' => 'Ciudad',
                'telefono' => '0000-0000000',
                'email' => 'contado@erp.local',
                'dias_credito' => 0,
                'limite_credito' => 0,
                'saldo_pendiente' => 0,
                'cuenta_contable_codigo' => '1.1.02.01.001',
                'activo' => true,
            ]
        );
    }

    public function getIdentificacionFiscalAttribute(): string
    {
        return $this->numero_documento ?? '';
    }
}
