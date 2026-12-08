<?php

use App\Models\Comunicacion;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Inicio\InteresadosService;
use App\Services\Inicio\ReglasInicio;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 3: registro de interesados con la bitácora y el entregable de Inicio en la misma
// transacción (FR-008 a FR-011, FR-017; research D-04, D-05, D-08; data-model.md → interesados).

/** @return array<string, mixed> */
function datosDeInteresado(array $cambios = []): array
{
    return [
        'nombre' => 'Marta Ríos',
        'cargo' => 'Directora de admisiones',
        'organizacion' => 'Universidad',
        'correo' => 'marta.rios@universidad.edu.ec',
        'es_interno' => true,
        'poder' => 5,
        'interes' => 4,
        'estrategia' => 'Reuniones quincenales y participación en las decisiones clave.',
        'es_patrocinador' => false,
        ...$cambios,
    ];
}

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    Auth::login($this->gerente);
    $this->servicio = app(InteresadosService::class);
});

describe('alta', function () {
    it('registra el interesado en el proyecto con todos sus datos', function () {
        $interesado = $this->servicio->crear($this->proyecto, datosDeInteresado());

        expect($interesado->proyecto_id)->toBe($this->proyecto->id)
            ->and($interesado->only(['nombre', 'cargo', 'organizacion', 'correo', 'es_interno', 'poder', 'interes', 'es_patrocinador']))
            ->toBe(['nombre' => 'Marta Ríos', 'cargo' => 'Directora de admisiones', 'organizacion' => 'Universidad', 'correo' => 'marta.rios@universidad.edu.ec', 'es_interno' => true, 'poder' => 5, 'interes' => 4, 'es_patrocinador' => false]);
    });

    it('completa el registro de interesados con el primero y registra todo en la bitácora', function () {
        $interesado = $this->servicio->crear($this->proyecto, datosDeInteresado());
        $registro = Inicio::registro('inicio.interesado.creado');
        $entregable = Inicio::entregable($this->proyecto, Inicio::CLAVE_INTERESADOS);

        expect($entregable->completado)->toBeTrue()
            ->and($entregable->comentario)->toBe('Registro con 1 interesado.')
            ->and($entregable->referencia)->toBe(['tipo' => 'Registro de interesados', 'id' => $this->proyecto->id, 'descripcion' => '1 interesado'])
            ->and($registro->descripcion_accion)->toBe('Alta de un interesado')
            ->and($registro->proyecto_id)->toBe($this->proyecto->id)
            ->and($registro->elemento_tipo)->toBe('Interesado')
            ->and($registro->elemento_id)->toBe($interesado->id)
            ->and($registro->elemento_descripcion)->toBe('Marta Ríos (PRY-100)')
            ->and(collect($registro->cambios)->pluck('campo')->all())->toContain('nombre', 'poder', 'interes', 'estrategia')
            ->and(Inicio::accionesRegistradas())->toBe(['inicio.interesado.creado', 'portafolio.entregable.completado']);
    });

    it('con el segundo interesado actualiza el comentario del entregable sin volver a registrarlo en la bitácora', function () {
        $this->servicio->crear($this->proyecto, datosDeInteresado());
        $this->servicio->crear($this->proyecto, datosDeInteresado(['nombre' => 'Luis Paz']));

        expect(Inicio::entregable($this->proyecto, Inicio::CLAVE_INTERESADOS)->comentario)->toBe('Registro con 2 interesados.')
            ->and(collect(Inicio::accionesRegistradas())->filter(fn ($accion) => $accion === 'portafolio.entregable.completado'))->toHaveCount(1);
    });

    it('permite registrar interesados en cualquier fase y en pausa, pero no en un proyecto cerrado', function (string $caso, bool $permitido) {
        $this->proyecto->forceFill(match ($caso) {
            'ejecución' => ['fase' => Fase::Ejecucion],
            'en pausa' => ['estado' => EstadoProyecto::EnPausa],
            'cerrado' => ['fase' => Fase::Cierre, 'estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()],
        })->save();

        $errores = Inicio::errores(fn () => $this->servicio->crear($this->proyecto->fresh(), datosDeInteresado()));

        expect($errores)->toBe($permitido ? [] : ['interesado' => [ReglasInicio::MENSAJE_CERRADO]])
            ->and(Interesado::query()->count())->toBe($permitido ? 1 : 0);
    })->with([['ejecución', true], ['en pausa', true], ['cerrado', false]]);

    it('no guarda nada si la bitácora falla: ni el interesado, ni la entrada, ni el entregable', function () {
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->crear($this->proyecto, datosDeInteresado()))->toThrow(RuntimeException::class)
            ->and(Interesado::query()->count())->toBe(0)
            ->and(RegistroAuditoria::query()->count())->toBe(0)
            ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeFalse();
    });

    it('no guarda nada si falla el último paso (el entregable)', function () {
        Inicio::hacerFallarLosEntregables();

        expect(fn () => $this->servicio->crear($this->proyecto, datosDeInteresado()))->toThrow(RuntimeException::class)
            ->and(Interesado::query()->count())->toBe(0)
            ->and(RegistroAuditoria::query()->count())->toBe(0);
    });
});

describe('edición', function () {
    beforeEach(function () {
        $this->interesado = $this->servicio->crear($this->proyecto, datosDeInteresado());
    });

    it('guarda los cambios y registra el valor anterior y el nuevo', function () {
        $this->servicio->actualizar($this->interesado, datosDeInteresado(['poder' => 2, 'estrategia' => 'Boletín mensual.']));

        expect($this->interesado->fresh()->poder)->toBe(2)
            ->and(Inicio::registro('inicio.interesado.editado')->cambios)->toBe([
                ['campo' => 'poder', 'anterior' => 5, 'nuevo' => 2],
                ['campo' => 'estrategia', 'anterior' => 'Reuniones quincenales y participación en las decisiones clave.', 'nuevo' => 'Boletín mensual.'],
            ]);
    });

    it('no escribe en la bitácora si no cambia nada', function () {
        $this->servicio->actualizar($this->interesado, datosDeInteresado());

        expect(Inicio::registro('inicio.interesado.editado'))->toBeNull();
    });

    it('no aplica la edición si la bitácora falla', function () {
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->actualizar($this->interesado, datosDeInteresado(['poder' => 1])))->toThrow(RuntimeException::class)
            ->and($this->interesado->fresh()->poder)->toBe(5);
    });

    it('no edita en un proyecto cerrado', function () {
        $this->proyecto->forceFill(['fase' => Fase::Cierre, 'estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()])->save();

        expect(Inicio::errores(fn () => $this->servicio->actualizar($this->interesado->fresh(), datosDeInteresado(['poder' => 1]))))
            ->toBe(['interesado' => [ReglasInicio::MENSAJE_CERRADO]]);
    });
});

describe('baja', function () {
    beforeEach(function () {
        $this->marta = $this->servicio->crear($this->proyecto, datosDeInteresado());
        $this->luis = $this->servicio->crear($this->proyecto, datosDeInteresado(['nombre' => 'Luis Paz']));
    });

    it('borra el interesado y guarda sus datos en la bitácora; con otros en el registro, el entregable sigue completo', function () {
        $quedan = $this->servicio->eliminar($this->luis);
        $registro = Inicio::registro('inicio.interesado.eliminado');

        expect($quedan)->toBe(1)
            ->and(Interesado::query()->find($this->luis->id))->toBeNull()
            ->and($registro->descripcion_accion)->toBe('Baja de un interesado')
            ->and(collect($registro->cambios)->firstWhere('campo', 'nombre'))->toBe(['campo' => 'nombre', 'anterior' => 'Luis Paz', 'nuevo' => null])
            ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeTrue()
            ->and(Inicio::entregable($this->proyecto, Inicio::CLAVE_INTERESADOS)->comentario)->toBe('Registro con 1 interesado.');
    });

    it('al borrar el último interesado reabre el entregable del registro', function () {
        $this->servicio->eliminar($this->luis);
        $quedan = $this->servicio->eliminar($this->marta->fresh());
        $entregable = Inicio::entregable($this->proyecto, Inicio::CLAVE_INTERESADOS);

        expect($quedan)->toBe(0)
            ->and($entregable->completado)->toBeFalse()
            ->and($entregable->motivo_reapertura)->toBe('Ya no hay interesados registrados.')
            ->and(Inicio::accionesRegistradas())->toContain('portafolio.entregable.reabierto');
    });

    it('reabre el entregable aunque el proyecto ya esté en otra fase, sin bloquear su fase actual', function () {
        $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();
        $this->servicio->eliminar($this->luis->fresh());
        $this->servicio->eliminar($this->marta->fresh());

        expect(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeFalse();
    });

    it('no borra un interesado que es audiencia de una comunicación del plan', function () {
        Comunicacion::factory()->create(['proyecto_id' => $this->proyecto->id, 'interesado_ids' => [$this->luis->id]]);

        expect($this->servicio->impedimentoParaEliminar($this->luis))
            ->toBe('No se puede eliminar: forma parte de la audiencia de 1 comunicación del plan. Quítalo antes de esa comunicación.')
            ->and(Inicio::errores(fn () => $this->servicio->eliminar($this->luis)))->toHaveKey('interesado')
            ->and(Interesado::query()->find($this->luis->id))->not->toBeNull()
            ->and($this->servicio->impedimentoParaEliminar($this->marta))->toBeNull();
    });

    it('cuenta las comunicaciones en plural', function () {
        Comunicacion::factory()->count(2)->create(['proyecto_id' => $this->proyecto->id, 'interesado_ids' => [$this->luis->id, $this->marta->id]]);

        expect($this->servicio->impedimentoParaEliminar($this->luis))
            ->toBe('No se puede eliminar: forma parte de la audiencia de 2 comunicaciones del plan. Quítalo antes de esas comunicaciones.');
    });

    it('no borra nada si la bitácora falla, tampoco el último interesado ni el entregable', function () {
        $this->servicio->eliminar($this->luis);
        Inicio::hacerFallarLaBitacora();

        expect(fn () => $this->servicio->eliminar($this->marta->fresh()))->toThrow(RuntimeException::class)
            ->and(Interesado::query()->find($this->marta->id))->not->toBeNull()
            ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeTrue();
    });
});

describe('listados', function () {
    it('lista los interesados del proyecto ordenados por nombre, de 20 en 20, sin los de otros proyectos', function () {
        foreach (range(1, 22) as $numero) {
            Interesado::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => sprintf('Interesado %02d', $numero)]);
        }
        Interesado::factory()->create(['nombre' => 'Ajeno']);

        $pagina = $this->servicio->listar($this->proyecto);

        expect($pagina->total())->toBe(22)
            ->and($pagina->perPage())->toBe(20)
            ->and($pagina->first()->nombre)->toBe('Interesado 01')
            ->and($this->servicio->todos($this->proyecto))->toHaveCount(22);
    });
});
