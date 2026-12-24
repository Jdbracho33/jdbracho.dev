<?php

namespace App\Enums;

enum EstadoComentarioEnum: int
{
    case PENDIENTE = 1;
    case APROBADO = 2;
    case RECHAZADO = 3;

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::APROBADO => 'Aprobado',
            self::RECHAZADO => 'Rechazado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'amber',
            self::APROBADO => 'emerald',
            self::RECHAZADO => 'rose',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
