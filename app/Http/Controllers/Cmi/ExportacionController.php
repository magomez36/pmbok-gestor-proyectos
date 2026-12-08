<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\Exportacion\EscritorExcel;
use App\Services\Cmi\Exportacion\EscritorPdf;
use App\Services\Cmi\Exportacion\Informe;
use App\Services\Cmi\Exportacion\InformeGeneral;
use App\Services\Cmi\Exportacion\InformeProyecto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Descarga de los cuadros de mando en PDF o Excel, con las mismas reglas de acceso que sus pantallas (spec 010, historia 5). */
class ExportacionController extends Controller
{
    private const TIPOS = ['pdf' => 'application/pdf', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

    public function __construct(private readonly EscritorPdf $pdf, private readonly EscritorExcel $excel) {}

    public function general(Request $request, string $formato, CuadroDeMando $cuadro, InformeGeneral $informe): Response
    {
        Gate::authorize('viewAny', Proyecto::class);
        $usuario = $request->user();
        assert($usuario instanceof User);

        return $this->descargar($informe->de($cuadro->para($usuario), $usuario->esSuperadmin()), $formato);
    }

    public function proyecto(Proyecto $proyecto, string $formato, InformeProyecto $informe): Response
    {
        Gate::authorize('view', $proyecto);

        return $this->descargar($informe->de($proyecto), $formato);
    }

    private function descargar(Informe $informe, string $formato): Response
    {
        $contenido = $formato === 'pdf' ? $this->pdf->escribir($informe) : $this->excel->escribir($informe);

        return response($contenido, 200, [
            'Content-Type' => self::TIPOS[$formato],
            'Content-Disposition' => "attachment; filename=\"{$informe->archivo}.{$formato}\"",
        ]);
    }
}
