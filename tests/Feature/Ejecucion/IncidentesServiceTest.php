<?php

use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\IncidentesService;
use App\Services\Ejecucion\ReglasEjecucion;
use App\Services\Planificacion\BitacoraPlanificacion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 4: FR-015 a FR-017; data-model.md → Incidente; research D-05.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->ana] = $partes['miembros'];
    $this->incidentes = app(IncidentesService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function datosIncidente(object $test, array $cambios = []): array
{
    return ['titulo' => 'El formulario no guarda', 'descripcion' => 'Error 500 al enviar.', 'prioridad' => PrioridadIncidente::Alta,
        'responsable_miembro_id' => $test->ana->id, 'tarea_id' => null, 'reportado_por_cliente' => true, ...$cambios];
}

it('registra el incidente con el siguiente código, la fecha del reporte y el entregable completo', function () {
    Incidente::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'INC-07']);
    Incidente::factory()->create(['codigo' => 'INC-20']);

    $incidente = $this->incidentes->registrar($this->proyecto, datosIncidente($this));

    expect($incidente->codigo)->toBe('INC-08')
        ->and($incidente->estado)->toBe(EstadoIncidente::Abierto)
        ->and($incidente->reportado_en->toIso8601ZuluString())->toBe('2027-03-16T03:00:00Z')
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::INCIDENTES))->toBeTrue()
        ->and(Ejecucion::registro('ejecucion.incidente.registrado')->elemento_descripcion)->toBe('INC-08 (PRY-700)');
});

it('empieza en INC-01 y reintenta si otro alta se adelanta con el mismo código', function () {
    $servicio = new class(app(ReglasEjecucion::class), app(BitacoraPlanificacion::class)) extends IncidentesService
    {
        public int $llamadas = 0;

        protected function siguienteCodigo(Proyecto $proyecto): string
        {
            return ++$this->llamadas === 1 ? 'INC-01' : parent::siguienteCodigo($proyecto);
        }
    };
    expect($this->incidentes->registrar($this->proyecto, datosIncidente($this))->codigo)->toBe('INC-01')
        ->and($servicio->registrar($this->proyecto, datosIncidente($this))->codigo)->toBe('INC-02');
});

it('rechaza un responsable o una tarea de otro proyecto', function (string $campo) {
    $otro = Proyecto::factory()->enFase(Fase::Ejecucion)->create();
    $valor = $campo === 'tarea_id' ? Tarea::factory()->create(['proyecto_id' => $otro->id])->id : MiembroEquipo::factory()->create(['proyecto_id' => $otro->id])->id;

    expect(Ejecucion::errores(fn () => $this->incidentes->registrar($this->proyecto, datosIncidente($this, [$campo => $valor]))))->toHaveKey($campo);
})->with(['tarea_id', 'responsable_miembro_id']);

it('sigue el ciclo abierto, en proceso, resuelto y cerrado, y exige la resolución', function () {
    $incidente = $this->incidentes->registrar($this->proyecto, datosIncidente($this));

    $this->incidentes->cambiarEstado($incidente, EstadoIncidente::EnProceso, null);
    expect(Ejecucion::errores(fn () => $this->incidentes->cambiarEstado($incidente->fresh(), EstadoIncidente::Resuelto, '  ')))
        ->toBe(['resolucion' => [IncidentesService::MENSAJE_RESOLUCION]]);

    Ejecucion::fijarHora('2027-03-17 15:00:00');
    $this->incidentes->cambiarEstado($incidente->fresh(), EstadoIncidente::Resuelto, 'Se corrigió la validación.');
    expect($incidente->fresh()->resuelto_en->toIso8601ZuluString())->toBe('2027-03-17T15:00:00Z')
        ->and($incidente->fresh()->resolucion)->toBe('Se corrigió la validación.');

    $this->incidentes->cambiarEstado($incidente->fresh(), EstadoIncidente::Cerrado, null);
    expect($incidente->fresh()->estado)->toBe(EstadoIncidente::Cerrado)
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.incidente.estado'))['estado'])->toBe(['resuelto', 'cerrado']);
});

it('reabre un incidente cerrado sin fecha de resolución y la bitácora conserva la anterior', function () {
    $incidente = $this->incidentes->registrar($this->proyecto, datosIncidente($this));
    $this->incidentes->cambiarEstado($incidente, EstadoIncidente::Resuelto, 'Arreglado.');
    $this->incidentes->cambiarEstado($incidente->fresh(), EstadoIncidente::Cerrado, null);

    $this->incidentes->cambiarEstado($incidente->fresh(), EstadoIncidente::Abierto, null);

    expect($incidente->fresh()->estado)->toBe(EstadoIncidente::Abierto)
        ->and($incidente->fresh()->resuelto_en)->toBeNull()
        ->and($incidente->fresh()->resolucion)->toBeNull()
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.incidente.estado'))['resolucion'])->toBe(['Arreglado.', null]);
});

it('no permite saltos de estado no previstos', function () {
    $incidente = $this->incidentes->registrar($this->proyecto, datosIncidente($this));

    expect(Ejecucion::errores(fn () => $this->incidentes->cambiarEstado($incidente, EstadoIncidente::Cerrado, null)))->toHaveKey('estado')
        ->and(IncidentesService::siguientes(EstadoIncidente::Abierto))->toBe([EstadoIncidente::EnProceso, EstadoIncidente::Resuelto])
        ->and(IncidentesService::siguientes(EstadoIncidente::Cerrado))->toBe([EstadoIncidente::Abierto]);
});

it('edita un incidente con su bitácora', function () {
    $incidente = $this->incidentes->registrar($this->proyecto, datosIncidente($this));

    $this->incidentes->actualizar($incidente, datosIncidente($this, ['prioridad' => PrioridadIncidente::Critica]));

    expect(Ejecucion::cambios(Ejecucion::registro('ejecucion.incidente.editado'))['prioridad'])->toBe(['alta', 'critica']);
});

it('lista primero los no cerrados por prioridad y después los cerrados', function () {
    $crear = fn (string $codigo, PrioridadIncidente $prioridad, EstadoIncidente $estado) => Incidente::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => $codigo, 'prioridad' => $prioridad, 'estado' => $estado]);
    $crear('INC-01', PrioridadIncidente::Critica, EstadoIncidente::Cerrado);
    $crear('INC-02', PrioridadIncidente::Baja, EstadoIncidente::Abierto);
    $crear('INC-03', PrioridadIncidente::Critica, EstadoIncidente::EnProceso);
    $crear('INC-04', PrioridadIncidente::Media, EstadoIncidente::Resuelto);

    expect($this->incidentes->listar($this->proyecto)->pluck('codigo')->all())->toBe(['INC-03', 'INC-04', 'INC-02', 'INC-01']);
});

it('se gestiona también en Cierre pero no con el proyecto cerrado', function () {
    Proyecto::query()->whereKey($this->proyecto->id)->update(['fase' => Fase::Cierre->value]);
    expect($this->incidentes->registrar($this->proyecto, datosIncidente($this))->exists)->toBeTrue();

    Proyecto::query()->whereKey($this->proyecto->id)->update(['estado' => EstadoProyecto::Cerrado->value, 'cerrado_en' => now()]);
    expect(Ejecucion::errores(fn () => $this->incidentes->registrar($this->proyecto, datosIncidente($this))))->toHaveKey('ejecucion');
});
