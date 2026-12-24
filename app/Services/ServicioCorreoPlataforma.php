<?php

namespace App\Services;

use App\Models\ConfiguracionSitio;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Aplica en tiempo de ejecución la identidad de envío (From / Reply-To) y el transporte
 * de correo configurado por el Super Administrador en ConfiguracionSitio.
 */
class ServicioCorreoPlataforma
{
    /** @var array<string, mixed>|null */
    private static ?array $configOriginalEnv = null;

    private static bool $aplicando = false;

    public static function aplicarConfiguracionDinamica(?ConfiguracionSitio $config = null): void
    {
        if (self::$aplicando) {
            return;
        }

        self::$aplicando = true;
        try {
            self::aplicarConfiguracionDinamicaInterno($config);
        } finally {
            self::$aplicando = false;
        }
    }

    private static function aplicarConfiguracionDinamicaInterno(?ConfiguracionSitio $config = null): void
    {
        if (self::$configOriginalEnv === null) {
            self::$configOriginalEnv = [
                'default' => Config::get('mail.default'),
                'smtp' => Config::get('mail.mailers.smtp', []),
                'from_address' => Config::get('mail.from.address'),
                'from_name' => Config::get('mail.from.name'),
            ];
        }

        try {
            $config ??= ConfiguracionSitio::obtener();
        } catch (\Throwable $e) {
            if (! app()->runningInConsole()) {
                Log::warning('No se pudo cargar ConfiguracionSitio para configurar correo dinámico: '.$e->getMessage());
            }

            return;
        }

        $atributos = $config->getAttributes();
        $remitente = self::obtenerRemitente($config);
        Config::set('mail.from.address', $remitente->address);
        Config::set('mail.from.name', $remitente->name);

        // No sobrescribir el driver 'array' durante pruebas automatizadas
        if (app()->runningUnitTests() && Config::get('mail.default') === 'array') {
            return;
        }

        $driver = (string) ($atributos['mail_driver'] ?? 'env');
        if ($driver === 'log') {
            Config::set('mail.default', 'log');
            Mail::purge('log');

            return;
        }

        if ($driver === 'gmail_script') {
            $urlScript = self::normalizarUrlGoogleScript((string) ($atributos['mail_usuario'] ?? ''))
                ?? self::normalizarUrlGoogleScript((string) Config::get('mail.mailers.gmail_script.endpoint', ''));
            $tokenScript = $config->obtenerPasswordSmtpDescifrada();
            if ($tokenScript === null || trim($tokenScript) === '') {
                $fallbackToken = Config::get('mail.mailers.gmail_script.token');
                $tokenScript = is_string($fallbackToken) ? $fallbackToken : null;
            }

            if ($urlScript !== null && $tokenScript !== null && trim($tokenScript) !== '') {
                Config::set('mail.default', 'gmail_script');
                Config::set('mail.mailers.gmail_script.endpoint', $urlScript);
                Config::set('mail.mailers.gmail_script.token', trim($tokenScript));
                Mail::purge('gmail_script');

                return;
            }
        }

        if (in_array($driver, ['brevo_api', 'resend_api'], true)) {
            $apiKey = $config->obtenerPasswordSmtpDescifrada();
            if ($apiKey === null || trim($apiKey) === '') {
                $fallbackKey = Config::get("mail.mailers.{$driver}.api_key");
                $apiKey = is_string($fallbackKey) ? $fallbackKey : null;
            }

            if ($apiKey !== null && trim($apiKey) !== '') {
                Config::set('mail.default', $driver);
                Config::set("mail.mailers.{$driver}.api_key", trim($apiKey));
                Mail::purge($driver);

                return;
            }
        }

        $host = trim((string) ($atributos['mail_host'] ?? ''));
        if ($driver === 'smtp' && $host !== '' && self::esHostSmtpPermitido($host)) {
            $esquema = match ((string) ($atributos['mail_esquema'] ?? '')) {
                'ssl', 'smtps' => 'smtps',
                'smtp' => 'smtp',
                default => null,
            };

            Config::set('mail.default', 'smtp');
            Config::set('mail.mailers.smtp.host', $host);
            Config::set('mail.mailers.smtp.port', (int) (($atributos['mail_puerto'] ?? 587) ?: 587));
            Config::set('mail.mailers.smtp.scheme', $esquema);
            Config::set('mail.mailers.smtp.timeout', 15);
            $usuarioSmtp = trim((string) ($atributos['mail_usuario'] ?? ''));
            $passwordSmtp = $config->obtenerPasswordSmtpDescifrada();
            if ($passwordSmtp !== null && self::esHostGmail($host) && preg_match('/^[a-zA-Z]{4}(?:\s+[a-zA-Z]{4}){3}$/', trim($passwordSmtp))) {
                $passwordSmtp = preg_replace('/\s+/', '', $passwordSmtp);
            }

            Config::set('mail.mailers.smtp.username', $usuarioSmtp !== '' ? $usuarioSmtp : null);
            Config::set('mail.mailers.smtp.password', $passwordSmtp);

            Mail::purge('smtp');

            return;
        }

        // Restaurar configuración original del .env cuando driver es 'env' o no hay host SMTP válido
        if (self::$configOriginalEnv !== null) {
            Config::set('mail.default', self::$configOriginalEnv['default']);
            Config::set('mail.mailers.smtp', self::$configOriginalEnv['smtp']);
            Mail::purge('smtp');
            Mail::purge('log');
            Mail::purge('gmail_script');
            Mail::purge('brevo_api');
            Mail::purge('resend_api');
        }
    }

    /**
     * Garantiza que la configuración SMTP/From dinámica esté aplicada antes de enviar o encolar,
     * evitando que los Mailables encolados queden fijados con el driver 'log' del .env.
     */
    public static function despachar(
        string $destinatario,
        Mailable $mailable,
        bool $inmediato = false,
        ?ConfiguracionSitio $config = null
    ): void {
        self::aplicarConfiguracionDinamica($config);
        $mailable->mailer = null;

        if ($inmediato) {
            Mail::to($destinatario)->send($mailable);
        } else {
            Mail::to($destinatario)->queue($mailable);
        }
    }

    /**
     * Protege contra SSRF hacia red interna/metadata en entornos no locales ni de prueba.
     */
    public static function esHostSmtpPermitido(string $host): bool
    {
        $h = strtolower(trim($host));
        $hSinCorchetes = trim($h, '[]');

        if ($h === '' || $hSinCorchetes === '') {
            return false;
        }

        $esIpLiteral = filter_var($hSinCorchetes, FILTER_VALIDATE_IP) !== false;
        if (! $esIpLiteral && preg_match('/^[a-z0-9.-]+$/', $h) !== 1) {
            return false;
        }

        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        if ($h === 'localhost' || str_ends_with($h, '.local') || str_ends_with($h, '.internal')) {
            return false;
        }

        if ($esIpLiteral) {
            return filter_var($hSinCorchetes, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        $validarDns = static function () use ($h): bool {
            $ips = [];
            $registros = @dns_get_record($h, DNS_A | DNS_AAAA);
            if (is_array($registros)) {
                foreach ($registros as $registro) {
                    $ip = $registro['ip'] ?? $registro['ipv6'] ?? null;
                    if (is_string($ip) && $ip !== '') {
                        $ips[] = $ip;
                    }
                }
            }

            if ($ips === []) {
                $ipsV4 = @gethostbynamel($h);
                if (is_array($ipsV4)) {
                    $ips = $ipsV4;
                }
            }

            if ($ips === []) {
                return false;
            }

            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    return false;
                }
            }

            return true;
        };

        if (app()->runningUnitTests()) {
            return $validarDns();
        }

        return (bool) Cache::remember('smtp_host_permitido_'.hash('sha256', $h), now()->addMinutes(15), $validarDns);
    }

    public static function esHostGmail(string $host): bool
    {
        $h = strtolower(trim($host));

        return $h === 'smtp.gmail.com' || $h === 'smtp-relay.gmail.com';
    }

    /**
     * Valida y normaliza una URL de Aplicación Web de Google Apps Script (anti-SSRF).
     */
    public static function normalizarUrlGoogleScript(?string $valor): ?string
    {
        $limpio = trim((string) $valor);
        if ($limpio === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_-]{30,130}$/', $limpio) === 1) {
            $limpio = "https://script.google.com/macros/s/{$limpio}/exec";
        }

        if (preg_match('#^https://script\.google\.com/macros/s/[A-Za-z0-9_-]{20,130}/exec$#', $limpio) !== 1) {
            return null;
        }

        return $limpio;
    }

    public static function driverEfectivo(?ConfiguracionSitio $config = null): string
    {
        $config ??= ConfiguracionSitio::obtener();
        $atributos = $config->getAttributes();
        $driver = (string) ($atributos['mail_driver'] ?? 'env');

        if ($driver === 'log') {
            return 'log';
        }

        if ($driver === 'gmail_script') {
            $urlScript = self::normalizarUrlGoogleScript((string) ($atributos['mail_usuario'] ?? ''))
                ?? self::normalizarUrlGoogleScript((string) Config::get('mail.mailers.gmail_script.endpoint', ''));
            $tieneToken = $config->tienePasswordSmtp()
                || trim((string) Config::get('mail.mailers.gmail_script.token', '')) !== '';
            if ($urlScript !== null && $tieneToken) {
                return 'gmail_script';
            }
        }

        if (in_array($driver, ['brevo_api', 'resend_api'], true)) {
            $tieneApiKey = $config->tienePasswordSmtp()
                || trim((string) Config::get("mail.mailers.{$driver}.api_key", '')) !== '';
            if ($tieneApiKey) {
                return $driver;
            }
        }

        $host = trim((string) ($atributos['mail_host'] ?? ''));
        if ($driver === 'smtp' && $host !== '' && self::esHostSmtpPermitido($host)) {
            return 'smtp';
        }

        return (string) (self::$configOriginalEnv['default'] ?? Config::get('mail.default', 'log'));
    }

    public static function obtenerRemitente(?ConfiguracionSitio $config = null): Address
    {
        $config ??= ConfiguracionSitio::obtener();
        $atributos = $config->getAttributes();

        $correo = trim((string) ($atributos['mail_remitente_correo'] ?? ''));
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $usuarioSmtp = trim((string) ($atributos['mail_usuario'] ?? ''));
            if ((string) ($atributos['mail_driver'] ?? 'env') === 'smtp' && $usuarioSmtp !== '' && filter_var($usuarioSmtp, FILTER_VALIDATE_EMAIL)) {
                $correo = $usuarioSmtp;
            } else {
                $correo = trim((string) Config::get('mail.from.address', 'hola@ejemplo.com'));
            }
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $correo = 'hola@ejemplo.com';
        }

        $nombre = trim((string) ($atributos['mail_remitente_nombre'] ?? ''));
        if ($nombre === '') {
            $nombre = trim((string) (($atributos['nombre_marca'] ?? '') ?: Config::get('mail.from.name', 'Plataforma')));
        }

        return new Address($correo, $nombre);
    }

    /**
     * @return list<Address>
     */
    public static function obtenerResponderA(?ConfiguracionSitio $config = null): array
    {
        $config ??= ConfiguracionSitio::obtener();
        $atributos = $config->getAttributes();

        $correo = trim((string) ($atributos['mail_responder_a'] ?? ''));
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return [];
        }

        $nombre = trim((string) (($atributos['mail_remitente_nombre'] ?? '') ?: ($atributos['nombre_marca'] ?? '') ?: 'Soporte'));

        return [new Address($correo, $nombre)];
    }
}
