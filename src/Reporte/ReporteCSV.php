<?php
namespace App\Reporte;

final class ReporteCSV extends Reporte
{
    public function renderizar(array $filas): string
    {
        $t = $this->totales($filas);
        $salida = fopen('php://temp', 'w+');
        fputcsv($salida, ['sala', 'informes', 'alertas', 'en_rango', 'mediana_menor', 'mediana_mayor'], ',', '"', '');
        foreach ($filas as $f) {
            fputcsv($salida, [
                $this->celda($f['sala']), $f['informes'], $f['alertas'], $f['en_rango'],
                $f['mediana_menor'], $f['mediana_mayor'],
            ], ',', '"', '');
        }
        fputcsv($salida, ['TOTAL', $t['informes'], $t['alertas'], $t['en_rango'], '', ''], ',', '"', '');
        rewind($salida);

        return stream_get_contents($salida);
    }

    /** Evita que una hoja de cálculo interprete el texto como fórmula. */
    private function celda(string $valor): string
    {
        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
    }
}
