<?php

namespace App\Services\Cmi\Exportacion;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

/** Escribe un informe en Excel, con una hoja por tabla (spec 010, FR-009; research D-06). */
class EscritorExcel
{
    private const ANCHO_COLUMNA = 28;

    public function escribir(Informe $informe): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'cmi');
        if ($ruta === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de la exportación.');
        }

        try {
            $this->guardar($informe, $ruta);

            return (string) file_get_contents($ruta);
        } finally {
            unlink($ruta);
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
