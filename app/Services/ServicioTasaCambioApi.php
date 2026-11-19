<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\ConfiguracionSistema;
use App\Models\TasaCambio;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ServicioTasaCambioApi
{
    /**
     * Endpoint primario: DolarApi Venezuela (Oficial BCV)
     */
    protected const URL_DOLARAPI_OFICIAL = 'https://ve.dolarapi.com/v1/dolares/oficial';

    /**
     * Endpoint primario para Euros: DolarApi Venezuela (Oficial BCV)
     */
    protected const URL_DOLARAPI_EURO_OFICIAL = 'https://ve.dolarapi.com/v1/euros/oficial';

    /**
     * Endpoint alternativo secundario 1: Listado general DolarApi
     */
    protected const URL_DOLARAPI_LISTADO = 'https://ve.dolarapi.com/v1/dolares';

    /**
     * Endpoint alternativo secundario 2: PyDolarVE
     */
    protected const URL_PYDOLARVE_BCV = 'https://pydolarve.org/api/v1/dollar?page=bcv';

    /**
     * Consultar la tasa oficial del BCV desde las APIs disponibles.
     * Retorna un arreglo asociativo normalizado con el resultado.
     *
     * @return array{exito: bool, tasa: ?float, fuente: string, fecha: string, fecha_actualizacion: ?string, mensaje: string}
     */
    public static function consultarTasaBcv(): array
    {
        // 1. Intento primario: Endpoint directo DolarApi Oficial
        try {
            $respuesta = Http::timeout(6)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'SoftwareAdministrativoMultimoneda/1.0',
                ])
                ->get(self::URL_DOLARAPI_OFICIAL);

            if ($respuesta->successful()) {
                $data = $respuesta->json();
                $promedio = (float) ($data['promedio'] ?? 0);

                if ($promedio > 0) {
                    $fechaRaw = $data['fechaActualizacion'] ?? now()->toIso8601String();
                    $fechaCarbon = Carbon::parse($fechaRaw);

                    return [
                        'exito' => true,
                        'tasa' => round($promedio, 4),
                        'fuente' => 'Banco Central de Venezuela (BCV vía DolarApi)',
                        'fecha' => $fechaCarbon->toDateString(),
                        'fecha_actualizacion' => $fechaCarbon->format('d/m/Y h:i A'),
                        'mensaje' => 'Tasa del Banco Central de Venezuela obtenida exitosamente.',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ServicioTasaCambioApi: Fallo al consultar endpoint primario DolarApi: ' . $e->getMessage());
        }

        // 2. Intento secundario: Endpoint de listado DolarApi
        try {
            $respuesta = Http::timeout(6)
                ->withHeaders(['Accept' => 'application/json'])
                ->get(self::URL_DOLARAPI_LISTADO);

            if ($respuesta->successful()) {
                $lista = $respuesta->json();
                if (is_array($lista)) {
                    foreach ($lista as $item) {
                        $fuenteItem = strtolower($item['fuente'] ?? '');
                        if ($fuenteItem === 'oficial' || str_contains($fuenteItem, 'bcv')) {
                            $promedio = (float) ($item['promedio'] ?? 0);
                            if ($promedio > 0) {
                                $fechaRaw = $item['fechaActualizacion'] ?? now()->toIso8601String();
                                $fechaCarbon = Carbon::parse($fechaRaw);

                                return [
                                    'exito' => true,
                                    'tasa' => round($promedio, 4),
                                    'fuente' => 'Banco Central de Venezuela (BCV Oficial)',
                                    'fecha' => $fechaCarbon->toDateString(),
                                    'fecha_actualizacion' => $fechaCarbon->format('d/m/Y h:i A'),
                                    'mensaje' => 'Tasa del BCV obtenida exitosamente mediante listado.',
                                ];
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ServicioTasaCambioApi: Fallo al consultar endpoint secundario DolarApi: ' . $e->getMessage());
        }

        // 3. Intento terciario: PyDolarVE
        try {
            $respuesta = Http::timeout(6)
                ->withHeaders(['Accept' => 'application/json'])
                ->get(self::URL_PYDOLARVE_BCV);

            if ($respuesta->successful()) {
                $data = $respuesta->json();
                // PyDolarVE suele retornar monitors.usd.price o monitors.bcv.price
                $precio = null;
                if (isset($data['monitors']['bcv']['price'])) {
                    $precio = (float) $data['monitors']['bcv']['price'];
                } elseif (isset($data['monitors']['usd']['price'])) {
                    $precio = (float) $data['monitors']['usd']['price'];
                }

                if ($precio && $precio > 0) {
                    return [
                        'exito' => true,
                        'tasa' => round($precio, 4),
                        'fuente' => 'Banco Central de Venezuela (BCV vía PyDolar)',
                        'fecha' => now()->toDateString(),
                        'fecha_actualizacion' => now()->format('d/m/Y h:i A'),
                        'mensaje' => 'Tasa del BCV obtenida exitosamente vía PyDolar.',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ServicioTasaCambioApi: Fallo al consultar endpoint terciario PyDolar: ' . $e->getMessage());
        }

        return [
            'exito' => false,
            'tasa' => null,
            'fuente' => 'Manual / No disponible',
            'fecha' => now()->toDateString(),
            'fecha_actualizacion' => null,
            'mensaje' => 'No fue posible conectar con los servidores de cotización del BCV. Verifique su conexión a Internet o ingrese la tasa manualmente.',
        ];
    }

    /**
     * Consultar la tasa oficial del Euro (EUR a VES) del BCV.
     */
    public static function consultarTasaEuro(): array
    {
        try {
            $respuesta = Http::timeout(6)
                ->withHeaders(['Accept' => 'application/json'])
                ->get(self::URL_DOLARAPI_EURO_OFICIAL);

            if ($respuesta->successful()) {
                $data = $respuesta->json();
                $promedio = (float) ($data['promedio'] ?? 0);

                if ($promedio > 0) {
                    $fechaRaw = $data['fechaActualizacion'] ?? now()->toIso8601String();
                    $fechaCarbon = Carbon::parse($fechaRaw);

                    return [
                        'exito' => true,
                        'tasa' => round($promedio, 4),
                        'fuente' => 'Banco Central de Venezuela (Euro BCV)',
                        'fecha' => $fechaCarbon->toDateString(),
                        'fecha_actualizacion' => $fechaCarbon->format('d/m/Y h:i A'),
                        'mensaje' => 'Cotización del Euro BCV obtenida exitosamente.',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ServicioTasaCambioApi: Fallo al consultar Euro BCV: ' . $e->getMessage());
        }

        return [
            'exito' => false,
            'tasa' => null,
            'fuente' => 'Manual',
            'fecha' => now()->toDateString(),
            'fecha_actualizacion' => null,
            'mensaje' => 'No se pudo obtener la cotización del Euro vía API.',
        ];
    }

    /**
     * Sincronizar automáticamente la tasa oficial del BCV en la base de datos.
     * Guarda la nueva tasa como activa, registra en la bitácora y marca la sincronización en la configuración.
     *
     * @param int|null $usuarioId Usuario que ejecuta la acción (o null para sistema automático)
     * @param bool $forzar Si es true, omite chequeos de si ya se actualizó hoy
     * @return array
     */
    public static function sincronizarTasaBcv(?int $usuarioId = null, bool $forzar = false): array
    {
        $consulta = self::consultarTasaBcv();

        if (!$consulta['exito'] || empty($consulta['tasa'])) {
            return [
                'exito' => false,
                'mensaje' => $consulta['mensaje'],
                'tasa' => null,
            ];
        }

        $nuevaTasa = (float) $consulta['tasa'];
        $fuente = $consulta['fuente'];
        $fecha = $consulta['fecha'];
        $usuarioFinal = $usuarioId ?: Auth::id();

        // Obtener tasa actual antes de actualizar para comparar
        $tasaAnterior = TasaCambio::obtenerTasaOficial('USD', 'VES');

        // Actualizar o crear registro en histórico
        $registroTasa = TasaCambio::actualizarTasaOficial(
            $nuevaTasa,
            $fuente,
            $fecha,
            'USD',
            'VES',
            $usuarioFinal
        );

        // Actualizar marca de tiempo en la configuración del sistema
        ConfiguracionSistema::marcarSincronizacionExitosa();

        // Registrar en bitácora de auditoría
        try {
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioFinal,
                'modulo' => 'MULTIMONEDA',
                'accion' => 'SINCRONIZACION_TASA_API',
                'tabla' => 'tasas_cambio',
                'registro_id' => $registroTasa->id,
                'datos_anteriores' => [
                    'tasa' => $tasaAnterior,
                ],
                'datos_nuevos' => [
                    'tasa' => $nuevaTasa,
                    'fuente' => $fuente,
                    'fecha' => $fecha,
                    'modo' => 'API_AUTOMATICA',
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'Sistema Automático / CLI',
            ]);
        } catch (\Throwable $e) {
            // Silencioso
        }

        return [
            'exito' => true,
            'mensaje' => "Tasa del BCV sincronizada con éxito: 1 USD = {$nuevaTasa} Bs. (Anterior: {$tasaAnterior} Bs.)",
            'tasa' => $nuevaTasa,
            'tasa_anterior' => $tasaAnterior,
            'fuente' => $fuente,
            'fecha' => $fecha,
            'registro' => $registroTasa,
        ];
    }
}
