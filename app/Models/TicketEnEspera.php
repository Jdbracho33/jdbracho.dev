<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketEnEspera extends Model
{
    use HasFactory;

    protected $table = 'tickets_en_espera';

    protected $fillable = [
        'codigo_ticket',
        'caja_id',
        'usuario_id',
        'cliente_id',
        'cliente_nombre',
        'contenido_carrito',
        'total_estimado_ref',
        'total_estimado_base',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'contenido_carrito' => 'array',
            'total_estimado_ref' => 'decimal:2',
            'total_estimado_base' => 'decimal:2',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
