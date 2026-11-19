<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrasladoMercancia extends Model
{
    use HasFactory;

    protected $table = 'traslados_mercancia';

    protected $fillable = [
        'numero_guia',
        'deposito_origen_id',
        'deposito_destino_id',
        'estado',
        'fecha_despacho',
        'fecha_recepcion',
        'usuario_despacho_id',
        'usuario_recepcion_id',
        'motivo',
        'observaciones_recepcion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_despacho' => 'datetime',
            'fecha_recepcion' => 'datetime',
        ];
    }

    public function depositoOrigen(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_origen_id');
    }

    public function depositoDestino(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_destino_id');
    }

    public function usuarioDespacho(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_despacho_id');
    }

    public function usuarioRecepcion(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_recepcion_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleTrasladoMercancia::class, 'traslado_mercancia_id');
    }
}
