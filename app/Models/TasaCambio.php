<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TasaCambio extends Model
{
    use HasFactory, Auditable;

    protected $table = 'tasas_cambio';

    protected $fillable = [
        'moneda_origen_id',
        'moneda_destino_id',
        'tasa',
        'fecha',
        'fuente',
        'activa',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'tasa' => 'decimal:4',
            'activa' => 'boolean',
        ];
    }

    /**
     * Accesor para fecha formateada como Carbon
     */
    public function getFechaAttribute($value)
    {
        if (!$value) {
            return null;
        }
        return \Carbon\Carbon::parse(substr((string) $value, 0, 10));
    }

    /**
     * Mutador estricto para fecha siempre normalizada a YYYY-MM-DD
     * Evita diferencias entre 'YYYY-MM-DD' y 'YYYY-MM-DD 00:00:00' que causan UniqueConstraintViolationException
     */
    public function setFechaAttribute($value): void
    {
        if ($value instanceof \DateTimeInterface) {
            $this->attributes['fecha'] = $value->format('Y-m-d');
        } elseif (is_string($value)) {
            $this->attributes['fecha'] = substr(trim($value), 0, 10);
        } else {
            $this->attributes['fecha'] = $value;
        }
    }

    public function monedaOrigen(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_origen_id');
    }

    public function monedaDestino(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_destino_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Alias de compatibilidad para obtener la tasa oficial vigente
     */
    public static function obtenerTasaActual(string $codigoOrigen = 'USD', string $codigoDestino = 'VES'): float
    {
        return static::obtenerTasaOficial($codigoOrigen, $codigoDestino);
    }

    /**
     * Obtener la tasa de cambio vigente entre dos monedas (por defecto USD -> VES)
     * Ordena estrictamente por fecha descendente y por ID descendente para evitar registros antiguos
     */
    public static function obtenerTasaOficial(string $codigoOrigen = 'USD', string $codigoDestino = 'VES'): float
    {
        $monedaOrigen = Moneda::where('codigo', $codigoOrigen)->first() 
            ?? Moneda::where('es_referencia', true)->first();

        $monedaDestino = Moneda::where('codigo', $codigoDestino)->first() 
            ?? Moneda::where('es_moneda_base', true)->first();

        if (!$monedaOrigen || !$monedaDestino) {
            return 1.0;
        }

        // Buscar primero la tasa activa más reciente
        $tasa = self::where('moneda_origen_id', $monedaOrigen->id)
            ->where('moneda_destino_id', $monedaDestino->id)
            ->where('activa', true)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        // Si no hay activa, tomar la última registrada en la base de datos
        if (!$tasa) {
            $tasa = self::where('moneda_origen_id', $monedaOrigen->id)
                ->where('moneda_destino_id', $monedaDestino->id)
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->first();
        }

        return $tasa ? (float) $tasa->tasa : 1.0;
    }

    /**
     * Obtener la tasa de cambio aplicable a una moneda respecto a la moneda base (VES)
     */
    public static function obtenerTasaPorMonedaId(?int $monedaId): float
    {
        if (!$monedaId) {
            return 1.0;
        }

        $moneda = Moneda::find($monedaId);
        if (!$moneda || $moneda->es_moneda_base) {
            return 1.0;
        }

        if ($moneda->es_referencia || $moneda->codigo === 'USD') {
            return self::obtenerTasaOficial('USD', 'VES');
        }

        // Para otras divisas (EUR, etc.)
        $monedaBase = Moneda::where('es_moneda_base', true)->first();
        if (!$monedaBase) {
            return 1.0;
        }

        $tasa = self::where('moneda_origen_id', $moneda->id)
            ->where('moneda_destino_id', $monedaBase->id)
            ->where('activa', true)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        return $tasa ? (float) $tasa->tasa : 1.0;
    }

    /**
     * Guardar una nueva tasa de cambio en el historial manteniendo todas las anteriores inalterables.
     * Desactiva las tasas vigentes anteriores del mismo par de monedas y registra la nueva tasa como activa
     * con su fecha, hora exacta de carga y usuario responsable.
     */
    public static function actualizarTasaOficial(
        float $valor, 
        string $fuente = 'Oficial', 
        ?string $fecha = null, 
        string $codigoOrigen = 'USD', 
        string $codigoDestino = 'VES',
        ?int $usuarioId = null
    ): self {
        $monedaOrigen = Moneda::where('codigo', $codigoOrigen)->first() 
            ?? Moneda::where('es_referencia', true)->firstOrFail();

        $monedaDestino = Moneda::where('codigo', $codigoDestino)->first() 
            ?? Moneda::where('es_moneda_base', true)->firstOrFail();

        $fechaSoloDia = substr((string) ($fecha ?: now()->toDateString()), 0, 10);
        $usuarioIdFinal = $usuarioId ?: auth()->id();

        // 1. Desactivar tasas vigentes anteriores para este par de monedas
        // (permanecen como histórico inalterable con su fecha y hora en que fueron registradas)
        self::where('moneda_origen_id', $monedaOrigen->id)
            ->where('moneda_destino_id', $monedaDestino->id)
            ->where('activa', true)
            ->update(['activa' => false]);

        // 2. Insertar un nuevo registro histórico con la tasa activa y timestamp exacto
        return self::create([
            'moneda_origen_id' => $monedaOrigen->id,
            'moneda_destino_id' => $monedaDestino->id,
            'tasa' => $valor,
            'fecha' => $fechaSoloDia,
            'fuente' => $fuente,
            'activa' => true,
            'usuario_id' => $usuarioIdFinal,
        ]);
    }
}
