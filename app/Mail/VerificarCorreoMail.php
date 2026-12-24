<?php

namespace App\Mail;

use App\Models\ConfiguracionSitio;
use App\Models\Usuario;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificarCorreoMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(
        public Usuario $usuario,
        public string $urlVerificacion
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: "Verifica tu correo electrónico · {$config->nombre_marca}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verificar-correo',
            with: [
                'config' => ConfiguracionSitio::obtener(),
                'usuario' => $this->usuario,
                'urlVerificacion' => $this->urlVerificacion,
            ],
        );
    }
}
