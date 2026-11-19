<?php

namespace Database\Factories;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Deposito;
use App\Models\Factura;
use App\Models\Moneda;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory al estilo Coderfree (Víctor Arana) para generar Facturas bimoneda realistas con cumplimiento fiscal venezolano.
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Factura>
 */
class FacturaFactory extends Factory
{
    protected $model = Factura::class;

    public function definition(): array
    {
        $faker = fake('es_ES');
        $correlativo = $faker->unique()->numberBetween(1000, 999999);
        $tasaBcv = 45.5000;

        $subtotal = $faker->randomFloat(2, 500.00, 15000.00);
        $exento = $faker->randomFloat(2, 0.00, 500.00);
        $baseGeneral = $subtotal - $exento;
        $ivaGeneral = round($baseGeneral * 0.16, 2);
        $aplicaIgtf = $faker->boolean(40);
        $montoIgtfBase = $aplicaIgtf ? round($subtotal * 0.03, 2) : 0.00;
        $totalNetoBase = $subtotal + $ivaGeneral + $montoIgtfBase;
        $totalNetoRef = round($totalNetoBase / $tasaBcv, 2);

        $numeroFactura = 'FAC-' . str_pad((string) $correlativo, 8, '0', STR_PAD_LEFT);
        $numeroControl = '00-' . str_pad((string) $correlativo, 8, '0', STR_PAD_LEFT);

        return [
            'numero_factura' => $numeroFactura,
            'numero_control_fiscal' => $numeroControl,
            'tipo_documento' => 'FACTURA',
            'cliente_id' => Cliente::inRandomOrder()->first()?->id ?? 1,
            'deposito_id' => Deposito::inRandomOrder()->first()?->id ?? 1,
            'caja_id' => Caja::inRandomOrder()->first()?->id ?? 1,
            'caja_nombre' => 'Caja Principal POS',
            'vendedor_id' => Vendedor::inRandomOrder()->first()?->id ?? 1,
            'vendedor_nombre' => 'Vendedor de Mostrador',
            'moneda_id' => Moneda::where('es_moneda_base', true)->first()?->id ?? 1,
            'tasa_cambio' => $tasaBcv,
            'fecha_emision' => $faker->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'fecha_vencimiento' => now()->addDays(15)->format('Y-m-d'),
            'subtotal_neto' => $subtotal,
            'monto_exento' => $exento,
            'base_imponible_general' => $baseGeneral,
            'impuesto_general' => $ivaGeneral,
            'base_imponible_reducida' => 0.00,
            'impuesto_reducido' => 0.00,
            'base_imponible_suntuaria' => 0.00,
            'impuesto_suntuario' => 0.00,
            'descuento_porcentaje' => 0.00,
            'descuento_monto' => 0.00,
            'aplica_igtf' => $aplicaIgtf,
            'porcentaje_igtf' => 3.00,
            'base_igtf_base' => $aplicaIgtf ? $subtotal : 0.00,
            'monto_igtf_base' => $montoIgtfBase,
            'base_igtf_ref' => $aplicaIgtf ? round($subtotal / $tasaBcv, 2) : 0.00,
            'monto_igtf_ref' => $aplicaIgtf ? round($montoIgtfBase / $tasaBcv, 2) : 0.00,
            'total_bruto' => $subtotal + $ivaGeneral,
            'total_neto_moneda_base' => $totalNetoBase,
            'total_neto_moneda_referencia' => $totalNetoRef,
            'monto_recibido_base' => $totalNetoBase,
            'monto_recibido_ref' => $totalNetoRef,
            'monto_cambio_base' => 0.00,
            'monto_cambio_ref' => 0.00,
            'metodo_cambio' => 'EFECTIVO_BS',
            'estado_imprenta_digital' => 'VALIDADA',
            'codigo_seguridad_qr' => 'https://contribuyente.seniat.gob.ve/verificar-factura?doc=' . $numeroFactura,
            'hash_fiscal_digital' => hash('sha256', $numeroFactura . $numeroControl),
            'estado' => 'PAGADA',
            'usuario_id' => Usuario::inRandomOrder()->first()?->id ?? 1,
        ];
    }
}
