<?php

namespace Database\Seeders;

use App\Models\CuentaContable;
use Illuminate\Database\Seeder;

/**
 * Seeder del Catálogo de Cuentas Contables Comercial (Estilo Saint / A2).
 */
class ContabilidadSeeder extends Seeder
{
    public function run(): void
    {
        $cuentas = [
            // 1. ACTIVO
            ['codigo' => '1', 'nombre' => 'ACTIVO', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 1, 'permite_movimiento' => false, 'cuenta_padre_codigo' => null],
            ['codigo' => '1.1', 'nombre' => 'ACTIVO CORRIENTE', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 2, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1'],
            ['codigo' => '1.1.01', 'nombre' => 'EFECTIVO Y EQUIVALENTES DE EFECTIVO', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1'],
            ['codigo' => '1.1.01.01', 'nombre' => 'CAJA GENERAL', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1.01'],
            ['codigo' => '1.1.01.01.001', 'nombre' => 'Caja Moneda Local', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.01.01'],
            ['codigo' => '1.1.01.01.002', 'nombre' => 'Caja Divisas (USD)', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.01.01'],
            ['codigo' => '1.1.01.03', 'nombre' => 'BANCOS NACIONALES', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1.01'],
            ['codigo' => '1.1.01.03.001', 'nombre' => 'Banco Principal Cuenta Corriente', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.01.03'],
            ['codigo' => '1.1.01.04', 'nombre' => 'BANCOS EXTRANJEROS', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1.01'],
            ['codigo' => '1.1.01.04.001', 'nombre' => 'Cuenta Custodia Zelle / Dólares', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.01.04'],
            ['codigo' => '1.1.02', 'nombre' => 'CUENTAS POR COBRAR COMERCIALES', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1'],
            ['codigo' => '1.1.02.01', 'nombre' => 'CLIENTES NACIONALES', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1.02'],
            ['codigo' => '1.1.02.01.001', 'nombre' => 'Cuentas por Cobrar Clientes', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.02.01'],
            ['codigo' => '1.1.03', 'nombre' => 'INVENTARIOS', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1'],
            ['codigo' => '1.1.03.01', 'nombre' => 'INVENTARIO DE MERCANCÍAS', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1.03'],
            ['codigo' => '1.1.03.01.001', 'nombre' => 'Inventario de Mercancía para la Venta', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.03.01'],
            ['codigo' => '1.1.04', 'nombre' => 'CRÉDITOS FISCALES', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1'],
            ['codigo' => '1.1.04.01', 'nombre' => 'CRÉDITO FISCAL IVA', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '1.1.04'],
            ['codigo' => '1.1.04.01.001', 'nombre' => 'Crédito Fiscal IVA Compras', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '1.1.04.01'],

            // 2. PASIVO
            ['codigo' => '2', 'nombre' => 'PASIVO', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 1, 'permite_movimiento' => false, 'cuenta_padre_codigo' => null],
            ['codigo' => '2.1', 'nombre' => 'PASIVO CORRIENTE', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 2, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2'],
            ['codigo' => '2.1.01', 'nombre' => 'CUENTAS POR PAGAR COMERCIALES', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1'],
            ['codigo' => '2.1.01.01', 'nombre' => 'PROVEEDORES', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1.01'],
            ['codigo' => '2.1.01.01.001', 'nombre' => 'Cuentas por Pagar Proveedores Nacionales', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '2.1.01.01'],
            ['codigo' => '2.1.02', 'nombre' => 'OBLIGACIONES TRIBUTARIAS', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1'],
            ['codigo' => '2.1.02.01', 'nombre' => 'DÉBITO FISCAL IVA', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1.02'],
            ['codigo' => '2.1.02.01.001', 'nombre' => 'Débito Fiscal IVA Ventas 16%', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '2.1.02.01'],
            ['codigo' => '2.1.03', 'nombre' => 'OBLIGACIONES LABORALES POR PAGAR', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1'],
            ['codigo' => '2.1.03.01', 'nombre' => 'SUELDOS Y SALARIOS POR PAGAR', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1.03'],
            ['codigo' => '2.1.03.01.001', 'nombre' => 'Sueldos y Salarios por Pagar Empleados', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '2.1.03.01'],
            ['codigo' => '2.1.03.02', 'nombre' => 'RETENCIONES DE NÓMINA POR ENTERAR', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 4, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '2.1.03'],
            ['codigo' => '2.1.03.02.001', 'nombre' => 'Retenciones SSO y Régimen Prestacional por Pagar', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '2.1.03.02'],

            // 3. PATRIMONIO
            ['codigo' => '3', 'nombre' => 'PATRIMONIO', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'ACREEDORA', 'nivel' => 1, 'permite_movimiento' => false, 'cuenta_padre_codigo' => null],
            ['codigo' => '3.1', 'nombre' => 'CAPITAL SOCIAL', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'ACREEDORA', 'nivel' => 2, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '3'],
            ['codigo' => '3.1.01.01.001', 'nombre' => 'Capital Social Suscrito y Pagado', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '3.1'],

            // 4. INGRESOS
            ['codigo' => '4', 'nombre' => 'INGRESOS', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'nivel' => 1, 'permite_movimiento' => false, 'cuenta_padre_codigo' => null],
            ['codigo' => '4.1', 'nombre' => 'INGRESOS OPERACIONALES', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'nivel' => 2, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '4'],
            ['codigo' => '4.1.01', 'nombre' => 'VENTAS', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '4.1'],
            ['codigo' => '4.1.01.01.001', 'nombre' => 'Ventas de Mercancía General', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '4.1.01'],

            // 5. COSTOS
            ['codigo' => '5', 'nombre' => 'COSTOS DE VENTAS', 'tipo' => 'COSTO', 'naturaleza' => 'DEUDORA', 'nivel' => 1, 'permite_movimiento' => false, 'cuenta_padre_codigo' => null],
            ['codigo' => '5.1', 'nombre' => 'COSTO DE MERCANCÍAS VENDIDAS', 'tipo' => 'COSTO', 'naturaleza' => 'DEUDORA', 'nivel' => 2, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '5'],
            ['codigo' => '5.1.01', 'nombre' => 'COSTO DE VENTAS OPERACIONAL', 'tipo' => 'COSTO', 'naturaleza' => 'DEUDORA', 'nivel' => 3, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '5.1'],
            ['codigo' => '5.1.01.01.001', 'nombre' => 'Costo de Mercancía Vendida', 'tipo' => 'COSTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '5.1.01'],

            // 6. GASTOS
            ['codigo' => '6', 'nombre' => 'GASTOS OPERACIONALES', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 1, 'permite_movimiento' => false, 'cuenta_padre_codigo' => null],
            ['codigo' => '6.1', 'nombre' => 'GASTOS DE PERSONAL Y ADMINISTRACIÓN', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 2, 'permite_movimiento' => false, 'cuenta_padre_codigo' => '6'],
            ['codigo' => '6.1.01.01.001', 'nombre' => 'Gasto de Sueldos y Salarios', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '6.1'],
            ['codigo' => '6.1.01.01.002', 'nombre' => 'Gasto de Bono de Alimentación', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '6.1'],
            ['codigo' => '6.1.01.01.003', 'nombre' => 'Gasto de Cargas y Aportes Patronales', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'nivel' => 5, 'permite_movimiento' => true, 'cuenta_padre_codigo' => '6.1'],
        ];

        $mapaIds = [];

        foreach ($cuentas as $cta) {
            $padreId = null;
            if ($cta['cuenta_padre_codigo'] && isset($mapaIds[$cta['cuenta_padre_codigo']])) {
                $padreId = $mapaIds[$cta['cuenta_padre_codigo']];
            }

            $creada = CuentaContable::firstOrCreate(
                ['codigo' => $cta['codigo']],
                [
                    'nombre' => $cta['nombre'],
                    'tipo' => $cta['tipo'],
                    'naturaleza' => $cta['naturaleza'],
                    'nivel' => $cta['nivel'],
                    'cuenta_padre_id' => $padreId,
                    'permite_movimiento' => $cta['permite_movimiento'],
                    'activo' => true,
                ]
            );

            $mapaIds[$cta['codigo']] = $creada->id;
        }
    }
}
