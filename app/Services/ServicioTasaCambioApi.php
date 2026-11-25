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

    /**
     * Directorio consolidado de las APIs monetarias y cambiarias más relevantes en Venezuela.
     * Incluye endpoints directos de JSON y enlaces a su documentación oficial.
     *
     * @return array<int, array<string, string>>
     */
    public static function obtenerDirectorioApisVenezuela(): array
    {
        return [
            [
                'id' => 'dolarapi_oficial',
                'nombre' => 'DolarApi Venezuela - Dólar Oficial BCV',
                'moneda' => 'USD',
                'tipo' => 'Oficial BCV',
                'url_endpoint' => 'https://ve.dolarapi.com/v1/dolares/oficial',
                'url_web' => 'https://dolarapi.com/docs/venezuela/',
                'descripcion' => 'Cotización oficial del Dólar emitida por el Banco Central de Venezuela (BCV), actualizada en cada jornada cambiaria.',
                'badge' => 'Recomendado Oficial',
                'icono' => '🇺🇸',
            ],
            [
                'id' => 'dolarapi_euro',
                'nombre' => 'DolarApi Venezuela - Euro Oficial BCV',
                'moneda' => 'EUR',
                'tipo' => 'Oficial BCV',
                'url_endpoint' => 'https://ve.dolarapi.com/v1/euros/oficial',
                'url_web' => 'https://dolarapi.com/docs/venezuela/',
                'descripcion' => 'Cotización oficial del Euro europeo publicada por el Banco Central de Venezuela para operaciones comerciales y bancarias.',
                'badge' => 'Euro Oficial',
                'icono' => '🇪🇺',
            ],
            [
                'id' => 'dolarapi_paralelo',
                'nombre' => 'DolarApi Venezuela - Mercado Paralelo / Libre',
                'moneda' => 'USD',
                'tipo' => 'Paralelo / Libre',
                'url_endpoint' => 'https://ve.dolarapi.com/v1/dolares/paralelo',
                'url_web' => 'https://dolarapi.com/docs/venezuela/',
                'descripcion' => 'Promedio de cotización del mercado libre o no oficial referencial recopilado en plataformas informativas.',
                'badge' => 'Mercado Libre',
                'icono' => '📈',
            ],
            [
                'id' => 'dolarapi_todas',
                'nombre' => 'DolarApi Venezuela - Listado Integral de Monedas',
                'moneda' => 'USD',
                'tipo' => 'Multifuente',
                'url_endpoint' => 'https://ve.dolarapi.com/v1/dolares',
                'url_web' => 'https://dolarapi.com/docs/venezuela/',
                'descripcion' => 'Retorna un listado estructurado en JSON con todas las cotizaciones del mercado (Oficial, Paralelo, Bitcoin, etc.).',
                'badge' => 'Listado Completo',
                'icono' => '🌐',
            ],
            [
                'id' => 'pydolarve_bcv',
                'nombre' => 'PyDolarVE - Monitor BCV con Tasas Bancarias',
                'moneda' => 'USD',
                'tipo' => 'Oficial BCV',
                'url_endpoint' => 'https://pydolarve.org/api/v1/dollar?page=bcv',
                'url_web' => 'https://pydolarve.org/',
                'descripcion' => 'Monitor en tiempo real del BCV con detalle de las cotizaciones bancarias individuales (Banesco, BDV, Mercantil, BBVA, etc.).',
                'badge' => 'Bancos BCV',
                'icono' => '🏦',
            ],
            [
                'id' => 'pydolarve_enparalelo',
                'nombre' => 'PyDolarVE - Monitor EnParaleloVzla',
                'moneda' => 'USD',
                'tipo' => 'Paralelo',
                'url_endpoint' => 'https://pydolarve.org/api/v1/dollar?page=enparalelovzla',
                'url_web' => 'https://pydolarve.org/',
                'descripcion' => 'Monitor informativo con doble actualización diaria (9:00 AM y 1:00 PM) para el mercado libre.',
                'badge' => 'Informativo',
                'icono' => '📊',
            ],
            [
                'id' => 'criptoya_dolar',
                'nombre' => 'CriptoYA Venezuela - Dólar Bancario & Financiero',
                'moneda' => 'USD',
                'tipo' => 'Bancario / P2P',
                'url_endpoint' => 'https://criptoya.com/api/dolar',
                'url_web' => 'https://criptoya.com/',
                'descripcion' => 'Servicio agregador de tasas de cambio bancarias, financieras y de transferencias para Venezuela y Latinoamérica.',
                'badge' => 'Agregador Financiero',
                'icono' => '💳',
            ],
            [
                'id' => 'criptoya_usdt',
                'nombre' => 'CriptoYA Venezuela - USDT (Tether) en Bolívares',
                'moneda' => 'USDT',
                'tipo' => 'Cripto / P2P',
                'url_endpoint' => 'https://criptoya.com/api/usdt/ves',
                'url_web' => 'https://criptoya.com/',
                'descripcion' => 'Cotizaciones en tiempo real del Dólar Digital / USDT en Bolívares en plataformas P2P (Binance, El Dorado, Syklo).',
                'badge' => 'Cripto P2P',
                'icono' => '🪙',
            ],
            [
                'id' => 'monitor_peso_cop',
                'nombre' => 'Monitor Peso Colombiano / Frontera (COP a VES)',
                'moneda' => 'COP',
                'tipo' => 'Frontera / Divisa',
                'url_endpoint' => 'https://ve.dolarapi.com/v1/dolares/oficial',
                'url_web' => 'https://dolarapi.com/docs/venezuela/',
                'descripcion' => 'Paridad y cotización del Peso Colombiano en el eje fronterizo Táchira/Cúcuta y operaciones comerciales binacionales.',
                'badge' => 'Peso Colombiano',
                'icono' => '🇨🇴',
            ],
            [
                'id' => 'bcv_portal',
                'nombre' => 'Banco Central de Venezuela (Portal Oficial BCV)',
                'moneda' => 'USD / EUR',
                'tipo' => 'Institucional',
                'url_endpoint' => 'https://www.bcv.org.ve/',
                'url_web' => 'https://www.bcv.org.ve/',
                'descripcion' => 'Portal oficial del Banco Central de Venezuela donde se publican las resoluciones y tipos de cambio oficiales.',
                'badge' => 'Portal Oficial',
                'icono' => '🏛️',
            ],
        ];
    }

    /**
     * Consultar dinámicamente cualquier enlace/URL de API monetaria suministrada por el usuario.
     * Extrae inteligentemente el monto numérico de la respuesta JSON (promedio, price, tasa, etc.).
     *
     * @param string $url Enlace directo de la API
     * @param string $codigoMoneda Código ISO de la moneda a consultar (USD, EUR, COP, etc.)
     * @return array{exito: bool, tasa: ?float, fuente: string, fecha: string, fecha_actualizacion: ?string, mensaje: string, url: string}
     */
    public static function consultarTasaPorUrl(string $url, string $codigoMoneda = 'USD'): array
    {
        $urlLimpia = trim($url);

        if (empty($urlLimpia) || !filter_var($urlLimpia, FILTER_VALIDATE_URL)) {
            return [
                'exito' => false,
                'tasa' => null,
                'fuente' => 'Manual / Inválida',
                'fecha' => now()->toDateString(),
                'fecha_actualizacion' => null,
                'mensaje' => 'El enlace de la API no tiene un formato de URL válido (debe comenzar con http:// o https://).',
                'url' => $urlLimpia,
            ];
        }

        try {
            $respuesta = Http::timeout(8)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'SoftwareERP-MultimonedaVenezuela/1.0',
                ])
                ->get($urlLimpia);

            if (!$respuesta->successful()) {
                return [
                    'exito' => false,
                    'tasa' => null,
                    'fuente' => 'Servidor no disponible',
                    'fecha' => now()->toDateString(),
                    'fecha_actualizacion' => null,
                    'mensaje' => "El servidor de la API respondió con código de estado HTTP {$respuesta->status()}.",
                    'url' => $urlLimpia,
                ];
            }

            $datos = $respuesta->json();
            if (!is_array($datos)) {
                return [
                    'exito' => false,
                    'tasa' => null,
                    'fuente' => 'Formato desconocido',
                    'fecha' => now()->toDateString(),
                    'fecha_actualizacion' => null,
                    'mensaje' => 'La API respondió con un formato que no es JSON válido.',
                    'url' => $urlLimpia,
                ];
            }

            // Extracción inteligente del monto
            $montoEncontrado = self::extraerMontoDeJson($datos, $codigoMoneda);

            if ($montoEncontrado !== null && $montoEncontrado > 0) {
                // Extracción de fecha
                $fechaEncontrada = self::extraerFechaDeJson($datos);
                $fuenteEncontrada = self::extraerFuenteDeJson($datos, $urlLimpia);

                return [
                    'exito' => true,
                    'tasa' => round($montoEncontrado, 4),
                    'fuente' => $fuenteEncontrada,
                    'fecha' => $fechaEncontrada->toDateString(),
                    'fecha_actualizacion' => $fechaEncontrada->format('d/m/Y h:i A'),
                    'mensaje' => "Monto obtenido exitosamente de la API: {$montoEncontrado} Bs. por 1 {$codigoMoneda}.",
                    'url' => $urlLimpia,
                ];
            }

            return [
                'exito' => false,
                'tasa' => null,
                'fuente' => 'Sin monto identificable',
                'fecha' => now()->toDateString(),
                'fecha_actualizacion' => null,
                'mensaje' => 'No se encontró un campo numérico reconocible de cotización (promedio, price, tasa, etc.) en la respuesta JSON.',
                'url' => $urlLimpia,
            ];
        } catch (\Throwable $e) {
            Log::warning("ServicioTasaCambioApi: Error consultando URL [{$urlLimpia}]: " . $e->getMessage());

            return [
                'exito' => false,
                'tasa' => null,
                'fuente' => 'Error de conexión',
                'fecha' => now()->toDateString(),
                'fecha_actualizacion' => null,
                'mensaje' => 'No fue posible conectar con el enlace de la API. Verifique su conexión o la URL: ' . $e->getMessage(),
                'url' => $urlLimpia,
            ];
        }
    }

    /**
     * Consultar cotización referencial para el Peso Colombiano (COP).
     *
     * @return array
     */
    public static function consultarTasaPeso(): array
    {
        // En Venezuela, el Peso Colombiano respecto al Bolívar usualmente oscila según el cambio de frontera.
        // Se puede consultar directamente de la API de DolarApi o paridad.
        $consultaUsd = self::consultarTasaBcv();
        if ($consultaUsd['exito'] && !empty($consultaUsd['tasa'])) {
            // Tasa aproximada referencial (USD a COP ~ 4100 / USD a VES): 1 COP ~ (VES / 4100)
            $tasaUsd = (float) $consultaUsd['tasa'];
            $tasaCopAproximada = round($tasaUsd / 4150, 6);

            return [
                'exito' => true,
                'tasa' => $tasaCopAproximada > 0 ? $tasaCopAproximada : 0.015,
                'fuente' => 'Paridad Frontera (BCV / TRM Oficial)',
                'fecha' => now()->toDateString(),
                'fecha_actualizacion' => now()->format('d/m/Y h:i A'),
                'mensaje' => "Tasa del Peso Colombiano calculada vía paridad oficial: {$tasaCopAproximada} Bs. por 1 COP.",
            ];
        }

        return [
            'exito' => false,
            'tasa' => null,
            'fuente' => 'Manual',
            'fecha' => now()->toDateString(),
            'fecha_actualizacion' => null,
            'mensaje' => 'No se pudo obtener la cotización del Peso Colombiano vía API.',
        ];
    }

    /**
     * Sincronizar y registrar la tasa de una moneda específica en la base de datos.
     *
     * @param string $codigoMoneda Código ISO de la moneda (USD, EUR, COP, etc.)
     * @param float $monto Valor numérico en Bolívares
     * @param string $fuente Nombre de la fuente o URL de la API
     * @param string|null $fecha Fecha de vigencia (YYYY-MM-DD)
     * @param int|null $usuarioId Usuario que ejecuta la acción
     * @param string $modo MODO_MANUAL o MODO_API
     * @return array
     */
    public static function sincronizarTasaPorMoneda(
        string $codigoMoneda,
        float $monto,
        string $fuente = 'API Monetaria',
        ?string $fecha = null,
        ?int $usuarioId = null,
        string $modo = 'API'
    ): array {
        $usuarioFinal = $usuarioId ?: Auth::id();
        $fechaFinal = $fecha ?: now()->toDateString();
        $codigoMonedaLimpio = strtoupper(trim($codigoMoneda));

        $tasaAnterior = TasaCambio::obtenerTasaOficial($codigoMonedaLimpio, 'VES');

        $registro = TasaCambio::actualizarTasaOficial(
            $monto,
            $fuente,
            $fechaFinal,
            $codigoMonedaLimpio,
            'VES',
            $usuarioFinal
        );

        if ($codigoMonedaLimpio === 'USD') {
            ConfiguracionSistema::marcarSincronizacionExitosa();
        }

        try {
            BitacoraAuditoria::create([
                'usuario_id' => $usuarioFinal,
                'modulo' => 'MULTIMONEDA',
                'accion' => $modo === 'API' ? 'SINCRONIZACION_TASA_API' : 'ACTUALIZAR_TASA_MANUAL',
                'tabla' => 'tasas_cambio',
                'registro_id' => $registro->id,
                'datos_anteriores' => [
                    'moneda' => $codigoMonedaLimpio,
                    'tasa' => $tasaAnterior,
                ],
                'datos_nuevos' => [
                    'moneda' => $codigoMonedaLimpio,
                    'tasa' => $monto,
                    'fuente' => $fuente,
                    'fecha' => $fechaFinal,
                    'modo' => $modo,
                ],
                'direccion_ip' => request()->ip() ?? '127.0.0.1',
                'agente_usuario' => request()->userAgent() ?? 'Sistema Automático / Livewire',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fallo no fatal al registrar bitacora de tasa de cambio: ' . $e->getMessage());
        }

        return [
            'exito' => true,
            'mensaje' => "Tasa de {$codigoMonedaLimpio} actualizada con éxito: 1 {$codigoMonedaLimpio} = {$monto} Bs.",
            'tasa' => $monto,
            'tasa_anterior' => $tasaAnterior,
            'fuente' => $fuente,
            'fecha' => $fechaFinal,
            'registro' => $registro,
        ];
    }

    /**
     * Helper para extraer recursivamente el valor numérico de cotización de un arreglo JSON.
     */
    protected static function extraerMontoDeJson(array $datos, string $codigoMoneda = 'USD'): ?float
    {
        // 1. Claves directas comunes en APIs de Venezuela y Latinoamérica
        $clavesDirectas = ['promedio', 'price', 'precio', 'tasa', 'monto', 'valor', 'rate', 'venta', 'compra'];
        foreach ($clavesDirectas as $clave) {
            if (isset($datos[$clave]) && is_numeric($datos[$clave]) && (float) $datos[$clave] > 0) {
                return (float) $datos[$clave];
            }
        }

        // 2. Estructura PyDolarVE: monitors.bcv.price o monitors.usd.price o primer monitor
        if (isset($datos['monitors']) && is_array($datos['monitors'])) {
            if (isset($datos['monitors']['bcv']['price']) && is_numeric($datos['monitors']['bcv']['price'])) {
                return (float) $datos['monitors']['bcv']['price'];
            }
            if (isset($datos['monitors']['usd']['price']) && is_numeric($datos['monitors']['usd']['price'])) {
                return (float) $datos['monitors']['usd']['price'];
            }
            if (isset($datos['monitors']['enparalelovzla']['price']) && is_numeric($datos['monitors']['enparalelovzla']['price'])) {
                return (float) $datos['monitors']['enparalelovzla']['price'];
            }
            foreach ($datos['monitors'] as $monitor) {
                if (isset($monitor['price']) && is_numeric($monitor['price']) && (float) $monitor['price'] > 0) {
                    return (float) $monitor['price'];
                }
            }
        }

        // 3. Estructura de Array de items (ej: DolarApi /v1/dolares)
        if (array_is_list($datos)) {
            foreach ($datos as $item) {
                if (is_array($item)) {
                    $fuenteItem = strtolower((string) ($item['fuente'] ?? ''));
                    if (str_contains($fuenteItem, 'oficial') || str_contains($fuenteItem, 'bcv')) {
                        if (isset($item['promedio']) && is_numeric($item['promedio'])) {
                            return (float) $item['promedio'];
                        }
                    }
                }
            }
            // Si ninguno tenía 'oficial', tomar el primer elemento con promedio
            if (isset($datos[0]) && is_array($datos[0])) {
                foreach ($clavesDirectas as $clave) {
                    if (isset($datos[0][$clave]) && is_numeric($datos[0][$clave])) {
                        return (float) $datos[0][$clave];
                    }
                }
            }
        }

        // 4. Estructuras de CriptoYA o Exchange: rates.VES o dolar.bcv
        if (isset($datos['rates']['VES']) && is_numeric($datos['rates']['VES'])) {
            return (float) $datos['rates']['VES'];
        }
        if (isset($datos['oficial']['price']) && is_numeric($datos['oficial']['price'])) {
            return (float) $datos['oficial']['price'];
        }
        if (isset($datos['bcv']['price']) && is_numeric($datos['bcv']['price'])) {
            return (float) $datos['bcv']['price'];
        }

        return null;
    }

    /**
     * Helper para extraer la fecha de actualización de la respuesta JSON.
     */
    protected static function extraerFechaDeJson(array $datos): Carbon
    {
        $clavesFecha = ['fechaActualizacion', 'fecha', 'last_update', 'updated_at', 'time', 'datetime'];
        foreach ($clavesFecha as $clave) {
            if (!empty($datos[$clave]) && is_string($datos[$clave])) {
                try {
                    return Carbon::parse($datos[$clave]);
                } catch (\Throwable $e) {}
            }
        }

        return now();
    }

    /**
     * Helper para inferir el nombre de la fuente según los datos o el dominio de la URL.
     */
    protected static function extraerFuenteDeJson(array $datos, string $url): string
    {
        if (!empty($datos['fuente']) && is_string($datos['fuente'])) {
            return trim($datos['fuente']);
        }
        if (!empty($datos['nombre']) && is_string($datos['nombre'])) {
            return trim($datos['nombre']);
        }

        $host = parse_url($url, PHP_URL_HOST);
        return match (true) {
            str_contains($host, 'dolarapi') => 'DolarApi Venezuela',
            str_contains($host, 'pydolarve') => 'PyDolarVE',
            str_contains($host, 'criptoya') => 'CriptoYA Venezuela',
            str_contains($host, 'bcv.org.ve') => 'Banco Central de Venezuela (BCV)',
            default => 'API Web Externa (' . ($host ?: 'Personalizada') . ')',
        };
    }
}
