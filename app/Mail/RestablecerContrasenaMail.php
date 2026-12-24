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

class RestablecerContrasenaMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(
        public Usuario $usuario,
        public string $token
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: "Restablece tu contraseña · {$config->nombre_marca}",
        );
    }

    public function content(): Content
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $this->usuario->email,
        ]);

        return new Content(
            view: 'emails.restablecer-contrasena',
            with: [
                'config' => ConfiguracionSitio::obtener(),
                'usuario' => $this->usuario,
                'urlRestablecer' => $url,
                'minutosExpiracion' => (int) config('auth.passwords.users.expire', 60),
            ],
        );
    }
}
