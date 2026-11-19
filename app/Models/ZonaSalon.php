<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZonaSalon extends Model
{
    use HasFactory;

    protected $table = 'zonas_salon';

    protected $fillable = [
        'nombre',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Mesas asociadas a esta zona
     */
    public function mesas(): HasMany
    {
        return $this->hasMany(Mesa::class, 'zona_id')->orderBy('id');
    }
}
