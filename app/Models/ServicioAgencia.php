<?php

namespace App\Models;

use App\Traits\ConEtapasMultimedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServicioAgencia extends Model
{
    use ConEtapasMultimedia;
    use HasFactory;

    protected $table = 'servicios_agencia';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion_corta',
        'descripcion_markdown',
        'icono',
        'precio_desde_usd',
        'periodo_facturacion',
        'caracteristicas_json',
        'etapas_json',
        'destacado',
        'activo',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'precio_desde_usd' => 'decimal:2',
            'caracteristicas_json' => 'array',
            'etapas_json' => 'array',
            'destacado' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }
}
