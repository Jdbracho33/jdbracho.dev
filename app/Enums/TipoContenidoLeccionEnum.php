<?php

namespace App\Enums;

enum TipoContenidoLeccionEnum: int
{
    case ESCRITO = 1;
    case IMAGEN = 2;
    case VIDEO = 3;
    case ETAPAS = 4;
    case ENLACE = 5;

    public function etiqueta(): string
    {
        return match ($this) {
            self::ESCRITO => 'Escrito',
            self::IMAGEN => 'Imagen',
            self::VIDEO => 'Video',
            self::ETAPAS => 'Archivo por etapas',
            self::ENLACE => 'Enlace / Link',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::ESCRITO => 'Texto técnico, apuntes o documento Markdown (.md / .txt)',
            self::IMAGEN => 'Foto, diagrama o infografía (subir archivo o pegar link)',
            self::VIDEO => 'Video local (MP4/WEBM/MOV) o link de YouTube, Vimeo, Loom, Dailymotion, Drive y más',
            self::ETAPAS => 'Archivo completo paso a paso vinculando escritos, imágenes, videos y enlaces',
            self::ENLACE => 'Link directo a una página web, video externo, documento o repositorio',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ESCRITO => 'sky',
            self::IMAGEN => 'amber',
            self::VIDEO => 'rose',
            self::ETAPAS => 'violet',
            self::ENLACE => 'emerald',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
