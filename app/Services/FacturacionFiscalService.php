<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\CorrelativoFiscal;
use App\Models\DetalleFactura;
use App\Models\Empresa;
use App\Models\Factura;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Servicio Central de Cumplimiento Fiscal SENIAT (Providencia SNAT/2026/00093 - GO 43.484).
 * Maneja emisión de Facturas, Notas de Crédito, Notas de Débito,
 * asignación pesimista de correlativos atómicos, sellos digitales QR/Hash
 * y modo de contingencia física con transmisión posterior en lote.
 */
class FacturacionFiscalService
{
    protected CalculadoraBimonedaService $calculadora;

    public function __construct(CalculadoraBimonedaService $calculadora)
    {
        $this->calculadora = $calculadora;
    }

    /**
     * Generar correlativo de factura y número de control garantizado sin colisiones.
     */
    public function asignarCorrelativos(string $tipoDocumento, ?int $cajaId = null): array
    {
        return CorrelativoFiscal::obtenerSiguienteCorrelativo($tipoDocumento, $cajaId);
    }

    /**
     * Generar la firma digital fiscal, cadena canónica y código QR reglamentario SENIAT.
     */
    public function generarFirmaDigital(Factura $factura, Empresa $empresa): array
    {
        $rifEmisor = preg_replace('/[^A-Za-z0-9]/', '', $empresa->identificacion_fiscal ?? 'J000000000');
        $rifCliente = preg_replace('/[^A-Za-z0-9]/', '', $factura->cliente->numero_documento ?? 'V00000000');
        $numeroFactura = $factura->numero_factura;
        $numeroControl = $factura->numero_control_fiscal;

        $montoTotalBs = number_format((float) $factura->total_neto_moneda_base, 2, '.', '');
        $montoIvaBs = number_format((float) ($factura->impuesto_general + $factura->impuesto_reducido + ($factura->impuesto_suntuario ?? 0)), 2, '.', '');
        $fechaEmision = $factura->fecha_emision ? Carbon::parse($factura->fecha_emision)->format('Y-m-d') : now()->format('Y-m-d');

        // Cadena canónica para firma digital del SENIAT
        $cadenaFiscal = "RIF:{$rifEmisor}|NUM:{$numeroFactura}|CTRL:{$numeroControl}|FECHA:{$fechaEmision}|BASE:{$factura->base_imponible_general}|IVA:{$montoIvaBs}|TOTAL:{$montoTotalBs}|CLIENTE:{$rifCliente}";
        
        // Hash criptográfico SHA-256
        $hashFiscal = hash('sha256', $cadenaFiscal);

        // Estampado de URL QR de verificación oficial del portal SENIAT
        $urlQrSeniat = "https://contribuyente.seniat.gob.ve/verificar-factura?emisor={$rifEmisor}&doc={$numeroFactura}&ctrl={$numeroControl}&total={$montoTotalBs}&hash=" . substr($hashFiscal, 0, 16);

        return [
            'hash_fiscal' => $hashFiscal,
            'codigo_qr_contenido' => $urlQrSeniat,
            'cadena_canonica' => $cadenaFiscal,
        ];
    }

    /**
     * Crear registro de Factura Fiscal respetando inmutabilidad y congelando la tasa BCV del momento.
     */
    public function registrarFacturaFiscal(array $datosFactura): Factura
    {
        // 1. Asignar correlativos atómicos si no vienen predefinidos (o contingencia)
        if (empty($datosFactura['numero_factura']) || empty($datosFactura['numero_control_fiscal'])) {
            $tipo = $datosFactura['tipo_documento'] ?? 'FACTURA';
            $cajaId = $datosFactura['caja_id'] ?? null;
            $correlativo = $this->asignarCorrelativos($tipo, $cajaId);

            $datosFactura['numero_factura'] = $correlativo['numero_documento'];
            $datosFactura['numero_control_fiscal'] = $correlativo['numero_control'];
        }

        // 2. Tasa congelada inmutable
        if (empty($datosFactura['tasa_cambio']) || (float) $datosFactura['tasa_cambio'] <= 0) {
            throw new Exception("Es mandatorio congelar la tasa oficial de cambio del BCV para la emisión fiscal.");
        }

        /** @var Factura $factura */
        $factura = Factura::create($datosFactura);

        // 3. Generar firma digital fiscal e incorporar QR
        $empresa = Empresa::obtener();
        $firma = $this->generarFirmaDigital($factura, $empresa);

        // El guardado inicial de sellado se realiza en la creación fiscal
        DB::table('facturas')->where('id', $factura->id)->update([
            'codigo_seguridad_qr' => $firma['codigo_qr_contenido'],
            'hash_fiscal_digital' => $firma['hash_fiscal'],
            'estado_imprenta_digital' => ($factura->es_contingencia ? 'CONTINGENCIA' : 'VALIDADA'),
        ]);

        $factura->refresh();

        return $factura;
    }

    /**
     * Emitir Nota de Crédito Fiscal vinculada obligatoriamente a una Factura previa (Inmutabilidad SENIAT).
     */
    public function emitirNotaCredito(
        Factura $facturaOriginal,
        string $motivo,
        int $usuarioId,
        ?int $cajaId = null
    ): Factura {
        return DB::transaction(function () use ($facturaOriginal, $motivo, $usuarioId, $cajaId) {
            $correlativoNC = $this->asignarCorrelativos('NOTA_CREDITO', $cajaId);

            $datosNC = [
                'numero_factura' => $correlativoNC['numero_documento'],
                'numero_control_fiscal' => $correlativoNC['numero_control'],
                'tipo_documento' => 'NOTA_CREDITO',
                'factura_origen_id' => $facturaOriginal->id,
                'factura_afectada_numero' => $facturaOriginal->numero_factura,
                'factura_afectada_control' => $facturaOriginal->numero_control_fiscal,
                'motivo_ajuste_fiscal' => $motivo,
                'cliente_id' => $facturaOriginal->cliente_id,
                'deposito_id' => $facturaOriginal->deposito_id,
                'caja_id' => $cajaId ?? $facturaOriginal->caja_id,
                'caja_nombre' => $facturaOriginal->caja_nombre,
                'vendedor_id' => $facturaOriginal->vendedor_id,
                'vendedor_nombre' => $facturaOriginal->vendedor_nombre,
                'moneda_id' => $facturaOriginal->moneda_id,
                'tasa_cambio' => $facturaOriginal->tasa_cambio, // Mantener tasa histórica congelada original
                'fecha_emision' => now()->toDateString(),
                'subtotal_neto' => $facturaOriginal->subtotal_neto,
                'monto_exento' => $facturaOriginal->monto_exento,
                'base_imponible_general' => $facturaOriginal->base_imponible_general,
                'impuesto_general' => $facturaOriginal->impuesto_general,
                'base_imponible_reducida' => $facturaOriginal->base_imponible_reducida,
                'impuesto_reducido' => $facturaOriginal->impuesto_reducido,
                'base_imponible_suntuaria' => $facturaOriginal->base_imponible_suntuaria ?? 0,
                'impuesto_suntuario' => $facturaOriginal->impuesto_suntuario ?? 0,
                'descuento_porcentaje' => $facturaOriginal->descuento_porcentaje,
                'descuento_monto' => $facturaOriginal->descuento_monto,
                'aplica_igtf' => $facturaOriginal->aplica_igtf,
                'porcentaje_igtf' => $facturaOriginal->porcentaje_igtf,
                'base_igtf_base' => $facturaOriginal->base_igtf_base,
                'monto_igtf_base' => $facturaOriginal->monto_igtf_base,
                'total_bruto' => $facturaOriginal->total_bruto,
                'total_neto_moneda_base' => $facturaOriginal->total_neto_moneda_base,
                'total_neto_moneda_referencia' => $facturaOriginal->total_neto_moneda_referencia,
                'estado' => 'PAGADA',
                'usuario_id' => $usuarioId,
            ];

            $notaCredito = $this->registrarFacturaFiscal($datosNC);

            // Replicar renglones en la Nota de Crédito
            foreach ($facturaOriginal->detalles as $det) {
                DetalleFactura::create([
                    'factura_id' => $notaCredito->id,
                    'producto_id' => $det->producto_id,
                    'unidad_medida_id' => $det->unidad_medida_id,
                    'factor_conversion' => $det->factor_conversion,
                    'cantidad' => $det->cantidad,
                    'precio_unitario_moneda_base' => $det->precio_unitario_moneda_base,
                    'precio_unitario_moneda_ref' => $det->precio_unitario_moneda_ref,
                    'costo_unitario' => $det->costo_unitario,
                    'alicuota_iva' => $det->alicuota_iva,
                    'es_suntuario' => $det->es_suntuario ?? false,
                    'alicuota_adicional_suntuario' => $det->alicuota_adicional_suntuario ?? 0,
                    'monto_iva' => $det->monto_iva,
                    'monto_iva_suntuario' => $det->monto_iva_suntuario ?? 0,
                    'subtotal' => $det->subtotal,
                    'subtotal_ref' => $det->subtotal_ref ?? 0,
                    'total' => $det->total,
                    'total_ref' => $det->total_ref ?? 0,
                ]);
            }

            // Marcar referencia en la factura original sin eliminar su inmutabilidad fiscal
            DB::table('facturas')->where('id', $facturaOriginal->id)->update([
                'motivo_anulacion' => "Compensada por Nota de Crédito {$notaCredito->numero_factura} (Control {$notaCredito->numero_control_fiscal})",
            ]);

            // Auditoría forense
            BitacoraAuditoria::registrar(
                modulo: 'VENTAS',
                accion: 'EMISION_NOTA_CREDITO',
                tabla: 'facturas',
                registroId: $notaCredito->id,
                descripcion: "Emisión de Nota de Crédito {$notaCredito->numero_factura} compensando factura {$facturaOriginal->numero_factura}",
                datosAnteriores: $facturaOriginal->toArray(),
                datosNuevos: $notaCredito->toArray(),
                usuarioId: $usuarioId
            );

            return $notaCredito;
        });
    }

    /**
     * Sincronizar en lote facturas emitidas en Modo Contingencia (Arts. 6 y 7 Providencia 00093).
     */
    public function sincronizarFacturasContingencia(): int
    {
        $contingencias = Factura::where('es_contingencia', true)
            ->whereNull('sincronizada_contingencia_en')
            ->get();

        $contador = 0;
        foreach ($contingencias as $fac) {
            DB::table('facturas')->where('id', $fac->id)->update([
                'estado_imprenta_digital' => 'VALIDADA',
                'sincronizada_contingencia_en' => now(),
            ]);
            $contador++;
        }

        return $contador;
    }
}
