<?php

namespace Tests\Feature\Planificacion\Soporte;

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\ElementoAlcance;
use App\Models\EntregableProyecto;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\RolRaci;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\Interesado;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Ayudas de los tests de la spec 006.
 */
final class Planificacion
{
    public const ENFOQUE = 'planificacion.enfoque_desarrollo';

    public const ALCANCE = 'planificacion.alcance';

    public const CRONOGRAMA = 'planificacion.cronograma';

    public const PRESUPUESTO = 'planificacion.presupuesto';

    public const RACI = 'planificacion.matriz_raci';

    public const RIESGOS = 'planificacion.registro_riesgos';

    public const COMUNICACIONES = 'planificacion.plan_comunicaciones';

    public const CRITERIOS = 'planificacion.criterios_calidad';

    public const LINEAS_BASE = 'planificacion.lineas_base';

    /**
     * Una planificación completa y coherente creada con las factories (sin pasar por los servicios ni la
     * bitácora): plan con criterios, dos miembros, un entregable con un paquete, dos actividades y un hito
     * encadenados, partidas con BAC = valor planificado (3.000.000 centavos), RACI completa, un riesgo y una
     * comunicación.
     *
     * @return array{plan: PlanProyecto, miembros: list<MiembroEquipo>, raiz: ElementoAlcance, paquete: ElementoAlcance, actividades: list<Actividad>, interesado: Interesado}
     */
    public static function completa(Proyecto $proyecto, EnfoqueDesarrollo $enfoque = EnfoqueDesarrollo::Predictivo): array
    {
        $id = ['proyecto_id' => $proyecto->id];
        $plan = PlanProyecto::factory()->enfoque($enfoque)->create($id);
        $ana = MiembroEquipo::factory()->create([...$id, 'nombre' => 'Ana Ruiz']);
        $luis = MiembroEquipo::factory()->create([...$id, 'nombre' => 'Luis Mora']);

        $esAgil = $enfoque === EnfoqueDesarrollo::Agil;
        $raiz = ElementoAlcance::factory()->create([...$id, 'codigo' => $esAgil ? 'E1' : '1', 'nombre' => 'Portal', 'tipo' => $esAgil ? 'epica' : 'entregable', 'orden' => 1]);
        $paquete = ElementoAlcance::factory()->create([...$id, 'codigo' => $esAgil ? 'E1.1' : '1.1', 'nombre' => 'Formularios', 'tipo' => $esAgil ? 'historia' : 'paquete_trabajo', 'padre_id' => $raiz->id, 'nivel' => 2, 'orden' => 1, 'estimacion_puntos' => $esAgil ? 5 : null]);

        $dia = fn (string $fecha) => CarbonImmutable::parse($fecha, 'UTC');
        $analisis = Actividad::factory()->create([...$id, 'elemento_alcance_id' => $paquete->id, 'nombre' => 'Análisis', 'inicio_planificado' => $dia('2027-03-01'), 'fin_planificado' => $dia('2027-03-10'), 'valor_planificado_centavos' => 1_000_000, 'porcentaje_avance' => 0, 'inicio_real' => null, 'orden' => 1, 'responsable_miembro_id' => $ana->id]);
        $desarrollo = Actividad::factory()->create([...$id, 'elemento_alcance_id' => $paquete->id, 'nombre' => 'Desarrollo', 'inicio_planificado' => $dia('2027-03-11'), 'fin_planificado' => $dia('2027-04-09'), 'valor_planificado_centavos' => 2_000_000, 'porcentaje_avance' => 0, 'inicio_real' => null, 'orden' => 2,
            'dependencias' => [['actividad_id' => $analisis->id, 'tipo' => 'fs', 'desfase_dias' => 0]]]);
        $hito = Actividad::factory()->create([...$id, 'elemento_alcance_id' => $raiz->id, 'nombre' => 'Hito: portal listo', 'inicio_planificado' => $dia('2027-04-09'), 'fin_planificado' => $dia('2027-04-09'), 'es_hito' => true, 'valor_planificado_centavos' => 0, 'porcentaje_avance' => 0, 'inicio_real' => null, 'orden' => 3,
            'dependencias' => [['actividad_id' => $desarrollo->id, 'tipo' => 'fs', 'desfase_dias' => 0]]]);

        PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'personal', 'descripcion' => 'Equipo de desarrollo', 'monto_centavos' => 2_500_000]);
        PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'software', 'descripcion' => 'Licencias', 'monto_centavos' => 500_000, 'actividad_id' => $desarrollo->id]);
        PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'contingencia', 'descripcion' => 'Reserva', 'monto_centavos' => 300_000, 'es_reserva' => true]);

        AsignacionRaci::factory()->create([...$id, 'elemento_alcance_id' => $raiz->id, 'miembro_id' => $ana->id, 'rol' => RolRaci::Aprobador]);
        AsignacionRaci::factory()->create([...$id, 'elemento_alcance_id' => $raiz->id, 'miembro_id' => $luis->id, 'rol' => RolRaci::Responsable]);

        Riesgo::factory()->create([...$id, 'codigo' => 'R-01', 'responsable_miembro_id' => $ana->id]);
        $interesado = Interesado::factory()->create([...$id, 'nombre' => 'Rosa Vega']);
        Comunicacion::factory()->create([...$id, 'interesado_ids' => [$interesado->id], 'responsable_miembro_id' => $luis->id]);

        return ['plan' => $plan, 'miembros' => [$ana, $luis], 'raiz' => $raiz, 'paquete' => $paquete, 'actividades' => [$analisis, $desarrollo, $hito], 'interesado' => $interesado];
    }

    /**
     * Datos del formulario de un miembro del equipo, como los envía el navegador.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDeMiembro(array $cambios = []): array
    {
        return [
            'nombre' => 'Ana Ruiz',
            'rol' => 'Analista funcional',
            'correo' => 'ana.ruiz@universidad.edu.ec',
            'dedicacion_porcentaje' => '50',
            'costo_hora' => '25,50',
            'fecha_alta' => '2027-03-01',
            'fecha_baja' => '',
            ...$cambios,
        ];
    }

    /**
     * Datos validados de un miembro, como los entrega GuardarMiembroRequest::datosValidados().
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDeMiembro(array $cambios = []): array
    {
        return [
            'nombre' => 'Ana Ruiz',
            'rol' => 'Analista funcional',
            'correo' => 'ana.ruiz@universidad.edu.ec',
            'dedicacion_porcentaje' => 50,
            'costo_hora_centavos' => 2550,
            'fecha_alta' => CarbonImmutable::parse('2027-03-01', 'UTC'),
            'fecha_baja' => null,
            ...$cambios,
        ];
    }

    /**
     * Datos del formulario de un elemento del alcance, como los envía el navegador.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDeElemento(array $cambios = []): array
    {
        return ['tipo' => 'entregable', 'codigo' => '1', 'nombre' => 'Portal', 'descripcion' => '', 'padre_id' => '', 'orden' => '1', 'estimacion_puntos' => '', 'criterios_aceptacion' => '', ...$cambios];
    }

    /**
     * Datos validados de un elemento, como los entrega GuardarElementoRequest::datosValidados().
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDeElemento(array $cambios = []): array
    {
        return ['tipo' => TipoElementoAlcance::Entregable, 'codigo' => '1', 'nombre' => 'Portal', 'descripcion' => null, 'padre_id' => null, 'orden' => 1, 'estimacion_puntos' => null, 'criterios_aceptacion' => [], ...$cambios];
    }

    /**
     * Datos del formulario de una actividad, como los envía el navegador.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDeActividad(array $cambios = []): array
    {
        return [
            'nombre' => 'Análisis', 'elemento_alcance_id' => '', 'inicio_planificado' => '2027-03-01', 'fin_planificado' => '2027-03-10',
            'es_hito' => 'no', 'valor_planificado' => '10000,00', 'responsable_miembro_id' => '', 'orden' => '1', 'dependencias' => [], ...$cambios,
        ];
    }

    /**
     * Datos validados de una actividad, como los entrega GuardarActividadRequest::datosValidados().
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDeActividad(array $cambios = []): array
    {
        return [
            'nombre' => 'Análisis', 'elemento_alcance_id' => null, 'inicio_planificado' => CarbonImmutable::parse('2027-03-01', 'UTC'),
            'fin_planificado' => CarbonImmutable::parse('2027-03-10', 'UTC'), 'es_hito' => false, 'valor_planificado_centavos' => 1_000_000,
            'responsable_miembro_id' => null, 'orden' => 1, 'dependencias' => [], ...$cambios,
        ];
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDePartida(array $cambios = []): array
    {
        return ['categoria' => 'personal', 'descripcion' => 'Equipo de desarrollo', 'monto' => '25.000,00', 'actividad_id' => '', 'es_reserva' => 'no', ...$cambios];
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDePartida(array $cambios = []): array
    {
        return ['categoria' => 'personal', 'descripcion' => 'Equipo de desarrollo', 'monto_centavos' => 2_500_000, 'actividad_id' => null, 'es_reserva' => false, ...$cambios];
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDeRiesgo(string $responsableId, array $cambios = []): array
    {
        return [
            'descripcion' => 'Baja participación de los usuarios en las pruebas.', 'tipo' => 'organizacional', 'probabilidad' => '4', 'impacto' => '5',
            'estrategia' => 'mitigar', 'plan_respuesta' => 'Agendar las pruebas con un mes de antelación.', 'responsable_miembro_id' => $responsableId,
            'disparadores' => "Menos del 50 % confirma su asistencia.\nSe cancelan dos sesiones seguidas.", ...$cambios,
        ];
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDeRiesgo(string $responsableId, array $cambios = []): array
    {
        return [
            'descripcion' => 'Baja participación de los usuarios en las pruebas.', 'tipo' => 'organizacional', 'probabilidad' => 4, 'impacto' => 5,
            'estrategia' => EstrategiaRiesgo::Mitigar, 'plan_respuesta' => 'Agendar las pruebas con un mes de antelación.', 'responsable_miembro_id' => $responsableId,
            'disparadores' => ['Menos del 50 % confirma su asistencia.'], ...$cambios,
        ];
    }

    /**
     * @param  list<string>  $interesados
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDeComunicacion(array $interesados, array $cambios = []): array
    {
        return ['informacion' => 'Informe de avance', 'interesado_ids' => $interesados, 'metodo' => 'Correo', 'frecuencia' => 'Quincenal', 'formato' => 'Informe con indicadores', 'responsable_miembro_id' => null, ...$cambios];
    }

    /** Hace fallar toda escritura en la bitácora, como si MongoDB no respondiera. */
    public static function hacerFallarLaBitacora(): void
    {
        RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));
    }

    /** Hace fallar el último paso de la transacción: guardar el estado de un entregable de fase. */
    public static function hacerFallarLosEntregables(): void
    {
        EntregableProyecto::saving(fn () => throw new RuntimeException('MongoDB no responde'));
    }

    public static function entregableCompleto(Proyecto $proyecto, string $clave): bool
    {
        return (bool) EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', $clave)->value('completado');
    }

    public static function registro(string $accion): ?RegistroAuditoria
    {
        return RegistroAuditoria::query()->where('accion', $accion)->orderBy('ocurrido_en', 'desc')->first();
    }

    public static function cuenta(string $accion): int
    {
        return RegistroAuditoria::query()->where('accion', $accion)->count();
    }

    /**
     * Cambios de una entrada de la bitácora como campo => [anterior, nuevo].
     *
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public static function cambios(?RegistroAuditoria $registro): array
    {
        $cambios = [];
        foreach ($registro->cambios ?? [] as $cambio) {
            $cambios[$cambio['campo']] = [$cambio['anterior'], $cambio['nuevo']];
        }

        return $cambios;
    }

    /** @return array<string, list<string>> */
    public static function errores(callable $accion): array
    {
        try {
            $accion();
        } catch (ValidationException $error) {
            return $error->errors();
        }

        return [];
    }
}
