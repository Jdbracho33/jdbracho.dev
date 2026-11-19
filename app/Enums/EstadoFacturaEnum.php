<?php

namespace App\Enums;

/**
 * Enum respaldado por enteros para estados de facturación fiscal.
 * Optimiza espacio en disco sustituyendo strings por TINYINT UNSIGNED (1 byte).
 */
enum EstadoFacturaEnum: int
{
    case PAGADA = 1;
    case ANULADA = 2;
    case PENDIENTE = 3;
    case CONTINGENCIA = 4;

    public static function desdeTexto(mixed $texto): self
    {
        if ($texto instanceof self) {
            return $texto;
        }
        if (is_numeric($texto)) {
            return self::tryFrom((int)$texto) ?? self::PAGADA;
        }
        $t = strtoupper(trim((string)$texto));
        return match ($t) {
            'PAGADA' => self::PAGADA,
            'ANULADA' => self::ANULADA,
            'PENDIENTE' => self::PENDIENTE,
            'CONTINGENCIA' => self::CONTINGENCIA,
            default => self::PAGADA,
        };
    }

    public function nombre(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return match ($this) {
            self::PAGADA => 'Pagada',
            self::ANULADA => 'Anulada',
            self::PENDIENTE => 'Pendiente',
            self::CONTINGENCIA => 'Contingencia',
        };
    }
}
