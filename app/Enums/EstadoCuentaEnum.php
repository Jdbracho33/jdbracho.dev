<?php

namespace App\Enums;

/**
 * Enum respaldado por enteros para estados de Cuentas por Cobrar y Cuentas por Pagar.
 */
enum EstadoCuentaEnum: int
{
    case PENDIENTE = 1;
    case PARCIAL = 2;
    case PAGADA = 3;
    case VENCIDA = 4;

    public static function desdeTexto(mixed $texto): self
    {
        if ($texto instanceof self) {
            return $texto;
        }
        if (is_numeric($texto)) {
            return self::tryFrom((int)$texto) ?? self::PENDIENTE;
        }
        $t = strtoupper(trim((string)$texto));
        return match ($t) {
            'PARCIAL' => self::PARCIAL,
            'PAGADA' => self::PAGADA,
            'VENCIDA' => self::VENCIDA,
            default => self::PENDIENTE,
        };
    }

    public function nombre(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::PARCIAL => 'Parcial',
            self::PAGADA => 'Pagada',
            self::VENCIDA => 'Vencida',
        };
    }
}
