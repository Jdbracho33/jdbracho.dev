<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Moneda extends Model
{
    use HasFactory;

    protected $table = 'monedas';

    protected $fillable = [
        'codigo',
        'nombre',
        'simbolo',
        'es_moneda_base',
        'es_referencia',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'es_moneda_base' => 'boolean',
            'es_referencia' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function tasasOrigen(): HasMany
    {
        return $this->hasMany(TasaCambio::class, 'moneda_origen_id');
    }

    public function tasasDestino(): HasMany
    {
        return $this->hasMany(TasaCambio::class, 'moneda_destino_id');
    }

    public function metodosPago(): HasMany
    {
        return $this->hasMany(MetodoPago::class, 'moneda_id');
    }

    /**
     * Obtener la tasa de cambio vigente de esta moneda respecto a otra
     */
    public function obtenerTasaVigente(int $monedaDestinoId): ?float
    {
        return $this->tasasOrigen()
            ->where('moneda_destino_id', $monedaDestinoId)
            ->where('activa', true)
            ->latest('fecha')
            ->value('tasa');
    }

    /**
     * Obtener la moneda base del sistema (generalmente VES / Bolívares)
     */
    public static function obtenerMonedaBase(): ?self
    {
        return static::where('es_moneda_base', true)->first()
            ?? static::where('codigo', 'VES')->first()
            ?? static::first();
    }

    /**
     * Obtener la moneda divisa/referencia del sistema (generalmente USD / Dólar)
     */
    public static function obtenerMonedaDivisa(): ?self
    {
        return static::where('es_referencia', true)->first()
            ?? static::where('codigo', 'USD')->first()
            ?? static::where('es_moneda_base', false)->first();
    }

    /**
     * Alias de compatibilidad para moneda de referencia
     */
    public static function obtenerMonedaReferencia(): ?self
    {
        return static::obtenerMonedaDivisa();
    }
}
