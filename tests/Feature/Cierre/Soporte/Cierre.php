<?php

namespace Tests\Feature\Cierre\Soporte;

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoLineaBase;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\Feature\Planificacion\Soporte\Planificacion;

/**
 * Ayudas de los tests de la spec 009. Las de la bitácora y los errores son las de la 007 (`Ejecucion`).
 */
final class Cierre
{
    public const ACEPTACION = 'cierre.aceptacion_entregables';

    public const INFORME = 'cierre.informe_final';

    public const LECCIONES = 'cierre.lecciones_aprendidas';

    /**
     * Proyecto con la planificación completa de la 006 (elementos «1 Portal» y «1.1 Formularios», actividades
     * «Análisis» y «Desarrollo», el hito «Hito: portal listo», BAC 3.000.000 centavos) y sus líneas base vigentes.
     *
     * @return array{proyecto: Proyecto, partes: array<string, mixed>}
     */
    public static function proyecto(User $gerente, Fase $fase = Fase::Cierre, string $codigo = 'PRY-900'): array
    {
        $proyecto = Proyecto::factory()->paraGerente($gerente)->enFase($fase)->create(['codigo' => $codigo]);
        $partes = Planificacion::completa($proyecto);
        self::lineasBase($proyecto);

        return ['proyecto' => $proyecto, 'partes' => $partes];
    }

    /** Líneas base vigentes con la planificación actual, con la forma de `AprobacionPlanificacion` (spec 006). */
    public static function lineasBase(Proyecto $proyecto): void
    {
        $id = ['proyecto_id' => $proyecto->id];
        $elementos = ElementoAlcance::query()->where($id)->orderBy('codigo')->get()
            ->map(fn (ElementoAlcance $e) => ['id' => $e->id, 'codigo' => $e->codigo, 'nombre' => $e->nombre, 'tipo' => $e->tipo->value])->all();
        $actividades = Actividad::query()->where($id)->orderBy('orden')->get()->map(fn (Actividad $a) => [
            'id' => $a->id, 'nombre' => $a->nombre, 'inicio' => $a->inicio_planificado->toDateString(), 'fin' => $a->fin_planificado->toDateString(),
            'es_hito' => $a->es_hito, 'valor_planificado_centavos' => $a->valor_planificado_centavos,
        ])->all();
        $partidas = PartidaPresupuesto::query()->where($id)->get();

        LineaBase::factory()->create([...$id, 'tipo' => TipoLineaBase::Alcance, 'contenido' => ['elementos' => $elementos]]);
        LineaBase::factory()->create([...$id, 'tipo' => TipoLineaBase::Cronograma, 'contenido' => ['actividades' => $actividades]]);
        LineaBase::factory()->create([...$id, 'tipo' => TipoLineaBase::Costo, 'contenido' => [
            'partidas' => $partidas->map(fn (PartidaPresupuesto $p) => ['id' => $p->id, 'categoria' => $p->categoria, 'descripcion' => $p->descripcion, 'monto_centavos' => $p->monto_centavos, 'es_reserva' => $p->es_reserva])->all(),
            'total_centavos' => (int) $partidas->where('es_reserva', false)->sum('monto_centavos'),
        ]]);
    }

    /**
     * Trabajo terminado: «Análisis» y «Desarrollo» al 100 % (fin real 10/03 y 12/04/2027) y el hito cumplido.
     *
     * @param  array<string, mixed>  $partes
     */
    public static function terminarTrabajo(array $partes): void
    {
        [$analisis, $desarrollo, $hito] = $partes['actividades'];
        $dia = fn (string $fecha) => CarbonImmutable::parse($fecha, 'UTC');

        $analisis->update(['porcentaje_avance' => 100, 'inicio_real' => $dia('2027-03-01'), 'fin_real' => $dia('2027-03-10')]);
        $desarrollo->update(['porcentaje_avance' => 100, 'inicio_real' => $dia('2027-03-11'), 'fin_real' => $dia('2027-04-12')]);
        $hito->update(['hito_cumplido_en' => $dia('2027-04-12')]);
    }

    public static function entregableAceptado(Proyecto $proyecto, string $nombre = 'Portal publicado'): EntregableProducto
    {
        return EntregableProducto::factory()->aceptado()->create(['proyecto_id' => $proyecto->id, 'nombre' => $nombre]);
    }

    public static function leccion(Proyecto $proyecto, array $atributos = []): LeccionAprendida
    {
        return LeccionAprendida::factory()->create(['proyecto_id' => $proyecto->id, 'fase' => Fase::SeguimientoControl, ...$atributos]);
    }

    /** Marca un entregable de fase como completo sin pasar por su regla (para probar las reaperturas). */
    public static function marcarCompleto(Proyecto $proyecto, string $clave): void
    {
        EntregableProyecto::query()->updateOrCreate(
            ['proyecto_id' => $proyecto->id, 'clave' => $clave],
            ['fase' => Fase::Cierre, 'completado' => true, 'completado_en' => now(), 'completado_por' => ['id' => null, 'nombre' => 'Sistema']],
        );
    }

    /** Datos de la aprobación del cierre o de la aceptación formal, como los envía el navegador. */
    public static function aprobacion(array $cambios = []): array
    {
        return [
            'fecha_aprobacion' => '2027-03-15',
            'aprobado_por' => 'Rosa Vega',
            'rol_aprobador' => 'Sponsor',
            'comentario' => 'Se aprueba el cierre con todos los entregables aceptados.',
            ...$cambios,
        ];
    }

    public static function aceptacion(array $cambios = []): array
    {
        return [
            'aceptado_por' => 'Rosa Vega',
            'rol' => 'Sponsor',
            'fecha' => '2027-03-15',
            'comentario' => 'El cliente acepta formalmente todos los entregables.',
            ...$cambios,
        ];
    }

    public static function informe(array $cambios = []): array
    {
        return [
            'resumen' => 'El portal se entregó con todo el alcance y dentro del presupuesto.',
            'conclusiones' => 'Repetir la planificación por paquetes de trabajo.',
            'comentario_alcance' => 'Sin cambios de alcance.',
            'comentario_cronograma' => 'Tres días de retraso en Desarrollo.',
            'comentario_costo' => '',
            'comentario_calidad' => '',
            'criterios_cumplidos' => ['0'],
            ...$cambios,
        ];
    }
}
