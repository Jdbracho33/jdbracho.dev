<?php

namespace App\Mail;

use App\Models\ConfiguracionSitio;
use App\Services\ServicioCorreoPlataforma;
use App\Services\ServicioSanitizadorHtml;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Admite envío síncrono (Mail::send) o encolado (Mail::queue) según el invocador.
 * Las propiedades $tries y $backoff aplican cuando se encola mediante Mail::queue().
 */
class ComunicadoPlataformaMail extends Mailable
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(
        public readonly string $asuntoPersonalizado,
        public readonly string $cuerpoMarkdown,
        public readonly string $nombreDestinatario,
        public readonly string $correoDestinatario,
        public readonly ?string $ctaTexto = null,
        public readonly ?string $ctaUrl = null
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);

        $asunto = trim((string) preg_replace('/[\r\n]+/', ' ', $this->reemplazarVariables($this->asuntoPersonalizado, $config)));

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: $asunto,
        );
    }

    public function content(): Content
    {
        $config = ConfiguracionSitio::obtener();
        $sanitizador = app(ServicioSanitizadorHtml::class);

        $markdownPersonalizado = $this->reemplazarVariables($this->cuerpoMarkdown, $config);
        $htmlContenido = $sanitizador->markdownSeguro($markdownPersonalizado);

        $urlCtaFinal = null;
        $ctaTrim = $this->ctaUrl !== null ? trim($this->ctaUrl) : '';
        if ($ctaTrim !== '' && ! str_starts_with($ctaTrim, '#') && ServicioSanitizadorHtml::esUrlHttpORelativa($ctaTrim, true)) {
            $urlCtaFinal = str_starts_with($ctaTrim, '/') ? url($ctaTrim) : $ctaTrim;
        }

        return new Content(
            view: 'emails.comunicado-plataforma',
            with: [
                'config' => $config,
                'asunto' => $this->reemplazarVariables($this->asuntoPersonalizado, $config),
                'nombreDestinatario' => $this->nombreDestinatario,
                'htmlContenido' => $htmlContenido,
                'ctaTexto' => $this->ctaTexto ? trim($this->ctaTexto) : null,
                'ctaUrl' => $urlCtaFinal,
            ],
        );
    }

    private function reemplazarVariables(string $texto, ConfiguracionSitio $config): string
    {
        return strtr($texto, [
            '{nombre}' => $this->nombreDestinatario,
            '{email}' => $this->correoDestinatario,
            '{marca}' => (string) $config->nombre_marca,
        ]);
    }
}
