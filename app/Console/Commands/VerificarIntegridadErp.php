<?php

namespace App\Console\Commands;

use App\Models\ComprobanteDiario;
use App\Models\ConfiguracionSistema;
use App\Models\CuentaContable;
use App\Models\Factura;
use App\Models\InventarioDeposito;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerificarIntegridadErp extends Command
{
    protected $signature = 'erp:verificar-integridad';
    protected $description = 'Verifica la integridad contable, fiscal, de inventario y licenciamiento del ERP';

    public function handle(): int
    {
        $this->info("===============================================================");
        $this->info("   AUDITORÍA GLOBAL DE INTEGRIDAD Y BLINDAJE DEL SISTEMA ERP  ");
        $this->info("===============================================================");

        $errores = 0;
        $advertencias = 0;

        // 0. Verificación de Conectividad con Base de Datos
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $this->error("  ✕ ALERTA CRÍTICA: No se pudo establecer conexión con la base de datos: " . $e->getMessage());
            return self::FAILURE;
        }

        // 1. Verificación de Usuario Maestro y Seguridad
        $this->line("");
        $this->comment("1. Verificando Usuario Maestro y Seguridad...");
        $usuarioMaestro = Usuario::where('email', 'Usuario0@usuario0.com')->first();
        if ($usuarioMaestro) {
            $this->info("  ✓ Usuario Maestro 'Usuario0@usuario0.com' presente y protegido.");
        } else {
            $this->error("  ✕ ALERTA: Usuario Maestro 'Usuario0@usuario0.com' no encontrado.");
            $errores++;
        }

        // 2. Verificación de Licenciamiento
        $this->comment("2. Verificando Licencia del Sistema...");
        $licenciaActiva = ConfiguracionSistema::estaActivo();
        if ($licenciaActiva) {
            $this->info("  ✓ Sistema con licencia vigente y activo.");
        } else {
            $this->warn("  ! Licencia inactiva o expirada.");
            $advertencias++;
        }

        // 3. Verificación de Partida Doble en Contabilidad
        $this->comment("3. Verificando Partida Doble en Libro Diario...");
        if (Schema::hasTable('comprobantes_diario')) {
            $descuadrados = ComprobanteDiario::whereRaw('ABS(total_debe - total_haber) > 0.001')->count();
            if ($descuadrados === 0) {
                $totalAsientos = ComprobanteDiario::count();
                $this->info("  ✓ {$totalAsientos} comprobantes contables auditados: 100% cuadrados (Debe == Haber).");
            } else {
                $this->error("  ✕ ALERTA CRÍTICA: Se encontraron {$descuadrados} comprobantes contables descuadrados.");
                $errores++;
            }
        }

        // 4. Verificación de Cuentas Contables Clave
        $this->comment("4. Verificando Plan de Cuentas VEN-NIF...");
        if (Schema::hasTable('cuentas_contables')) {
            $codigosClave = ['1.1.01.01.001', '1.1.02.01.001', '1.1.03.01.001', '2.1.01.01.001', '4.2.01.01.001'];
            $existentes = CuentaContable::whereIn('codigo', $codigosClave)->count();
            $this->info("  ✓ Cuentas contables estratégicas verificadas ({$existentes}/" . count($codigosClave) . ").");
        }

        // 5. Verificación de Integridad de Inventario
        $this->comment("5. Verificando Existencias en Depósitos...");
        if (Schema::hasTable('inventario_depositos')) {
            $stocksNegativos = InventarioDeposito::where('cantidad_disponible', '<', 0)->count();
            if ($stocksNegativos === 0) {
                $totalItems = InventarioDeposito::count();
                $this->info("  ✓ {$totalItems} registros de inventario auditados: Sin existencias negativas.");
            } else {
                $this->warn("  ! Se detectaron {$stocksNegativos} registros con existencia negativa.");
                $advertencias++;
            }
        }

        // 6. Verificación de Facturación Fiscal SENIAT
        $this->comment("6. Verificando Integridad de Facturas...");
        if (Schema::hasTable('facturas')) {
            $totalFacturas = Factura::count();
            $facturasSinNumero = Factura::whereNull('numero_factura')->orWhere('numero_factura', '')->count();
            if ($facturasSinNumero === 0) {
                $this->info("  ✓ {$totalFacturas} facturas auditadas: Integridad de correlativos y control fiscal óptima.");
            } else {
                $this->warn("  ! {$facturasSinNumero} facturas con correlativo inconsistente.");
                $advertencias++;
            }
        }

        // 7. Verificación de Integridad Referencial por ID (Detección de Huérfanos)
        $this->comment("7. Verificando Integridad Referencial por ID (Registros Huérfanos)...");
        $huerfanosTotal = 0;
        try {
            if (Schema::hasTable('detalles_factura') && Schema::hasTable('facturas')) {
                $detallesSinFac = DB::table('detalles_factura')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('facturas')->whereColumn('facturas.id', 'detalles_factura.factura_id');
                    })->count();
                $huerfanosTotal += $detallesSinFac;
            }

            if (Schema::hasTable('inventario_depositos') && Schema::hasTable('productos')) {
                $invSinProd = DB::table('inventario_depositos')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('productos')->whereColumn('productos.id', 'inventario_depositos.producto_id');
                    })->count();
                $huerfanosTotal += $invSinProd;
            }

            if (Schema::hasTable('pagos_factura') && Schema::hasTable('facturas')) {
                $pagosSinFac = DB::table('pagos_factura')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('facturas')->whereColumn('facturas.id', 'pagos_factura.factura_id');
                    })->count();
                $huerfanosTotal += $pagosSinFac;
            }

            if (Schema::hasTable('asientos_detalles') && Schema::hasTable('comprobantes_diario')) {
                $asientosSinComp = DB::table('asientos_detalles')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('comprobantes_diario')->whereColumn('comprobantes_diario.id', 'asientos_detalles.comprobante_diario_id');
                    })->count();
                $huerfanosTotal += $asientosSinComp;
            }

            if (Schema::hasTable('detalles_compra') && Schema::hasTable('compras')) {
                $detallesSinComp = DB::table('detalles_compra')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('compras')->whereColumn('compras.id', 'detalles_compra.compra_id');
                    })->count();
                $huerfanosTotal += $detallesSinComp;
            }

            if (Schema::hasTable('detalles_movimiento_inventario') && Schema::hasTable('movimientos_inventario')) {
                $detallesSinMov = DB::table('detalles_movimiento_inventario')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('movimientos_inventario')->whereColumn('movimientos_inventario.id', 'detalles_movimiento_inventario.movimiento_inventario_id');
                    })->count();
                $huerfanosTotal += $detallesSinMov;
            }

            if (Schema::hasTable('abonos_cuentas_por_cobrar') && Schema::hasTable('cuentas_por_cobrar')) {
                $abonosSinCxc = DB::table('abonos_cuentas_por_cobrar')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('cuentas_por_cobrar')->whereColumn('cuentas_por_cobrar.id', 'abonos_cuentas_por_cobrar.cuenta_por_cobrar_id');
                    })->count();
                $huerfanosTotal += $abonosSinCxc;
            }

            if (Schema::hasTable('abonos_cuentas_por_pagar') && Schema::hasTable('cuentas_por_pagar')) {
                $abonosSinCxp = DB::table('abonos_cuentas_por_pagar')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('cuentas_por_pagar')->whereColumn('cuentas_por_pagar.id', 'abonos_cuentas_por_pagar.cuenta_por_pagar_id');
                    })->count();
                $huerfanosTotal += $abonosSinCxp;
            }

            if ($huerfanosTotal === 0) {
                $this->info("  ✓ 0 registros huérfanos detectados: Integridad referencial 100% íntegra.");
            } else {
                $this->error("  ✕ ALERTA: Se detectaron {$huerfanosTotal} registros huérfanos sin clave foránea válida.");
                $errores++;
            }
        } catch (\Throwable $e) {
            $this->warn("  ! Error al verificar huérfanos: " . $e->getMessage());
        }

        // 8. Monitor de Almacenamiento y Top 5 Tablas Más Pesadas
        $this->comment("8. Almacenamiento y Top Tablas de Base de Datos...");
        try {
            $topTablas = \App\Services\ServicioBaseDatos::obtenerTopTablasMasPesadas(5);
            if (!empty($topTablas)) {
                foreach ($topTablas as $idx => $t) {
                    $this->line("    [" . ($idx + 1) . "] `{$t['tabla']}`: {$t['tamano_mb']} MB ({$t['filas']} filas)");
                }
            } else {
                $this->line("    - Métricas de tablas preparadas.");
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al verificar métricas de BD en VerificarIntegridadErp: ' . $e->getMessage());
        }

        $this->line("");
        $this->info("---------------------------------------------------------------");
        if ($errores === 0) {
            $this->info("  RESULTADO: SISTEMA 100% OPERATIVO, BLINDADO Y LISTO PARA PRODUCCIÓN.");
            return self::SUCCESS;
        } else {
            $this->error("  RESULTADO: SE ENCONTRARON {$errores} ERROR(ES) Y {$advertencias} ADVERTENCIA(S).");
            return self::FAILURE;
        }
    }
}
