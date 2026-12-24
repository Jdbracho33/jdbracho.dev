<?php

namespace App\Services;

use App\Models\ConfiguracionSitio;
use App\Models\Pago;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente HTTP nativo para PayPal REST API v2 (Checkout Orders / Capture).
 * Compatible con pagos mediante Cuenta PayPal y Tarjetas de Crédito/Débito (PCI-DSS vía PayPal JS SDK).
 */
class ServicioPaypal
{
    public function baseUrl(?ConfiguracionSitio $config = null): string
    {
        $config ??= ConfiguracionSitio::obtener();

        return $config->paypalModoEfectivo() === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public function obtenerAccessToken(?ConfiguracionSitio $config = null, bool $forzarRenovacion = false): string
    {
        $config ??= ConfiguracionSitio::obtener();
        $clientId = $config->paypalClientIdEfectivo();
        $clientSecret = $config->obtenerPaypalClientSecretDescifrado();

        if ($clientId === null || $clientSecret === null) {
            throw new RuntimeException('Las credenciales de PayPal (Client ID y Client Secret) no están configuradas.');
        }

        $modo = $config->paypalModoEfectivo();
        $claveCache = 'paypal_access_token_'.hash('sha256', "{$modo}:{$clientId}");

        if (! $forzarRenovacion) {
            $tokenCache = Cache::get($claveCache);
            if (is_string($tokenCache) && $tokenCache !== '') {
                return $tokenCache;
            }
        }

        $respuesta = Http::asForm()
            ->withBasicAuth($clientId, $clientSecret)
            ->timeout(20)
            ->acceptJson()
            ->post($this->baseUrl($config).'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (! $respuesta->successful()) {
            $detalle = (string) ($respuesta->json('error_description') ?: $respuesta->json('error') ?: 'Error HTTP '.$respuesta->status());
            throw new RuntimeException("No se pudo autenticar con PayPal: {$detalle}");
        }

        $token = (string) $respuesta->json('access_token', '');
        $expiresIn = (int) $respuesta->json('expires_in', 3600);

        if ($token === '') {
            throw new RuntimeException('PayPal no devolvió un token de acceso válido.');
        }

        Cache::put($claveCache, $token, max(60, $expiresIn - 120));

        return $token;
    }

    /**
     * Crea una orden v2 con intento CAPTURE en PayPal.
     *
     * @return array{id: string, status: string, raw: array<string, mixed>}
     */
    public function crearOrden(Pago $pago, string $descripcion, ?ConfiguracionSitio $config = null): array
    {
        $config ??= ConfiguracionSitio::obtener();
        $token = $this->obtenerAccessToken($config);
        $moneda = strtoupper($pago->moneda ?: $config->paypalMonedaEfectiva());
        $valor = number_format((float) $pago->monto, 2, '.', '');

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $pago->referencia_local,
                    'custom_id' => $pago->referencia_local,
                    'description' => mb_substr($descripcion, 0, 127),
                    'amount' => [
                        'currency_code' => $moneda,
                        'value' => $valor,
                    ],
                ],
            ],
            'application_context' => [
                'brand_name' => mb_substr($config->nombre_marca ?: 'Plataforma', 0, 127),
                'landing_page' => 'BILLING',
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
            ],
        ];

        $respuesta = Http::withToken($token)
            ->timeout(20)
            ->acceptJson()
            ->post($this->baseUrl($config).'/v2/checkout/orders', $payload);

        if (! $respuesta->successful()) {
            $detalle = (string) ($respuesta->json('message') ?: 'Error HTTP '.$respuesta->status());
            throw new RuntimeException("PayPal rechazó la creación de la orden: {$detalle}");
        }

        $json = $respuesta->json();
        $orderId = (string) ($json['id'] ?? '');
        if ($orderId === '') {
            throw new RuntimeException('PayPal no devolvió un ID de orden válido.');
        }

        return [
            'id' => $orderId,
            'status' => (string) ($json['status'] ?? 'CREATED'),
            'raw' => [
                'id' => $orderId,
                'status' => $json['status'] ?? null,
                'create_time' => $json['create_time'] ?? null,
            ],
        ];
    }

    /**
     * Captura el pago de una orden previamente aprobada por el usuario en PayPal o con tarjeta.
     *
     * @return array{status: string, capture_id: ?string, monto: ?float, moneda: ?string, metodo_pago: string, pagador_correo: ?string, pagador_nombre: ?string, resumen: array<string, mixed>}
     */
    public function capturarOrden(string $orderId, ?ConfiguracionSitio $config = null): array
    {
        $config ??= ConfiguracionSitio::obtener();
        $token = $this->obtenerAccessToken($config);
        $orderIdLimpio = preg_replace('/[^A-Za-z0-9_-]/', '', trim($orderId)) ?? '';
        if ($orderIdLimpio === '') {
            throw new RuntimeException('Identificador de orden PayPal inválido.');
        }

        $respuesta = Http::withToken($token)
            ->timeout(20)
            ->acceptJson()
            ->withBody('{}', 'application/json')
            ->post($this->baseUrl($config)."/v2/checkout/orders/{$orderIdLimpio}/capture");

        if (! $respuesta->successful()) {
            $detalle = (string) ($respuesta->json('message') ?: 'Error HTTP '.$respuesta->status());
            throw new RuntimeException("PayPal no pudo capturar el pago: {$detalle}");
        }

        $json = $respuesta->json();
        $capture = $json['purchase_units'][0]['payments']['captures'][0] ?? [];
        $paymentSource = is_array($json['payment_source'] ?? null) ? $json['payment_source'] : [];

        $metodo = 'paypal';
        if (isset($paymentSource['card'])) {
            $metodo = 'card';
        } elseif (isset($paymentSource['venmo'])) {
            $metodo = 'venmo';
        } elseif (isset($paymentSource['paylater'])) {
            $metodo = 'paylater';
        }

        $nombreCompleto = trim(
            (string) ($json['payer']['name']['given_name'] ?? '').' '.(string) ($json['payer']['name']['surname'] ?? '')
        );

        // Guardar únicamente metadatos seguros (nunca datos sensibles de tarjeta)
        $resumenTarjeta = null;
        if (isset($paymentSource['card']) && is_array($paymentSource['card'])) {
            $resumenTarjeta = [
                'brand' => $paymentSource['card']['brand'] ?? null,
                'last_digits' => $paymentSource['card']['last_digits'] ?? null,
                'type' => $paymentSource['card']['type'] ?? null,
            ];
        }

        return [
            'status' => strtoupper((string) ($json['status'] ?? $capture['status'] ?? '')),
            'capture_id' => isset($capture['id']) ? (string) $capture['id'] : null,
            'monto' => isset($capture['amount']['value']) ? (float) $capture['amount']['value'] : null,
            'moneda' => isset($capture['amount']['currency_code']) ? strtoupper((string) $capture['amount']['currency_code']) : null,
            'metodo_pago' => $metodo,
            'pagador_correo' => isset($json['payer']['email_address']) ? (string) $json['payer']['email_address'] : null,
            'pagador_nombre' => $nombreCompleto !== '' ? $nombreCompleto : null,
            'resumen' => [
                'order_id' => $json['id'] ?? $orderIdLimpio,
                'status' => $json['status'] ?? null,
                'capture_id' => $capture['id'] ?? null,
                'capture_status' => $capture['status'] ?? null,
                'metodo' => $metodo,
                'card' => $resumenTarjeta,
                'update_time' => $capture['update_time'] ?? ($json['update_time'] ?? null),
            ],
        ];
    }

    /**
     * Prueba la conectividad y validez de las credenciales PayPal configuradas.
     *
     * @return array{ok: bool, mensaje: string}
     */
    public function probarConexion(?ConfiguracionSitio $config = null): array
    {
        $config ??= ConfiguracionSitio::obtener();
        $modo = strtoupper($config->paypalModoEfectivo());

        try {
            $this->obtenerAccessToken($config, true);

            return [
                'ok' => true,
                'mensaje' => "Conexión exitosa con PayPal API ({$modo}). Tus credenciales son válidas.",
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'mensaje' => $e->getMessage(),
            ];
        }
    }
}
