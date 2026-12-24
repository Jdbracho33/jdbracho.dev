<?php

namespace App\Services;

use App\Models\Certificado;
use App\Models\ConfiguracionSitio;

/**
 * Generador nativo 100 % offline de diplomas vectoriales en formato PDF 1.4 (A4 horizontal)
 * y sellos SVG criptográficos de verificación sin dependencias ni CDNs externos.
 */
class ServicioDiplomaPdf
{
    public function generarPdf(Certificado $certificado, ConfiguracionSitio $config): string
    {
        $certificado->loadMissing(['usuario', 'curso.instructor']);

        $marca = $config->nombre_marca ?: 'Plataforma Integral';
        $estudiante = $certificado->usuario?->nombre ?? 'Estudiante Certificado';
        $curso = $certificado->curso?->titulo ?? 'Curso Completado';
        $instructor = $certificado->curso?->instructor?->nombre;
        $nivelCurso = $certificado->curso?->nivel_id?->etiqueta();
        $duracionCurso = $this->formatearDuracion($certificado->curso?->duracion_estimada_min);
        $fecha = $certificado->emitido_en?->format('d/m/Y') ?? now()->format('d/m/Y');
        $codigo = (string) $certificado->codigo_verificacion;
        $urlVerificacion = route('certificados.verificar', ['codigo' => $codigo]);

        [$r, $g, $b] = $this->hexARgb($config->color_primario ?: '#4f46e5');
        $rgbMarca = sprintf('%.3F %.3F %.3F', $r, $g, $b);
        $rgbOro = '0.765 0.604 0.239';

        $ancho = 842.0;
        $alto = 595.0;
        $centroX = $ancho / 2.0;
        $comandos = [];

        // Fondo marfil cálido + campo interior blanco nítido
        $comandos[] = '0.992 0.986 0.968 rg';
        $comandos[] = '0 0 842 595 re f';
        $comandos[] = '1 1 1 rg';
        $comandos[] = '38 38 766 519 re f';

        // Franjas superior e inferior con color de marca + filete dorado fino
        $comandos[] = "{$rgbMarca} rg";
        $comandos[] = '0 581 842 14 re f';
        $comandos[] = '0 0 842 10 re f';
        $comandos[] = "{$rgbOro} rg";
        $comandos[] = '0 578 842 3 re f';

        // Marco exterior de marca + marco interior dorado
        $comandos[] = "{$rgbMarca} RG";
        $comandos[] = '2.2 w';
        $comandos[] = '24 24 794 541 re S';
        $comandos[] = "{$rgbOro} RG";
        $comandos[] = '0.9 w';
        $comandos[] = '34 34 774 521 re S';

        // Ornamentos geométricos en las 4 esquinas
        foreach ($this->dibujarOrnamentosEsquinas($rgbMarca, $rgbOro) as $cmd) {
            $comandos[] = $cmd;
        }

        // Encabezado institucional
        $comandos[] = "{$rgbMarca} rg";
        $comandos[] = $this->textoCentrado(mb_strtoupper($this->truncar($marca, 52)), $ancho, 520, 'F2', 11);

        $comandos[] = '0.09 0.12 0.19 rg';
        $comandos[] = $this->textoCentrado('CERTIFICADO DE FINALIZACIÓN', $ancho, 486, 'F5', 24);

        // Divisor ornamental dorado con rombo central
        $comandos[] = "{$rgbOro} RG";
        $comandos[] = '0.9 w';
        $comandos[] = '276 472 m 409 472 l S';
        $comandos[] = '433 472 m 566 472 l S';
        $comandos[] = "{$rgbOro} rg";
        $comandos[] = '421 476.5 m 426.5 472 l 421 467.5 l 415.5 472 l h f';

        $comandos[] = '0.06 0.48 0.34 rg';
        $comandos[] = $this->textoCentrado('CERTIFICADO OFICIAL VERIFICADO', $ancho, 454, 'F2', 8.5);

        // Cuerpo académico
        $comandos[] = '0.36 0.41 0.49 rg';
        $comandos[] = $this->textoCentrado('Se otorga el presente diploma acreditativo a', $ancho, 426, 'F6', 12.5);

        $comandos[] = '0.06 0.09 0.16 rg';
        $nombrePdf = $this->truncar($estudiante, 56);
        $tamNombre = $this->ajustarTamanoFuenteCentrado($nombrePdf, 'F5', 31.0, 17.5, 690.0);
        $comandos[] = $this->textoCentrado($nombrePdf, $ancho, 384, 'F5', $tamNombre);

        // Línea sutil dorada bajo el nombre del estudiante
        $comandos[] = "{$rgbOro} RG";
        $comandos[] = '0.8 w';
        $comandos[] = '230 370 m 612 370 l S';

        $comandos[] = '0.34 0.39 0.47 rg';
        $comandos[] = $this->textoCentrado('Por haber completado y aprobado satisfactoriamente el 100 % del programa académico', $ancho, 346, 'F4', 11.5);

        // Título del curso (soporte hasta 2 líneas de 48 caracteres sin truncar segunda línea)
        $comandos[] = "{$rgbMarca} rg";
        $lineasCurso = $this->dividirEnLineas($curso, 48, 2);
        $yCurso = 314.0;
        foreach ($lineasCurso as $linea) {
            $tamLinea = $this->ajustarTamanoFuenteCentrado($linea, 'F2', 20.0, 14.5, 700.0);
            $comandos[] = $this->textoCentrado($linea, $ancho, $yCurso, 'F2', $tamLinea);
            $yCurso -= 24.0;
        }

        // Metadatos opcionales del curso (nivel y duración)
        $detallesCurso = [];
        if ($nivelCurso) {
            $detallesCurso[] = 'Nivel: '.$nivelCurso;
        }
        if ($duracionCurso) {
            $detallesCurso[] = 'Duración estimada: '.$duracionCurso;
        }
        if ($detallesCurso !== []) {
            $comandos[] = '0.42 0.47 0.55 rg';
            $comandos[] = $this->textoCentrado(implode('  |  ', $detallesCurso), $ancho, 264, 'F1', 9.5);
        }

        // Bloque de firmas y medallón vectorial central
        $firmaIzquierda = $this->truncar($instructor ?: $marca, 34);
        $firmaDerecha = $this->truncar($marca, 34);

        $comandos[] = '0.12 0.16 0.23 rg';
        $comandos[] = $this->textoCentradoEnX($firmaIzquierda, 215.0, 216.0, 'F6', 12.5);
        $comandos[] = '0.58 0.63 0.70 RG';
        $comandos[] = '0.75 w';
        $comandos[] = '120 206 m 310 206 l S';
        $comandos[] = '0.40 0.45 0.53 rg';
        $comandos[] = $this->textoCentradoEnX('INSTRUCTOR DEL PROGRAMA', 215.0, 193.0, 'F2', 7.5);

        foreach ($this->dibujarMedallonVectorial($centroX, 212.0, $rgbMarca, $rgbOro) as $cmd) {
            $comandos[] = $cmd;
        }

        $comandos[] = '0.12 0.16 0.23 rg';
        $comandos[] = $this->textoCentradoEnX($firmaDerecha, 627.0, 216.0, 'F6', 12.5);
        $comandos[] = '0.58 0.63 0.70 RG';
        $comandos[] = '0.75 w';
        $comandos[] = '532 206 m 722 206 l S';
        $comandos[] = '0.40 0.45 0.53 rg';
        $comandos[] = $this->textoCentradoEnX('DIRECCIÓN ACADÉMICA', 627.0, 193.0, 'F2', 7.5);

        // Separador de la franja inferior de verificación
        $comandos[] = '0.84 0.86 0.90 RG';
        $comandos[] = '0.75 w';
        $comandos[] = '62 166 m 780 166 l S';

        // Bloque izquierdo: Fecha + UUID + URL de verificación
        $comandos[] = '0.42 0.47 0.55 rg';
        $comandos[] = $this->textoIzquierda('FECHA DE EMISIÓN', 64, 146, 'F2', 8);
        $comandos[] = '0.06 0.09 0.16 rg';
        $comandos[] = $this->textoIzquierda($fecha, 64, 130, 'F2', 11.5);

        $comandos[] = '0.42 0.47 0.55 rg';
        $comandos[] = $this->textoIzquierda('CÓDIGO ÚNICO DE VERIFICACIÓN (UUID)', 64, 107, 'F2', 8);
        $comandos[] = '0.06 0.09 0.16 rg';
        $comandos[] = $this->textoIzquierda($codigo, 64, 92, 'F3', 9.5);

        $comandos[] = '0.42 0.47 0.55 rg';
        $comandos[] = $this->textoIzquierda('Verifica autenticidad en: '.$this->truncar($urlVerificacion, 120), 64, 66, 'F1', 8);

        // Sello vectorial determinista (matriz 13x13) en esquina inferior derecha
        $matriz = $this->generarMatrizVerificacion($codigo);
        $tamCelda = 6.2;
        $filas = count($matriz);
        $tamTotal = $filas * $tamCelda;
        $origenX = 772.0 - $tamTotal;
        $origenY = 70.0;

        $comandos[] = '1 1 1 rg';
        $comandos[] = sprintf('%.2F %.2F %.2F %.2F re f', $origenX - 5, $origenY - 5, $tamTotal + 10, $tamTotal + 10);
        $comandos[] = "{$rgbOro} RG";
        $comandos[] = '0.8 w';
        $comandos[] = sprintf('%.2F %.2F %.2F %.2F re S', $origenX - 5, $origenY - 5, $tamTotal + 10, $tamTotal + 10);
        $comandos[] = "{$rgbMarca} rg";

        for ($fila = 0; $fila < $filas; $fila++) {
            for ($col = 0; $col < $filas; $col++) {
                if ($matriz[$fila][$col]) {
                    $x = $origenX + ($col * $tamCelda);
                    $y = $origenY + (($filas - 1 - $fila) * $tamCelda);
                    $comandos[] = sprintf('%.2F %.2F %.2F %.2F re f', $x, $y, $tamCelda, $tamCelda);
                }
            }
        }

        $comandos[] = '0.42 0.47 0.55 rg';
        $comandos[] = $this->textoCentradoEnX('SELLO DIGITAL', $origenX + ($tamTotal / 2.0), $origenY - 16.0, 'F2', 7.2);

        $stream = implode("\n", $comandos)."\n";

        return $this->ensamblarPdf14($stream, $ancho, $alto);
    }

    /**
     * Genera un sello visual SVG inline determinista basado en SHA-256 (100 % offline, cero CDN).
     */
    public function generarSelloSvg(string $texto, string $colorHex = '#4f46e5'): string
    {
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', $colorHex) ? $colorHex : '#4f46e5';
        $matriz = $this->generarMatrizVerificacion($texto);
        $tam = count($matriz);
        $celda = 6;
        $margen = 6;
        $vista = ($tam * $celda) + ($margen * 2);

        $rects = [];
        for ($f = 0; $f < $tam; $f++) {
            for ($c = 0; $c < $tam; $c++) {
                if ($matriz[$f][$c]) {
                    $x = $margen + ($c * $celda);
                    $y = $margen + ($f * $celda);
                    $rects[] = "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$celda}\" height=\"{$celda}\" rx=\"1\" fill=\"{$color}\"/>";
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$vista.' '.$vista.'" class="w-20 h-20 rounded-xl bg-white p-1.5 border border-amber-500/40 dark:border-amber-400/30 shadow-xs" role="img" aria-label="Sello criptográfico de verificación">'
            .implode('', $rects)
            .'</svg>';
    }

    /**
     * @return list<string>
     */
    private function dibujarOrnamentosEsquinas(string $rgbMarca, string $rgbOro): array
    {
        $cmds = [];
        $esquinas = [
            [42.0, 547.0, 1.0, -1.0],
            [800.0, 547.0, -1.0, -1.0],
            [42.0, 42.0, 1.0, 1.0],
            [800.0, 42.0, -1.0, 1.0],
        ];

        foreach ($esquinas as [$ox, $oy, $sx, $sy]) {
            $cmds[] = "{$rgbMarca} RG";
            $cmds[] = '1.4 w';
            $cmds[] = sprintf('%.2F %.2F m %.2F %.2F l %.2F %.2F l S', $ox, $oy + ($sy * 28), $ox, $oy, $ox + ($sx * 28), $oy);

            $cmds[] = "{$rgbOro} RG";
            $cmds[] = '0.9 w';
            $cmds[] = sprintf(
                '%.2F %.2F m %.2F %.2F l %.2F %.2F l S',
                $ox + ($sx * 6),
                $oy + ($sy * 22),
                $ox + ($sx * 6),
                $oy + ($sy * 6),
                $ox + ($sx * 22),
                $oy + ($sy * 6)
            );

            $rx = $ox + ($sx * 10);
            $ry = $oy + ($sy * 10);
            $cmds[] = "{$rgbOro} rg";
            $cmds[] = sprintf(
                '%.2F %.2F m %.2F %.2F l %.2F %.2F l %.2F %.2F l h f',
                $rx,
                $ry + 3.2,
                $rx + 3.2,
                $ry,
                $rx,
                $ry - 3.2,
                $rx - 3.2,
                $ry
            );
        }

        return $cmds;
    }

    /**
     * @return list<string>
     */
    private function dibujarMedallonVectorial(float $cx, float $cy, string $rgbMarca, string $rgbOro): array
    {
        $cmds = [];

        // Cintas inferiores en color de marca
        $cmds[] = "{$rgbMarca} rg";
        $cmds[] = sprintf(
            '%.2F %.2F m %.2F %.2F l %.2F %.2F l %.2F %.2F l %.2F %.2F l h f',
            $cx - 10.0,
            $cy - 10.0,
            $cx - 19.0,
            $cy - 36.0,
            $cx - 10.5,
            $cy - 31.0,
            $cx - 3.0,
            $cy - 36.0,
            $cx - 1.5,
            $cy - 12.0
        );
        $cmds[] = sprintf(
            '%.2F %.2F m %.2F %.2F l %.2F %.2F l %.2F %.2F l %.2F %.2F l h f',
            $cx + 10.0,
            $cy - 10.0,
            $cx + 19.0,
            $cy - 36.0,
            $cx + 10.5,
            $cy - 31.0,
            $cx + 3.0,
            $cy - 36.0,
            $cx + 1.5,
            $cy - 12.0
        );

        // Rosetón estrellado dorado de 16 puntas
        $puntas = 16;
        $radioExt = 27.0;
        $radioInt = 22.0;
        $vertices = [];
        for ($i = 0; $i < $puntas * 2; $i++) {
            $angulo = ($i * M_PI) / $puntas;
            $radio = ($i % 2 === 0) ? $radioExt : $radioInt;
            $px = $cx + cos($angulo) * $radio;
            $py = $cy + sin($angulo) * $radio;
            $vertices[] = sprintf('%.2F %.2F %s', $px, $py, $i === 0 ? 'm' : 'l');
        }
        $cmds[] = "{$rgbOro} rg";
        $cmds[] = implode(' ', $vertices).' h f';

        // Disco interior de marca (aproximación circular con curvas Bézier cúbicas)
        $cmds[] = "{$rgbMarca} rg";
        $cmds[] = $this->trazoCirculoPdf($cx, $cy, 17.5).' f';

        // Anillo dorado interior
        $cmds[] = "{$rgbOro} RG";
        $cmds[] = '0.9 w';
        $cmds[] = $this->trazoCirculoPdf($cx, $cy, 14.2).' S';

        // Porcentaje central
        $cmds[] = '1 1 1 rg';
        $cmds[] = $this->textoCentradoEnX('100%', $cx, $cy - 3.0, 'F2', 8.5);

        return $cmds;
    }

    private function trazoCirculoPdf(float $cx, float $cy, float $r): string
    {
        $k = $r * 0.5522847498;

        return sprintf(
            '%.2F %.2F m %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c h',
            $cx + $r, $cy,
            $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r,
            $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy,
            $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r,
            $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy
        );
    }

    /**
     * @return array<int, array<int, bool>>
     */
    private function generarMatrizVerificacion(string $semilla): array
    {
        $n = 13;
        $hashBin = hash('sha256', 'cert-verif:'.$semilla, true).hash('sha256', 'cert-verif-2:'.$semilla, true);
        $matriz = array_fill(0, $n, array_fill(0, $n, false));

        // 3 marcadores de esquina (estilo QR)
        $esquinas = [[0, 0], [0, $n - 5], [$n - 5, 0]];
        foreach ($esquinas as [$oy, $ox]) {
            for ($y = 0; $y < 5; $y++) {
                for ($x = 0; $x < 5; $x++) {
                    $borde = ($y === 0 || $y === 4 || $x === 0 || $x === 4);
                    $centro = ($y === 2 && $x === 2);
                    $matriz[$oy + $y][$ox + $x] = $borde || $centro;
                }
            }
        }

        // Rellenar interior con bits del SHA-256
        $bitIdx = 0;
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $enEsquina = ($y < 6 && $x < 6)
                    || ($y < 6 && $x >= $n - 6)
                    || ($y >= $n - 6 && $x < 6);
                if ($enEsquina) {
                    continue;
                }
                $byte = ord($hashBin[intdiv($bitIdx, 8) % strlen($hashBin)]);
                $matriz[$y][$x] = (($byte >> ($bitIdx % 8)) & 1) === 1;
                $bitIdx++;
            }
        }

        return $matriz;
    }

    private function ensamblarPdf14(string $stream, float $ancho, float $alto): string
    {
        $objetos = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R /F4 7 0 R /F5 8 0 R /F6 9 0 R >> >> /Contents 10 0 R >>',
                $ancho,
                $alto
            ),
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            7 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
            8 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>',
            9 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>',
            10 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objetos as $num => $cuerpo) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$cuerpo}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjetos = count($objetos) + 1;
        $pdf .= "xref\n0 {$totalObjetos}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjetos; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjetos} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function textoCentrado(string $texto, float $anchoPagina, float $y, string $fuente, float $tam): string
    {
        $codificado = $this->codificarWinAnsi($texto);
        $anchoEstimado = strlen($codificado) * $tam * $this->factorAnchoFuente($fuente);
        $x = max(56.0, ($anchoPagina - $anchoEstimado) / 2.0);

        return sprintf('BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET', $fuente, $tam, $x, $y, $this->escaparPdf($codificado));
    }

    private function textoCentradoEnX(string $texto, float $centroX, float $y, string $fuente, float $tam): string
    {
        $codificado = $this->codificarWinAnsi($texto);
        $anchoEstimado = strlen($codificado) * $tam * $this->factorAnchoFuente($fuente);
        $x = max(48.0, $centroX - ($anchoEstimado / 2.0));

        return sprintf('BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET', $fuente, $tam, $x, $y, $this->escaparPdf($codificado));
    }

    private function textoIzquierda(string $texto, float $x, float $y, string $fuente, float $tam): string
    {
        $codificado = $this->codificarWinAnsi($texto);

        return sprintf('BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET', $fuente, $tam, $x, $y, $this->escaparPdf($codificado));
    }

    private function factorAnchoFuente(string $fuente): float
    {
        return match ($fuente) {
            'F2' => 0.55,
            'F3' => 0.60,
            'F4' => 0.46,
            'F5' => 0.50,
            'F6' => 0.46,
            default => 0.51,
        };
    }

    private function formatearDuracion(?int $minutos): ?string
    {
        if ($minutos === null || $minutos <= 0) {
            return null;
        }

        $horas = intdiv($minutos, 60);
        $resto = $minutos % 60;

        if ($horas > 0 && $resto > 0) {
            return "{$horas} h {$resto} min";
        }
        if ($horas > 0) {
            return "{$horas} h";
        }

        return "{$resto} min";
    }

    private function codificarWinAnsi(string $texto): string
    {
        $limpio = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $texto) ?? $texto;
        $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $limpio);

        return $conv !== false ? $conv : mb_convert_encoding($limpio, 'ISO-8859-1', 'UTF-8');
    }

    private function escaparPdf(string $texto): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
    }

    private function truncar(string $texto, int $max): string
    {
        return mb_strlen($texto) > $max ? mb_substr($texto, 0, $max - 1).'...' : $texto;
    }

    private function ajustarTamanoFuenteCentrado(string $texto, string $fuente, float $tamMax, float $tamMin, float $anchoMax): float
    {
        $codificado = $this->codificarWinAnsi($texto);
        $len = max(1, strlen($codificado));
        $tamCalculado = $anchoMax / ($len * $this->factorAnchoFuente($fuente));

        return max($tamMin, min($tamMax, $tamCalculado));
    }

    /**
     * @return list<string>
     */
    private function dividirEnLineas(string $texto, int $maxPorLinea, int $maxLineas): array
    {
        $palabras = preg_split('/\s+/', trim($texto)) ?: [$texto];
        $lineas = [];
        $actual = '';

        foreach ($palabras as $palabra) {
            if (mb_strlen($palabra) > $maxPorLinea) {
                $palabra = $this->truncar($palabra, $maxPorLinea);
            }

            $esUltimaLinea = count($lineas) >= $maxLineas - 1;
            $candidata = $actual === '' ? $palabra : $actual.' '.$palabra;

            if ($esUltimaLinea) {
                $actual = $candidata;

                continue;
            }

            if (mb_strlen($candidata) <= $maxPorLinea) {
                $actual = $candidata;
            } else {
                if ($actual !== '') {
                    $lineas[] = $this->truncar($actual, $maxPorLinea);
                }
                $actual = $palabra;
            }
        }

        if ($actual !== '' && count($lineas) < $maxLineas) {
            $lineas[] = $this->truncar($actual, $maxPorLinea);
        }

        return $lineas !== [] ? $lineas : [$this->truncar($texto, $maxPorLinea)];
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function hexARgb(string $hex): array
    {
        if (! preg_match('/^#([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $hex, $m)) {
            return [0.310, 0.275, 0.898];
        }

        return [
            hexdec($m[1]) / 255.0,
            hexdec($m[2]) / 255.0,
            hexdec($m[3]) / 255.0,
        ];
    }
}
