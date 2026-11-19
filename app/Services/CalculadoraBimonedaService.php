<?php

namespace App\Services;

use Exception;

/**
 * Servicio Especializado de Aritmética Exacta Bimoneda y Cálculos Fiscales SENIAT.
 * Diseñado para evitar descuadres de céntimos en conversiones USD <-> VES,
 * alícuotas de IVA granulares, IGTF quirúrgico del 3% y vuelto cruzado.
 */
class CalculadoraBimonedaService
{
    /**
     * Alícuotas oficiales de IVA vigentes en Venezuela.
     */
    public const IVA_GENERAL = 16.00;
    public const IVA_REDUCIDO = 8.00;
    public const IVA_SUNTUARIO = 15.00;
    public const IVA_EXENTO = 0.00;
    public const PORCENTAJE_IGTF = 3.00;

    /**
     * Redondear un valor a la precisión deseada con control estricto de coma flotante.
     */
    public function redondear(float|string $monto, int $decimales = 2): float
    {
        return round((float) $monto, $decimales, PHP_ROUND_HALF_UP);
    }

    /**
     * Convertir monto de divisa de referencia (USD) a moneda base (VES).
     */
    public function convertirRefABase(float $montoRef, float $tasaCambio, int $decimales = 4): float
    {
        if ($tasaCambio <= 0) {
            throw new Exception("La tasa de cambio oficial debe ser mayor a cero.");
        }
        return $this->redondear($montoRef * $tasaCambio, $decimales);
    }

    /**
     * Convertir monto de moneda base (VES) a divisa de referencia (USD).
     */
    public function convertirBaseARef(float $montoBase, float $tasaCambio, int $decimales = 2): float
    {
        if ($tasaCambio <= 0) {
            return 0.00;
        }
        return $this->redondear($montoBase / $tasaCambio, $decimales);
    }

    /**
     * Calcular los subtotales e impuestos de una línea de factura con alta precisión (4 decimales base).
     */
    public function calcularLinea(
        float $cantidad,
        float $precioUnitarioRef,
        float $tasaCambio,
        float $alicuotaIva = self::IVA_GENERAL,
        bool $esSuntuario = false
    ): array {
        $precioUnitarioBase = $this->convertirRefABase($precioUnitarioRef, $tasaCambio, 4);

        $subtotalBase = $this->redondear($precioUnitarioBase * $cantidad, 4);
        $subtotalRef = $this->redondear($precioUnitarioRef * $cantidad, 2);

        $alicuotaSuntuario = $esSuntuario ? self::IVA_SUNTUARIO : 0.00;

        $montoIvaBase = $this->redondear(($subtotalBase * $alicuotaIva) / 100, 4);
        $montoSuntuarioBase = $this->redondear(($subtotalBase * $alicuotaSuntuario) / 100, 4);

        $totalBase = $this->redondear($subtotalBase + $montoIvaBase + $montoSuntuarioBase, 4);
        $totalRef = $this->convertirBaseARef($totalBase, $tasaCambio, 2);

        return [
            'cantidad' => $cantidad,
            'precio_unitario_ref' => $this->redondear($precioUnitarioRef, 2),
            'precio_unitario_base' => $precioUnitarioBase,
            'alicuota_iva' => $this->redondear($alicuotaIva, 2),
            'es_suntuario' => $esSuntuario,
            'alicuota_suntuario' => $alicuotaSuntuario,
            'subtotal_base' => $this->redondear($subtotalBase, 2),
            'subtotal_base_exacto' => $subtotalBase,
            'subtotal_ref' => $subtotalRef,
            'monto_iva_base' => $this->redondear($montoIvaBase, 2),
            'monto_suntuario_base' => $this->redondear($montoSuntuarioBase, 2),
            'total_base' => $this->redondear($totalBase, 2),
            'total_base_exacto' => $totalBase,
            'total_ref' => $totalRef,
        ];
    }

    /**
     * Consolidar el resumen financiero de una lista de líneas de carrito.
     */
    public function consolidarTotales(
        array $lineas,
        float $tasaCambio,
        float $descuentoPorcentaje = 0.00
    ): array {
        $subtotalBase = 0.0000;
        $exentoBase = 0.0000;
        $baseGeneral = 0.0000;
        $ivaGeneral = 0.0000;
        $baseReducida = 0.0000;
        $ivaReducido = 0.0000;
        $baseSuntuaria = 0.0000;
        $ivaSuntuario = 0.0000;

        foreach ($lineas as $item) {
            $cantidad = (float) ($item['cantidad'] ?? 1);
            $precioRef = (float) ($item['precio_unitario_ref'] ?? 0);
            $alicuota = (float) ($item['alicuota_iva'] ?? self::IVA_GENERAL);
            $esSuntuario = (bool) ($item['es_suntuario'] ?? false);

            $calc = $this->calcularLinea($cantidad, $precioRef, $tasaCambio, $alicuota, $esSuntuario);

            $subtotalBase += $calc['subtotal_base_exacto'];

            if ($alicuota == self::IVA_EXENTO) {
                $exentoBase += $calc['subtotal_base_exacto'];
            } elseif ($alicuota == self::IVA_REDUCIDO) {
                $baseReducida += $calc['subtotal_base_exacto'];
                $ivaReducido += ($calc['subtotal_base_exacto'] * $alicuota) / 100;
            } else {
                $baseGeneral += $calc['subtotal_base_exacto'];
                $ivaGeneral += ($calc['subtotal_base_exacto'] * self::IVA_GENERAL) / 100;
            }

            if ($esSuntuario) {
                $baseSuntuaria += $calc['subtotal_base_exacto'];
                $ivaSuntuario += ($calc['subtotal_base_exacto'] * self::IVA_SUNTUARIO) / 100;
            }
        }

        $descuentoPorcentaje = min(100.0, max(0.0, $descuentoPorcentaje));
        $descuentoMontoBase = $this->redondear(($subtotalBase * $descuentoPorcentaje) / 100, 2);

        $totalImpuestos = $ivaGeneral + $ivaReducido + $ivaSuntuario;
        $totalBrutoBase = $subtotalBase + $totalImpuestos;
        $totalNetoBase = max(0.00, $totalBrutoBase - $descuentoMontoBase);
        $totalNetoRef = $this->convertirBaseARef($totalNetoBase, $tasaCambio, 2);

        return [
            'subtotal_base' => $this->redondear($subtotalBase, 2),
            'monto_exento_base' => $this->redondear($exentoBase, 2),
            'base_imponible_general' => $this->redondear($baseGeneral, 2),
            'impuesto_general' => $this->redondear($ivaGeneral, 2),
            'base_imponible_reducida' => $this->redondear($baseReducida, 2),
            'impuesto_reducido' => $this->redondear($ivaReducido, 2),
            'base_imponible_suntuaria' => $this->redondear($baseSuntuaria, 2),
            'impuesto_suntuario' => $this->redondear($ivaSuntuario, 2),
            'descuento_porcentaje' => $this->redondear($descuentoPorcentaje, 2),
            'descuento_monto_base' => $descuentoMontoBase,
            'total_bruto_base' => $this->redondear($totalBrutoBase, 2),
            'total_neto_base' => $this->redondear($totalNetoBase, 2),
            'total_neto_ref' => $totalNetoRef,
        ];
    }

    /**
     * Cálculo quirúrgico del 3% de IGTF según Ley y Providencia SENIAT.
     * Se aplica ÚNICAMENTE a la porción cobrada en divisas en efectivo, Zelle o criptomonedas.
     * Los instrumentos en Bolívares (Pago Móvil, Punto de Venta, Efectivo Bs) generan 0% IGTF.
     */
    public function calcularIgtfQuirurgico(array $pagos, float $tasaCambio, bool $aplicaIgtfEmpresa): array
    {
        if (!$aplicaIgtfEmpresa || $tasaCambio <= 0) {
            return [
                'aplica_igtf' => false,
                'porcentaje' => self::PORCENTAJE_IGTF,
                'base_divisas_usd' => 0.00,
                'base_divisas_ves' => 0.00,
                'monto_igtf_usd' => 0.00,
                'monto_igtf_ves' => 0.00,
            ];
        }

        $baseDivisasVes = 0.0000;
        $baseDivisasUsd = 0.0000;

        foreach ($pagos as $pago) {
            $codigo = strtoupper($pago['metodo_codigo'] ?? ($pago['codigo'] ?? ''));
            $esDivisa = (bool) ($pago['es_divisa'] ?? false);

            $esInstrumentoDivisa = $esDivisa || in_array($codigo, [
                'EFECTIVO_DIVISA',
                'EFECTIVO_USD',
                'ZELLE',
                'TRANSFERENCIA_INTERNACIONAL',
                'CRIPTO',
                'USDT',
                'COP',
            ]);

            $esInstrumentoBs = in_array($codigo, [
                'EFECTIVO_LOCAL',
                'EFECTIVO_BS',
                'PAGO_MOVIL',
                'PUNTO_VENTA',
                'BIOPAGO',
                'TRANSFERENCIA_BS',
                'CREDITO',
            ]);

            if ($esInstrumentoDivisa && !$esInstrumentoBs) {
                $montoBase = (float) ($pago['monto_equivalente_base'] ?? 0);
                $montoMoneda = (float) ($pago['monto_en_moneda'] ?? 0);

                $baseDivisasVes += $montoBase;
                $baseDivisasUsd += ($montoMoneda > 0) ? $montoMoneda : ($montoBase / $tasaCambio);
            }
        }

        $baseVes = $this->redondear($baseDivisasVes, 2);
        $baseUsd = $this->redondear($baseDivisasUsd, 2);

        $montoIgtfVes = $this->redondear($baseVes * (self::PORCENTAJE_IGTF / 100), 2);
        $montoIgtfUsd = $this->redondear($baseUsd * (self::PORCENTAJE_IGTF / 100), 2);

        return [
            'aplica_igtf' => ($baseVes > 0),
            'porcentaje' => self::PORCENTAJE_IGTF,
            'base_divisas_usd' => $baseUsd,
            'base_divisas_ves' => $baseVes,
            'monto_igtf_usd' => $montoIgtfUsd,
            'monto_igtf_ves' => $montoIgtfVes,
        ];
    }

    /**
     * Calculadora de vuelto cruzado híbrido (parte en USD y parte en Bs)
     */
    public function calcularVueltoCruzado(
        float $totalPagarBase,
        float $totalPagadoBase,
        float $tasaCambio,
        float $vueltoDeseadoUsd = 0.00
    ): array {
        $cambioTotalBase = max(0.00, $this->redondear($totalPagadoBase - $totalPagarBase, 2));
        $cambioTotalRef = $this->convertirBaseARef($cambioTotalBase, $tasaCambio, 2);

        if ($cambioTotalBase <= 0.00) {
            return [
                'cambio_total_base' => 0.00,
                'cambio_total_ref' => 0.00,
                'vuelto_entregado_usd' => 0.00,
                'vuelto_entregado_usd_en_bs' => 0.00,
                'vuelto_restante_bs' => 0.00,
            ];
        }

        // Si el cajero asigna parte del vuelto en billetes USD
        $vueltoUsdMaximo = $cambioTotalRef;
        $vueltoUsdEfectivo = min($vueltoUsdMaximo, max(0.00, $vueltoDeseadoUsd));
        $vueltoUsdEnBs = $this->redondear($vueltoUsdEfectivo * $tasaCambio, 2);

        $vueltoRestanteBs = max(0.00, $this->redondear($cambioTotalBase - $vueltoUsdEnBs, 2));

        return [
            'cambio_total_base' => $cambioTotalBase,
            'cambio_total_ref' => $cambioTotalRef,
            'vuelto_entregado_usd' => $vueltoUsdEfectivo,
            'vuelto_entregado_usd_en_bs' => $vueltoUsdEnBs,
            'vuelto_restante_bs' => $vueltoRestanteBs,
        ];
    }
}
