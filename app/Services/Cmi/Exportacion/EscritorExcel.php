<?php

namespace App\Services\Cmi\Exportacion;

use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** Escribe un informe en Excel, con una hoja por tabla (spec 010, FR-009; research D-06). */
class EscritorExcel
{
    private const ANCHO_COLUMNA = 28;

    public function escribir(Informe $informe): string
    {
        // Si no se puede crear el archivo temporal, la ruta queda vacía y OpenSpout lanza su excepción al abrirlo.
        $ruta = (string) tempnam(sys_get_temp_dir(), 'cmi');

        try {
            $this->guardar($informe, $ruta);

            return (string) file_get_contents($ruta);
        } finally {
            File::delete($ruta);
        }
    }

    private function guardar(Informe $informe, string $ruta): void
    {
        $escritor = new Writer;
        $escritor->openToFile($ruta);

        foreach ($informe->tablas as $indice => $tabla) {
            $hoja = $indice === 0 ? $escritor->getCurrentSheet() : $escritor->addNewSheetAndMakeItCurrent();
            $hoja->setName($tabla->titulo);
            $hoja->setColumnWidthForRange(self::ANCHO_COLUMNA, 1, count($tabla->cabecera));

            $escritor->addRow(new Row(array_map(fn (string $titulo) => new StringCell($titulo, new Style(fontBold: true)), $tabla->cabecera)));
            foreach ($tabla->filas as $fila) {
                $escritor->addRow(new Row(array_map(self::celda(...), $fila)));
            }
        }

        $escritor->close();
    }

    /** Un texto es siempre una celda de texto: Cell::fromValue() convertiría en fórmula el que empieza por "=". */
    private static function celda(string|Cifra $valor): Cell
    {
        return $valor instanceof Cifra ? new NumericCell($valor->valor, new Style(format: $valor->formatoExcel)) : new StringCell($valor);
    }
}
