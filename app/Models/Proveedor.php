<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    use HasFactory;

    protected $table = 'proveedores';

    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre_razon_social',
        'contacto_nombre',
        'direccion',
        'telefono',
        'email',
        'dias_credito',
        'saldo_pendiente',
        'cuenta_contable_codigo',
        'activo',
        'porcentaje_retencion_iva',
    ];

    protected function casts(): array
    {
        return [
            'dias_credito' => 'integer',
            'saldo_pendiente' => 'decimal:2',
            'porcentaje_retencion_iva' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'proveedor_id');
    }

    public function cuentasPorPagar(): HasMany
    {
        return $this->hasMany(CuentaPorPagar::class, 'proveedor_id');
    }
}
