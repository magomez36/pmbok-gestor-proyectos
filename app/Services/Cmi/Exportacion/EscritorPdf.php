<?php

namespace App\Services\Cmi\Exportacion;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Escribe un informe en PDF con Dompdf, sin recursos remotos, PHP ni JavaScript (spec 010, FR-009; research D-06). */
class EscritorPdf
{
    public function escribir(Informe $informe): string
    {
        $opciones = new Options;
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $opciones->setIsJavascriptEnabled(false);
        $opciones->setDefaultFont('DejaVu Sans');
        $opciones->setFontCache(storage_path('framework/cache'));

        $pdf = new Dompdf($opciones);
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml($this->html($informe), 'UTF-8');
        $pdf->render();

        return (string) $pdf->output();
    }

    public function html(Informe $informe): string
    {
        return view('cmi.exportacion.pdf', ['informe' => $informe])->render();
    }
}
