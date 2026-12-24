<?php

namespace App\Mail;

use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificacionCertificadoEmitidoMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly Certificado $certificado
    ) {}

    public function envelope(): Envelope
    {
        $config = ConfiguracionSitio::obtener();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);
        $this->certificado->loadMissing(['curso']);
        $tituloCurso = $this->certificado->curso?->titulo ?? 'tu curso';

        return new Envelope(
            from: ServicioCorreoPlataforma::obtenerRemitente($config),
            replyTo: ServicioCorreoPlataforma::obtenerResponderA($config),
            subject: "¡Certificado emitido! · {$tituloCurso}",
        );
    }

    public function content(): Content
    {
        $this->certificado->loadMissing(['usuario', 'curso']);

        return new Content(
            view: 'emails.certificado-emitido',
            with: [
                'config' => ConfiguracionSitio::obtener(),
                'certificado' => $this->certificado,
                'urlVerificacion' => route('certificados.verificar', ['codigo' => $this->certificado->codigo_verificacion]),
                'urlPdf' => route('certificados.pdf', ['codigo' => $this->certificado->codigo_verificacion]),
            ],
        );
    }
}
