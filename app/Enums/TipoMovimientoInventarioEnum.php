<?php

namespace App\Enums;

/**
 * Enum respaldado por enteros para tipos de movimiento de inventario / Kárdex.
 * Reduce strings a TINYINT UNSIGNED (1 byte).
 */
enum TipoMovimientoInventarioEnum: int
{
    case ENTRADA = 1;
    case SALIDA = 2;
    case VENTA = 3;
    case ANULACION = 4;
    case TRASLADO = 5;
    case AJUSTE = 6;

    public static function desdeTexto(mixed $texto): self
    {
        if ($texto instanceof self) {
            return $texto;
        }
        if (is_numeric($texto)) {
            return self::tryFrom((int)$texto) ?? self::ENTRADA;
        }
        $t = strtoupper(trim((string)$texto));
        return match ($t) {
            'ENTRADA' => self::ENTRADA,
            'SALIDA' => self::SALIDA,
            'VENTA' => self::VENTA,
            'ANULACION' => self::ANULACION,
            'TRASLADO' => self::TRASLADO,
            'AJUSTE', 'MERMA' => self::AJUSTE,
            default => self::ENTRADA,
        };
    }

    public function nombre(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return match ($this) {
            self::ENTRADA => 'Entrada',
            self::SALIDA => 'Salida',
            self::VENTA => 'Venta',
            self::ANULACION => 'Anulación',
            self::TRASLADO => 'Traslado',
            self::AJUSTE => 'Ajuste',
        };
    }
}
