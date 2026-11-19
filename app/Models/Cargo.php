<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cargo extends Model
{
    use HasFactory;

    protected $table = 'cargos';

    protected $fillable = [
        'departamento_id',
        'nombre',
        'salario_base_mensual',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'salario_base_mensual' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }

    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class, 'cargo_id');
    }
}
