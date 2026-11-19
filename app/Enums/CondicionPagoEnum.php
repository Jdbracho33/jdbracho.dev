<?php

namespace App\Enums;

/**
 * Enum respaldado por enteros para condiciones de pago (Contado / Crédito).
 * Sustituye strings por TINYINT UNSIGNED.
 */
enum CondicionPagoEnum: int
{
    case CONTADO = 1;
    case CREDITO = 2;

    public static function desdeTexto(mixed $texto): self
    {
        if ($texto instanceof self) {
            return $texto;
        }
        if (is_numeric($texto)) {
            return self::tryFrom((int)$texto) ?? self::CONTADO;
        }
        $t = strtoupper(trim((string)$texto));
        return match ($t) {
            'CREDITO', 'CRÉDITO' => self::CREDITO,
            default => self::CONTADO,
        };
    }

    public function nombre(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return match ($this) {
            self::CONTADO => 'Contado',
            self::CREDITO => 'Crédito',
        };
    }
}
