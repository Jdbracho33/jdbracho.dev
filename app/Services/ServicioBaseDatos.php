<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class ServicioBaseDatos
{
    /**
     * Obtener el peso / tamaño total de la base de datos y porcentaje de uso del hosting (en caché por 30 minutos)
     */
    public static function obtenerTamanoFormateado(): array
    {
        $default = [
            'bytes' => 0,
            'formateado' => '0.00 MB',
            'mb' => 0.0,
            'tamano_mb' => 0.0,
            'cuota_hosting_mb' => 1024.0,
            'espacio_libre_mb' => 1024.0,
            'porcentaje' => 0.0,
            'porcentaje_uso' => 0.0,
            'motor' => 'MYSQL',
        ];

        try {
            return Cache::remember('tamano_bd_hosting', 1800, function () use ($default) {
                $tamanoBytes = 0;
                $driver = 'mysql';

                try {
                    $driver = DB::getDriverName();

                    if ($driver === 'mysql') {
                        $baseDatos = DB::getDatabaseName();
                        $resultado = DB::selectOne("
                            SELECT SUM(data_length + index_length) AS tamano
                            FROM information_schema.TABLES
                            WHERE table_schema = ?
                        ", [$baseDatos]);

                        $tamanoBytes = (float) ($resultado->tamano ?? 0);
                    } elseif ($driver === 'pgsql') {
                        $resultado = DB::selectOne("SELECT pg_database_size(current_database()) AS tamano");
                        $tamanoBytes = (float) ($resultado->tamano ?? 0);
                    } elseif ($driver === 'sqlite') {
                        $archivo = config('database.connections.sqlite.database');
                        if (file_exists($archivo)) {
                            $tamanoBytes = (float) filesize($archivo);
                        }
                    }
                } catch (Throwable $e) {
                    $tamanoBytes = 0;
                }

                // Formato legible para humanos (Bytes, KB, MB, GB)
                if ($tamanoBytes >= 1073741824) {
                    $formateado = number_format($tamanoBytes / 1073741824, 2) . ' GB';
                } elseif ($tamanoBytes >= 1048576) {
                    $formateado = number_format($tamanoBytes / 1048576, 2) . ' MB';
                } elseif ($tamanoBytes >= 1024) {
                    $formateado = number_format($tamanoBytes / 1024, 2) . ' KB';
                } else {
                    $formateado = number_format($tamanoBytes, 0) . ' B';
                }

                // Límite de almacenamiento del hosting ingresado de forma manual
                $cuotaHostingMB = \App\Models\ConfiguracionSistema::cuotaAlmacenamientoMb();
                if ($cuotaHostingMB <= 0) {
                    $cuotaHostingMB = 1024.0;
                }
                $tamanoMB = round($tamanoBytes / 1048576, 2);
                $espacioLibreMB = max(0, round($cuotaHostingMB - $tamanoMB, 2));
                $porcentajeUso = min(100, round(($tamanoMB / $cuotaHostingMB) * 100, 1));

                return [
                    'bytes' => $tamanoBytes,
                    'formateado' => $formateado,
                    'mb' => $tamanoMB,
                    'tamano_mb' => $tamanoMB,
                    'cuota_hosting_mb' => $cuotaHostingMB,
                    'espacio_libre_mb' => $espacioLibreMB,
                    'porcentaje' => $porcentajeUso,
                    'porcentaje_uso' => $porcentajeUso,
                    'motor' => strtoupper($driver),
                ];
            });
        } catch (Throwable $e) {
            return $default;
        }
    }

    /**
     * Actualizar manualmente el límite de almacenamiento y refrescar la medición
     */
    public static function actualizarCuotaManual(float $nuevosMb): void
    {
        $config = \App\Models\ConfiguracionSistema::obtener();
        $config->almacenamiento_maximo_mb = max(10, $nuevosMb);
        $config->save();
        Cache::forget('tamano_bd_hosting');
        Cache::forget('top_tablas_pesadas_bd');
    }

    /**
     * Obtener el Top N de tablas más pesadas en la base de datos (con tamaño en MB y registros)
     */
    public static function obtenerTopTablasMasPesadas(int $limite = 5): array
    {
        return Cache::remember('top_tablas_pesadas_bd', 600, function () use ($limite) {
            $driver = DB::getDriverName();
            $topTablas = [];

            try {
                if ($driver === 'mysql') {
                    $baseDatos = DB::getDatabaseName();
                    $filas = DB::select("
                        SELECT table_name AS tabla,
                               ROUND(((data_length + index_length) / 1024 / 1024), 2) AS tamano_mb,
                               table_rows AS total_filas
                        FROM information_schema.TABLES
                        WHERE table_schema = ?
                        ORDER BY (data_length + index_length) DESC
                        LIMIT ?
                    ", [$baseDatos, $limite]);

                    foreach ($filas as $fila) {
                        $topTablas[] = [
                            'tabla' => $fila->tabla,
                            'tamano_mb' => (float) $fila->tamano_mb,
                            'filas' => (int) $fila->total_filas,
                        ];
                    }
                } elseif ($driver === 'pgsql') {
                    $filas = DB::select("
                        SELECT relname AS tabla,
                               ROUND((pg_total_relation_size(relid)::numeric / 1024 / 1024), 2) AS tamano_mb,
                               n_live_tup AS total_filas
                        FROM pg_stat_user_tables
                        ORDER BY pg_total_relation_size(relid) DESC
                        LIMIT ?
                    ", [$limite]);

                    foreach ($filas as $fila) {
                        $topTablas[] = [
                            'tabla' => $fila->tabla,
                            'tamano_mb' => (float) $fila->tamano_mb,
                            'filas' => (int) $fila->total_filas,
                        ];
                    }
                } elseif ($driver === 'sqlite') {
                    $tablas = [
                        'bitacoras_auditoria', 'facturas', 'detalles_factura',
                        'movimientos_inventario', 'asientos_detalles', 'inventario_depositos'
                    ];
                    $datosTablas = [];
                    foreach ($tablas as $t) {
                        if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
                            $cnt = DB::table($t)->count();
                            $datosTablas[] = [
                                'tabla' => $t,
                                'filas' => $cnt,
                                'tamano_mb' => round(($cnt * 0.0005), 3),
                            ];
                        }
                    }
                    usort($datosTablas, fn($a, $b) => $b['filas'] <=> $a['filas']);
                    $topTablas = array_slice($datosTablas, 0, $limite);
                }
            } catch (Throwable $e) {
                // Retornar vacío en caso de excepción
            }

            return $topTablas;
        });
    }
}
