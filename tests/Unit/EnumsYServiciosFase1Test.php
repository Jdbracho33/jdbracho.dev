<?php

namespace Tests\Unit;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Services\ServicioAcademia;
use App\Services\ServicioSanitizadorHtml;
use PHPUnit\Framework\TestCase;

class EnumsYServiciosFase1Test extends TestCase
{
    public function test_enums_enteros_contienen_valores_exactos(): void
    {
        $this->assertSame(1, EstadoPublicacionEnum::BORRADOR->value);
        $this->assertSame(2, EstadoPublicacionEnum::PUBLICADO->value);
        $this->assertSame(3, EstadoPublicacionEnum::ARCHIVADO->value);
        $this->assertCount(3, EstadoPublicacionEnum::opciones());

        $this->assertSame(1, VisibilidadContenidoEnum::PUBLICA->value);
        $this->assertSame(2, VisibilidadContenidoEnum::SOLO_REGISTRADOS->value);
        $this->assertSame(3, VisibilidadContenidoEnum::PREMIUM_CLIENTE->value);
        $this->assertSame(4, VisibilidadContenidoEnum::PRIVADA->value);
        $this->assertCount(4, VisibilidadContenidoEnum::opciones());

        $this->assertSame(1, TipoBloquePaginaEnum::HERO->value);
        $this->assertSame(10, TipoBloquePaginaEnum::HTML_SEGURO->value);
        $this->assertCount(10, TipoBloquePaginaEnum::opciones());

        $this->assertSame(1, TipoAccesoEnum::GRATUITO->value);
        $this->assertSame(2, TipoAccesoEnum::FREEMIUM->value);
        $this->assertSame(3, TipoAccesoEnum::PAGO->value);
        $this->assertCount(3, TipoAccesoEnum::opciones());
    }

    public function test_sanitizador_html_bloquea_vectores_xss(): void
    {
        $sanitizador = new ServicioSanitizadorHtml;

        $malicioso = '<h2>Título</h2><script>alert("xss")</script><p onclick="robar()">Texto</p><a href="javascript:alert(1)" target="_blank">Link malo</a><a href="https://codersfree.com" target="_blank">Link seguro</a><img src="https://ejemplo.com/a.png" onerror="alert(2)" alt="Foto">';

        $limpio = $sanitizador->sanitizarHtml($malicioso);

        $this->assertStringContainsString('<h2>Título</h2>', $limpio);
        $this->assertStringNotContainsString('<script', $limpio);
        $this->assertStringNotContainsString('alert("xss")', $limpio);
        $this->assertStringNotContainsString('onclick', $limpio);
        $this->assertStringNotContainsString('javascript:', $limpio);
        $this->assertStringNotContainsString('onerror', $limpio);
        $this->assertStringContainsString('https://codersfree.com', $limpio);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $limpio);
        $this->assertStringContainsString('loading="lazy"', $limpio);
    }

    public function test_markdown_seguro_renderiza_formato_y_elimina_html_crudo(): void
    {
        $sanitizador = new ServicioSanitizadorHtml;

        $md = "## Guía Laravel\n\nTexto en **negrita** con <script>alert(1)</script> y [enlace](https://laravel.com).";
        $html = $sanitizador->markdownSeguro($md);

        $this->assertStringContainsString('<h2>Guía Laravel</h2>', $html);
        $this->assertStringContainsString('<strong>negrita</strong>', $html);
        $this->assertStringContainsString('https://laravel.com', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_sanitizador_html_conserva_contenido_tras_etiqueta_huerfana_y_bloquea_mxss_y_rel_manipulado(): void
    {
        $sanitizador = new ServicioSanitizadorHtml;

        $html = '<p>Antes</p></div><?xml version="1.0"?><noscript><img src="x" onerror="alert(1)"></noscript><a href="https://ejemplo.com" target="_blank" rel="opener">Externo</a><img src="/\\evil.com/x.png" alt="Malo"><p>Programación en Español ñ</p>';
        $limpio = $sanitizador->sanitizarHtml($html);

        $this->assertStringContainsString('<p>Antes</p>', $limpio);
        $this->assertStringContainsString('<p>Programación en Español ñ</p>', $limpio);
        $this->assertStringNotContainsString('<noscript', $limpio);
        $this->assertStringNotContainsString('<?xml', $limpio);
        $this->assertStringNotContainsString('rel="opener"', $limpio);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $limpio);
        $this->assertStringNotContainsString('evil.com', $limpio);
    }

    public function test_url_video_embed_valida_hosts_y_rechaza_dominios_falsificados(): void
    {
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ServicioSanitizadorHtml::urlVideoEmbed('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        );
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ServicioSanitizadorHtml::urlVideoEmbed('https://youtube.com/watch?list=PL123&v=dQw4w9WgXcQ&t=12s')
        );
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ServicioSanitizadorHtml::urlVideoEmbed('https://youtu.be/dQw4w9WgXcQ?si=abc')
        );
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ServicioSanitizadorHtml::urlVideoEmbed('https://www.youtube.com/shorts/dQw4w9WgXcQ')
        );
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ServicioSanitizadorHtml::urlVideoEmbed('https://www.youtube.com/live/dQw4w9WgXcQ')
        );
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            ServicioSanitizadorHtml::urlVideoEmbed('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        );
        $this->assertSame(
            'https://player.vimeo.com/video/123456789',
            ServicioSanitizadorHtml::urlVideoEmbed('https://vimeo.com/123456789')
        );
        $this->assertSame(
            'https://player.vimeo.com/video/123456789',
            ServicioSanitizadorHtml::urlVideoEmbed('https://player.vimeo.com/video/123456789')
        );

        $this->assertNull(ServicioSanitizadorHtml::urlVideoEmbed('https://evil.com/?q=youtu.be/dQw4w9WgXcQ'));
        $this->assertNull(ServicioSanitizadorHtml::urlVideoEmbed('javascript:vimeo.com/123456'));
        $this->assertNull(ServicioSanitizadorHtml::urlVideoEmbed(''));
    }

    public function test_servicio_academia_calcula_tiempo_utf8_y_sincroniza_toc_y_anclas(): void
    {
        $academia = new ServicioAcademia;
        $sanitizador = new ServicioSanitizadorHtml;

        $palabras180 = implode(' ', array_fill(0, 180, 'programación'));
        $palabras210 = implode(' ', array_fill(0, 210, 'diseño'));
        $this->assertSame(1, $academia->calcularTiempoLectura($palabras180));
        $this->assertSame(2, $academia->calcularTiempoLectura($palabras210));

        $markdown = <<<'MD'
## Introducción a **Laravel**

```bash
## Comentario dentro de codigo que no es encabezado
echo "hola"
```

### Ejemplo
Texto 1

### Ejemplo
Texto 2
MD;

        $toc = $academia->extraerTablaContenidos($markdown);
        $this->assertCount(3, $toc);
        $this->assertSame('Introducción a Laravel', $toc[0]['texto']);
        $this->assertSame('introduccion-a-laravel', $toc[0]['ancla']);
        $this->assertSame('ejemplo', $toc[1]['ancla']);
        $this->assertSame('ejemplo-2', $toc[2]['ancla']);

        $html = $sanitizador->markdownSeguro($markdown);
        $htmlConAnclas = $academia->agregarAnclasEncabezados(str_replace('<h3>Ejemplo</h3>', '<h3 class="sub">Ejemplo</h3>', $html));

        $this->assertStringContainsString('id="introduccion-a-laravel"', $htmlConAnclas);
        $this->assertStringContainsString('id="ejemplo"', $htmlConAnclas);
        $this->assertStringContainsString('id="ejemplo-2"', $htmlConAnclas);
    }
}
