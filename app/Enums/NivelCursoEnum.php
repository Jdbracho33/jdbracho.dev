<?php

namespace App\Enums;

enum NivelCursoEnum: int
{
    case PRINCIPIANTE = 1;
    case INTERMEDIO = 2;
    case AVANZADO = 3;

    public function etiqueta(): string
    {
        return match ($this) {
            self::PRINCIPIANTE => 'Principiante',
            self::INTERMEDIO => 'Intermedio',
            self::AVANZADO => 'Avanzado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PRINCIPIANTE => 'emerald',
            self::INTERMEDIO => 'sky',
            self::AVANZADO => 'violet',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
