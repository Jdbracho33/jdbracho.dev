<?php

namespace App\Mail;

use App\Models\ConfiguracionSitio;
use App\Models\SolicitudLicencia;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificacionLicenciaAprobadaMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly SolicitudLicencia $solicitud,
        public readonly bool $accesoActivado = false
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);
        $this->solicitud->loadMissing('programa');
        $programaNombre = $this->solicitud->programa?->nombre ?? 'Software Profesional';

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: "Licencia aprobada — {$programaNombre}",
        );
    }

    public function content(): Content
    {
        $this->solicitud->loadMissing('programa');

        return new Content(
            view: 'emails.licencia-aprobada',
            with: [
                'solicitud' => $this->solicitud,
                'programa' => $this->solicitud->programa,
                'accesoActivado' => $this->accesoActivado,
                'config' => ConfiguracionSitio::obtener(),
            ],
        );
    }
}
