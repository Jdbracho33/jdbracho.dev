<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampanaCorreo extends Model
{
    use HasFactory;

    protected $table = 'campanas_correo';

    protected $fillable = [
        'usuario_id',
        'asunto',
        'contenido_markdown',
        'cta_texto',
        'cta_url',
        'segmento_tipo',
        'filtros_json',
        'destinatarios_json',
        'total_destinatarios',
        'enviados_count',
        'fallidos_count',
        'estado',
        'enviado_en',
    ];

    protected function casts(): array
    {
        return [
            'filtros_json' => 'array',
            'destinatarios_json' => 'array',
            'total_destinatarios' => 'integer',
            'enviados_count' => 'integer',
            'fallidos_count' => 'integer',
            'enviado_en' => 'datetime',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function etiquetaSegmento(): string
    {
        return match ($this->segmento_tipo) {
            'todos' => 'Todos los usuarios activos',
            'rol' => 'Filtrado por rol',
            'curso' => 'Inscritos en curso',
            'premium' => 'Clientes con acceso premium',
            'sin_verificar' => 'Correos sin verificar',
            'verificados' => 'Correos verificados',
            'seleccion_manual' => 'Selección manual (checklist)',
            default => ucfirst((string) $this->segmento_tipo),
        };
    }

    public function colorEstado(): string
    {
        return match ($this->estado) {
            'completada' => 'emerald',
            'encolada', 'enviando' => 'indigo',
            'parcial' => 'amber',
            'fallida' => 'rose',
            default => 'slate',
        };
    }
}
