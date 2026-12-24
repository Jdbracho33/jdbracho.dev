<?php

namespace App\Mail\Transports;

use App\Services\ServicioCorreoPlataforma;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Transporte de correo vía API HTTPS (puerto 443) para entornos donde SMTP está bloqueado
 * (ej. Render Free). Soporta Google Apps Script (Gmail directo), Brevo (/v3/smtp/email)
 * y Resend (/emails) sin paquetes externos.
 */
class CorreoApiHttpTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $proveedor,
        private readonly string $apiKey,
        private readonly int $timeout = 20,
        private readonly ?string $endpointUrl = null,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $clave = trim($this->apiKey);
        if ($clave === '') {
            throw new TransportException(
                sprintf('Falta la API Key para enviar correos con %s.', strtoupper($this->proveedor))
            );
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $fromList = $email->getFrom();
        $from = $fromList[0] ?? new Address(
            (string) config('mail.from.address', 'hola@ejemplo.com'),
            (string) config('mail.from.name', config('app.name', 'Plataforma'))
        );

        $to = $email->getTo();
        $cc = $email->getCc();
        $bcc = $email->getBcc();
        $replyTo = $email->getReplyTo();
        $subject = (string) ($email->getSubject() ?? '');
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();
        $attachments = $email->getAttachments();

        if ($this->proveedor === 'brevo') {
            $payload = [
                'sender' => array_filter([
                    'email' => $from->getAddress(),
                    'name' => $from->getName() !== '' ? $from->getName() : null,
                ], static fn ($v) => $v !== null),
                'to' => array_map(
                    static fn (Address $addr): array => array_filter([
                        'email' => $addr->getAddress(),
                        'name' => $addr->getName() !== '' ? $addr->getName() : null,
                    ], static fn ($v) => $v !== null),
                    $to
                ),
                'subject' => $subject,
            ];

            if (is_string($html) && $html !== '') {
                $payload['htmlContent'] = $html;
            }
            if (is_string($text) && $text !== '') {
                $payload['textContent'] = $text;
            }
            if ($cc !== []) {
                $payload['cc'] = array_map(
                    static fn (Address $addr): array => array_filter([
                        'email' => $addr->getAddress(),
                        'name' => $addr->getName() !== '' ? $addr->getName() : null,
                    ], static fn ($v) => $v !== null),
                    $cc
                );
            }
            if ($bcc !== []) {
                $payload['bcc'] = array_map(
                    static fn (Address $addr): array => array_filter([
                        'email' => $addr->getAddress(),
                        'name' => $addr->getName() !== '' ? $addr->getName() : null,
                    ], static fn ($v) => $v !== null),
                    $bcc
                );
            }
            if ($replyTo !== []) {
                $payload['replyTo'] = array_filter([
                    'email' => $replyTo[0]->getAddress(),
                    'name' => $replyTo[0]->getName() !== '' ? $replyTo[0]->getName() : null,
                ], static fn ($v) => $v !== null);
            }
            if ($attachments !== []) {
                $payload['attachment'] = array_map(static fn ($part): array => [
                    'name' => $part->getFilename() ?: 'adjunto',
                    'content' => base64_encode($part->getBody()),
                ], $attachments);
            }

            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders(['api-key' => $clave])
                ->post('https://api.brevo.com/v3/smtp/email', $payload);
        } elseif ($this->proveedor === 'resend') {
            $fromHeader = $from->getName() !== ''
                ? sprintf('%s <%s>', $from->getName(), $from->getAddress())
                : $from->getAddress();

            $payload = [
                'from' => $fromHeader,
                'to' => array_map(static fn (Address $addr): string => $addr->getAddress(), $to),
                'subject' => $subject,
            ];

            if (is_string($html) && $html !== '') {
                $payload['html'] = $html;
            }
            if (is_string($text) && $text !== '') {
                $payload['text'] = $text;
            }
            if ($cc !== []) {
                $payload['cc'] = array_map(static fn (Address $addr): string => $addr->getAddress(), $cc);
            }
            if ($bcc !== []) {
                $payload['bcc'] = array_map(static fn (Address $addr): string => $addr->getAddress(), $bcc);
            }
            if ($replyTo !== []) {
                $payload['reply_to'] = array_map(static fn (Address $addr): string => $addr->getAddress(), $replyTo);
            }
            if ($attachments !== []) {
                $payload['attachments'] = array_map(static fn ($part): array => [
                    'filename' => $part->getFilename() ?: 'adjunto',
                    'content' => base64_encode($part->getBody()),
                ], $attachments);
            }

            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withToken($clave)
                ->post('https://api.resend.com/emails', $payload);
        } elseif ($this->proveedor === 'gmail_script') {
            $urlScript = ServicioCorreoPlataforma::normalizarUrlGoogleScript($this->endpointUrl);
            if ($urlScript === null) {
                throw new TransportException(
                    'La URL de Google Apps Script no es válida. Debe tener el formato https://script.google.com/macros/s/.../exec.'
                );
            }

            $payload = [
                'token' => $clave,
                'to' => implode(',', array_map(static fn (Address $addr): string => $addr->getAddress(), $to)),
                'subject' => $subject,
                'senderName' => $from->getName() !== '' ? $from->getName() : (string) config('app.name', 'Plataforma'),
                'htmlBody' => is_string($html) ? $html : '',
                'textBody' => is_string($text) ? $text : strip_tags((string) $html),
            ];

            if ($cc !== []) {
                $payload['cc'] = implode(',', array_map(static fn (Address $addr): string => $addr->getAddress(), $cc));
            }
            if ($bcc !== []) {
                $payload['bcc'] = implode(',', array_map(static fn (Address $addr): string => $addr->getAddress(), $bcc));
            }
            if ($replyTo !== []) {
                $payload['replyTo'] = $replyTo[0]->getAddress();
            }
            if ($attachments !== []) {
                $payload['attachments'] = array_map(static fn ($part): array => [
                    'name' => $part->getFilename() ?: 'adjunto',
                    'mimeType' => $part->getMediaType().'/'.$part->getMediaSubtype(),
                    'content' => base64_encode($part->getBody()),
                ], $attachments);
            }

            $response = Http::timeout($this->timeout)
                ->withOptions(['allow_redirects' => ['max' => 5, 'strict' => false]])
                ->acceptJson()
                ->post($urlScript, $payload);

            if (! $response->successful()) {
                throw new TransportException(
                    sprintf(
                        'Google Apps Script respondió HTTP %d: %s',
                        $response->status(),
                        Str::limit(trim($response->body()), 300)
                    )
                );
            }

            $json = $response->json();
            if (! is_array($json)) {
                if (stripos($response->body(), '<html') !== false) {
                    throw new TransportException(
                        'Google Apps Script devolvió una página HTML en lugar de JSON. Verifica que al implementar la Aplicación Web hayas elegido "Ejecutar como: Yo" y "Quién tiene acceso: Cualquier persona".'
                    );
                }

                throw new TransportException('Google Apps Script devolvió una respuesta no válida (se esperaba JSON).');
            }

            if (($json['ok'] ?? false) !== true) {
                $errorMsg = is_string($json['error'] ?? null)
                    ? $json['error']
                    : 'Clave secreta inválida o error interno en Google Apps Script.';

                throw new TransportException('Google Apps Script: '.$errorMsg);
            }

            return;
        } else {
            throw new TransportException("Proveedor API de correo no soportado: {$this->proveedor}");
        }

        if (! $response->successful()) {
            $detalle = $response->json('message')
                ?? $response->json('error.message')
                ?? Str::limit(trim($response->body()), 300);

            throw new TransportException(
                sprintf(
                    'API %s respondió HTTP %d: %s',
                    strtoupper($this->proveedor),
                    $response->status(),
                    is_string($detalle) ? $detalle : json_encode($detalle)
                )
            );
        }
    }

    public function __toString(): string
    {
        return "{$this->proveedor}_api://https";
    }
}
