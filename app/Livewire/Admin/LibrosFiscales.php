<?php

namespace App\Livewire\Admin;

use App\Models\Empresa;
use App\Services\ServicioFiscalSeniat;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
class LibrosFiscales extends Component
{
    public string $pestanaActiva = 'ventas'; // 'ventas', 'compras', 'retenciones_iva', 'retenciones_islr'
    public int $anioSeleccionado;
    public int $mesSeleccionado;

    public function mount(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Contador') && !$usuario->tienePermiso('contabilidad.revisar') && !$usuario->tienePermiso('ventas.revisar'))) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $this->anioSeleccionado = (int) now()->year;
        $this->mesSeleccionado = (int) now()->month;
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = $pestana;
    }

    private function verificarAutorizacionFiscal(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Contador') && !$usuario->tienePermiso('contabilidad.revisar') && !$usuario->tienePermiso('ventas.revisar'))) {
            abort(403, 'No posee autorización para descargar o exportar libros fiscales.');
        }
    }

    /**
     * Descargar Archivo TXT de Retenciones de IVA (Providencia SNAT/2015/0049) para carga masiva SENIAT.
     */
    public function descargarTxtRetencionesIva(ServicioFiscalSeniat $servicioFiscal): StreamedResponse
    {
        $this->verificarAutorizacionFiscal();
        $periodo = sprintf('%04d-%02d', $this->anioSeleccionado, $this->mesSeleccionado);
        $contenidoTxt = $servicioFiscal->generarTxtRetencionesIva($periodo);
        $empresa = Empresa::obtener();
        $rifLimpio = str_replace('-', '', strtoupper($empresa->identificacion_fiscal ?? 'EMPRESA'));
        $nombreArchivo = "RET_IVA_{$rifLimpio}_{$periodo}.txt";

        return response()->streamDownload(function () use ($contenidoTxt) {
            echo $contenidoTxt;
        }, $nombreArchivo, [
            'Content-Type' => 'text/plain; charset=iso-8859-1',
        ]);
    }

    /**
     * Descargar Archivo XML de Retenciones de ISLR (Decreto 1.808) para carga masiva SENIAT.
     */
    public function descargarXmlRetencionesIslr(ServicioFiscalSeniat $servicioFiscal): StreamedResponse
    {
        $this->verificarAutorizacionFiscal();
        $periodo = sprintf('%04d-%02d', $this->anioSeleccionado, $this->mesSeleccionado);
        $contenidoXml = $servicioFiscal->generarXmlRetencionesIslr($periodo);
        $empresa = Empresa::obtener();
        $rifLimpio = str_replace('-', '', strtoupper($empresa->identificacion_fiscal ?? 'EMPRESA'));
        $nombreArchivo = "RET_ISLR_{$rifLimpio}_{$periodo}.xml";

        return response()->streamDownload(function () use ($contenidoXml) {
            echo $contenidoXml;
        }, $nombreArchivo, [
            'Content-Type' => 'application/xml; charset=iso-8859-1',
        ]);
    }

    /**
     * Exportar Libro de Ventas en formato CSV compatible con Excel.
     */
    public function exportarCsvLibroVentas(ServicioFiscalSeniat $servicioFiscal): StreamedResponse
    {
        $this->verificarAutorizacionFiscal();
        $libroVentas = $servicioFiscal->obtenerLibroVentas($this->anioSeleccionado, $this->mesSeleccionado);
        $nombreArchivo = sprintf("Libro_Ventas_%04d_%02d.csv", $this->anioSeleccionado, $this->mesSeleccionado);

        return response()->streamDownload(function () use ($libroVentas) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Operación N°', 'Fecha', 'RIF / C.I.', 'Nombre / Razón Social', 'Tipo Doc',
                'N° Factura', 'N° Control', 'Factura Afectada', 'Total Ventas con IVA (Bs)',
                'Ventas Exentas (Bs)', 'Base Imponible General (Bs)', 'IVA General 16% (Bs)',
                'Base Reducida (Bs)', 'IVA Reducido 8% (Bs)', 'Base Suntuaria (Bs)',
                'IVA Suntuario 15% (Bs)', 'IGTF Percibido 3% (Bs)', 'Estado'
            ], ';');

            foreach ($libroVentas as $row) {
                fputcsv($handle, [
                    $row['operacion_nro'],
                    $row['fecha'],
                    $row['rif_cliente'],
                    $row['nombre_cliente'],
                    $row['tipo_documento'],
                    $row['numero_factura'],
                    $row['numero_control'],
                    $row['factura_afectada'],
                    number_format($row['total_ventas_con_iva'], 2, ',', '.'),
                    number_format($row['ventas_exentas'], 2, ',', '.'),
                    number_format($row['base_general'], 2, ',', '.'),
                    number_format($row['iva_general'], 2, ',', '.'),
                    number_format($row['base_reducida'], 2, ',', '.'),
                    number_format($row['iva_reducido'], 2, ',', '.'),
                    number_format($row['base_suntuaria'], 2, ',', '.'),
                    number_format($row['iva_suntuario'], 2, ',', '.'),
                    number_format($row['igtf_percibido'], 2, ',', '.'),
                    $row['estado'],
                ], ';');
            }

            fclose($handle);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Exportar Libro de Compras en formato CSV compatible con Excel.
     */
    public function exportarCsvLibroCompras(ServicioFiscalSeniat $servicioFiscal): StreamedResponse
    {
        $this->verificarAutorizacionFiscal();
        $libroCompras = $servicioFiscal->obtenerLibroCompras($this->anioSeleccionado, $this->mesSeleccionado);
        $nombreArchivo = sprintf("Libro_Compras_%04d_%02d.csv", $this->anioSeleccionado, $this->mesSeleccionado);

        return response()->streamDownload(function () use ($libroCompras) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Operación N°', 'Fecha Emisión', 'Fecha Registro', 'RIF Proveedor',
                'Nombre Proveedor', 'N° Factura', 'N° Control', 'Total Compras con IVA (Bs)',
                'Compras Exentas (Bs)', 'Base General (Bs)', 'Crédito Fiscal IVA 16% (Bs)',
                'Base Reducida (Bs)', 'Crédito Fiscal IVA 8% (Bs)', 'Estado'
            ], ';');

            foreach ($libroCompras as $row) {
                fputcsv($handle, [
                    $row['operacion_nro'],
                    $row['fecha_emision'],
                    $row['fecha_registro'],
                    $row['rif_proveedor'],
                    $row['nombre_proveedor'],
                    $row['numero_factura'],
                    $row['numero_control'],
                    number_format($row['total_compras_con_iva'], 2, ',', '.'),
                    number_format($row['compras_exentas'], 2, ',', '.'),
                    number_format($row['base_general'], 2, ',', '.'),
                    number_format($row['credito_iva_general'], 2, ',', '.'),
                    number_format($row['base_reducida'], 2, ',', '.'),
                    number_format($row['credito_iva_reducido'], 2, ',', '.'),
                    $row['estado'],
                ], ';');
            }

            fclose($handle);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render(ServicioFiscalSeniat $servicioFiscal)
    {
        $libroVentas = collect();
        $libroCompras = collect();
        $totalesVentas = [];
        $totalesCompras = [];

        if ($this->pestanaActiva === 'ventas') {
            $libroVentas = $servicioFiscal->obtenerLibroVentas($this->anioSeleccionado, $this->mesSeleccionado);
            $totalesVentas = [
                'total_con_iva' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('total_ventas_con_iva'),
                'exento' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('ventas_exentas'),
                'base_general' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('base_general'),
                'iva_general' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('iva_general'),
                'base_reducida' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('base_reducida'),
                'iva_reducido' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('iva_reducido'),
                'base_suntuaria' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('base_suntuaria'),
                'iva_suntuario' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('iva_suntuario'),
                'igtf' => $libroVentas->where('estado', '!=', 'ANULADA')->sum('igtf_percibido'),
                'cantidad_facturas' => $libroVentas->count(),
            ];
        } elseif ($this->pestanaActiva === 'compras') {
            $libroCompras = $servicioFiscal->obtenerLibroCompras($this->anioSeleccionado, $this->mesSeleccionado);
            $totalesCompras = [
                'total_con_iva' => $libroCompras->sum('total_compras_con_iva'),
                'exento' => $libroCompras->sum('compras_exentas'),
                'base_general' => $libroCompras->sum('base_general'),
                'credito_general' => $libroCompras->sum('credito_iva_general'),
                'base_reducida' => $libroCompras->sum('base_reducida'),
                'credito_reducido' => $libroCompras->sum('credito_iva_reducido'),
                'cantidad_compras' => $libroCompras->count(),
            ];
        }

        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        return view('livewire.admin.libros-fiscales', [
            'libroVentas' => $libroVentas,
            'libroCompras' => $libroCompras,
            'totalesVentas' => $totalesVentas,
            'totalesCompras' => $totalesCompras,
            'meses' => $meses,
            'empresa' => Empresa::obtener(),
        ]);
    }
}
