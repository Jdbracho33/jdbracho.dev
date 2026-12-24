<?php

namespace App\Enums;

enum EstadoSolicitudLicenciaEnum: int
{
    case PENDIENTE = 1;
    case CONTACTADA = 2;
    case APROBADA = 3;
    case RECHAZADA = 4;

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::CONTACTADA => 'Contactada',
            self::APROBADA => 'Aprobada',
            self::RECHAZADA => 'Rechazada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'amber',
            self::CONTACTADA => 'sky',
            self::APROBADA => 'emerald',
            self::RECHAZADA => 'rose',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
