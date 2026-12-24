<?php

namespace App\Enums;

enum TipoPublicacionCanalEnum: int
{
    case YOUTUBE = 1;
    case TUTORIAL_CORTO = 2;
    case DIRECTO = 3;
    case ANUNCIO = 4;
    case RECURSO_RAPIDO = 5;

    public function etiqueta(): string
    {
        return match ($this) {
            self::YOUTUBE => 'Video YouTube',
            self::TUTORIAL_CORTO => 'Tutorial corto',
            self::DIRECTO => 'Directo / Live',
            self::ANUNCIO => 'Anuncio',
            self::RECURSO_RAPIDO => 'Recurso rápido',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::YOUTUBE => 'rose',
            self::TUTORIAL_CORTO => 'indigo',
            self::DIRECTO => 'amber',
            self::ANUNCIO => 'sky',
            self::RECURSO_RAPIDO => 'emerald',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
