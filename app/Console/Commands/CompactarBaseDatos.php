<?php

namespace App\Console\Commands;

use App\Models\BitacoraAuditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CompactarBaseDatos extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'erp:compactar-bd {--dias-auditoria=90 : Días máximos de retención para bitácoras de auditoría} {--dias-sesiones=7 : Días máximos de retención para sesiones antiguas}';

    /**
     * The console command description.
     */
    protected $description = 'Minimiza la base de datos, purga registros obsoletos y optimiza tablas físicas en disco';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("===============================================================");
        $this->info("      COMPACTACIÓN, PURGA Y OPTIMIZACIÓN DE BASE DE DATOS      ");
        $this->info("===============================================================");

        $diasAuditoria = (int) $this->option('dias-auditoria');
        $diasSesiones = (int) $this->option('dias-sesiones');

        // 1. Purga de Auditoría Histórica
        $this->line("");
        $this->comment("1. Purgando registros antiguos de bitácoras de auditoría (>{$diasAuditoria} días)...");
        try {
            $fechaLimiteAuditoria = now()->subDays($diasAuditoria);
            $purgadas = BitacoraAuditoria::where('created_at', '<', $fechaLimiteAuditoria)->delete();
            $this->info("  ✓ {$purgadas} registros antiguos de auditoría purgados.");
        } catch (Throwable $e) {
            $this->warn("  ! Error al purgar auditoría: " . $e->getMessage());
        }

        // 2. Limpieza de Sesiones y Caché Expiradas
        $this->comment("2. Limpiando sesiones inactivas y registros temporales de caché...");
        try {
            if (Schema::hasTable('sessions')) {
                $fechaLimiteSesion = now()->subDays($diasSesiones)->timestamp;
                $sesionesPurgadas = DB::table('sessions')->where('last_activity', '<', $fechaLimiteSesion)->delete();
                $this->info("  ✓ {$sesionesPurgadas} sesiones inactivas eliminadas.");
            } else {
                $this->line("  - Tabla 'sessions' no gestionada en base de datos.");
            }

            if (Schema::hasTable('cache')) {
                $cachePurgada = DB::table('cache')->where('expiration', '<', now()->timestamp)->delete();
                $this->info("  ✓ {$cachePurgada} entradas vencidas en caché eliminadas.");
            }

            if (Schema::hasTable('failed_jobs')) {
                $failedJobs = DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))->delete();
                $this->info("  ✓ {$failedJobs} trabajos fallidos archivados purgados.");
            }
        } catch (Throwable $e) {
            $this->warn("  ! Error en limpieza de sesiones/caché: " . $e->getMessage());
        }

        // 3. Desfragmentación y Recuperación Física de Espacio en Disco
        $this->comment("3. Optimizando almacenamiento físico en motor de datos...");
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $tablasOptimizar = [
                'facturas',
                'detalles_factura',
                'movimientos_inventario',
                'detalles_movimiento_inventario',
                'bitacoras_auditoria',
                'asientos_detalles',
                'comprobantes_diario',
                'inventario_depositos',
                'pagos_factura',
            ];

            foreach ($tablasOptimizar as $tabla) {
                if (Schema::hasTable($tabla)) {
                    try {
                        DB::statement("OPTIMIZE TABLE `{$tabla}`");
                        $this->line("  ✓ Tabla `{$tabla}` optimizada y desfragmentada (InnoDB).");
                    } catch (Throwable $e) {
                        $this->line("  - No se pudo optimizar tabla `{$tabla}`: " . $e->getMessage());
                    }
                }
            }
        } elseif ($driver === 'sqlite') {
            try {
                DB::statement('VACUUM');
                $this->info("  ✓ VACUUM ejecutado exitosamente en SQLite. Espacio físico liberado.");
            } catch (Throwable $e) {
                $this->warn("  ! Error al ejecutar VACUUM: " . $e->getMessage());
            }
        } elseif ($driver === 'pgsql') {
            try {
                DB::statement('VACUUM ANALYZE');
                $this->info("  ✓ VACUUM ANALYZE ejecutado en PostgreSQL.");
            } catch (Throwable $e) {
                $this->warn("  ! Error al ejecutar VACUUM en PostgreSQL: " . $e->getMessage());
            }
        }

        // Refrescar caché del tamaño de la base de datos
        \Illuminate\Support\Facades\Cache::forget('tamano_bd_hosting');
        \Illuminate\Support\Facades\Cache::forget('top_tablas_pesadas_bd');

        $this->line("");
        $this->info("---------------------------------------------------------------");
        $this->info("  PROCESO DE COMPACTACIÓN Y OPTIMIZACIÓN FINALIZADO CON ÉXITO.");
        $this->info("---------------------------------------------------------------");

        return Command::SUCCESS;
    }
}
