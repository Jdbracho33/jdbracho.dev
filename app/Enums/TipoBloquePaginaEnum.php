<?php

namespace App\Enums;

enum TipoBloquePaginaEnum: int
{
    case HERO = 1;
    case TEXTO_MARKDOWN = 2;
    case CODIGO = 3;
    case VIDEO = 4;
    case DESCARGA_PROGRAMA = 5;
    case GALERIA = 6;
    case FAQ = 7;
    case TARJETAS_PLANES = 8;
    case CTA_CONTACTO = 9;
    case HTML_SEGURO = 10;

    public function etiqueta(): string
    {
        return match ($this) {
            self::HERO => 'Hero / Portada',
            self::TEXTO_MARKDOWN => 'Texto Markdown',
            self::CODIGO => 'Bloque de Código',
            self::VIDEO => 'Video Embebido',
            self::DESCARGA_PROGRAMA => 'Descarga de Programa',
            self::GALERIA => 'Galería de Imágenes',
            self::FAQ => 'Preguntas Frecuentes (FAQ)',
            self::TARJETAS_PLANES => 'Tarjetas de Planes / Precios',
            self::CTA_CONTACTO => 'Llamado a la Acción (CTA)',
            self::HTML_SEGURO => 'HTML Seguro Sanitizado',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::HERO => 'Encabezado destacado con título, subtítulo, imagen y botones de acción.',
            self::TEXTO_MARKDOWN => 'Contenido enriquecido en Markdown con formato limpio y seguro.',
            self::CODIGO => 'Fragmento de código con lenguaje, archivo y botón de copiado rápido.',
            self::VIDEO => 'Reproductor responsivo para YouTube, Vimeo o URL de video.',
            self::DESCARGA_PROGRAMA => 'Tarjeta vinculada a un programa distribuible con versión y descarga.',
            self::GALERIA => 'Cuadrícula responsiva de capturas o fotografías con leyenda.',
            self::FAQ => 'Acordeón interactivo de preguntas y respuestas frecuentes.',
            self::TARJETAS_PLANES => 'Comparativa de planes, servicios o licencias con precios.',
            self::CTA_CONTACTO => 'Banner de conversión hacia contacto, WhatsApp o registro.',
            self::HTML_SEGURO => 'Bloque HTML personalizado filtrado estrictamente contra XSS.',
        };
    }

    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $caso) => [$caso->value => $caso->etiqueta()])
            ->all();
    }
}
