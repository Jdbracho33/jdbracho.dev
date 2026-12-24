<?php

namespace App\Enums;

enum VisibilidadContenidoEnum: int
{
    case PUBLICA = 1;
    case SOLO_REGISTRADOS = 2;
    case PREMIUM_CLIENTE = 3;
    case PRIVADA = 4;

    public function etiqueta(): string
    {
        return match ($this) {
            self::PUBLICA => 'Pública',
            self::SOLO_REGISTRADOS => 'Solo registrados',
            self::PREMIUM_CLIENTE => 'Premium / Cliente',
            self::PRIVADA => 'Privada (solo equipo)',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::PUBLICA => 'Visible para cualquier visitante sin iniciar sesión.',
            self::SOLO_REGISTRADOS => 'Requiere tener una cuenta iniciada en la plataforma.',
            self::PREMIUM_CLIENTE => 'Disponible para clientes, estudiantes habilitados o administradores.',
            self::PRIVADA => 'Visible únicamente para Super Administradores y Editores / Instructores.',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PUBLICA => 'emerald',
            self::SOLO_REGISTRADOS => 'sky',
            self::PREMIUM_CLIENTE => 'violet',
            self::PRIVADA => 'rose',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
