<?php

namespace Database\Seeders;

use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\TasaCambio;
use Illuminate\Database\Seeder;

/**
 * Seeder del Módulo Multimoneda y Métodos de Pago.
 */
class MonedaSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Monedas Oficiales
        $monedaBase = Moneda::firstOrCreate(
            ['codigo' => 'VES'],
            [
                'nombre' => 'Bolívar Digital',
                'simbolo' => 'Bs.',
                'es_moneda_base' => true,
                'es_referencia' => false,
                'activo' => true,
            ]
        );

        $monedaRef = Moneda::firstOrCreate(
            ['codigo' => 'USD'],
            [
                'nombre' => 'Dólar Estadounidense',
                'simbolo' => '$',
                'es_moneda_base' => false,
                'es_referencia' => true,
                'activo' => true,
            ]
        );

        $monedaEur = Moneda::firstOrCreate(
            ['codigo' => 'EUR'],
            [
                'nombre' => 'Euro',
                'simbolo' => '€',
                'es_moneda_base' => false,
                'es_referencia' => false,
                'activo' => true,
            ]
        );

        $monedaCop = Moneda::firstOrCreate(
            ['codigo' => 'COP'],
            [
                'nombre' => 'Peso Colombiano',
                'simbolo' => 'COL$',
                'es_moneda_base' => false,
                'es_referencia' => false,
                'activo' => true,
            ]
        );

        // 2. Tasas de Cambio Iniciales (actualizarTasaOficial evita violaciones de índice único)
        TasaCambio::actualizarTasaOficial(
            45.5000,
            'Banco Central / Oficial',
            now()->toDateString(),
            'USD',
            'VES'
        );

        TasaCambio::actualizarTasaOficial(
            49.2000,
            'Banco Central / Oficial',
            now()->toDateString(),
            'EUR',
            'VES'
        );

        // 3. Métodos de Pago (Multimoneda y Split Payment)
        $metodos = [
            [
                'nombre' => 'Efectivo Moneda Local (Bs.)',
                'codigo' => 'EFECTIVO_LOCAL',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => false,
                'permite_cambio' => true,
                'cuenta_contable_codigo' => '1.1.01.01.001',
            ],
            [
                'nombre' => 'Efectivo Dólares ($)',
                'codigo' => 'EFECTIVO_DIVISA',
                'moneda_id' => $monedaRef->id,
                'requiere_referencia' => false,
                'permite_cambio' => true,
                'cuenta_contable_codigo' => '1.1.01.01.002',
            ],
            [
                'nombre' => 'Efectivo Euros (€)',
                'codigo' => 'EFECTIVO_EUR',
                'moneda_id' => $monedaEur->id,
                'requiere_referencia' => false,
                'permite_cambio' => true,
                'cuenta_contable_codigo' => '1.1.01.01.002',
            ],
            [
                'nombre' => 'Punto de Venta / Tarjeta Débito',
                'codigo' => 'PUNTO_VENTA',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
            ],
            [
                'nombre' => 'Pago Móvil Interbancario',
                'codigo' => 'PAGO_MOVIL',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
            ],
            [
                'nombre' => 'Transferencia Bancaria Nacional',
                'codigo' => 'TRANSFERENCIA',
                'moneda_id' => $monedaBase->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.03.001',
            ],
            [
                'nombre' => 'Zelle (USD)',
                'codigo' => 'ZELLE',
                'moneda_id' => $monedaRef->id,
                'requiere_referencia' => true,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.01.04.001',
            ],
            [
                'nombre' => 'Crédito Comercial (Cuentas por Cobrar)',
                'codigo' => 'CREDITO',
                'moneda_id' => null,
                'requiere_referencia' => false,
                'permite_cambio' => false,
                'cuenta_contable_codigo' => '1.1.02.01.001',
            ],
        ];

        foreach ($metodos as $metodo) {
            MetodoPago::firstOrCreate(
                ['codigo' => $metodo['codigo']],
                $metodo
            );
        }
    }
}
