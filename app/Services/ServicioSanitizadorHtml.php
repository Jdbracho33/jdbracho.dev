<?php

namespace App\Services;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

/**
 * Servicio estricto de sanitización HTML y renderizado seguro de Markdown contra XSS.
 * Opera 100% en PHP nativo (DOMDocument + Str::markdown) sin dependencias externas.
 */
class ServicioSanitizadorHtml
{
    /** @var array<string, list<string>> */
    private const ETIQUETAS_PERMITIDAS = [
        'p' => ['class'],
        'br' => [],
        'hr' => ['class'],
        'strong' => ['class'],
        'b' => [],
        'em' => ['class'],
        'i' => [],
        'u' => [],
        's' => [],
        'del' => [],
        'mark' => ['class'],
        'small' => ['class'],
        'sub' => [],
        'sup' => [],
        'blockquote' => ['class'],
        'pre' => ['class'],
        'code' => ['class'],
        'h1' => ['id', 'class'],
        'h2' => ['id', 'class'],
        'h3' => ['id', 'class'],
        'h4' => ['id', 'class'],
        'h5' => ['id', 'class'],
        'h6' => ['id', 'class'],
        'ul' => ['class'],
        'ol' => ['class', 'start'],
        'li' => ['class'],
        'a' => ['href', 'title', 'target', 'rel', 'class'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading', 'class'],
        'figure' => ['class'],
        'figcaption' => ['class'],
        'table' => ['class'],
        'thead' => ['class'],
        'tbody' => ['class'],
        'tr' => ['class'],
        'th' => ['class', 'colspan', 'rowspan'],
        'td' => ['class', 'colspan', 'rowspan'],
        'div' => ['class'],
        'span' => ['class'],
        'details' => ['class', 'open'],
        'summary' => ['class'],
    ];

    /** @var list<string> */
    private const ETIQUETAS_DESTRUCTIVAS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'textarea', 'select', 'option',
        'meta', 'link', 'base', 'svg', 'math', 'template',
        'noscript', 'noembed', 'noframes', 'xmp', 'title', 'plaintext',
        'portal', 'fencedframe',
    ];

    /**
     * Renderiza Markdown de forma segura convirtiéndolo en HTML sanitizado.
     */
    public function markdownSeguro(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 25,
        ]);

        return $this->sanitizarHtml($html);
    }

    /**
     * Limpia un fragmento HTML eliminando etiquetas peligrosas, eventos inline y protocolos inseguros.
     */
    public function sanitizarHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $estadoPrevio = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $envuelto = '<?xml encoding="utf-8" ?><!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>';
        $dom->loadHTML($envuelto, LIBXML_NONET);

        $raiz = $dom->getElementsByTagName('body')->item(0);
        if ($raiz instanceof DOMElement) {
            $this->limpiarNodo($raiz);
        }

        $resultado = '';
        if ($raiz instanceof DOMElement) {
            foreach ($raiz->childNodes as $hijo) {
                $resultado .= $dom->saveHTML($hijo);
            }
        }

        libxml_clear_errors();
        libxml_use_internal_errors($estadoPrevio);

        return trim($resultado);
    }

    private function limpiarNodo(DOMNode $nodo): void
    {
        $hijos = [];
        foreach ($nodo->childNodes as $hijo) {
            $hijos[] = $hijo;
        }

        foreach ($hijos as $hijo) {
            if ($hijo->nodeType !== XML_ELEMENT_NODE && $hijo->nodeType !== XML_TEXT_NODE) {
                $nodo->removeChild($hijo);

                continue;
            }

            if ($hijo instanceof DOMElement) {
                $etiqueta = strtolower($hijo->tagName);

                if (in_array($etiqueta, self::ETIQUETAS_DESTRUCTIVAS, true)) {
                    $nodo->removeChild($hijo);

                    continue;
                }

                if (! array_key_exists($etiqueta, self::ETIQUETAS_PERMITIDAS)) {
                    $this->limpiarNodo($hijo);
                    while ($hijo->firstChild) {
                        $nodo->insertBefore($hijo->firstChild, $hijo);
                    }
                    $nodo->removeChild($hijo);

                    continue;
                }

                $this->limpiarAtributos($hijo, self::ETIQUETAS_PERMITIDAS[$etiqueta]);
                $this->limpiarNodo($hijo);
            }
        }
    }

    /**
     * @param  list<string>  $permitidos
     */
    private function limpiarAtributos(DOMElement $elemento, array $permitidos): void
    {
        $atributos = [];
        foreach ($elemento->attributes as $attr) {
            if ($attr instanceof DOMAttr) {
                $atributos[] = $attr;
            }
        }

        $esBlank = false;
        foreach ($atributos as $attr) {
            $nombreCompleto = (string) $attr->nodeName;
            $nombreMin = strtolower((string) ($attr->localName ?: $attr->name));

            if (
                $attr->namespaceURI !== null
                || str_contains($nombreCompleto, ':')
                || str_starts_with($nombreMin, 'on')
                || ! in_array($nombreMin, $permitidos, true)
            ) {
                $elemento->removeAttributeNode($attr);

                continue;
            }

            $valor = trim((string) $attr->value);

            if (in_array($nombreMin, ['href', 'src'], true)) {
                $valorLimpio = preg_replace('/[\x00-\x1f\x7f]+/', '', $valor) ?? '';
                if (! $this->esUrlSegura($valorLimpio, $nombreMin === 'src')) {
                    $elemento->removeAttributeNode($attr);

                    continue;
                }
                $elemento->setAttribute($nombreMin, $valorLimpio);

                continue;
            }

            if ($nombreMin === 'target') {
                if (strtolower($valor) === '_blank') {
                    $elemento->setAttribute('target', '_blank');
                    $esBlank = true;
                } else {
                    $elemento->removeAttributeNode($attr);
                }

                continue;
            }

            if ($nombreMin === 'loading') {
                $loadingVal = strtolower($valor);
                if (! in_array($loadingVal, ['lazy', 'eager'], true)) {
                    $elemento->removeAttributeNode($attr);
                } else {
                    $elemento->setAttribute('loading', $loadingVal);
                }

                continue;
            }

            if (in_array($nombreMin, ['width', 'height', 'start', 'colspan', 'rowspan'], true)) {
                $limites = match ($nombreMin) {
                    'colspan', 'rowspan' => [1, 50],
                    'start' => [1, 10000],
                    default => [1, 4096],
                };
                if (! ctype_digit($valor) || (int) $valor < $limites[0] || (int) $valor > $limites[1]) {
                    $elemento->removeAttributeNode($attr);
                } else {
                    $elemento->setAttribute($nombreMin, (string) ((int) $valor));
                }

                continue;
            }

            if ($nombreMin === 'id') {
                if (! preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $valor)) {
                    $elemento->removeAttributeNode($attr);
                } else {
                    $elemento->setAttribute('id', $valor);
                }

                continue;
            }

            if ($nombreMin === 'class') {
                $clasesSeguras = $this->filtrarClasesCss($valor);
                if ($clasesSeguras === '') {
                    $elemento->removeAttributeNode($attr);
                } else {
                    $elemento->setAttribute('class', $clasesSeguras);
                }
            }
        }

        if ($esBlank) {
            $elemento->setAttribute('rel', 'noopener noreferrer nofollow');
        }

        if (strtolower($elemento->tagName) === 'img' && ! $elemento->hasAttribute('loading')) {
            $elemento->setAttribute('loading', 'lazy');
        }
    }

    private function filtrarClasesCss(string $clases): string
    {
        $tokens = preg_split('/\s+/', trim($clases)) ?: [];
        $filtradas = [];

        foreach ($tokens as $token) {
            if ($token === '' || strlen($token) > 64) {
                continue;
            }

            // Extraer la clase base tras posibles variantes (ej. md:fixed, hover:z-50)
            $segmentos = explode(':', $token);
            $base = strtolower((string) end($segmentos));
            $baseSinNeg = ltrim($base, '!');

            // Bloquear propiedades arbitrarias CSS en corchetes ([position:fixed], [inset:0], [z-index:9999]) y url()
            if (
                str_contains($token, '[') && (
                    str_starts_with(ltrim($token, '!'), '[')
                    || preg_match('/:[a-z0-9_-]*\[/i', $token) === 1
                    || stripos($token, 'url(') !== false
                    || preg_match('/\[(position|inset|top|right|bottom|left|z-index|pointer-events)\s*:/i', $token) === 1
                )
            ) {
                if (stripos($token, 'url(') !== false || preg_match('/\[?(position|inset|z-index|pointer-events)\s*:/i', $token) === 1 || preg_match('/(^|:)!?\[[a-z-]+\s*:/i', $token) === 1) {
                    continue;
                }
            }

            if (
                in_array($baseSinNeg, ['fixed', 'sticky', 'absolute'], true)
                || str_starts_with($baseSinNeg, 'inset-')
                || str_starts_with($baseSinNeg, '-inset-')
                || str_starts_with($baseSinNeg, 'z-')
                || str_starts_with($baseSinNeg, '-z-')
            ) {
                continue;
            }

            if (preg_match('/^[a-zA-Z0-9_:\/.\[\]#%()-]+$/', $token)) {
                $filtradas[] = $token;
            }
        }

        return implode(' ', $filtradas);
    }

    private function esUrlSegura(string $url, bool $esImagen = false): bool
    {
        $limpia = preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '';
        if ($limpia === '' || str_contains($limpia, '\\')) {
            return false;
        }

        if (str_starts_with($limpia, '/') && ! str_starts_with($limpia, '//')) {
            return true;
        }

        if (! $esImagen && str_starts_with($limpia, '#')) {
            return true;
        }

        $esquema = strtolower((string) parse_url($limpia, PHP_URL_SCHEME));
        $permitidos = $esImagen ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];

        if (! in_array($esquema, $permitidos, true)) {
            return false;
        }

        if (in_array($esquema, ['http', 'https'], true)) {
            $host = trim((string) parse_url($limpia, PHP_URL_HOST));

            return $host !== '';
        }

        return true;
    }

    /**
     * Valida que una URL use únicamente esquema http/https o (opcionalmente) ruta relativa local segura.
     * Bloquea esquemas peligrosos (javascript:, data:, vbscript:) y redirecciones de protocolo relativo (//, /\).
     */
    public static function esUrlHttpORelativa(?string $url, bool $permitirRelativa = true): bool
    {
        $limpia = preg_replace('/[\x00-\x20\x7f]+/', '', (string) $url) ?? '';
        if ($limpia === '') {
            return false;
        }

        if ($permitirRelativa) {
            if (str_starts_with($limpia, '/') && ! str_starts_with($limpia, '//') && ! str_starts_with($limpia, '/\\')) {
                return true;
            }
            if (str_starts_with($limpia, '#')) {
                return true;
            }
        }

        $esquema = strtolower((string) parse_url($limpia, PHP_URL_SCHEME));
        $host = (string) parse_url($limpia, PHP_URL_HOST);

        return in_array($esquema, ['http', 'https'], true) && $host !== '';
    }

    /**
     * Indica si una URL segura apunta directamente a un archivo de video reproducible en <video> HTML5.
     */
    public static function esVideoDirecto(?string $url): bool
    {
        $urlLimpia = trim((string) $url);
        if ($urlLimpia === '' || ! self::esUrlHttpORelativa($urlLimpia, true)) {
            return false;
        }

        $ruta = strtolower((string) parse_url($urlLimpia, PHP_URL_PATH));

        return (bool) preg_match('/\.(?:mp4|webm|ogg|ogv|mov|m4v)$/', $ruta);
    }

    /**
     * Valida y convierte URLs de YouTube, Vimeo, Dailymotion, Loom, Google Drive,
     * Streamable, Wistia o Rumble a su formato iframe embed seguro.
     */
    public static function urlVideoEmbed(?string $url): ?string
    {
        $urlLimpia = trim((string) $url);
        if ($urlLimpia === '') {
            return null;
        }

        $partes = parse_url($urlLimpia);
        if (! is_array($partes)) {
            return null;
        }

        $esquema = strtolower((string) ($partes['scheme'] ?? ''));
        $host = strtolower((string) ($partes['host'] ?? ''));
        $ruta = (string) ($partes['path'] ?? '');
        $consulta = (string) ($partes['query'] ?? '');

        if (! in_array($esquema, ['http', 'https'], true) || $host === '') {
            return null;
        }

        // 1. YouTube (watch, youtu.be, shorts, live, embed)
        $hostsYoutube = [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'youtu.be',
            'www.youtu.be',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
        ];

        if (in_array($host, $hostsYoutube, true)) {
            if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
                $segmento = explode('/', trim($ruta, '/'))[0] ?? '';
                if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $segmento)) {
                    return 'https://www.youtube-nocookie.com/embed/'.$segmento;
                }

                return null;
            }

            if ($consulta !== '') {
                parse_str($consulta, $parametros);
                $videoId = $parametros['v'] ?? null;
                if (is_string($videoId) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $videoId)) {
                    return 'https://www.youtube-nocookie.com/embed/'.$videoId;
                }
            }

            if (preg_match('#^/(?:embed|shorts|live)/([a-zA-Z0-9_-]{11})(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://www.youtube-nocookie.com/embed/'.$coincidencias[1];
            }

            return null;
        }

        // 2. Vimeo
        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('#^/(?:video/|channels/[^/]+/)?(\d+)(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://player.vimeo.com/video/'.$coincidencias[1];
            }

            return null;
        }

        // 3. Dailymotion (dailymotion.com/video/{id}, dai.ly/{id})
        if (in_array($host, ['dailymotion.com', 'www.dailymotion.com', 'geo.dailymotion.com', 'dai.ly'], true)) {
            if ($host === 'dai.ly' && preg_match('#^/([a-zA-Z0-9]+)(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://geo.dailymotion.com/player.html?video='.$coincidencias[1];
            }
            if (preg_match('#^/(?:embed/)?video/([a-zA-Z0-9]+)(?:_|/|$)#', $ruta, $coincidencias)) {
                return 'https://geo.dailymotion.com/player.html?video='.$coincidencias[1];
            }
            if ($host === 'geo.dailymotion.com' && $consulta !== '') {
                parse_str($consulta, $parametros);
                $videoId = $parametros['video'] ?? null;
                if (is_string($videoId) && preg_match('/^[a-zA-Z0-9]+$/', $videoId)) {
                    return 'https://geo.dailymotion.com/player.html?video='.$videoId;
                }
            }

            return null;
        }

        // 4. Loom (loom.com/share/{id}, loom.com/embed/{id})
        if (in_array($host, ['loom.com', 'www.loom.com'], true)) {
            if (preg_match('#^/(?:share|embed)/([a-fA-F0-9]{16,64})(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://www.loom.com/embed/'.$coincidencias[1];
            }

            return null;
        }

        // 5. Google Drive (drive.google.com/file/d/{id}/view|preview)
        if ($host === 'drive.google.com') {
            if (preg_match('#^/file/d/([a-zA-Z0-9_-]{10,100})(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://drive.google.com/file/d/'.$coincidencias[1].'/preview';
            }

            return null;
        }

        // 6. Streamable (streamable.com/{id}, streamable.com/e/{id})
        if (in_array($host, ['streamable.com', 'www.streamable.com'], true)) {
            if (preg_match('#^/(?:e/)?([a-zA-Z0-9]{4,20})(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://streamable.com/e/'.$coincidencias[1];
            }

            return null;
        }

        // 7. Wistia (*.wistia.com/medias/{id}, fast.wistia.net/embed/iframe/{id})
        if ($host === 'fast.wistia.net' && preg_match('#^/embed/iframe/([a-zA-Z0-9]{6,32})(?:/|$)#', $ruta, $coincidencias)) {
            return 'https://fast.wistia.net/embed/iframe/'.$coincidencias[1];
        }
        if (preg_match('/^(?:[a-z0-9-]+\.)?wistia\.com$/', $host) && preg_match('#^/medias/([a-zA-Z0-9]{6,32})(?:/|$)#', $ruta, $coincidencias)) {
            return 'https://fast.wistia.net/embed/iframe/'.$coincidencias[1];
        }

        // 8. Rumble (rumble.com/embed/{id})
        if (in_array($host, ['rumble.com', 'www.rumble.com'], true)) {
            if (preg_match('#^/embed/([a-zA-Z0-9_-]{4,32})(?:/|$)#', $ruta, $coincidencias)) {
                return 'https://rumble.com/embed/'.$coincidencias[1].'/';
            }

            return null;
        }

        return null;
    }
}
