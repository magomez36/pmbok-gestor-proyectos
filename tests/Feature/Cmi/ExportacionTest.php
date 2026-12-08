<?php

use App\Models\Enums\UnidadIndicador;
use App\Models\IndicadorKpi;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\Exportacion\EscritorPdf;
use App\Services\Cmi\Exportacion\InformeGeneral;
use App\Services\Cmi\Exportacion\InformeProyecto;
use App\Services\Cmi\FormatoIndicador;
use App\Support\Dinero;
use App\Support\Fechas;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 010, historia 5: exportación de los dos cuadros a PDF y Excel (FR-009, FR-010, SC-002; research D-06).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->usuario = fn (string $correo) => User::query()->where('email', $correo)->firstOrFail();
    $this->proyecto = fn (string $codigo) => Proyecto::query()->where('codigo', $codigo)->firstOrFail();
    $this->descargar = fn (string $correo, string $url) => $this->actingAs(($this->usuario)($correo))->get($url)->assertOk();
    /** Filas de cada hoja, por nombre. Falla si alguna celda es una fórmula: en el archivo, un elemento <f>. */
    $this->hojas = function (string $contenido): array {
        $ruta = tempnam(sys_get_temp_dir(), 'cmi');
        file_put_contents($ruta, $contenido);
        $zip = new ZipArchive;
        $zip->open($ruta);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            expect((string) $zip->getFromIndex($i))->not->toMatch('/<f[ >]/');
        }
        $zip->close();
        $lector = new Reader;
        $lector->open($ruta);
        $hojas = [];
        foreach ($lector->getSheetIterator() as $hoja) {
            foreach ($hoja->getRowIterator() as $fila) {
                $hojas[$hoja->getName()][] = $fila->toArray();
            }
        }
        $lector->close();
        unlink($ruta);

        return $hojas;
    };
    $this->excel = fn (string $correo, string $url) => ($this->hojas)(($this->descargar)($correo, $url)->getContent());
});

it('exporta a Excel los indicadores de un proyecto con las cifras de la pantalla', function () {
    $proyecto = ($this->proyecto)('PRY-004');
    $hojas = ($this->excel)('gerente1@pmbok.local', route('cmi.proyecto.exportar', [$proyecto, 'xlsx']));
    $pantalla = html_entity_decode($this->get(route('cmi.proyecto', $proyecto))->getContent());

    expect(array_keys($hojas))->toBe(['Resumen', 'Indicadores', 'Mediciones', 'Entregables']);
    $indicadores = array_slice($hojas['Indicadores'], 1);
    expect($indicadores)->toHaveCount(14);
    $unidades = IndicadorKpi::query()->get()->keyBy('nombre');
    foreach ($indicadores as [, $nombre, $valor, $meta, $semaforo, $tendencia]) {
        $unidad = $unidades[$nombre]->unidad;
        $texto = fn ($cifra) => is_string($cifra) ? $cifra : FormatoIndicador::texto($unidad, (float) $cifra);
        $fila = (string) str(strip_tags((string) str($pantalla)->after('<th scope="row">'.$nombre.'</th>')->before('</tr>')))->remove(['●', '▲', '■'])->squish();
        expect($fila)->toStartWith($texto($valor).' '.$texto($meta))->toContain($semaforo)->toEndWith($tendencia);
    }
    expect($hojas['Resumen'])->toContain(['Datos al', Fechas::formatear(now(), 'fecha')])->toContain(['Salud', 'Amarillo: Cronograma en riesgo']);
});

it('exporta a Excel el cuadro general con el ranking y los totales', function () {
    $resumen = app(CuadroDeMando::class)->para(($this->usuario)('pmo@pmbok.local'));
    $hojas = ($this->excel)('pmo@pmbok.local', route('cmi.exportar', 'xlsx'));

    expect(array_keys($hojas))->toBe(['Resumen', 'Alertas', 'Por fase', 'Por gerente', 'Ranking de salud'])
        ->and($hojas['Resumen'])->toContain(['Presupuesto total (USD)', $resumen->presupuesto / 100])->toContain(['Ejecutado (USD)', $resumen->ejecutado / 100])
        ->and(array_column(array_slice($hojas['Ranking de salud'], 1), 1))->toBe(array_map(fn ($f) => $f->proyecto->descripcionCorta(), $resumen->ranking))
        ->and($hojas['Ranking de salud'][1][0])->toBe(1)
        ->and(array_slice($hojas['Ranking de salud'][1], 6, 2))->toBe([0.82, 0.93]);
});

it('incluye todos los proyectos aunque la pantalla esté paginada', function () {
    Proyecto::factory()->count(25)->create();

    expect(($this->excel)('pmo@pmbok.local', route('cmi.exportar', 'xlsx'))['Ranking de salud'])->toHaveCount(31);
});

it('limita la exportación de un gerente a sus proyectos', function () {
    $hojas = ($this->excel)('gerente1@pmbok.local', route('cmi.exportar', 'xlsx'));

    expect($hojas)->not->toHaveKey('Por gerente')
        ->and(json_encode($hojas))->toContain('PRY-001')->toContain('PRY-004')->not->toContain('PRY-003');
});

it('escribe como texto lo que parece una fórmula', function (string $nombre) {
    $proyecto = ($this->proyecto)('PRY-004');
    $proyecto->update(['nombre' => $nombre]);

    $hojas = ($this->excel)('gerente1@pmbok.local', route('cmi.proyecto.exportar', [$proyecto, 'xlsx']));

    expect($hojas['Resumen'])->toContain(['Código', 'PRY-004'])->toContain(['Nombre', $nombre]);
})->with(['=1+1', '+SUM(A1)', '-2', '@cmd', '=HYPERLINK("http://ejemplo.test")']);

it('descarga un PDF con su nombre y tipo', function (string $correo, ?string $codigo, string $archivo) {
    $url = $codigo === null ? route('cmi.exportar', 'pdf') : route('cmi.proyecto.exportar', [($this->proyecto)($codigo), 'pdf']);
    $respuesta = ($this->descargar)($correo, $url);

    expect($respuesta->getContent())->toStartWith('%PDF-')
        ->and($respuesta->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('attachment')->toContain($archivo.'-'.Fechas::ahora()->toDateString().'.pdf');
})->with([
    'proyecto' => ['gerente1@pmbok.local', 'PRY-004', 'cuadro-de-mando-pry-004'],
    'cerrado' => ['pmo@pmbok.local', 'PRY-005', 'cuadro-de-mando-pry-005'],
    'general' => ['pmo@pmbok.local', null, 'cuadro-de-mando'],
]);

it('pone en el PDF las mismas tablas que en Excel, con el formato de la pantalla', function () {
    $proyecto = ($this->proyecto)('PRY-003');
    $proyecto->update(['nombre' => '<b>Laboratorios</b>']);
    $resumen = app(CuadroDeMando::class)->para(($this->usuario)('pmo@pmbok.local'));
    $htmlProyecto = app(EscritorPdf::class)->html(app(InformeProyecto::class)->de($proyecto));
    $htmlGeneral = app(EscritorPdf::class)->html(app(InformeGeneral::class)->de($resumen, true));

    expect($htmlProyecto)->toContain('&lt;b&gt;Laboratorios')->not->toContain('<b>Laboratorios')->toContain(FormatoIndicador::texto(UnidadIndicador::Indice, 0.82))
        ->and($htmlGeneral)->toContain(Dinero::formatear($resumen->presupuesto))->toContain('Ranking de salud');
});

it('exporta un cuadro sin proyectos', function (string $formato) {
    Proyecto::query()->delete();

    ($this->descargar)('gerente1@pmbok.local', route('cmi.exportar', $formato));
})->with(['pdf', 'xlsx']);

it('responde 404 con un proyecto ajeno o un formato que no existe', function () {
    $proyecto = ($this->proyecto)('PRY-004');
    $this->actingAs(($this->usuario)('gerente2@pmbok.local'));

    $this->get(route('cmi.proyecto.exportar', [$proyecto, 'pdf']))->assertNotFound();
    $this->get(route('cmi.proyecto.exportar', [$proyecto, 'xlsx']))->assertNotFound();
    $this->get('/cuadro-de-mando/exportar/csv')->assertNotFound();
});

it('ofrece las descargas en los dos cuadros', function () {
    $proyecto = ($this->proyecto)('PRY-004');
    $this->actingAs(($this->usuario)('gerente1@pmbok.local'));

    $this->get(route('cmi.index'))->assertSee(route('cmi.exportar', 'pdf'))->assertSee(route('cmi.exportar', 'xlsx'));
    $this->get(route('cmi.proyecto', $proyecto))->assertSee(route('cmi.proyecto.exportar', [$proyecto, 'pdf']))->assertSee(route('cmi.proyecto.exportar', [$proyecto, 'xlsx']));
});
