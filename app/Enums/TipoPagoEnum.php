<?php

namespace App\Enums;

enum TipoPagoEnum: int
{
    case DONACION = 1;
    case CURSO = 2;

    public function etiqueta(): string
    {
        return match ($this) {
            self::DONACION => 'Donación',
            self::CURSO => 'Compra de curso',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DONACION => 'violet',
            self::CURSO => 'indigo',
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
