<?php

namespace App\Enums;

enum EstadoPagoEnum: int
{
    case PENDIENTE = 1;
    case COMPLETADO = 2;
    case FALLIDO = 3;
    case REEMBOLSADO = 4;
    case CANCELADO = 5;

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::COMPLETADO => 'Completado',
            self::FALLIDO => 'Fallido',
            self::REEMBOLSADO => 'Reembolsado',
            self::CANCELADO => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'amber',
            self::COMPLETADO => 'emerald',
            self::FALLIDO => 'rose',
            self::REEMBOLSADO => 'sky',
            self::CANCELADO => 'slate',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function opciones(): array
    {
        $lista = [];
        foreach (self::cases() as $caso) {
            $lista[$caso->value] = $caso->etiqueta();
        }

        return $lista;
    }
}
