<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\CostoReal;
use App\Models\EntregableProyecto;
use App\Models\InformeCierre;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Cierre\InformeService;
use App\Services\Ejecucion\Hoy;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 2; FR-006, FR-007, FR-008; research D-07, D-13.

function datosDeInforme(array $cambios = []): array
{
    return [
        'resumen' => 'El portal se entregó con todo el alcance.',
        'conclusiones' => 'Repetir la planificación por paquetes.',
        'comentarios' => ['alcance' => 'Sin cambios.', 'cronograma' => 'Tres días de retraso.', 'costo' => null, 'calidad' => null],
        'cumplidos' => [0],
        ...$cambios,
    ];
}

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Gina Torres']);
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Cierre::proyecto($this->gerente);
    Cierre::terminarTrabajo($this->partes);
    CostoReal::factory()->create(['proyecto_id' => $this->proyecto->id, 'monto_centavos' => 2_500_000, 'tarea_id' => null]);
    $this->servicio = app(InformeService::class);
});

it('calcula la comparación con las líneas base vigentes, lo real y el valor ganado', function () {
    $comparacion = $this->servicio->comparacion($this->proyecto, [0], ['alcance' => 'Sin cambios.']);
    $valor = app(ServicioIndicadores::class)->valorGanado($this->proyecto, Hoy::dia());

    expect($comparacion['alcance'])->toMatchArray(['planificado' => '1 elemento', 'real' => '1 de 1 elementos terminados', 'comentario' => 'Sin cambios.'])
        ->and($comparacion['cronograma'])->toMatchArray(['fin_planificado' => '2027-04-09', 'fin_real' => '2027-04-12', 'diferencia_dias' => 3, 'hitos_planificados' => 1, 'hitos_cumplidos' => 1, 'comentario' => null])
        ->and($comparacion['costo'])->toMatchArray(['bac_centavos' => 3_000_000, 'ac_centavos' => 2_500_000, 'ev_centavos' => 3_000_000, 'cpi' => 1.2, 'eac_centavos' => 2_500_000, 'pv_centavos' => $valor->pv, 'fecha_corte' => '2027-03-15'])
        ->and($comparacion['calidad'])->toMatchArray(['criterios_cumplidos' => 1, 'criterios_totales' => 2]);
});

it('guarda el informe con la foto de la comparación y lo deja en la bitácora', function () {
    $this->servicio->guardar($this->proyecto, datosDeInforme());

    $informe = InformeCierre::query()->sole();
    $registro = Ejecucion::registro('cierre.informe.guardado');

    expect($informe->resumen)->toBe('El portal se entregó con todo el alcance.')
        ->and($informe->comparacion['cronograma']['comentario'])->toBe('Tres días de retraso.')
        ->and($informe->comparacion['calidad']['criterios_cumplidos'])->toBe(1)
        ->and($informe->aprobado_en)->toBeNull()
        ->and($registro->descripcion_accion)->toBe('Alta del informe final')
        ->and(Ejecucion::cambios($registro))->toMatchArray(['resumen' => [null, 'El portal se entregó con todo el alcance.'], 'criterios_cumplidos' => [null, '0']]);

    $this->servicio->guardar($this->proyecto, datosDeInforme(['resumen' => 'Resumen corregido.', 'cumplidos' => [0, 1]]));

    $registro = Ejecucion::registro('cierre.informe.guardado');
    expect(InformeCierre::query()->count())->toBe(1)
        ->and($registro->descripcion_accion)->toBe('Edición del informe final')
        ->and(Ejecucion::cambios($registro))->toBe(['resumen' => ['El portal se entregó con todo el alcance.', 'Resumen corregido.'], 'criterios_cumplidos' => ['0', '0, 1']]);
});

it('aprueba el informe, recalcula la comparación y completa el entregable', function () {
    $this->servicio->guardar($this->proyecto, datosDeInforme());
    CostoReal::factory()->create(['proyecto_id' => $this->proyecto->id, 'monto_centavos' => 500_000, 'tarea_id' => null]);

    $this->servicio->aprobar($this->proyecto);

    $informe = InformeCierre::query()->sole();
    $entregable = EntregableProyecto::query()->where('clave', Cierre::INFORME)->sole();

    expect($informe->aprobado_en)->not->toBeNull()
        ->and($informe->aprobado_por)->toBe(['id' => $this->gerente->id, 'nombre' => 'Gina Torres'])
        ->and($informe->comparacion['costo']['ac_centavos'])->toBe(3_000_000)
        ->and($informe->comparacion['alcance']['comentario'])->toBe('Sin cambios.')
        ->and($entregable->completado)->toBeTrue()
        ->and($entregable->referencia)->toBe(['tipo' => 'Informe final', 'id' => $informe->id, 'descripcion' => 'Aprobado por Gina Torres.'])
        ->and(Ejecucion::cambios(Ejecucion::registro('cierre.informe.aprobado')))->toHaveKeys(['aprobado_en', 'aprobado_por']);
});

it('no edita ni vuelve a aprobar un informe aprobado', function () {
    $this->servicio->guardar($this->proyecto, datosDeInforme());
    $this->servicio->aprobar($this->proyecto);

    expect(Ejecucion::errores(fn () => $this->servicio->guardar($this->proyecto, datosDeInforme())))
        ->toBe(['cierre' => [InformeService::MENSAJE_APROBADO]])
        ->and(Ejecucion::errores(fn () => $this->servicio->aprobar($this->proyecto)))
        ->toBe(['cierre' => [InformeService::MENSAJE_YA_APROBADO]])
        ->and(Ejecucion::cuenta('cierre.informe.aprobado'))->toBe(1);
});

it('no aprueba un informe que no existe', function () {
    expect(Ejecucion::errores(fn () => $this->servicio->aprobar($this->proyecto)))
        ->toBe(['cierre' => [InformeService::MENSAJE_SIN_INFORME]]);
});

it('reabre el informe aprobado y el entregable con el motivo', function () {
    $this->servicio->guardar($this->proyecto, datosDeInforme());
    $this->servicio->aprobar($this->proyecto);

    $this->servicio->reabrir($this->proyecto);

    $informe = InformeCierre::query()->sole();
    $entregable = EntregableProyecto::query()->where('clave', Cierre::INFORME)->sole();
    expect($informe->aprobado_en)->toBeNull()
        ->and($informe->aprobado_por)->toBeNull()
        ->and($entregable->completado)->toBeFalse()
        ->and($entregable->motivo_reapertura)->toBe(InformeService::MOTIVO_REAPERTURA)
        ->and(Ejecucion::cuenta('cierre.informe.reabierto'))->toBe(1)
        ->and(Ejecucion::errores(fn () => $this->servicio->reabrir($this->proyecto)))->toBe(['cierre' => [InformeService::MENSAJE_NO_APROBADO]]);
});

it('no deja nada si la bitácora no puede escribirse', function () {
    Ejecucion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->guardar($this->proyecto, datosDeInforme()))->toThrow(RuntimeException::class);

    expect(InformeCierre::query()->count())->toBe(0)->and(RegistroAuditoria::query()->count())->toBe(0);
});
