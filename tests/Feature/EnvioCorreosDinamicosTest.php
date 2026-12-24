<?php

namespace Tests\Feature;

use App\Mail\BienvenidaUsuarioMail;
use App\Mail\NotificacionCertificadoEmitidoMail;
use App\Mail\NotificacionLicenciaAprobadaMail;
use App\Mail\NuevaSolicitudLicenciaAdminMail;
use App\Mail\RestablecerContrasenaMail;
use App\Mail\VerificarCorreoMail;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Programa;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnvioCorreosDinamicosTest extends TestCase
{
    use RefreshDatabase;

    private function configurarSmtpEnBd(array $overrides = []): ConfiguracionSitio
    {
        $config = ConfiguracionSitio::obtener();
        $config->update(array_merge([
            'mail_driver' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_puerto' => 587,
            'mail_esquema' => 'tls',
            'mail_usuario' => 'cuentaprueba@gmail.com',
            'mail_password' => ConfiguracionSitio::cifrarPasswordSmtp('abcd efgh ijkl mnop'),
            'mail_remitente_correo' => null,
            'mail_remitente_nombre' => 'Plataforma Test',
        ], $overrides));

        return $config->fresh();
    }

    public function test_obtener_remitente_usa_mail_usuario_cuando_remitente_esta_vacio_en_smtp(): void
    {
        Config::set('mail.from.address', 'hello@example.com');
        $config = $this->configurarSmtpEnBd();

        $remitente = ServicioCorreoPlataforma::obtenerRemitente($config);
        $this->assertSame('cuentaprueba@gmail.com', $remitente->address);
        $this->assertSame('Plataforma Test', $remitente->name);
    }

    public function test_despachar_aplica_smtp_dinamico_y_no_congela_mailer_log_en_cola(): void
    {
        $refSnapshot = new \ReflectionProperty(ServicioCorreoPlataforma::class, 'configOriginalEnv');
        $snapshotPrevio = $refSnapshot->getValue();
        $refSnapshot->setValue(null, null);

        $queueOriginal = Config::get('queue.default');
        $mailOriginal = Config::get('mail.default');

        try {
            Config::set('mail.default', 'log');
            Config::set('queue.default', 'database');

            $config = $this->configurarSmtpEnBd();
            $usuario = Usuario::query()->create([
                'nombre' => 'Usuario Correo',
                'email' => 'usuario-correo@ejemplo.test',
                'password' => 'password123',
                'activo' => true,
            ]);

            $curso = Curso::query()->create([
                'titulo' => 'Curso Correo',
                'slug' => 'curso-correo-test',
                'subtitulo' => 'Sub',
            ]);
            $cert = Certificado::query()->create([
                'usuario_id' => $usuario->id,
                'curso_id' => $curso->id,
                'codigo_verificacion' => (string) Str::uuid(),
                'emitido_en' => now(),
            ]);
            $prog = Programa::query()->create([
                'nombre' => 'Programa Correo',
                'slug' => 'programa-correo-test',
                'resumen' => 'Resumen del programa de prueba',
            ]);
            $sol = SolicitudLicencia::query()->create([
                'programa_id' => $prog->id,
                'usuario_id' => $usuario->id,
                'nombre' => 'Solicitante',
                'correo' => 'solicitante@ejemplo.test',
                'whatsapp' => '+584120000000',
                'plan_solicitado' => 'Pro',
            ]);

            $mailables = [
                new RestablecerContrasenaMail($usuario, 'tok123'),
                new VerificarCorreoMail($usuario, 'https://ejemplo.test/verificar'),
                new BienvenidaUsuarioMail($usuario, 'Estudiante'),
                new NotificacionCertificadoEmitidoMail($cert),
                new NotificacionLicenciaAprobadaMail($sol, true),
                new NuevaSolicitudLicenciaAdminMail($sol),
            ];

            // Forzar mail.default='log' justo antes de cada despacho para simular petición HTTP fresca
            foreach ($mailables as $mailable) {
                Config::set('mail.default', 'log');
                ServicioCorreoPlataforma::despachar($usuario->email, $mailable, false, $config);
                $this->assertSame('smtp', Config::get('mail.default'));
            }

            $jobs = DB::table('jobs')->get();
            $this->assertCount(count($mailables), $jobs);

            foreach ($jobs as $job) {
                $payload = json_decode($job->payload, true);
                $raw = (string) $payload['data']['command'];
                $serializado = str_starts_with($raw, 'O:') ? $raw : Crypt::decryptString($raw);
                $comando = unserialize($serializado);
                // El job en cola debe ir con mailer dinámico (null -> resuelto en worker como smtp) o 'smtp' explícito, nunca 'log'
                $this->assertContains($comando->mailable->mailer ?? null, [null, 'smtp']);
            }
        } finally {
            Config::set('queue.default', $queueOriginal);
            Config::set('mail.default', $mailOriginal);
            $refSnapshot->setValue(null, $snapshotPrevio);
        }
    }

    public function test_despachar_limpia_mailer_previo_y_funciona_con_mail_fake(): void
    {
        Mail::fake();

        $usuario = Usuario::query()->create([
            'nombre' => 'Fake Mail',
            'email' => 'fake-mail@ejemplo.test',
            'password' => 'password123',
            'activo' => true,
        ]);

        $mailable = new RestablecerContrasenaMail($usuario, 'token-abc');
        $mailable->mailer = 'log';

        ServicioCorreoPlataforma::despachar($usuario->email, $mailable);

        // El mailer 'log' previo fue reemplazado por el mailer activo actual ('array' en Mail::fake)
        $this->assertSame('array', $mailable->mailer);
        Mail::assertQueued(RestablecerContrasenaMail::class, fn ($m) => $m->hasTo('fake-mail@ejemplo.test'));
    }

    public function test_envio_real_por_brevo_api_https_usa_api_key_cifrada(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<brevo-123>'], 201),
        ]);

        $mailOriginal = Config::get('mail.default');
        try {
            $config = ConfiguracionSitio::obtener();
            $config->update([
                'mail_driver' => 'brevo_api',
                'mail_remitente_correo' => 'jdbracho33@gmail.com',
                'mail_remitente_nombre' => 'Plataforma Render',
                'mail_password' => ConfiguracionSitio::cifrarPasswordSmtp('xkeysib-prueba-123'),
            ]);
            ConfiguracionSitio::limpiarCache();
            $config = $config->fresh();

            $this->assertSame('brevo_api', ServicioCorreoPlataforma::driverEfectivo($config));

            $usuario = Usuario::query()->create([
                'nombre' => 'Destino Brevo',
                'email' => 'destino-brevo@ejemplo.test',
                'password' => 'password123',
                'activo' => true,
            ]);

            Config::set('mail.default', 'log');
            ServicioCorreoPlataforma::despachar(
                $usuario->email,
                new RestablecerContrasenaMail($usuario, 'tok-brevo'),
                true,
                $config
            );

            $this->assertSame('brevo_api', Config::get('mail.default'));
            Http::assertSent(function ($request) {
                return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                    && $request->hasHeader('api-key', 'xkeysib-prueba-123')
                    && data_get($request->data(), 'sender.email') === 'jdbracho33@gmail.com'
                    && data_get($request->data(), 'to.0.email') === 'destino-brevo@ejemplo.test'
                    && is_string(data_get($request->data(), 'subject'))
                    && data_get($request->data(), 'htmlContent') !== '';
            });
        } finally {
            Config::set('mail.default', $mailOriginal);
        }
    }

    public function test_envio_real_por_resend_api_https_usa_api_key_cifrada(): void
    {
        Http::fake([
            'https://api.resend.com/emails' => Http::response(['id' => 'resend-123'], 200),
        ]);

        $mailOriginal = Config::get('mail.default');
        try {
            $config = ConfiguracionSitio::obtener();
            $config->update([
                'mail_driver' => 'resend_api',
                'mail_remitente_correo' => 'onboarding@resend.dev',
                'mail_remitente_nombre' => 'Plataforma Render',
                'mail_password' => ConfiguracionSitio::cifrarPasswordSmtp('re_prueba_123'),
            ]);
            ConfiguracionSitio::limpiarCache();
            $config = $config->fresh();

            $this->assertSame('resend_api', ServicioCorreoPlataforma::driverEfectivo($config));

            $usuario = Usuario::query()->create([
                'nombre' => 'Destino Resend',
                'email' => 'destino-resend@ejemplo.test',
                'password' => 'password123',
                'activo' => true,
            ]);

            Config::set('mail.default', 'log');
            ServicioCorreoPlataforma::despachar(
                $usuario->email,
                new RestablecerContrasenaMail($usuario, 'tok-resend'),
                true,
                $config
            );

            $this->assertSame('resend_api', Config::get('mail.default'));
            Http::assertSent(function ($request) {
                return $request->url() === 'https://api.resend.com/emails'
                    && $request->hasHeader('Authorization', 'Bearer re_prueba_123')
                    && str_contains((string) data_get($request->data(), 'from'), 'onboarding@resend.dev')
                    && data_get($request->data(), 'to.0') === 'destino-resend@ejemplo.test'
                    && is_string(data_get($request->data(), 'subject'))
                    && data_get($request->data(), 'html') !== '';
            });
        } finally {
            Config::set('mail.default', $mailOriginal);
        }
    }

    public function test_envio_real_por_gmail_script_https_valida_url_y_envia_token_en_json(): void
    {
        $urlScript = 'https://script.google.com/macros/s/AKfycbx1234567890abcdefghij1234567890/exec';
        Http::fake([
            $urlScript => Http::response(['ok' => true], 200),
        ]);

        $this->assertNull(ServicioCorreoPlataforma::normalizarUrlGoogleScript('http://localhost/evil'));
        $this->assertNull(ServicioCorreoPlataforma::normalizarUrlGoogleScript('https://evil.example/macros/s/abc/exec'));
        $this->assertSame($urlScript, ServicioCorreoPlataforma::normalizarUrlGoogleScript($urlScript));

        $mailOriginal = Config::get('mail.default');
        try {
            $config = ConfiguracionSitio::obtener();
            $config->update([
                'mail_driver' => 'gmail_script',
                'mail_usuario' => $urlScript,
                'mail_remitente_correo' => 'jdbracho33@gmail.com',
                'mail_remitente_nombre' => 'Plataforma Gmail',
                'mail_password' => ConfiguracionSitio::cifrarPasswordSmtp('token-secreto-abc'),
            ]);
            ConfiguracionSitio::limpiarCache();
            $config = $config->fresh();

            $this->assertSame('gmail_script', ServicioCorreoPlataforma::driverEfectivo($config));

            $usuario = Usuario::query()->create([
                'nombre' => 'Destino Script',
                'email' => 'destino-script@ejemplo.test',
                'password' => 'password123',
                'activo' => true,
            ]);

            Config::set('mail.default', 'log');
            ServicioCorreoPlataforma::despachar(
                $usuario->email,
                new RestablecerContrasenaMail($usuario, 'tok-script'),
                true,
                $config
            );

            $this->assertSame('gmail_script', Config::get('mail.default'));
            Http::assertSent(function ($request) use ($urlScript) {
                return $request->url() === $urlScript
                    && data_get($request->data(), 'token') === 'token-secreto-abc'
                    && data_get($request->data(), 'to') === 'destino-script@ejemplo.test'
                    && data_get($request->data(), 'senderName') === 'Plataforma Gmail'
                    && is_string(data_get($request->data(), 'subject'))
                    && data_get($request->data(), 'htmlBody') !== '';
            });
        } finally {
            Config::set('mail.default', $mailOriginal);
        }
    }
}
