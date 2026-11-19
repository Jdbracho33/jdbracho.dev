<?php

namespace Database\Seeders;

use App\Models\AbonoCuentaPorCobrar;
use App\Models\AbonoCuentaPorPagar;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Cotizacion;
use App\Models\CuentaContable;
use App\Models\CuentaPorCobrar;
use App\Models\CuentaPorPagar;
use App\Models\Deposito;
use App\Models\DetalleCompra;
use App\Models\DetalleCotizacion;
use App\Models\Factura;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Services\ServicioNomina;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder de inicialización para los módulos del Ciclo ERP Completo:
 * Compras, Proveedores, Cuentas por Pagar, Cuentas por Cobrar, Cotizaciones y Nómina.
 */
class ModuloErpCompletoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Cuentas Contables Clave para Diferencial Cambiario y Pasivos
        CuentaContable::firstOrCreate(
            ['codigo' => '4.2.01.01.001'],
            ['nombre' => 'Ganancia por Diferencial Cambiario', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true]
        );
        CuentaContable::firstOrCreate(
            ['codigo' => '5.2.01.01.001'],
            ['nombre' => 'Pérdida por Diferencial Cambiario', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true]
        );
        CuentaContable::firstOrCreate(
            ['codigo' => '2.1.01.01.001'],
            ['nombre' => 'Cuentas por Pagar a Proveedores', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true]
        );
        CuentaContable::firstOrCreate(
            ['codigo' => '1.1.02.01.001'],
            ['nombre' => 'Cuentas por Cobrar Clientes', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true]
        );

        $usuario = Usuario::first();
        $usuarioId = $usuario ? $usuario->id : 1;
        $deposito = Deposito::first();
        $depositoId = $deposito ? $deposito->id : 1;
        $moneda = Moneda::first();
        $monedaId = $moneda ? $moneda->id : 1;
        $metodoPago = MetodoPago::first();
        $metodoPagoId = $metodoPago ? $metodoPago->id : 1;
        $producto = Producto::first();

        // 2. Proveedor Maestro Demo
        $proveedor = Proveedor::firstOrCreate(
            ['numero_documento' => 'J-12345678-0'],
            [
                'tipo_documento' => 'J',
                'nombre_razon_social' => 'DISTRIBUIDORA NACIONAL DE ALIMENTOS C.A.',
                'contacto_nombre' => 'Lcdo. Roberto Mendoza',
                'telefono' => '0212-9988776',
                'email' => 'ventas@distribuidoranacional.com',
                'direccion' => 'Zona Industrial Los Ruices, Galpón 4',
                'dias_credito' => 30,
                'porcentaje_retencion_iva' => 75.00,
                'saldo_pendiente' => 0.00,
                'activo' => true,
            ]
        );

        // 3. Cliente Demo para Cuentas por Cobrar
        $cliente = Cliente::firstOrCreate(
            ['numero_documento' => 'J-31415926-5'],
            [
                'tipo_documento' => 'J',
                'nombre_razon_social' => 'INVERSIONES COMERCIALES EL SOL C.A.',
                'direccion' => 'Av. Francisco de Miranda, Torre Delta',
                'telefono' => '0212-2345678',
                'email' => 'compras@inversioneselsol.com',
                'dias_credito' => 15,
                'limite_credito' => 50000.00,
                'saldo_pendiente' => 0.00,
                'activo' => true,
            ]
        );

        // 4. Compra y Cuenta por Pagar Demo (si no existen compras)
        if (Compra::count() === 0 && $producto) {
            $compra = Compra::create([
                'numero_factura_proveedor' => 'FAC-PRV-00849',
                'numero_control_proveedor' => '00-00941',
                'proveedor_id' => $proveedor->id,
                'deposito_id' => $depositoId,
                'moneda_id' => $monedaId,
                'tasa_cambio' => 36.50,
                'fecha_emision' => now()->subDays(5)->toDateString(),
                'fecha_registro' => now()->subDays(5)->toDateString(),
                'subtotal_neto' => 5000.00,
                'monto_exento' => 0.00,
                'base_imponible_general' => 5000.00,
                'impuesto_general' => 800.00,
                'base_imponible_reducida' => 0.00,
                'impuesto_reducido' => 0.00,
                'total_neto_moneda_base' => 5800.00,
                'total_neto_moneda_referencia' => 158.90,
                'estado' => 'PENDIENTE',
                'usuario_id' => $usuarioId,
            ]);

            DetalleCompra::create([
                'compra_id' => $compra->id,
                'producto_id' => $producto->id,
                'unidad_medida_id' => $producto->unidad_medida_id,
                'cantidad' => 100.00,
                'precio_unitario' => 50.00,
                'alicuota_iva' => 16.00,
                'monto_iva' => 800.00,
                'subtotal' => 5000.00,
                'total' => 5800.00,
            ]);

            $cxp = CuentaPorPagar::create([
                'proveedor_id' => $proveedor->id,
                'compra_id' => $compra->id,
                'monto_total' => 5800.00,
                'monto_abonado' => 2000.00,
                'monto_restante' => 3800.00,
                'fecha_emision' => now()->subDays(5)->toDateString(),
                'fecha_vencimiento' => now()->addDays(25)->toDateString(),
                'estado' => 'PARCIAL',
            ]);

            AbonoCuentaPorPagar::create([
                'cuenta_por_pagar_id' => $cxp->id,
                'metodo_pago_id' => $metodoPagoId,
                'moneda_id' => $monedaId,
                'monto' => 2000.00,
                'monto_en_moneda' => 2000.00,
                'fecha' => now()->subDays(2)->toDateString(),
                'referencia' => 'TRANSF-INI-001',
                'usuario_id' => $usuarioId,
                'tasa_cambio' => 36.50,
                'notas' => 'Abono inicial 35%',
            ]);

            $proveedor->update(['saldo_pendiente' => 3800.00]);
        }

        // 5. Cotización Demo (si no existen)
        if (Cotizacion::count() === 0 && $producto) {
            $cot = Cotizacion::create([
                'numero_cotizacion' => 'COT-000001',
                'cliente_id' => $cliente->id,
                'deposito_id' => $depositoId,
                'usuario_id' => $usuarioId,
                'fecha_emision' => now()->toDateString(),
                'fecha_vencimiento' => now()->addDays(15)->toDateString(),
                'dias_vigencia' => 15,
                'dias_validez' => 15,
                'tasa_cambio' => 36.50,
                'subtotal_neto' => 150.00,
                'subtotal' => 150.00,
                'descuento' => 0.00,
                'impuesto_iva' => 24.00,
                'impuesto' => 24.00,
                'total_neto_moneda_base' => 6351.00,
                'total_neto_moneda_referencia' => 174.00,
                'total_bs' => 6351.00,
                'total_usd' => 174.00,
                'estado' => 'PENDIENTE',
                'observaciones' => 'Cotización demo para despacho en almacén central. Entrega inmediata.',
                'notas' => 'Cotización demo para despacho en almacén central. Entrega inmediata.',
            ]);

            DetalleCotizacion::create([
                'cotizacion_id' => $cot->id,
                'producto_id' => $producto->id,
                'unidad_medida_id' => $producto->unidad_medida_id,
                'cantidad' => 10.00,
                'factor_conversion' => 1.0000,
                'precio_unitario_moneda_base' => 547.50,
                'precio_unitario_moneda_referencia' => 15.00,
                'precio_unitario' => 15.00,
                'descuento' => 0.00,
                'alicuota_iva' => 16.00,
                'monto_iva' => 24.00,
                'subtotal' => 150.00,
                'total' => 174.00,
            ]);
        }

        // 6. Asegurar Productos con Presentaciones Mayoristas y Combos / Kits Demo
        try {
            $catAlimentos = \App\Models\Categoria::firstOrCreate(
                ['nombre' => 'Alimentos y Víveres'],
                ['descripcion' => 'Productos de consumo masivo', 'activo' => true]
            );
            $undMedida = \App\Models\UnidadMedida::first() ?? \App\Models\UnidadMedida::create(['nombre' => 'Unidad', 'abreviatura' => 'UND', 'activo' => true]);

            // Producto 1: Harina PAN con Bulto x 20
            $prodHarina = Producto::firstOrCreate(
                ['codigo_interno' => 'ART-HAR-01'],
                [
                    'codigo_barras' => '7591001000017',
                    'nombre' => 'Harina de Maíz Precocida 1Kg',
                    'descripcion' => 'Harina de maíz blanco tradicional 1Kg',
                    'categoria_id' => $catAlimentos->id,
                    'unidad_medida_id' => $undMedida->id,
                    'costo_promedio' => 0.95,
                    'ultimo_costo' => 0.95,
                    'precio_venta_base' => 1.35,
                    'alicuota_iva' => 0.00, // Exento
                    'stock_minimo' => 10,
                    'stock_maximo' => 500,
                    'es_pesable' => false,
                    'es_combo' => false,
                    'unidades_por_caja' => 20,
                    'activo' => true,
                ]
            );
            \App\Models\InventarioDeposito::obtenerOCrear($prodHarina->id, $depositoId, 200.0);

            \App\Models\ProductoPresentacion::firstOrCreate(
                ['codigo_barras' => '7591001000208'],
                [
                    'producto_id' => $prodHarina->id,
                    'unidad_medida_id' => $undMedida->id,
                    'nombre' => 'Bulto x 20 Unidades',
                    'nombre_presentacion' => 'Bulto x 20 Unidades',
                    'unidades_por_paquete' => 20.00,
                    'factor_conversion' => 20.00,
                    'precio_paquete_usd' => 22.00,
                    'precio_unitario_usd' => 1.10,
                    'precio_venta_sugerido' => 22.00,
                    'es_principal' => true,
                    'activo' => true,
                ]
            );

            // Producto 2: Pasta Espagueti con Caja x 12
            $prodPasta = Producto::firstOrCreate(
                ['codigo_interno' => 'ART-PAS-01'],
                [
                    'codigo_barras' => '7591002000010',
                    'nombre' => 'Pasta Larga Espagueti 1Kg',
                    'descripcion' => 'Espagueti clásico de sémola de trigo durum',
                    'categoria_id' => $catAlimentos->id,
                    'unidad_medida_id' => $undMedida->id,
                    'costo_promedio' => 1.05,
                    'ultimo_costo' => 1.05,
                    'precio_venta_base' => 1.50,
                    'alicuota_iva' => 16.00,
                    'stock_minimo' => 10,
                    'stock_maximo' => 300,
                    'es_pesable' => false,
                    'es_combo' => false,
                    'unidades_por_caja' => 12,
                    'activo' => true,
                ]
            );
            \App\Models\InventarioDeposito::obtenerOCrear($prodPasta->id, $depositoId, 150.0);

            \App\Models\ProductoPresentacion::firstOrCreate(
                ['codigo_barras' => '7591002000125'],
                [
                    'producto_id' => $prodPasta->id,
                    'unidad_medida_id' => $undMedida->id,
                    'nombre' => 'Caja x 12 Unidades',
                    'nombre_presentacion' => 'Caja x 12 Unidades',
                    'unidades_por_paquete' => 12.00,
                    'factor_conversion' => 12.00,
                    'precio_paquete_usd' => 14.40,
                    'precio_unitario_usd' => 1.20,
                    'precio_venta_sugerido' => 14.40,
                    'es_principal' => true,
                    'activo' => true,
                ]
            );

            // Producto 3 (Combo): Combo Desayuno Criollo
            $prodComboDesayuno = Producto::firstOrCreate(
                ['codigo_interno' => 'CMB-DES-01'],
                [
                    'codigo_barras' => '7599001000015',
                    'nombre' => 'Combo Desayuno Criollo Familiar',
                    'descripcion' => 'Pack promocional: 2 Harinas de Maíz + 2 Pastas Espagueti',
                    'categoria_id' => $catAlimentos->id,
                    'unidad_medida_id' => $undMedida->id,
                    'costo_promedio' => 4.00,
                    'ultimo_costo' => 4.00,
                    'precio_venta_base' => 5.20,
                    'alicuota_iva' => 16.00,
                    'stock_minimo' => 5,
                    'stock_maximo' => 50,
                    'es_pesable' => false,
                    'es_combo' => true,
                    'unidades_por_caja' => 1,
                    'activo' => true,
                ]
            );

            \App\Models\ProductoComboItem::firstOrCreate(
                ['producto_combo_id' => $prodComboDesayuno->id, 'producto_componente_id' => $prodHarina->id],
                ['cantidad' => 2.0000]
            );
            \App\Models\ProductoComboItem::firstOrCreate(
                ['producto_combo_id' => $prodComboDesayuno->id, 'producto_componente_id' => $prodPasta->id],
                ['cantidad' => 2.0000]
            );
            $prodComboDesayuno->recalcularCostoCombo();

        } catch (\Throwable $e) {}

        // 7. Asegurar Conceptos Base de Nómina
        try {
            $servicioNomina = new ServicioNomina();
            $servicioNomina->asegurarConceptosBase();
        } catch (\Throwable $e) {
            // Silencioso si la conexión de BD no está activa en CLI
        }
    }
}
