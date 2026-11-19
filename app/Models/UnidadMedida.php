<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadMedida extends Model
{
    use HasFactory;

    protected $table = 'unidades_medida';

    protected $fillable = [
        'nombre',
        'abreviatura',
        'factor_conversion_base',
        'es_unidad_base',
        'es_pesable',
    ];

    protected function casts(): array
    {
        return [
            'factor_conversion_base' => 'decimal:4',
            'es_unidad_base' => 'boolean',
            'es_pesable' => 'boolean',
        ];
    }

    /**
     * Determina si la unidad de medida corresponde a peso (balanza / fracciones decimales).
     */
    public function getEsPesableAttribute($value): bool
    {
        if ($value !== null) {
            return (bool) $value;
        }

        $abrev = strtoupper($this->abreviatura ?? '');
        $nom = strtolower($this->nombre ?? '');

        return in_array($abrev, ['KG', 'KGS', 'GR', 'G', 'LB', 'LBS', 'PESO'])
            || str_contains($nom, 'kilo')
            || str_contains($nom, 'gramo')
            || str_contains($nom, 'peso')
            || str_contains($nom, 'pesable');
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'unidad_medida_id');
    }
}
