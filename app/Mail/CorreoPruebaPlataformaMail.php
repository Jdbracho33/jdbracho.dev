<?php

namespace App\Mail;

use App\Models\ConfiguracionSitio;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CorreoPruebaPlataformaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $nombreOperador
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: "Correo de prueba · {$config->nombre_marca}",
        );
    }

    public function content(): Content
    {
        $config = ConfiguracionSitio::obtener();

        return new Content(
            view: 'emails.correo-prueba',
            with: [
                'config' => $config,
                'nombreOperador' => $this->nombreOperador,
                'remitente' => ServicioCorreoPlataforma::obtenerRemitente($config),
            ],
        );
    }
}
