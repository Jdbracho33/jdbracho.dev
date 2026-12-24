<?php

namespace App\Models;

use App\Enums\EstadoSolicitudLicenciaEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudLicencia extends Model
{
    use HasFactory;

    protected $table = 'solicitudes_licencia';

    protected $fillable = [
        'programa_id',
        'usuario_id',
        'nombre',
        'empresa',
        'rif',
        'correo',
        'whatsapp',
        'plan_solicitado',
        'mensaje',
        'estado_solicitud_id',
        'notas_internas',
    ];

    protected $hidden = [
        'notas_internas',
    ];

    protected function casts(): array
    {
        return [
            'programa_id' => 'integer',
            'usuario_id' => 'integer',
            'estado_solicitud_id' => EstadoSolicitudLicenciaEnum::class,
        ];
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class, 'programa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
