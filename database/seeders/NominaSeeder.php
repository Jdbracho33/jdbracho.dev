<?php

namespace Database\Seeders;

use App\Models\Cargo;
use App\Models\ConceptoNomina;
use App\Models\Departamento;
use App\Models\Empleado;
use Illuminate\Database\Seeder;

/**
 * Seeder del Módulo de Nómina y Recursos Humanos.
 */
class NominaSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Departamentos
        $depAdmin = Departamento::firstOrCreate(
            ['nombre' => 'Administración y Finanzas'],
            ['descripcion' => 'Gerencia, contabilidad y tesorería', 'activo' => true]
        );

        $depVentas = Departamento::firstOrCreate(
            ['nombre' => 'Ventas y Atención al Cliente'],
            ['descripcion' => 'Cajeros, promotores y vendedores', 'activo' => true]
        );

        $depAlmacen = Departamento::firstOrCreate(
            ['nombre' => 'Almacén y Logística'],
            ['descripcion' => 'Recepción, despacho y control de inventario', 'activo' => true]
        );

        // 2. Cargos
        $cargoGerente = Cargo::firstOrCreate(
            ['nombre' => 'Gerente Administrativo', 'departamento_id' => $depAdmin->id],
            ['salario_base_mensual' => 850.00, 'activo' => true]
        );

        $cargoContador = Cargo::firstOrCreate(
            ['nombre' => 'Contador General', 'departamento_id' => $depAdmin->id],
            ['salario_base_mensual' => 600.00, 'activo' => true]
        );

        $cargoCajero = Cargo::firstOrCreate(
            ['nombre' => 'Cajero de Punto de Venta', 'departamento_id' => $depVentas->id],
            ['salario_base_mensual' => 350.00, 'activo' => true]
        );

        $cargoAlmacenista = Cargo::firstOrCreate(
            ['nombre' => 'Operador de Montacargas y Almacén', 'departamento_id' => $depAlmacen->id],
            ['salario_base_mensual' => 380.00, 'activo' => true]
        );

        // 3. Conceptos de Nómina (Asignaciones y Deducciones Parafiscales)
        $conceptos = [
            [
                'codigo' => 'ASIG-01',
                'descripcion' => 'Sueldo Básico Quincenal',
                'tipo' => 'ASIGNACION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 50.00, // 50% del mensual en quincena
                'monto_fijo' => 0,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '6.1.01.01.001',
            ],
            [
                'codigo' => 'ASIG-02',
                'descripcion' => 'Bono de Alimentación (Cesta Ticket)',
                'tipo' => 'ASIGNACION',
                'tipo_calculo' => 'FIJO',
                'porcentaje' => 0,
                'monto_fijo' => 40.00,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '6.1.01.01.002',
            ],
            [
                'codigo' => 'DEDUC-01',
                'descripcion' => 'Seguro Social Obligatorio (SSO - 4%)',
                'tipo' => 'DEDUCCION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 4.00,
                'monto_fijo' => 0,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '2.1.03.02.001',
            ],
            [
                'codigo' => 'DEDUC-02',
                'descripcion' => 'Régimen Prestacional de Empleo / Paro Forzoso (0.5%)',
                'tipo' => 'DEDUCCION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 0.50,
                'monto_fijo' => 0,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '2.1.03.02.001',
            ],
            [
                'codigo' => 'DEDUC-03',
                'descripcion' => 'Fondo de Ahorro Habitacional (FAOV - 1%)',
                'tipo' => 'DEDUCCION',
                'tipo_calculo' => 'PORCENTAJE',
                'porcentaje' => 1.00,
                'monto_fijo' => 0,
                'aplica_a_todos' => true,
                'cuenta_contable_codigo' => '2.1.03.02.001',
            ],
        ];

        foreach ($conceptos as $con) {
            ConceptoNomina::firstOrCreate(['codigo' => $con['codigo']], $con);
        }

        // 4. Empleados de Demostración
        $empleados = [
            [
                'cargo_id' => $cargoGerente->id,
                'tipo_documento' => 'V',
                'numero_documento' => 'V-15890123',
                'nombres' => 'Alejandro Rafael',
                'apellidos' => 'Mendoza Silva',
                'email' => 'alejandro.mendoza@empresa.com',
                'telefono' => '0414-1234567',
                'fecha_ingreso' => '2021-01-15',
                'salario_base' => 850.00,
                'frecuencia_pago' => 'QUINCENAL',
                'cuenta_bancaria' => '0102-0001-22-0000123456',
                'estado' => 'ACTIVO',
            ],
            [
                'cargo_id' => $cargoCajero->id,
                'tipo_documento' => 'V',
                'numero_documento' => 'V-24567890',
                'nombres' => 'Mariana Coromoto',
                'apellidos' => 'Pérez Ramos',
                'email' => 'mariana.perez@empresa.com',
                'telefono' => '0424-9876543',
                'fecha_ingreso' => '2022-06-01',
                'salario_base' => 350.00,
                'frecuencia_pago' => 'QUINCENAL',
                'cuenta_bancaria' => '0105-0002-33-0000789012',
                'estado' => 'ACTIVO',
            ],
            [
                'cargo_id' => $cargoAlmacenista->id,
                'tipo_documento' => 'V',
                'numero_documento' => 'V-20345678',
                'nombres' => 'José Gregorio',
                'apellidos' => 'Hernández Lucena',
                'email' => 'jose.hernandez@empresa.com',
                'telefono' => '0412-5556677',
                'fecha_ingreso' => '2023-03-10',
                'salario_base' => 380.00,
                'frecuencia_pago' => 'QUINCENAL',
                'cuenta_bancaria' => '0134-0003-44-0000345678',
                'estado' => 'ACTIVO',
            ],
        ];

        foreach ($empleados as $emp) {
            Empleado::firstOrCreate(['numero_documento' => $emp['numero_documento']], $emp);
        }
    }
}
