<?php

namespace App\Services;

use App\Models\ConfiguracionSitio;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sincroniza la tasa referencial USD/Bs. desde una API externa de tasa BCV configurable.
 * Incluye protección anti-SSRF y extracción flexible para múltiples formatos JSON.
 */
class ServicioTasaBcv
{
    public const INTERVALOS_PERMITIDOS = [15, 30, 60, 180, 360, 720, 1440];

    public static function esUrlApiPermitida(string $url): bool
    {
        $limpia = trim($url);
        if ($limpia === '' || filter_var($limpia, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $partes = parse_url($limpia);
        $esquema = strtolower((string) ($partes['scheme'] ?? ''));
        $host = strtolower(trim((string) ($partes['host'] ?? ''), '[]'));

        if ($host === '') {
            return false;
        }

        if (app()->environment('production')) {
            if ($esquema !== 'https') {
                return false;
            }
        } elseif (! in_array($esquema, ['http', 'https'], true)) {
            return false;
        }

        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        $ips = [];
        $registros = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($registros)) {
            foreach ($registros as $registro) {
                $ip = $registro['ip'] ?? $registro['ipv6'] ?? null;
                if (is_string($ip) && $ip !== '') {
                    $ips[] = $ip;
                }
            }
        }

        if ($ips === []) {
            $ipsV4 = @gethostbynamel($host);
            if (is_array($ipsV4)) {
                $ips = $ipsV4;
            }
        }

        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    public function extraerTasaDePayload(mixed $payload, ?string $rutaJson = null): ?float
    {
        if (! is_array($payload)) {
            return null;
        }

        $ruta = trim((string) ($rutaJson ?? ''));
        if ($ruta !== '') {
            return $this->normalizarNumero(Arr::get($payload, $ruta));
        }

        // Rutas frecuentes en APIs de tasa BCV (dolarapi, pydolarve, exchangerate, etc.)
        $rutasCandidatas = [
            'promedio',
            'precio',
            'price',
            'tasa',
            'rate',
            'valor',
            'bcv',
            'monitors.bcv.price',
            'monitors.bcv.promedio',
            'usd.bcv',
            'rates.VES',
            'conversion_rates.VES',
            'data.promedio',
            'data.precio',
            'data.price',
            'data.tasa',
            'data.bcv',
            'current.usd',
        ];

        foreach ($rutasCandidatas as $candidata) {
            $valor = Arr::get($payload, $candidata);
            $numero = $this->normalizarNumero($valor);
            if ($numero !== null) {
                return $numero;
            }
        }

        // Formato lista (ej. https://ve.dolarapi.com/v1/dolares)
        if (array_is_list($payload)) {
            foreach ($payload as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $fuente = strtolower((string) ($item['fuente'] ?? ''));
                $nombre = strtolower((string) ($item['nombre'] ?? ''));
                if ($fuente === 'oficial' || str_contains($nombre, 'oficial') || str_contains($nombre, 'bcv')) {
                    foreach (['promedio', 'precio', 'price', 'tasa', 'valor'] as $campo) {
                        $numero = $this->normalizarNumero($item[$campo] ?? null);
                        if ($numero !== null) {
                            return $numero;
                        }
                    }
                }
            }
        }

        return null;
    }

    /**
     * Consulta la API configurada y actualiza tasa_referencia_bs en ConfiguracionSitio.
     *
     * @return array{ok: bool, tasa?: float, mensaje: string, omitida?: bool}
     */
    public function sincronizar(
        ?ConfiguracionSitio $config = null,
        bool $forzar = false,
        ?string $urlOverride = null,
        ?string $rutaOverride = null,
        ?string $tokenOverride = null
    ): array {
        $config ??= ConfiguracionSitio::obtener();
        $url = trim((string) ($urlOverride ?? $config->bcv_api_url ?? ''));
        $rutaJson = trim((string) ($rutaOverride ?? $config->bcv_api_ruta_json ?? ''));
        $token = $tokenOverride !== null
            ? (trim($tokenOverride) !== '' ? trim($tokenOverride) : null)
            : $config->obtenerBcvApiTokenDescifrado();

        if (! $forzar && ! $config->bcv_auto_habilitado) {
            return ['ok' => true, 'omitida' => true, 'mensaje' => 'Actualización automática BCV deshabilitada.'];
        }

        if ($url === '') {
            $mensaje = 'No hay URL de API BCV configurada.';
            $this->registrarEstado($config, $mensaje);

            return ['ok' => false, 'mensaje' => $mensaje];
        }

        if (! self::esUrlApiPermitida($url)) {
            $mensaje = 'La URL de la API BCV no está permitida por seguridad (use HTTPS público válido).';
            $this->registrarEstado($config, $mensaje);

            return ['ok' => false, 'mensaje' => $mensaje];
        }

        if (! $forzar && $config->bcv_ultima_actualizacion_en !== null) {
            $intervalo = max(15, (int) ($config->bcv_intervalo_minutos ?: 60));
            $proxima = $config->bcv_ultima_actualizacion_en->copy()->addMinutes($intervalo);
            if (now()->lt($proxima)) {
                return ['ok' => true, 'omitida' => true, 'mensaje' => 'Aún no corresponde actualizar según el intervalo configurado.'];
            }
        }

        try {
            $cliente = Http::timeout(12)
                ->acceptJson()
                ->withOptions(['allow_redirects' => false]);

            if ($token !== null) {
                $cliente = $cliente->withToken($token);
            }

            $respuesta = $cliente->get($url);

            if (! $respuesta->successful()) {
                $mensaje = 'La API respondió con estado HTTP '.$respuesta->status().'.';
                $this->registrarEstado($config, $mensaje);

                return ['ok' => false, 'mensaje' => $mensaje];
            }

            $payload = $respuesta->json();
            $tasa = $this->extraerTasaDePayload($payload, $rutaJson !== '' ? $rutaJson : null);

            if ($tasa === null) {
                $mensaje = $rutaJson !== ''
                    ? "No se encontró un valor numérico válido en la ruta JSON '{$rutaJson}'."
                    : 'No se pudo detectar automáticamente la tasa en la respuesta JSON. Indica la ruta JSON exacta (ej. promedio o monitors.bcv.price).';
                $this->registrarEstado($config, $mensaje);

                return ['ok' => false, 'mensaje' => $mensaje];
            }

            $tasaFormateada = round($tasa, 4);
            $mensaje = 'Actualizado correctamente: Bs. '.number_format($tasaFormateada, 4, ',', '.');

            $config->update([
                'tasa_referencia_bs' => $tasaFormateada,
                'bcv_ultima_actualizacion_en' => now(),
                'bcv_ultimo_estado' => mb_substr($mensaje, 0, 250),
            ]);

            ServicioAuditoria::registrar(
                'configuracion.tasa_bcv_actualizada',
                "Actualizó la tasa referencial BCV vía API a Bs. {$tasaFormateada}.",
                ConfiguracionSitio::class,
                $config->id,
                ['tasa_bs' => $tasaFormateada]
            );

            return [
                'ok' => true,
                'tasa' => $tasaFormateada,
                'mensaje' => $mensaje,
            ];
        } catch (\Throwable $e) {
            Log::warning('Error al sincronizar tasa BCV desde API externa.', [
                'error' => $e->getMessage(),
            ]);
            $mensaje = 'No se pudo conectar con la API BCV: '.mb_substr($e->getMessage(), 0, 180);
            $this->registrarEstado($config, $mensaje);

            return ['ok' => false, 'mensaje' => $mensaje];
        }
    }

    private function registrarEstado(ConfiguracionSitio $config, string $mensaje): void
    {
        if ($config->exists) {
            $config->update([
                'bcv_ultimo_estado' => mb_substr($mensaje, 0, 250),
            ]);
        }
    }

    private function normalizarNumero(mixed $valor): ?float
    {
        if (is_int($valor) || is_float($valor)) {
            $num = (float) $valor;

            return ($num > 0 && $num < 99999999) ? $num : null;
        }

        if (! is_string($valor)) {
            return null;
        }

        $limpio = trim($valor);
        $limpio = str_replace(['Bs.', 'Bs', '$', 'USD', ' '], '', $limpio);
        if (str_contains($limpio, ',') && str_contains($limpio, '.')) {
            if (strrpos($limpio, ',') > strrpos($limpio, '.')) {
                $limpio = str_replace('.', '', $limpio);
                $limpio = str_replace(',', '.', $limpio);
            } else {
                $limpio = str_replace(',', '', $limpio);
            }
        } elseif (str_contains($limpio, ',')) {
            $limpio = str_replace(',', '.', $limpio);
        }

        if (! is_numeric($limpio)) {
            return null;
        }

        $num = (float) $limpio;

        return ($num > 0 && $num < 99999999) ? $num : null;
    }
}
