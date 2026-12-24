<?php

namespace App\Enums;

enum EstadoPublicacionEnum: int
{
    case BORRADOR = 1;
    case PUBLICADO = 2;
    case ARCHIVADO = 3;

    public function etiqueta(): string
    {
        return match ($this) {
            self::BORRADOR => 'Borrador',
            self::PUBLICADO => 'Publicado',
            self::ARCHIVADO => 'Archivado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::BORRADOR => 'amber',
            self::PUBLICADO => 'emerald',
            self::ARCHIVADO => 'slate',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
