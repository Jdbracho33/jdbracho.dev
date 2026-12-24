<?php

namespace App\Mail;

use App\Models\ConfiguracionSitio;
use App\Models\Usuario;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BienvenidaUsuarioMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly Usuario $usuario,
        public readonly ?string $nombreRol = null
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: "Bienvenido(a) a {$config->nombre_marca}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bienvenida-usuario',
            with: [
                'config' => ConfiguracionSitio::obtener(),
                'usuario' => $this->usuario,
                'nombreRol' => $this->nombreRol,
            ],
        );
    }
}
