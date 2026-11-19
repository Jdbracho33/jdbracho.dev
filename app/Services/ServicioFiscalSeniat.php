<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\ComprobanteRetencion;
use App\Models\ComprobanteRetencionIslr;
use App\Models\Empresa;
use App\Models\Factura;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ServicioFiscalSeniat
{
    /**
     * Calcula de forma quirúrgica el IGTF (3%) únicamente sobre pagos en divisas
     * según la Providencia Administrativa SENIAT y la condición de Sujeto Pasivo Especial (SPE).
     *
     * @param array $pagos Lista de pagos con claves: ['metodo_codigo', 'monto_en_moneda', 'monto_equivalente_base', 'es_divisa']
     * @param float $tasaCambio Tasa oficial BCV
     * @param bool $empresaEsSPE Si la empresa está designada Sujeto Pasivo Especial
     * @return array Desglose del IGTF calculado
     */
    public function calcularIgtfQuirurgico(array $pagos, float $tasaCambio, bool $empresaEsSPE = true): array
    {
        if (!$empresaEsSPE || $tasaCambio <= 0) {
            return [
                'aplica_igtf' => false,
                'porcentaje' => 3.00,
                'base_divisas_usd' => 0.00,
                'base_divisas_ves' => 0.00,
                'monto_igtf_usd' => 0.00,
                'monto_igtf_ves' => 0.00,
            ];
        }

        $baseDivisasUsd = 0.00;
        $baseDivisasVes = 0.00;

        foreach ($pagos as $pago) {
            $codigo = strtoupper($pago['metodo_codigo'] ?? '');
            $esDivisa = (bool) ($pago['es_divisa'] ?? false);

            // Métodos que son divisas no bancarizadas en Bolívares:
            // Efectivo Divisa (USD/EUR), Zelle, Transferencia Internacional, Cripto (USDT)
            $esMetodoDivisa = $esDivisa || in_array($codigo, [
                'EFECTIVO_DIVISA',
                'EFECTIVO_USD',
                'ZELLE',
                'TRANSFERENCIA_INTERNACIONAL',
                'CRIPTO',
                'USDT',
                'COP',
            ]);

            // Se excluyen expresamente instrumentos en Bolívares: Efectivo Bs, Pago Móvil, Punto de Venta Débito
            $esInstrumentoBs = in_array($codigo, [
                'EFECTIVO_LOCAL',
                'EFECTIVO_BS',
                'PAGO_MOVIL',
                'PUNTO_VENTA',
                'BIOPAGO',
                'TRANSFERENCIA_BS',
                'CREDITO',
            ]);

            if ($esMetodoDivisa && !$esInstrumentoBs) {
                $montoBase = (float) ($pago['monto_equivalente_base'] ?? 0);
                $montoMoneda = (float) ($pago['monto_en_moneda'] ?? 0);

                $baseDivisasVes += $montoBase;
                $baseDivisasUsd += ($montoMoneda > 0 ? $montoMoneda : round($montoBase / $tasaCambio, 2));
            }
        }

        $baseDivisasVes = round($baseDivisasVes, 2);
        $baseDivisasUsd = round($baseDivisasUsd, 2);

        $montoIgtfVes = round($baseDivisasVes * 0.03, 2);
        $montoIgtfUsd = round($baseDivisasUsd * 0.03, 2);

        return [
            'aplica_igtf' => ($baseDivisasVes > 0),
            'porcentaje' => 3.00,
            'base_divisas_usd' => $baseDivisasUsd,
            'base_divisas_ves' => $baseDivisasVes,
            'monto_igtf_usd' => $montoIgtfUsd,
            'monto_igtf_ves' => $montoIgtfVes,
        ];
    }

    /**
     * Generar código QR y Hash Fiscal de validación para Imprenta Digital (PA 00093 / GO 43.484).
     */
    public function generarFirmaDigitalFiscal(Factura $factura, Empresa $empresa): array
    {
        $rifEmisor = preg_replace('/[^A-Za-z0-9]/', '', $empresa->identificacion_fiscal ?? 'J000000000');
        $rifCliente = preg_replace('/[^A-Za-z0-9]/', '', $factura->cliente->numero_documento ?? 'V00000000');
        $numeroFactura = $factura->numero_factura;
        $numeroControl = $factura->numero_control_fiscal;
        $montoTotalBs = number_format((float) $factura->total_neto_moneda_base, 2, '.', '');
        $montoIvaBs = number_format((float) ($factura->impuesto_general + $factura->impuesto_reducido + $factura->impuesto_suntuario), 2, '.', '');
        $fechaEmision = $factura->fecha_emision ? Carbon::parse($factura->fecha_emision)->format('Y-m-d') : now()->format('Y-m-d');

        // Cadena canónica para firma digital del SENIAT
        $cadenaFiscal = "RIF:{$rifEmisor}|NUM:{$numeroFactura}|CTRL:{$numeroControl}|FECHA:{$fechaEmision}|BASE:{$factura->base_imponible_general}|IVA:{$montoIvaBs}|TOTAL:{$montoTotalBs}|CLIENTE:{$rifCliente}";
        
        // Hash criptográfico SHA-256
        $hashFiscal = hash('sha256', $cadenaFiscal);

        // Estampado de URL QR de verificación del SENIAT
        $urlQrSeniat = "https://contribuyente.seniat.gob.ve/verificar-factura?emisor={$rifEmisor}&doc={$numeroFactura}&ctrl={$numeroControl}&total={$montoTotalBs}&hash=" . substr($hashFiscal, 0, 16);

        return [
            'hash_fiscal' => $hashFiscal,
            'codigo_qr_contenido' => $urlQrSeniat,
            'cadena_canonica' => $cadenaFiscal,
        ];
    }

    /**
     * Generar Archivo TXT reglamentario de Retenciones de IVA (Providencia SNAT/2015/0049)
     * Estructura requerida por el portal del SENIAT:
     * RIF Agente | Periodo | Fecha | O/C | Tipo Doc | RIF Proveedor | Num Factura | Num Control | Monto Total | Base Imponible | Monto Retenido | Num Doc Afectado | Num Comprobante | Monto Exento | Alícuota | Num Expediente
     */
    public function generarTxtRetencionesIva(string $periodoFiscal): string
    {
        $empresa = Empresa::obtener();
        $rifAgente = str_replace('-', '', strtoupper($empresa->identificacion_fiscal ?? 'J000000000'));

        $comprobantes = ComprobanteRetencion::where('periodo_fiscal', $periodoFiscal)
            ->where('estado', 'EMITIDO')
            ->get();

        $lineas = [];

        foreach ($comprobantes as $comp) {
            $rifProveedor = str_replace('-', '', strtoupper($comp->proveedor_rif));
            $periodo = str_replace('-', '', $comp->periodo_fiscal); // AAAAMM
            $fecha = Carbon::parse($comp->fecha_emision)->format('Y-m-d');
            $operacion = 'C'; // Compras
            $tipoDoc = '01'; // Factura
            $numFactura = $comp->numero_factura_afectada;
            $numControl = $comp->numero_control_afectada;
            $totalFactura = number_format((float) $comp->monto_total_factura, 2, '.', '');
            $baseImponible = number_format((float) $comp->base_imponible, 2, '.', '');
            $montoRetenido = number_format((float) $comp->monto_retenido, 2, '.', '');
            $numDocAfectado = '0';
            $numComprobante = $comp->numero_comprobante;
            $montoExento = number_format((float) $comp->monto_exento, 2, '.', '');
            $alicuota = number_format((float) $comp->alicuota_iva, 2, '.', '');
            $numExpediente = '0';

            $lineas[] = implode("\t", [
                $rifAgente,
                $periodo,
                $fecha,
                $operacion,
                $tipoDoc,
                $rifProveedor,
                $numFactura,
                $numControl,
                $totalFactura,
                $baseImponible,
                $montoRetenido,
                $numDocAfectado,
                $numComprobante,
                $montoExento,
                $alicuota,
                $numExpediente,
            ]);
        }

        return implode("\r\n", $lineas);
    }

    /**
     * Generar Archivo XML reglamentario de Retenciones de ISLR (Decreto 1.808) para carga masiva SENIAT.
     */
    public function generarXmlRetencionesIslr(string $periodoFiscal): string
    {
        $empresa = Empresa::obtener();
        $rifAgente = str_replace('-', '', strtoupper($empresa->identificacion_fiscal ?? 'J000000000'));
        $periodo = str_replace('-', '', $periodoFiscal);

        $comprobantes = ComprobanteRetencionIslr::where('periodo_fiscal', $periodoFiscal)
            ->where('estado', 'EMITIDO')
            ->get();

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="ISO-8859-1"?><RelacionRetencionesISLR></RelacionRetencionesISLR>');
        $xml->addAttribute('RifAgente', $rifAgente);
        $xml->addAttribute('Periodo', $periodo);

        foreach ($comprobantes as $comp) {
            $detalle = $xml->addChild('DetalleRetencion');
            $detalle->addChild('RifRetenido', str_replace('-', '', strtoupper($comp->proveedor_rif)));
            $detalle->addChild('NumeroFactura', $comp->numero_factura_afectada);
            $detalle->addChild('NumeroControl', $comp->numero_control_afectada);
            $detalle->addChild('FechaOperacion', Carbon::parse($comp->fecha_emision)->format('d/m/Y'));
            $detalle->addChild('CodigoConcepto', $comp->codigo_concepto_seniat);
            $detalle->addChild('MontoOperacion', number_format((float) $comp->base_imponible, 2, '.', ''));
            $detalle->addChild('PorcentajeRetencion', number_format((float) $comp->porcentaje_retencion, 2, '.', ''));
        }

        return $xml->asXML();
    }

    /**
     * Consolidar Libro de Ventas mensual con desglose reglamentario de alícuotas.
     */
    public function obtenerLibroVentas(int $anio, int $mes): Collection
    {
        return Factura::with(['cliente'])
            ->whereYear('fecha_emision', $anio)
            ->whereMonth('fecha_emision', $mes)
            ->whereIn('estado', ['PAGADA', 'PENDIENTE', 'PARCIAL', 'ANULADA'])
            ->orderBy('fecha_emision', 'asc')
            ->orderBy('numero_factura', 'asc')
            ->get()
            ->map(function (Factura $factura, $indice) {
                $esAnulada = ($factura->estado === 'ANULADA');
                $signo = ($factura->tipo_documento === 'NOTA_CREDITO') ? -1 : 1;

                return [
                    'operacion_nro' => $indice + 1,
                    'fecha' => $factura->fecha_emision ? Carbon::parse($factura->fecha_emision)->format('d/m/Y') : '',
                    'rif_cliente' => $factura->cliente->numero_documento ?? 'V-00000000',
                    'nombre_cliente' => $factura->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL',
                    'tipo_documento' => $factura->tipo_documento,
                    'numero_factura' => $factura->numero_factura,
                    'numero_control' => $factura->numero_control_fiscal,
                    'factura_afectada' => $factura->factura_afectada_numero ?? ($factura->facturaOrigen?->numero_factura ?? ''),
                    'total_ventas_con_iva' => $esAnulada ? 0 : round($factura->total_neto_moneda_base * $signo, 2),
                    'ventas_exentas' => $esAnulada ? 0 : round($factura->monto_exento * $signo, 2),
                    'base_general' => $esAnulada ? 0 : round($factura->base_imponible_general * $signo, 2),
                    'iva_general' => $esAnulada ? 0 : round($factura->impuesto_general * $signo, 2),
                    'base_reducida' => $esAnulada ? 0 : round($factura->base_imponible_reducida * $signo, 2),
                    'iva_reducido' => $esAnulada ? 0 : round($factura->impuesto_reducido * $signo, 2),
                    'base_suntuaria' => $esAnulada ? 0 : round(($factura->base_imponible_suntuaria ?? 0) * $signo, 2),
                    'iva_suntuario' => $esAnulada ? 0 : round(($factura->impuesto_suntuario ?? 0) * $signo, 2),
                    'igtf_percibido' => $esAnulada ? 0 : round(($factura->monto_igtf_base ?? 0) * $signo, 2),
                    'estado' => $factura->estado,
                ];
            });
    }

    /**
     * Consolidar Libro de Compras mensual con desglose reglamentario de crédito fiscal.
     */
    public function obtenerLibroCompras(int $anio, int $mes): Collection
    {
        return Compra::with(['proveedor'])
            ->whereYear('fecha_registro', $anio)
            ->whereMonth('fecha_registro', $mes)
            ->orderBy('fecha_registro', 'asc')
            ->get()
            ->map(function (Compra $compra, $indice) {
                return [
                    'operacion_nro' => $indice + 1,
                    'fecha_emision' => $compra->fecha_emision ? Carbon::parse($compra->fecha_emision)->format('d/m/Y') : '',
                    'fecha_registro' => $compra->fecha_registro ? Carbon::parse($compra->fecha_registro)->format('d/m/Y') : '',
                    'rif_proveedor' => $compra->proveedor->numero_documento ?? 'J-00000000-0',
                    'nombre_proveedor' => $compra->proveedor->nombre_razon_social ?? 'PROVEEDOR VARIOS',
                    'numero_factura' => $compra->numero_factura_proveedor,
                    'numero_control' => $compra->numero_control_proveedor,
                    'total_compras_con_iva' => (float) $compra->total_neto_moneda_base,
                    'compras_exentas' => (float) $compra->monto_exento,
                    'base_general' => (float) $compra->base_imponible_general,
                    'credito_iva_general' => (float) $compra->impuesto_general,
                    'base_reducida' => (float) $compra->base_imponible_reducida,
                    'credito_iva_reducido' => (float) $compra->impuesto_reducido,
                    'estado' => $compra->estado,
                ];
            });
    }
}
