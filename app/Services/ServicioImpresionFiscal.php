<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Factura;
use Carbon\Carbon;

class ServicioImpresionFiscal
{
    /**
     * Secuencia de bytes ESC/POS para abrir gaveta portamonedas conectada por RJ11.
     * Pin 2: ESC p 0 25 250 (\x1B\x70\x00\x19\xFA)
     */
    public function obtenerComandoAperturaGavetaRJ11(): string
    {
        return "\x1B\x70\x00\x19\xFA";
    }

    /**
     * Secuencia ESC/POS para corte total de papel.
     */
    public function obtenerComandoCortePapel(): string
    {
        return "\x1D\x56\x41\x10";
    }

    /**
     * Generar ticket de venta formateado para impresora térmica ESC/POS (80mm o 58mm)
     * Cumple con la exigencia bimoneda SENIAT: detalle en Divisas, Tasa BCV y equivalente en Bs.
     */
    public function generarTicketTermicoEscPos(Factura $factura, bool $es80mm = true): string
    {
        $empresa = Empresa::first();
        $ancho = $es80mm ? 48 : 32;

        $separador = str_repeat('-', $ancho) . "\n";
        $separadorDoble = str_repeat('=', $ancho) . "\n";

        $salida = "\x1B\x40"; // Inicializar impresora ESC/POS
        $salida .= "\x1B\x61\x01"; // Centrado

        // Encabezado Fiscal
        $nombreEmpresa = mb_strtoupper($empresa->nombre_razon_social ?? 'EMPRESA COMERCIAL');
        $rifEmpresa = mb_strtoupper($empresa->identificacion_fiscal ?? 'J-00000000-0');
        $direccion = mb_substr($empresa->direccion ?? 'VENEZUELA', 0, $ancho);
        $telefono = $empresa->telefono_principal ?? '';

        $salida .= "\x1B\x45\x01"; // Negrita ON
        $salida .= "{$nombreEmpresa}\n";
        $salida .= "RIF: {$rifEmpresa}\n";
        $salida .= "\x1B\x45\x00"; // Negrita OFF
        if ($direccion) $salida .= "{$direccion}\n";
        if ($telefono) $salida .= "TEL: {$telefono}\n";

        $salida .= $separador;
        $salida .= ($factura->tipo_documento === 'FACTURA' ? "FACTURA FISCAL ELECTRONICA\n" : "{$factura->tipo_documento}\n");
        $salida .= "FACTURA NRO: {$factura->numero_factura}\n";
        $salida .= "CONTROL NRO: {$factura->numero_control_fiscal}\n";
        $salida .= "FECHA/HORA: " . ($factura->created_at ? $factura->created_at->format('d/m/Y h:i A') : now()->format('d/m/Y h:i A')) . "\n";

        // Datos del Cliente
        $salida .= "\x1B\x61\x00"; // Alinear izquierda
        $salida .= $separador;
        $clienteNombre = mb_substr($factura->cliente->nombre_razon_social ?? 'CONSUMIDOR FINAL', 0, $ancho - 10);
        $clienteDoc = $factura->cliente->numero_documento ?? 'V-00000000';
        $salida .= "CLIENTE: {$clienteNombre}\n";
        $salida .= "RIF/CI : {$clienteDoc}\n";

        // Tasa Oficial de Cambio (Obligatoria según Art. 8 Providencia SENIAT)
        $tasaBcv = number_format((float) $factura->tasa_cambio, 4, ',', '.');
        $salida .= "TASA BCV APLICADA: {$tasaBcv} Bs./USD\n";
        $salida .= $separador;

        // Renglones de Productos
        $salida .= sprintf("%-18s %4s %9s %12s\n", "DESCRIPCION", "CANT", "PRECIO $", "TOTAL BS");
        $salida .= $separador;

        foreach ($factura->detalles as $det) {
            $nombreBase = $det->producto->nombre ?? 'PRODUCTO';
            if ($det->es_venta_mayor && $det->presentacion) {
                $nombreBase .= " ({$det->presentacion->nombre})";
            } elseif ($det->es_combo) {
                $nombreBase .= " [COMBO]";
            }
            $nombreItem = mb_substr($nombreBase, 0, $es80mm ? 22 : 14);
            $cant = number_format((float) $det->cantidad, ($det->producto && $det->producto->es_pesable ? 3 : 0));
            $precioRef = number_format((float) $det->precio_unitario_moneda_ref, 2, ',', '.');
            $subtotalBs = number_format((float) $det->subtotal, 2, ',', '.');
            $marcaIva = ($det->alicuota_iva == 0) ? '(E)' : (($det->alicuota_iva == 8) ? '(R)' : '(G)');

            $salida .= sprintf("%-18s %4s %9s %12s %s\n", $nombreItem, $cant, $precioRef, $subtotalBs, $marcaIva);
        }

        // Totales Bimoneda e Impuestos
        $salida .= $separadorDoble;
        $salida .= sprintf("%-28s %16s\n", "SUBTOTAL BS:", number_format((float) $factura->subtotal_neto, 2, ',', '.'));
        if ($factura->monto_exento > 0) {
            $salida .= sprintf("%-28s %16s\n", "EXENTO (E) BS:", number_format((float) $factura->monto_exento, 2, ',', '.'));
        }
        if ($factura->impuesto_general > 0) {
            $salida .= sprintf("%-28s %16s\n", "IVA (16.00%) BS:", number_format((float) $factura->impuesto_general, 2, ',', '.'));
        }
        if ($factura->impuesto_reducido > 0) {
            $salida .= sprintf("%-28s %16s\n", "IVA REDUCIDO (8%) BS:", number_format((float) $factura->impuesto_reducido, 2, ',', '.'));
        }
        if ($factura->impuesto_suntuario > 0) {
            $salida .= sprintf("%-28s %16s\n", "IVA SUNTUARIO (+15%) BS:", number_format((float) $factura->impuesto_suntuario, 2, ',', '.'));
        }
        if ($factura->monto_igtf_base > 0) {
            $salida .= sprintf("%-28s %16s\n", "IGTF PERCIBIDO (3%) BS:", number_format((float) $factura->monto_igtf_base, 2, ',', '.'));
        }

        $salida .= "\x1B\x45\x01"; // Negrita ON
        $salida .= sprintf("%-24s %20s\n", "TOTAL EN BOLIVARES (VES):", number_format((float) $factura->total_neto_moneda_base, 2, ',', '.') . ' Bs');
        $salida .= sprintf("%-24s %20s\n", "EQUIVALENTE EN DIVISA (USD):", number_format((float) $factura->total_neto_moneda_referencia, 2, ',', '.') . ' $');
        $salida .= "\x1B\x45\x00"; // Negrita OFF

        // Desglose de Pagos Combinados
        $salida .= $separador;
        $salida .= "FORMAS DE PAGO / COMBINACION:\n";
        foreach ($factura->pagos as $p) {
            $metodo = $p->metodoPago->nombre ?? 'PAGO';
            $monto = number_format((float) $p->monto_en_moneda, 2, ',', '.');
            $simbolo = $p->moneda->simbolo ?? 'Bs.';
            $salida .= " - {$metodo}: {$monto} {$simbolo}";
            if ($p->referencia_operacion) {
                $salida .= " (REF: {$p->referencia_operacion})";
            }
            $salida .= "\n";
        }

        if ($factura->monto_cambio_base > 0 || $factura->monto_cambio_ref > 0) {
            $salida .= sprintf("VUELTO ENTREGADO: %s Bs. / %s $\n",
                number_format((float) $factura->monto_cambio_base, 2, ',', '.'),
                number_format((float) $factura->monto_cambio_ref, 2, ',', '.')
            );
        }

        // Pie Fiscal
        $salida .= $separador;
        $salida .= "\x1B\x61\x01"; // Centrado
        $salida .= "DOCUMENTO FISCAL EMITIDO SEGUN\n";
        $salida .= "PROVIDENCIA SENIAT SNAT/2026/00093\n";
        if ($factura->hash_fiscal_digital) {
            $salida .= "HASH FISCAL: " . substr($factura->hash_fiscal_digital, 0, 24) . "...\n";
        }
        $salida .= "GRACIAS POR SU COMPRA\n\n\n";

        // Comando de corte de papel
        $salida .= $this->obtenerComandoCortePapel();

        return $salida;
    }
}
