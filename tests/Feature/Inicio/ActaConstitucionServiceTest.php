<?php

use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoActa;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Inicio\ActaConstitucionService;
use App\Services\Inicio\ReglasInicio;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 1: crear y corregir el acta en borrador, con la bitácora en la misma transacción
// (FR-001 a FR-004, FR-017; research D-02, D-04, D-08; data-model.md → actas_constitucion).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    Auth::login($this->gerente);
    $this->servicio = app(ActaConstitucionService::class);
});

describe('crear', function () {
    it('crea el acta en borrador, sin aprobación, con todos sus datos', function () {
        $acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());

        expect($acta->proyecto_id)->toBe($this->proyecto->id)
            ->and($acta->estado)->toBe(EstadoActa::Borrador)
            ->and($acta->aprobacion)->toBeNull()
            ->and($acta->presupuesto_preliminar_centavos)->toBe(4_500_050)
            ->and($acta->patrocinador)->toBe(['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'])
            ->and($acta->supuestos)->toHaveCount(2)
            ->and($acta->restricciones)->toHaveCount(1);
    });

    it('guarda las fechas preliminares a medianoche UTC del día escrito, como manda el contrato de la 003', function () {
        $acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());
        $documento = Inicio::actaEnBruto($acta);

        expect($documento['fecha_inicio_preliminar']->toDateTime()->format(DATE_ATOM))->toBe('2027-03-15T00:00:00+00:00')
            ->and($documento['fecha_fin_preliminar']->toDateTime()->format(DATE_ATOM))->toBe('2027-12-31T00:00:00+00:00')
            ->and($acta->fresh()->fecha_inicio_preliminar->toDateString())->toBe('2027-03-15');
    });

    it('registra la creación en la bitácora con los valores y el proyecto', function () {
        $acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());
        $registro = Inicio::registro('inicio.acta.creada');

        expect($registro)->not->toBeNull()
            ->and($registro->descripcion_accion)->toBe('Creación del acta de constitución')
            ->and($registro->proyecto_id)->toBe($this->proyecto->id)
            ->and($registro->elemento_tipo)->toBe('Acta de constitución')
            ->and($registro->elemento_id)->toBe($acta->id)
            ->and($registro->elemento_descripcion)->toBe('Acta de PRY-100')
            ->and($registro->actor_nombre)->toBe('Ana Torres')
            ->and(collect($registro->cambios)->pluck('campo')->all())->toContain('objetivo', 'presupuesto_preliminar_centavos', 'patrocinador', 'supuestos', 'estado')
            ->and(collect($registro->cambios)->firstWhere('campo', 'estado')['nuevo'])->toBe('borrador');
    });

    it('no crea una segunda acta para el mismo proyecto', function () {
        $this->servicio->crear($this->proyecto, Inicio::datosDeActa());

        expect(Inicio::errores(fn () => $this->servicio->crear($this->proyecto, Inicio::datosDeActa())))
            ->toBe(['acta' => [ActaConstitucionService::MENSAJE_YA_EXISTE]])
            ->and(ActaConstitucion::query()->count())->toBe(1);
    });

    it('no crea el acta fuera de Inicio ni en un proyecto cerrado', function (string $caso) {
        $proyecto = match ($caso) {
            'planificación' => Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(),
            'cerrado' => Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create(),
        };

        $errores = Inicio::errores(fn () => $this->servicio->crear($proyecto, Inicio::datosDeActa()));

        expect($errores['acta'][0])->toBe((new ReglasInicio)->impedimentoParaActa($proyecto))
            ->and(ActaConstitucion::query()->count())->toBe(0);
    })->with(['planificación', 'cerrado']);

    it('no crea el acta si la bitácora falla', function () {
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->crear($this->proyecto, Inicio::datosDeActa()))->toThrow(RuntimeException::class)
            ->and(ActaConstitucion::query()->count())->toBe(0)
            ->and(RegistroAuditoria::query()->count())->toBe(0);
    });
});

describe('actualizar', function () {
    beforeEach(function () {
        $this->acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());
    });

    it('guarda los cambios y registra solo los campos cambiados con su valor anterior y nuevo', function () {
        $this->servicio->actualizar($this->acta, Inicio::datosDeActa(['presupuesto_preliminar_centavos' => 5_000_000, 'fecha_fin_preliminar' => '2028-01-31']));
        $registro = Inicio::registro('inicio.acta.editada');

        expect($this->acta->fresh()->presupuesto_preliminar_centavos)->toBe(5_000_000)
            ->and($registro->descripcion_accion)->toBe('Edición del acta de constitución')
            ->and($registro->proyecto_id)->toBe($this->proyecto->id)
            ->and($registro->cambios)->toBe([
                ['campo' => 'presupuesto_preliminar_centavos', 'anterior' => 4_500_050, 'nuevo' => 5_000_000],
                ['campo' => 'fecha_fin_preliminar', 'anterior' => '2027-12-31T00:00:00Z', 'nuevo' => '2028-01-31T00:00:00Z'],
            ]);
    });

    it('no escribe en la bitácora si no cambia nada', function () {
        $this->servicio->actualizar($this->acta, Inicio::datosDeActa());

        expect(Inicio::registro('inicio.acta.editada'))->toBeNull();
    });

    it('no edita un acta aprobada: hay que retirar antes la aprobación', function () {
        $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada en el comité.');

        expect(Inicio::errores(fn () => $this->servicio->actualizar($this->acta->fresh(), Inicio::datosDeActa(['objetivo' => 'Otro.']))))
            ->toBe(['acta' => [ActaConstitucionService::MENSAJE_APROBADA_NO_EDITABLE]])
            ->and($this->acta->fresh()->objetivo)->not->toBe('Otro.');
    });

    it('no edita el acta si el proyecto salió de Inicio', function () {
        $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();

        expect(Inicio::errores(fn () => $this->servicio->actualizar($this->acta->fresh(), Inicio::datosDeActa(['objetivo' => 'Otro.']))))
            ->toHaveKey('acta');
    });

    it('no aplica la edición si la bitácora falla', function () {
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->actualizar($this->acta, Inicio::datosDeActa(['objetivo' => 'Otro.'])))->toThrow(RuntimeException::class)
            ->and($this->acta->fresh()->objetivo)->not->toBe('Otro.')
            ->and(Inicio::registro('inicio.acta.editada'))->toBeNull();
    });
});
