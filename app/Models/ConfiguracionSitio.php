<?php

namespace App\Models;

use App\Services\ServicioSanitizadorHtml;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ConfiguracionSitio extends Model
{
    use HasFactory;

    public const CLAVE_CACHE = 'plataforma_configuracion_sitio_actual_v3';

    /** @var array<string, array{etiqueta: string, categoria: string, placeholder: string, color_hover: string}> */
    public const TIPOS_CONTACTO_RED = [
        'correo' => ['etiqueta' => 'Correo', 'categoria' => 'contacto', 'placeholder' => 'correo@ejemplo.com', 'color_hover' => 'hover:text-indigo-600 dark:hover:text-indigo-400'],
        'whatsapp' => ['etiqueta' => 'WhatsApp', 'categoria' => 'contacto', 'placeholder' => '+584120000000', 'color_hover' => 'hover:text-emerald-600 dark:hover:text-emerald-400'],
        'telefono' => ['etiqueta' => 'Teléfono', 'categoria' => 'contacto', 'placeholder' => '+582120000000', 'color_hover' => 'hover:text-sky-600 dark:hover:text-sky-400'],
        'github' => ['etiqueta' => 'GitHub', 'categoria' => 'red', 'placeholder' => 'https://github.com/tu-usuario', 'color_hover' => 'hover:bg-indigo-600 hover:text-white'],
        'youtube' => ['etiqueta' => 'YouTube', 'categoria' => 'red', 'placeholder' => 'https://youtube.com/@tu-canal', 'color_hover' => 'hover:bg-rose-600 hover:text-white'],
        'linkedin' => ['etiqueta' => 'LinkedIn', 'categoria' => 'red', 'placeholder' => 'https://linkedin.com/in/tu-perfil', 'color_hover' => 'hover:bg-sky-600 hover:text-white'],
        'instagram' => ['etiqueta' => 'Instagram', 'categoria' => 'red', 'placeholder' => 'https://instagram.com/tu-usuario', 'color_hover' => 'hover:bg-pink-600 hover:text-white'],
        'x' => ['etiqueta' => 'X / Twitter', 'categoria' => 'red', 'placeholder' => 'https://x.com/tu-usuario', 'color_hover' => 'hover:bg-slate-900 hover:text-white'],
        'tiktok' => ['etiqueta' => 'TikTok', 'categoria' => 'red', 'placeholder' => 'https://tiktok.com/@tu-usuario', 'color_hover' => 'hover:bg-slate-900 hover:text-white'],
        'facebook' => ['etiqueta' => 'Facebook', 'categoria' => 'red', 'placeholder' => 'https://facebook.com/tu-pagina', 'color_hover' => 'hover:bg-blue-600 hover:text-white'],
        'telegram' => ['etiqueta' => 'Telegram', 'categoria' => 'red', 'placeholder' => 'https://t.me/tu-canal', 'color_hover' => 'hover:bg-sky-500 hover:text-white'],
        'discord' => ['etiqueta' => 'Discord', 'categoria' => 'red', 'placeholder' => 'https://discord.gg/tu-servidor', 'color_hover' => 'hover:bg-indigo-500 hover:text-white'],
        'comunidad' => ['etiqueta' => 'Comunidad', 'categoria' => 'red', 'placeholder' => 'https://tu-comunidad.com', 'color_hover' => 'hover:bg-emerald-600 hover:text-white'],
        'web' => ['etiqueta' => 'Enlace Web', 'categoria' => 'red', 'placeholder' => 'https://tu-sitio.com', 'color_hover' => 'hover:bg-violet-600 hover:text-white'],
    ];

    protected $table = 'configuracion_sitio';

    protected $fillable = [
        'nombre_marca',
        'eslogan',
        'descripcion_corta',
        'biografia_autor',
        'logo_claro',
        'logo_oscuro',
        'favicon',
        'color_primario',
        'email_contacto',
        'mail_remitente_correo',
        'mail_remitente_nombre',
        'mail_responder_a',
        'mail_driver',
        'mail_host',
        'mail_puerto',
        'mail_esquema',
        'mail_usuario',
        'mail_password',
        'telefono_whatsapp',
        'url_github',
        'url_youtube',
        'url_linkedin',
        'url_instagram',
        'url_x',
        'url_comunidad',
        'contactos_redes_json',
        'tasa_referencia_bs',
        'moneda_referencia',
        'mostrar_referencia_bs',
        'bcv_auto_habilitado',
        'bcv_api_url',
        'bcv_api_ruta_json',
        'bcv_api_token',
        'bcv_intervalo_minutos',
        'bcv_ultima_actualizacion_en',
        'bcv_ultimo_estado',
        'seo_titulo_defecto',
        'seo_descripcion_defecto',
        'seo_imagen_og',
        'registro_publico_habilitado',
        'comentarios_habilitados_global',
        'comentarios_autoaprobados',
        'paypal_habilitado',
        'paypal_modo',
        'paypal_client_id',
        'paypal_client_secret',
        'paypal_moneda',
        'paypal_tarjetas_habilitadas',
        'donaciones_habilitadas',
        'donaciones_titulo',
        'donaciones_descripcion',
        'donaciones_montos_json',
    ];

    protected $hidden = [
        'mail_password',
        'paypal_client_secret',
        'bcv_api_token',
    ];

    protected function casts(): array
    {
        return [
            'tasa_referencia_bs' => 'decimal:4',
            'mostrar_referencia_bs' => 'boolean',
            'bcv_auto_habilitado' => 'boolean',
            'bcv_intervalo_minutos' => 'integer',
            'bcv_ultima_actualizacion_en' => 'datetime',
            'registro_publico_habilitado' => 'boolean',
            'comentarios_habilitados_global' => 'boolean',
            'comentarios_autoaprobados' => 'boolean',
            'mail_puerto' => 'integer',
            'paypal_habilitado' => 'boolean',
            'paypal_tarjetas_habilitadas' => 'boolean',
            'donaciones_habilitadas' => 'boolean',
            'donaciones_montos_json' => 'array',
            'contactos_redes_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\DB::afterCommit(static fn () => self::limpiarCache()));
        static::deleted(fn () => \Illuminate\Support\Facades\DB::afterCommit(static fn () => self::limpiarCache()));
    }

    public static function obtener(): self
    {
        $enCache = Cache::get(self::CLAVE_CACHE);
        if ($enCache instanceof self) {
            return $enCache;
        }

        if (! Schema::hasTable('configuracion_sitio')) {
            return self::instanciaPorDefecto();
        }

        return Cache::remember(self::CLAVE_CACHE, 300, function (): self {
            $registro = self::query()->orderBy('id')->first();

            if ($registro instanceof self) {
                return $registro;
            }

            try {
                $nuevo = new self;
                $nuevo->forceFill(array_merge(['id' => 1], self::valoresPorDefecto()));
                $nuevo->save();

                return $nuevo;
            } catch (UniqueConstraintViolationException) {
                return self::query()->orderBy('id')->firstOrFail();
            }
        });
    }

    public static function limpiarCache(): void
    {
        Cache::forget(self::CLAVE_CACHE);
    }

    public static function valoresPorDefecto(): array
    {
        return [
            'nombre_marca' => 'DevStudio Hub',
            'eslogan' => 'Portafolio, Programas Profesionales, Academia LMS y Blog Técnico',
            'descripcion_corta' => 'Plataforma integral de ingeniería de software, distribución de programas empresariales, cursos prácticos y documentación viva.',
            'biografia_autor' => 'Arquitecto Full-Stack especializado en PHP, Laravel, Livewire, automatización comercial y formación práctica para desarrolladores y empresas.',
            'logo_claro' => null,
            'logo_oscuro' => null,
            'favicon' => null,
            'color_primario' => '#4f46e5',
            'email_contacto' => 'contacto@devstudio.local',
            'mail_remitente_correo' => null,
            'mail_remitente_nombre' => null,
            'mail_responder_a' => null,
            'mail_driver' => 'env',
            'mail_host' => null,
            'mail_puerto' => 587,
            'mail_esquema' => 'tls',
            'mail_usuario' => null,
            'mail_password' => null,
            'telefono_whatsapp' => '+584120000000',
            'url_github' => 'https://github.com',
            'url_youtube' => 'https://youtube.com',
            'url_linkedin' => 'https://linkedin.com',
            'url_instagram' => null,
            'url_x' => null,
            'url_comunidad' => null,
            'tasa_referencia_bs' => 50.0000,
            'moneda_referencia' => 'USD',
            'mostrar_referencia_bs' => true,
            'bcv_auto_habilitado' => false,
            'bcv_api_url' => null,
            'bcv_api_ruta_json' => null,
            'bcv_api_token' => null,
            'bcv_intervalo_minutos' => 60,
            'bcv_ultima_actualizacion_en' => null,
            'bcv_ultimo_estado' => null,
            'seo_titulo_defecto' => 'DevStudio Hub — Software, Academia LMS y Portafolio Técnico',
            'seo_descripcion_defecto' => 'Descubre proyectos reales, descarga programas profesionales, aprende en la academia LMS y explora artículos técnicos de arquitectura web.',
            'seo_imagen_og' => null,
            'registro_publico_habilitado' => true,
            'comentarios_habilitados_global' => true,
            'comentarios_autoaprobados' => true,
            'paypal_habilitado' => false,
            'paypal_modo' => 'sandbox',
            'paypal_client_id' => null,
            'paypal_client_secret' => null,
            'paypal_moneda' => 'USD',
            'paypal_tarjetas_habilitadas' => true,
            'donaciones_habilitadas' => true,
            'donaciones_titulo' => 'Apoya este proyecto',
            'donaciones_descripcion' => 'Tu aporte nos ayuda a seguir creando software libre, tutoriales técnicos y cursos gratuitos para toda la comunidad.',
            'donaciones_montos_json' => [5, 10, 25, 50],
        ];
    }

    public static function instanciaPorDefecto(): self
    {
        return new self(self::valoresPorDefecto());
    }

    public function colorPrimarioSeguro(): string
    {
        $color = trim((string) ($this->color_primario ?? ''));

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1 ? $color : '#4f46e5';
    }

    public function urlLogoClaro(): ?string
    {
        return $this->resolverUrlArchivo($this->logo_claro);
    }

    public function urlLogoOscuro(): ?string
    {
        return $this->resolverUrlArchivo($this->logo_oscuro) ?? $this->urlLogoClaro();
    }

    public function urlFavicon(): ?string
    {
        return $this->resolverUrlArchivo($this->favicon);
    }

    public function urlFaviconVersionada(): ?string
    {
        $url = $this->urlFavicon();
        if ($url === null) {
            return null;
        }

        $version = $this->updated_at?->timestamp ?? 1;

        return $url.(str_contains($url, '?') ? '&' : '?').'v='.$version;
    }

    public function urlSeoImagenOg(): ?string
    {
        return $this->resolverUrlArchivo($this->seo_imagen_og);
    }

    public static function construirHrefContactoRed(string $tipo, string $valor): ?string
    {
        $valorLimpio = trim($valor);
        if ($valorLimpio === '') {
            return null;
        }

        if ($tipo === 'correo') {
            return filter_var($valorLimpio, FILTER_VALIDATE_EMAIL) !== false
                ? 'mailto:'.$valorLimpio
                : null;
        }

        if ($tipo === 'whatsapp') {
            $digitos = preg_replace('/\D+/', '', $valorLimpio) ?? '';
            if (strlen($digitos) < 7) {
                return null;
            }

            return 'https://wa.me/'.$digitos.'?text='.rawurlencode('Hola, deseo información sobre la plataforma.');
        }

        if ($tipo === 'telefono') {
            $tel = preg_replace('/[^0-9+]+/', '', $valorLimpio) ?? '';
            $digitos = preg_replace('/\D+/', '', $tel) ?? '';
            if (strlen($digitos) < 5) {
                return null;
            }

            return 'tel:'.$tel;
        }

        return ServicioSanitizadorHtml::esUrlHttpORelativa($valorLimpio, false)
            ? $valorLimpio
            : null;
    }

    public static function detectarTipoContactoRed(string $etiqueta, string $valor): string
    {
        $val = trim($valor);
        $etq = mb_strtolower(trim($etiqueta));

        if ($val !== '' && filter_var($val, FILTER_VALIDATE_EMAIL) !== false) {
            return 'correo';
        }

        if ($val !== '' && preg_match('/^[0-9+\s().-]+$/', $val) === 1) {
            $digitos = preg_replace('/\D+/', '', $val) ?? '';
            if (strlen($digitos) >= 7 && (str_contains($etq, 'whatsapp') || preg_match('/\bwa\b/', $etq) === 1)) {
                return 'whatsapp';
            }

            return 'telefono';
        }

        $host = strtolower((string) (parse_url($val, PHP_URL_HOST) ?? ''));
        $textoRef = $host.' '.$etq;

        return match (true) {
            str_contains($textoRef, 'wa.me') || str_contains($textoRef, 'whatsapp') => 'whatsapp',
            str_contains($textoRef, 'github') => 'github',
            str_contains($textoRef, 'youtube') || str_contains($textoRef, 'youtu.be') => 'youtube',
            str_contains($textoRef, 'linkedin') => 'linkedin',
            str_contains($textoRef, 'instagram') => 'instagram',
            str_contains($host, 'x.com') || str_contains($host, 'twitter.com') || preg_match('/\b(x|twitter)\b/', $etq) === 1 => 'x',
            str_contains($textoRef, 'tiktok') => 'tiktok',
            str_contains($textoRef, 'facebook') || str_contains($textoRef, 'fb.com') => 'facebook',
            str_contains($textoRef, 't.me') || str_contains($textoRef, 'telegram') => 'telegram',
            str_contains($textoRef, 'discord') => 'discord',
            str_contains($etq, 'comunidad') => 'comunidad',
            default => 'web',
        };
    }

    /**
     * Devuelve únicamente la lista manual creada por el administrador en contactos_redes_json.
     * Sin opciones previas predefinidas.
     *
     * @return list<array{id: string, tipo: string, categoria: string, etiqueta: string, valor: string, href: ?string, es_externo: bool, color_hover: string}>
     */
    public function contactosYRedes(): array
    {
        $attrs = $this->getAttributes();
        $raw = array_key_exists('contactos_redes_json', $attrs) ? $this->contactos_redes_json : null;

        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $resultado = [];
        foreach ($raw as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }
            $valor = trim((string) ($item['valor'] ?? ''));
            if ($valor === '') {
                continue;
            }

            $etiqueta = trim((string) ($item['etiqueta'] ?? ''));
            $tipo = self::detectarTipoContactoRed($etiqueta, $valor);
            $meta = self::TIPOS_CONTACTO_RED[$tipo] ?? self::TIPOS_CONTACTO_RED['web'];

            if ($etiqueta === '') {
                $etiqueta = $tipo === 'correo' ? $valor : $meta['etiqueta'];
            }

            $id = trim((string) ($item['id'] ?? 'item_'.($idx + 1)));
            $href = self::construirHrefContactoRed($tipo, $valor);

            $resultado[] = [
                'id' => $id !== '' ? $id : 'item_'.($idx + 1),
                'tipo' => $tipo,
                'categoria' => $meta['categoria'],
                'etiqueta' => $etiqueta,
                'valor' => $valor,
                'href' => $href,
                'es_externo' => $meta['categoria'] === 'red' || $tipo === 'whatsapp',
                'color_hover' => $meta['color_hover'],
            ];
        }

        return $resultado;
    }

    public function urlWhatsapp(?string $mensaje = null): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $this->telefono_whatsapp);
        if ($digitos === '') {
            return null;
        }

        $base = "https://wa.me/{$digitos}";
        if ($mensaje !== null && trim($mensaje) !== '') {
            return $base.'?text='.rawurlencode($mensaje);
        }

        return $base;
    }

    public function convertirUsdABs(float $montoUsd): float
    {
        return round(max(0.0, $montoUsd) * max(0.0, (float) $this->tasa_referencia_bs), 2);
    }

    public function comentariosHabilitadosGlobal(): bool
    {
        $attrs = $this->getAttributes();

        return array_key_exists('comentarios_habilitados_global', $attrs)
            ? (bool) $attrs['comentarios_habilitados_global']
            : true;
    }

    public function comentariosAutoaprobados(): bool
    {
        $attrs = $this->getAttributes();

        return array_key_exists('comentarios_autoaprobados', $attrs)
            ? (bool) $attrs['comentarios_autoaprobados']
            : true;
    }

    public function tienePasswordSmtp(): bool
    {
        $valor = $this->attributes['mail_password'] ?? null;

        return is_string($valor) && trim($valor) !== '';
    }

    public function obtenerPasswordSmtpDescifrada(): ?string
    {
        if (! $this->tienePasswordSmtp()) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->attributes['mail_password']);
        } catch (\Throwable $e) {
            Log::warning('No se pudo descifrar mail_password en ConfiguracionSitio (posible rotación de APP_KEY): '.get_class($e));

            return null;
        }
    }

    public static function cifrarPasswordSmtp(?string $textoPlano): ?string
    {
        $limpio = is_string($textoPlano) ? trim($textoPlano) : '';

        return $limpio !== '' ? Crypt::encryptString($limpio) : null;
    }

    public function tieneBcvApiToken(): bool
    {
        $valor = $this->attributes['bcv_api_token'] ?? null;

        return is_string($valor) && trim($valor) !== '';
    }

    public function obtenerBcvApiTokenDescifrado(): ?string
    {
        if (! $this->tieneBcvApiToken()) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->attributes['bcv_api_token']);
        } catch (\Throwable $e) {
            Log::warning('No se pudo descifrar bcv_api_token en ConfiguracionSitio: '.get_class($e));

            return null;
        }
    }

    public static function cifrarBcvApiToken(?string $textoPlano): ?string
    {
        $limpio = is_string($textoPlano) ? trim($textoPlano) : '';

        return $limpio !== '' ? Crypt::encryptString($limpio) : null;
    }

    public function tienePaypalClientSecret(): bool
    {
        $valor = $this->attributes['paypal_client_secret'] ?? null;
        if (is_string($valor) && trim($valor) !== '') {
            return true;
        }

        $envSecret = trim((string) config('services.paypal.client_secret', ''));

        return $envSecret !== '';
    }

    public function tienePaypalClientSecretEnBd(): bool
    {
        $valor = $this->attributes['paypal_client_secret'] ?? null;

        return is_string($valor) && trim($valor) !== '';
    }

    public function obtenerPaypalClientSecretDescifrado(): ?string
    {
        $valor = $this->attributes['paypal_client_secret'] ?? null;
        if (is_string($valor) && trim($valor) !== '') {
            try {
                return Crypt::decryptString($valor);
            } catch (\Throwable $e) {
                Log::warning('No se pudo descifrar paypal_client_secret en ConfiguracionSitio: '.get_class($e));

                return null;
            }
        }

        $envSecret = trim((string) config('services.paypal.client_secret', ''));

        return $envSecret !== '' ? $envSecret : null;
    }

    public static function cifrarPaypalClientSecret(?string $textoPlano): ?string
    {
        $limpio = is_string($textoPlano) ? trim($textoPlano) : '';

        return $limpio !== '' ? Crypt::encryptString($limpio) : null;
    }

    public function paypalClientIdEfectivo(): ?string
    {
        $bd = trim((string) ($this->attributes['paypal_client_id'] ?? ''));
        if ($bd !== '') {
            return $bd;
        }

        $env = trim((string) config('services.paypal.client_id', ''));

        return $env !== '' ? $env : null;
    }

    public function paypalModoEfectivo(): string
    {
        $modo = strtolower(trim((string) ($this->attributes['paypal_modo'] ?? config('services.paypal.mode', 'sandbox'))));

        return $modo === 'live' ? 'live' : 'sandbox';
    }

    public function paypalMonedaEfectiva(): string
    {
        $moneda = strtoupper(trim((string) ($this->attributes['paypal_moneda'] ?? config('services.paypal.currency', 'USD'))));

        return in_array($moneda, ['USD', 'EUR', 'MXN', 'COP', 'ARS', 'CLP', 'PEN', 'BRL', 'GBP'], true) ? $moneda : 'USD';
    }

    public function paypalOperativo(): bool
    {
        $attrs = $this->getAttributes();
        $habilitado = array_key_exists('paypal_habilitado', $attrs) ? (bool) $attrs['paypal_habilitado'] : false;

        return $habilitado
            && $this->paypalClientIdEfectivo() !== null
            && $this->obtenerPaypalClientSecretDescifrado() !== null;
    }

    public function donacionesHabilitadas(): bool
    {
        $attrs = $this->getAttributes();

        return array_key_exists('donaciones_habilitadas', $attrs) ? (bool) $attrs['donaciones_habilitadas'] : true;
    }

    /**
     * @return list<float>
     */
    public function montosDonacionSugeridos(): array
    {
        $raw = $this->donaciones_montos_json ?? [5, 10, 25, 50];
        if (! is_array($raw)) {
            $raw = [5, 10, 25, 50];
        }

        $limpios = [];
        foreach ($raw as $m) {
            if (is_numeric($m) && (float) $m >= 1 && (float) $m <= 10000) {
                $limpios[] = round((float) $m, 2);
            }
        }

        return $limpios !== [] ? array_slice(array_values(array_unique($limpios)), 0, 8) : [5.0, 10.0, 25.0, 50.0];
    }

    private function resolverUrlArchivo(?string $ruta): ?string
    {
        $limpia = preg_replace('/[\x00-\x1F\x7F]+/', '', trim((string) ($ruta ?? ''))) ?? '';
        if ($limpia === '' || str_starts_with($limpia, '//') || str_starts_with($limpia, '/\\')) {
            return null;
        }

        $min = strtolower($limpia);
        if (str_starts_with($min, 'http://') || str_starts_with($min, 'https://') || str_starts_with($limpia, '/')) {
            return $limpia;
        }

        return Storage::disk('public')->url($limpia);
    }
}
