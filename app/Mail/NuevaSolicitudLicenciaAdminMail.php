<?php

namespace App\Mail;

use App\Models\ConfiguracionSitio;
use App\Models\SolicitudLicencia;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NuevaSolicitudLicenciaAdminMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly SolicitudLicencia $solicitud
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);
        $this->solicitud->loadMissing('programa');
        $programa = trim((string) preg_replace('/[\r\n]+/', ' ', $this->solicitud->programa?->nombre ?? 'Software'));
        $nombreSol = trim((string) preg_replace('/[\r\n]+/', ' ', $this->solicitud->nombre));

        $replyTo = filter_var($this->solicitud->correo, FILTER_VALIDATE_EMAIL)
            ? [new Address($this->solicitud->correo, $nombreSol)]
            : ServicioCorreoPlataforma::obtenerResponderA($config);

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: $replyTo,
            subject: "Nueva solicitud de licencia · {$programa}",
        );
    }

    public function content(): Content
    {
        $this->solicitud->loadMissing('programa');

        return new Content(
            view: 'emails.nueva-solicitud-licencia-admin',
            with: [
                'config' => ConfiguracionSitio::obtener(),
                'solicitud' => $this->solicitud,
            ],
        );
    }
}
