<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConceptoNomina extends Model
{
    use HasFactory;

    protected $table = 'conceptos_nomina';

    protected $fillable = [
        'codigo',
        'descripcion',
        'tipo',
        'tipo_calculo',
        'porcentaje',
        'monto_fijo',
        'aplica_a_todos',
        'cuenta_contable_codigo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'monto_fijo' => 'decimal:2',
            'aplica_a_todos' => 'boolean',
            'activo' => 'boolean',
        ];
    }
}
