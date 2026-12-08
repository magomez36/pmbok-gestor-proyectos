<?php

use App\Models\Enums\EstadoActa;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\ActaConstitucionService;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 2: aprobación del sponsor y retirada de la aprobación, con la bitácora y el
// entregable de Inicio en la misma transacción (FR-004 a FR-007, FR-017; research D-01, D-02, D-08, D-09, D-11).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    Auth::login($this->gerente);
    $this->servicio = app(ActaConstitucionService::class);
    $this->acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());
});

describe('aprobar', function () {
    it('aprueba el acta con el sponsor del acta como aprobador, la fecha a mediodía UTC, el comentario y quién la registró', function () {
        $acta = $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada en el comité de dirección.');

        expect($acta->estado)->toBe(EstadoActa::Aprobada)
            ->and($acta->aprobacion)->toBe([
                'aprobada_por' => 'Rosa Vega',
                'aprobada_en' => '2026-12-01T12:00:00Z',
                'comentario' => 'Aprobada en el comité de dirección.',
                'registrada_por' => ['id' => (string) $this->gerente->getKey(), 'nombre' => 'Ana Torres'],
            ])
            ->and($acta->fresh()->estado)->toBe(EstadoActa::Aprobada);
    });

    it('la fecha de la aprobación se ve el mismo día que escribió el gerente en la zona de presentación', function () {
        $acta = $this->servicio->aprobar($this->acta, '2026-11-30', 'Aprobada.');

        expect(Fechas::formatear(CarbonImmutable::parse($acta->aprobacion['aprobada_en']), 'fecha'))->toBe('30/11/2026');
    });

    it('completa el entregable de Inicio del acta con la referencia al acta', function () {
        $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada.');
        $entregable = Inicio::entregable($this->proyecto, Inicio::CLAVE_ACTA);

        expect($entregable->completado)->toBeTrue()
            ->and($entregable->comentario)->toBe('Acta aprobada por Rosa Vega (Vicerrectora académica).')
            ->and($entregable->referencia)->toBe(['tipo' => 'Acta de constitución', 'id' => $this->acta->id, 'descripcion' => 'Aprobada por Rosa Vega (Vicerrectora académica)'])
            ->and($entregable->completado_por['nombre'])->toBe('Ana Torres');
    });

    it('registra la aprobación en la bitácora con el rol (cargo del sponsor) y el entregable completado', function () {
        $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada.');
        $registro = Inicio::registro('inicio.acta.aprobada');

        expect($registro->descripcion_accion)->toBe('Aprobación del acta de constitución por el sponsor')
            ->and($registro->proyecto_id)->toBe($this->proyecto->id)
            ->and($registro->datos)->toMatchArray(['aprobada_por' => 'Rosa Vega', 'rol' => 'Vicerrectora académica', 'fecha' => '2026-12-01', 'comentario' => 'Aprobada.'])
            ->and(collect($registro->cambios)->firstWhere('campo', 'estado'))->toBe(['campo' => 'estado', 'anterior' => 'borrador', 'nuevo' => 'aprobada'])
            ->and(Inicio::accionesRegistradas())->toContain('inicio.acta.aprobada', 'portafolio.entregable.completado');
    });

    it('no aprueba un acta ya aprobada: con dos pestañas solo cuenta la primera', function () {
        $primeraPestana = $this->acta->fresh();
        $segundaPestana = $this->acta->fresh();

        $this->servicio->aprobar($primeraPestana, '2026-12-01', 'Primera.');

        expect(Inicio::errores(fn () => $this->servicio->aprobar($segundaPestana, '2026-12-02', 'Segunda.')))
            ->toBe(['acta' => [ActaConstitucionService::MENSAJE_YA_APROBADA]])
            ->and($this->acta->fresh()->aprobacion['comentario'])->toBe('Primera.')
            ->and(collect(Inicio::accionesRegistradas())->filter(fn ($accion) => $accion === 'inicio.acta.aprobada'))->toHaveCount(1);
    });

    it('no aprueba el acta si el proyecto salió de Inicio o está cerrado', function (string $caso) {
        $this->proyecto->forceFill($caso === 'cerrado' ? ['fase' => Fase::Cierre, 'estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()] : ['fase' => Fase::Ejecucion])->save();

        expect(Inicio::errores(fn () => $this->servicio->aprobar($this->acta->fresh(), '2026-12-01', 'Aprobada.')))->toHaveKey('acta')
            ->and($this->acta->fresh()->estado)->toBe(EstadoActa::Borrador);
    })->with(['ejecución', 'cerrado']);

    it('no guarda nada si la bitácora falla: ni la aprobación, ni la entrada, ni el entregable', function () {
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada.'))->toThrow(RuntimeException::class)
            ->and($this->acta->fresh()->estado)->toBe(EstadoActa::Borrador)
            ->and($this->acta->fresh()->aprobacion)->toBeNull()
            ->and(Inicio::registro('inicio.acta.aprobada'))->toBeNull()
            ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_ACTA))->toBeFalse();
    });

    it('no guarda nada si falla el último paso (el entregable): se deshacen la aprobación y la bitácora', function () {
        Inicio::hacerFallarLosEntregables();

        expect(fn () => $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada.'))->toThrow(RuntimeException::class)
            ->and($this->acta->fresh()->estado)->toBe(EstadoActa::Borrador)
            ->and(Inicio::registro('inicio.acta.aprobada'))->toBeNull()
            ->and(Inicio::entregable($this->proyecto, Inicio::CLAVE_ACTA))->toBeNull();
    });
});

describe('retirar la aprobación', function () {
    beforeEach(function () {
        $this->servicio->aprobar($this->acta, '2026-12-01', 'Aprobada en el comité.');
        $this->acta = $this->acta->fresh();
    });

    it('devuelve el acta a borrador, quita la aprobación y reabre el entregable', function () {
        $acta = $this->servicio->retirarAprobacion($this->acta);
        $entregable = Inicio::entregable($this->proyecto, Inicio::CLAVE_ACTA);

        expect($acta->estado)->toBe(EstadoActa::Borrador)
            ->and($acta->aprobacion)->toBeNull()
            ->and($entregable->completado)->toBeFalse()
            ->and($entregable->motivo_reapertura)->toBe('Se retiró la aprobación del acta para corregirla.');
    });

    it('guarda en la bitácora la aprobación retirada', function () {
        $this->servicio->retirarAprobacion($this->acta);
        $registro = Inicio::registro('inicio.acta.aprobacion_retirada');

        expect($registro->descripcion_accion)->toBe('Retirada de la aprobación del acta de constitución')
            ->and($registro->proyecto_id)->toBe($this->proyecto->id)
            ->and($registro->datos['aprobacion_retirada'])->toMatchArray(['aprobada_por' => 'Rosa Vega', 'comentario' => 'Aprobada en el comité.'])
            ->and(Inicio::accionesRegistradas())->toContain('portafolio.entregable.reabierto');
    });

    it('no retira la aprobación de un acta en borrador', function () {
        $this->servicio->retirarAprobacion($this->acta);

        expect(Inicio::errores(fn () => $this->servicio->retirarAprobacion($this->acta->fresh())))
            ->toBe(['acta' => [ActaConstitucionService::MENSAJE_NO_APROBADA]]);
    });

    it('no retira la aprobación si el proyecto salió de Inicio', function () {
        $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();

        expect(Inicio::errores(fn () => $this->servicio->retirarAprobacion($this->acta->fresh())))->toHaveKey('acta')
            ->and($this->acta->fresh()->estado)->toBe(EstadoActa::Aprobada);
    });

    it('no guarda nada si la bitácora falla', function () {
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->retirarAprobacion($this->acta))->toThrow(RuntimeException::class)
            ->and($this->acta->fresh()->estado)->toBe(EstadoActa::Aprobada)
            ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_ACTA))->toBeTrue();
    });
});
