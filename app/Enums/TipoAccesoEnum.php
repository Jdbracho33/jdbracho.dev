<?php

namespace App\Enums;

enum TipoAccesoEnum: int
{
    case GRATUITO = 1;
    case FREEMIUM = 2;
    case PAGO = 3;

    public function etiqueta(): string
    {
        return match ($this) {
            self::GRATUITO => 'Gratuito',
            self::FREEMIUM => 'Freemium',
            self::PAGO => 'De pago',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::GRATUITO => 'emerald',
            self::FREEMIUM => 'sky',
            self::PAGO => 'indigo',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
