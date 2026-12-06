<?php

namespace Database\Seeders\Portafolio\Demostracion;

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\CostoReal;
use App\Models\DefinicionEntregable;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstadoActa;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\EstadoTarea;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\Fase;
use App\Models\Enums\OrigenMedicion;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Enums\RolRaci;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\Enums\TipoLineaBase;
use App\Models\Enums\TipoTransicion;
use App\Models\Incidente;
use App\Models\InformeCierre;
use App\Models\Interesado;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use LogicException;

/**
 * Construye un proyecto de demostración con datos fijos y coherentes (spec 003, research D-18;
 * contracts/modelos-y-datos-de-prueba.md). Las fechas son relativas a hoy (en días) para que la
 * demostración parezca actual. Escribe directamente el estado del ciclo de vida: los seeders de la
 * 003 son la única excepción a que solo lo cambie el motor de fases.
 *
 * Los importes se eligen para que la regla de referencia del valor ganado (contracts/indicadores.md)
 * dé los CPI y SPI de la tabla de D-18; un test lo comprueba a partir de los datos crudos.
 */
final class ConstructorDemostracion
{
    public Proyecto $proyecto;

    private User $gerente;

    private CarbonImmutable $hoy;

    /** @var array<string, MiembroEquipo> por nombre */
    private array $miembros = [];

    /** @var array<string, ElementoAlcance> por código */
    private array $elementos = [];

    /** @var array<string, Actividad> por clave corta */
    private array $actividades = [];

    /** @var list<PartidaPresupuesto> */
    private array $partidas = [];

    /** @var array<string, Interesado> por nombre */
    private array $interesados = [];

    /** @var list<Tarea> */
    private array $tareas = [];

    public function __construct(private readonly Auditoria $auditoria)
    {
        $this->hoy = CarbonImmutable::today();
    }

    private function dia(int $desplazamiento): CarbonImmutable
    {
        return $this->hoy->addDays($desplazamiento);
    }

    private function persona(): array
    {
        return ['id' => (string) $this->gerente->getKey(), 'nombre' => $this->gerente->name];
    }

    /**
     * Crea el proyecto con su historial de fases.
     *
     * @param  list<array{0: TipoTransicion, 1: int, 2: string, 3: string, 4: string}>  $historial  [tipo, día, quién aprobó, su rol, comentario o motivo]; la fase de origen se deduce
     */
    public function proyecto(string $codigo, string $nombre, string $descripcion, User $gerente, EstadoProyecto $estado, array $historial, int $creadoHaceDias): self
    {
        $this->gerente = $gerente;
        $fase = Fase::Inicio;
        $transiciones = [];
        $faseIniciadaEn = $this->dia(-$creadoHaceDias);
        $cerradoEn = null;

        foreach ($historial as [$tipo, $dia, $aprobadoPor, $rol, $comentario]) {
            $momento = $this->dia($dia)->setTime(15, 0);
            $hacia = match ($tipo) {
                TipoTransicion::Avance => $fase->siguiente(),
                TipoTransicion::Retroceso => $fase->anterior(),
                TipoTransicion::Cierre => null,
            };

            $transiciones[] = [
                'id' => (string) Str::ulid(),
                'tipo' => $tipo->value,
                'desde' => $fase->value,
                'hacia' => $hacia?->value,
                'aprobacion' => $tipo === TipoTransicion::Retroceso ? null : ['fecha' => $momento->subDay()->toDateString(), 'nombre' => $aprobadoPor, 'rol' => $rol],
                'comentario' => $comentario,
                'registrada_por' => $this->persona(),
                'registrada_en' => $momento->utc()->toIso8601ZuluString(),
                'entregables_completos' => $tipo === TipoTransicion::Retroceso ? [] : $this->obligatoriosDe($fase),
            ];

            $faseIniciadaEn = $momento;
            $cerradoEn = $tipo === TipoTransicion::Cierre ? $momento : null;
            $fase = $hacia ?? $fase;
        }

        $this->proyecto = Proyecto::query()->forceCreate([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'gerente_id' => (string) $gerente->getKey(),
            'estado' => $estado,
            'fase' => $fase,
            'fase_iniciada_en' => $faseIniciadaEn,
            'transiciones' => $transiciones,
            'cerrado_en' => $cerradoEn,
        ]);

        $this->auditoria->registrar(
            'portafolio.proyecto.creado',
            'Alta de proyecto',
            new ElementoAuditado('Proyecto', $this->proyecto->id, $this->proyecto->descripcionCorta()),
            Cambios::entre([], $this->proyecto->only(['codigo', 'nombre', 'gerente_id', 'estado', 'fase'])),
            ['origen' => 'seeder de proyectos de demostración'],
            $this->proyecto->id,
        );

        return $this;
    }

    /** @return list<string> */
    private function obligatoriosDe(Fase $fase): array
    {
        return DefinicionEntregable::query()->where('fase', $fase->value)->where('obligatorio', true)->where('activo', true)
            ->orderBy('orden')->pluck('clave')->all();
    }

    /**
     * Marca como completos los entregables de fase indicados (o todos los de las fases indicadas).
     *
     * @param  list<string>  $claves  claves concretas o fases enteras (`fase:inicio`)
     */
    public function entregablesCompletos(array $claves, int $dia = -1): self
    {
        $definiciones = collect();

        foreach ($claves as $clave) {
            $definiciones = $definiciones->merge(str_starts_with($clave, 'fase:')
                ? DefinicionEntregable::query()->where('fase', substr($clave, 5))->where('activo', true)->get()
                : DefinicionEntregable::query()->where('clave', $clave)->get());
        }

        foreach ($definiciones->unique('clave') as $definicion) {
            EntregableProyecto::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'clave' => $definicion->clave,
                'fase' => $definicion->fase,
                'completado' => true,
                'completado_en' => $this->dia($dia)->setTime(12, 0),
                'completado_por' => $this->persona(),
                'comentario' => 'Completado con los datos de demostración.',
                'referencia' => null,
            ]);
        }

        return $this;
    }

    /**
     * @param  array{nombre: string, cargo: string, correo: string}  $sponsor
     */
    public function acta(bool $aprobada, int $presupuestoCentavos, array $sponsor, string $objetivo, int $dia): self
    {
        ActaConstitucion::query()->create([
            'proyecto_id' => $this->proyecto->id,
            'objetivo' => $objetivo,
            'justificacion' => 'El proceso actual es manual y no permite atender la demanda con la calidad esperada.',
            'alcance_alto_nivel' => 'Análisis, desarrollo, pruebas, capacitación y puesta en producción del sistema.',
            'presupuesto_preliminar_centavos' => $presupuestoCentavos,
            'fecha_inicio_preliminar' => $this->dia($dia + 10),
            'fecha_fin_preliminar' => $this->dia($dia + 250),
            'patrocinador' => $sponsor,
            'supuestos' => ['El área usuaria asigna una persona de referencia.', 'La infraestructura de la nube institucional está disponible.'],
            'restricciones' => ['El presupuesto no puede superar el aprobado por el consejo.', 'La salida a producción debe evitar el periodo de matrículas.'],
            'estado' => $aprobada ? EstadoActa::Aprobada : EstadoActa::Borrador,
            'aprobacion' => $aprobada ? [
                'aprobada_por' => $sponsor['nombre'],
                'aprobada_en' => $this->dia($dia)->setTime(10, 0)->utc()->toIso8601ZuluString(),
                'comentario' => 'Aprobada en el comité de dirección.',
                'registrada_por' => $this->persona(),
            ] : null,
        ]);

        return $this;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: bool, 5?: bool}>  $interesados  [nombre, cargo, poder, interés, interno, patrocinador]
     */
    public function interesados(array $interesados): self
    {
        foreach ($interesados as $i => $datos) {
            [$nombre, $cargo, $poder, $interes, $interno] = $datos;
            $this->interesados[$nombre] = Interesado::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'nombre' => $nombre,
                'cargo' => $cargo,
                'organizacion' => $interno ? 'Universidad' : 'Proveedor externo',
                'correo' => Str::slug($nombre, '.').'@universidad.edu.ec',
                'es_interno' => $interno,
                'poder' => $poder,
                'interes' => $interes,
                'estrategia' => match (true) {
                    $poder >= 4 && $interes >= 4 => 'Gestionar de cerca: reuniones quincenales y participación en las decisiones.',
                    $poder >= 4 => 'Mantener satisfecho: informe ejecutivo mensual.',
                    $interes >= 4 => 'Mantener informado: boletín y demostraciones de avance.',
                    default => 'Monitorear: comunicaciones generales.',
                },
                'es_patrocinador' => $datos[5] ?? false,
            ]);
        }

        return $this;
    }

    public function plan(EnfoqueDesarrollo $enfoque, string $justificacion, int $dia): self
    {
        PlanProyecto::query()->create([
            'proyecto_id' => $this->proyecto->id,
            'enfoque' => $enfoque,
            'justificacion_enfoque' => $justificacion,
            'criterios_calidad' => [
                ['descripcion' => 'Disponibilidad del sistema', 'metrica' => 'Tiempo en línea mensual', 'objetivo' => '≥ 99 %'],
                ['descripcion' => 'Defectos críticos en producción', 'metrica' => 'Defectos por versión', 'objetivo' => '0'],
                ['descripcion' => 'Accesibilidad', 'metrica' => 'Problemas de axe en las pantallas', 'objetivo' => '0'],
            ],
            'criterios_aceptacion' => [
                ['descripcion' => 'Las pruebas de aceptación se superan sin defectos críticos.'],
                ['descripcion' => 'El sponsor firma la aceptación de cada entregable.'],
            ],
            'aprobado_en' => $this->dia($dia)->setTime(11, 0),
            'aprobado_por' => $this->persona(),
        ]);

        return $this;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4?: int, 5?: int|null}>  $miembros  [nombre, rol, tarifa en centavos/hora, dedicación %, horas de capacitación, día de baja]
     */
    public function equipo(array $miembros, int $diaAlta): self
    {
        foreach ($miembros as $datos) {
            [$nombre, $rol, $tarifa, $dedicacion] = $datos;
            $horas = $datos[4] ?? 0;
            $this->miembros[$nombre] = MiembroEquipo::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'nombre' => $nombre,
                'rol' => $rol,
                'correo' => Str::slug($nombre, '.').'@universidad.edu.ec',
                'dedicacion_porcentaje' => $dedicacion,
                'costo_hora_centavos' => $tarifa,
                'fecha_alta' => $this->dia($diaAlta),
                'fecha_baja' => isset($datos[5]) ? $this->dia($datos[5]) : null,
                'capacitaciones' => $horas > 0 ? [
                    ['nombre' => 'Buenas prácticas de pruebas automatizadas', 'horas' => (float) ($horas / 2), 'fecha' => $this->dia($diaAlta + 15)->toDateString()],
                    ['nombre' => 'Accesibilidad web WCAG 2.2', 'horas' => (float) ($horas / 2), 'fecha' => $this->dia($diaAlta + 30)->toDateString()],
                ] : [],
            ]);
        }

        return $this;
    }

    /**
     * EDT/WBS o backlog. Un código con punto cuelga del código anterior al último punto.
     *
     * @param  list<array{0: string, 1: string, 2: TipoElementoAlcance}>  $elementos  [código, nombre, tipo]
     */
    public function alcance(array $elementos): self
    {
        foreach ($elementos as $orden => [$codigo, $nombre, $tipo]) {
            $padre = str_contains($codigo, '.') ? $this->elementos[substr($codigo, 0, strrpos($codigo, '.'))] : null;
            $this->elementos[$codigo] = ElementoAlcance::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'tipo' => $tipo,
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => null,
                'padre_id' => $padre?->id,
                'nivel' => substr_count($codigo, '.') + 1,
                'orden' => $orden + 1,
                'estimacion_puntos' => $tipo === TipoElementoAlcance::Historia ? [3, 5, 8][$orden % 3] : null,
                'criterios_aceptacion' => ["{$nombre} cumple los criterios de aceptación del plan."],
            ]);
        }

        return $this;
    }

    /**
     * @param  array<string, array{0: string, 1: string, 2: int, 3: int, 4: int, 5: int, 6?: bool, 7?: string}>  $actividades  clave => [nombre, código del elemento, día de inicio, día de fin, valor planificado en centavos, avance %, es hito, responsable]
     */
    public function cronograma(array $actividades): self
    {
        $anterior = null;
        $orden = 0;

        foreach ($actividades as $clave => $datos) {
            [$nombre, $elemento, $inicio, $fin, $valor, $avance] = $datos;
            $esHito = $datos[6] ?? false;
            $pasada = $fin <= 0;
            $this->actividades[$clave] = $anterior = Actividad::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'elemento_alcance_id' => $this->elementos[$elemento]->id,
                'nombre' => $nombre,
                'inicio_planificado' => $this->dia($inicio),
                'fin_planificado' => $this->dia($fin),
                'es_hito' => $esHito,
                'dependencias' => $anterior === null ? [] : [['actividad_id' => $anterior->id, 'tipo' => 'fs', 'desfase_dias' => 0]],
                'valor_planificado_centavos' => $valor,
                'porcentaje_avance' => $avance,
                'inicio_real' => $inicio <= 0 ? $this->dia($inicio) : null,
                'fin_real' => $pasada && $avance === 100 ? $this->dia($fin) : null,
                'hito_cumplido_en' => $esHito && $avance === 100 ? $this->dia($fin) : null,
                'responsable_miembro_id' => isset($datos[7]) ? $this->miembros[$datos[7]]->id : null,
                'orden' => ++$orden,
            ]);
        }

        return $this;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3?: bool}>  $partidas  [categoría, descripción, monto en centavos, es reserva]
     */
    public function presupuesto(array $partidas): self
    {
        foreach ($partidas as $datos) {
            $this->partidas[] = PartidaPresupuesto::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'categoria' => $datos[0],
                'descripcion' => $datos[1],
                'monto_centavos' => $datos[2],
                'actividad_id' => null,
                'es_reserva' => $datos[3] ?? false,
            ]);
        }

        return $this;
    }

    /** Asigna un rol RACI a cada miembro en cada elemento raíz del alcance. */
    public function raci(): self
    {
        $raices = array_filter($this->elementos, fn (ElementoAlcance $e) => $e->padre_id === null);
        $roles = [RolRaci::Aprobador, RolRaci::Responsable, RolRaci::Consultado, RolRaci::Informado];

        foreach (array_values($raices) as $i => $elemento) {
            foreach (array_values($this->miembros) as $j => $miembro) {
                AsignacionRaci::query()->create([
                    'proyecto_id' => $this->proyecto->id,
                    'elemento_alcance_id' => $elemento->id,
                    'miembro_id' => $miembro->id,
                    'rol' => $roles[($i + $j) % 4],
                ]);
            }
        }

        return $this;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: EstrategiaRiesgo, 5: EstadoRiesgo, 6: string}>  $riesgos  [descripción, tipo, probabilidad, impacto, estrategia, estado, responsable]
     */
    public function riesgos(array $riesgos): self
    {
        foreach ($riesgos as $i => [$descripcion, $tipo, $probabilidad, $impacto, $estrategia, $estado, $responsable]) {
            Riesgo::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'codigo' => sprintf('R-%02d', $i + 1),
                'descripcion' => $descripcion,
                'tipo' => $tipo,
                'probabilidad' => $probabilidad,
                'impacto' => $impacto,
                'severidad' => $probabilidad * $impacto,
                'estrategia' => $estrategia,
                'plan_respuesta' => 'Plan de respuesta acordado en la planificación y revisado en cada seguimiento.',
                'responsable_miembro_id' => $this->miembros[$responsable]->id,
                'disparadores' => ['El indicador asociado se desvía más de un 10 %.'],
                'estado' => $estado,
                'seguimientos' => $estado === EstadoRiesgo::Identificado ? [] : [[
                    'fecha' => $this->dia(-7)->toDateString(),
                    'estado' => $estado->value,
                    'nota' => $estado === EstadoRiesgo::Materializado ? 'Se materializó: se activa el plan de contingencia.' : 'Sin cambios relevantes desde la última revisión.',
                    'registrado_por' => $this->persona(),
                ]],
            ]);
        }

        return $this;
    }

    public function comunicaciones(): self
    {
        $todos = array_map(fn (Interesado $i) => $i->id, array_values($this->interesados));
        $responsable = array_values($this->miembros)[0]->id ?? null;

        foreach ([
            ['Informe de avance del proyecto', 'Correo y reunión virtual', 'Quincenal', 'Informe con indicadores', $todos],
            ['Revisión de hitos con el sponsor', 'Reunión presencial', 'Mensual', 'Presentación y acta', array_slice($todos, 0, 2)],
        ] as [$informacion, $metodo, $frecuencia, $formato, $audiencia]) {
            Comunicacion::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'informacion' => $informacion,
                'interesado_ids' => $audiencia,
                'metodo' => $metodo,
                'frecuencia' => $frecuencia,
                'formato' => $formato,
                'responsable_miembro_id' => $responsable,
            ]);
        }

        return $this;
    }

    /**
     * Versión de una línea base con la instantánea de los datos actuales.
     *
     * @param  array<string, array{0: int, 1: int}>  $fechasCronograma  fechas distintas de las actuales por actividad (versiones anteriores)
     */
    public function lineaBase(TipoLineaBase $tipo, int $version, bool $vigente, int $dia, ?string $solicitudCambioId = null, array $fechasCronograma = []): LineaBase
    {
        $contenido = match ($tipo) {
            TipoLineaBase::Alcance => ['elementos' => array_values(array_map(fn (ElementoAlcance $e) => [
                'id' => $e->id, 'codigo' => $e->codigo, 'nombre' => $e->nombre, 'tipo' => $e->tipo->value,
            ], $this->elementos))],
            TipoLineaBase::Cronograma => ['actividades' => array_values(array_map(fn (string $clave, Actividad $a) => [
                'id' => $a->id,
                'nombre' => $a->nombre,
                'inicio' => isset($fechasCronograma[$clave]) ? $this->dia($fechasCronograma[$clave][0])->toDateString() : $a->inicio_planificado->toDateString(),
                'fin' => isset($fechasCronograma[$clave]) ? $this->dia($fechasCronograma[$clave][1])->toDateString() : $a->fin_planificado->toDateString(),
                'es_hito' => $a->es_hito,
                'valor_planificado_centavos' => $a->valor_planificado_centavos,
            ], array_keys($this->actividades), $this->actividades))],
            TipoLineaBase::Costo => [
                'partidas' => array_map(fn (PartidaPresupuesto $p) => [
                    'id' => $p->id, 'categoria' => $p->categoria, 'descripcion' => $p->descripcion, 'monto_centavos' => $p->monto_centavos, 'es_reserva' => $p->es_reserva,
                ], $this->partidas),
                'total_centavos' => array_sum(array_map(fn (PartidaPresupuesto $p) => $p->es_reserva ? 0 : $p->monto_centavos, $this->partidas)),
            ],
        };

        return LineaBase::query()->create([
            'proyecto_id' => $this->proyecto->id,
            'tipo' => $tipo,
            'version' => $version,
            'vigente' => $vigente,
            'aprobada_en' => $this->dia($dia)->setTime(16, 0),
            'aprobada_por' => $this->persona(),
            'solicitud_cambio_id' => $solicitudCambioId,
            'motivo' => $solicitudCambioId === null ? null : 'Cambio aprobado: nueva fecha de las actividades afectadas.',
            'contenido' => $contenido,
        ]);
    }

    /** Las tres líneas base en su versión 1, vigentes. */
    public function lineasBaseIniciales(int $dia): self
    {
        foreach (TipoLineaBase::cases() as $tipo) {
            $this->lineaBase($tipo, 1, true, $dia);
        }

        return $this;
    }

    /** Dos tareas por actividad empezada (no hitos), con el estado que corresponde a su avance. */
    public function tareas(): self
    {
        $responsables = array_values($this->miembros);
        $n = 0;

        foreach ($this->actividades as $actividad) {
            if ($actividad->es_hito || $actividad->inicio_real === null) {
                continue;
            }

            foreach (['Preparar', 'Revisar'] as $i => $verbo) {
                $estado = match (true) {
                    $actividad->porcentaje_avance === 100 => EstadoTarea::Hecha,
                    $i === 0 => EstadoTarea::EnRevision,
                    default => EstadoTarea::EnProgreso,
                };
                $this->tareas[] = Tarea::query()->create([
                    'proyecto_id' => $this->proyecto->id,
                    'actividad_id' => $actividad->id,
                    'elemento_alcance_id' => $actividad->elemento_alcance_id,
                    'responsable_miembro_id' => $responsables[$n++ % count($responsables)]->id,
                    'titulo' => "{$verbo}: ".mb_strtolower($actividad->nombre),
                    'descripcion' => null,
                    'estado' => $estado,
                    'porcentaje_avance' => $estado === EstadoTarea::Hecha ? 100 : $actividad->porcentaje_avance,
                    'orden' => $n,
                    'inicio_planificado' => $actividad->inicio_planificado,
                    'fin_planificado' => $actividad->fin_planificado,
                    'inicio_real' => $actividad->inicio_real,
                    'fin_real' => $estado === EstadoTarea::Hecha ? $actividad->fin_planificado : null,
                ]);
            }
        }

        return $this;
    }

    /**
     * Horas (8 h dos días por semana y miembro activo) y costos reales hasta sumar exactamente el costo
     * real objetivo a fecha de hoy (regla de referencia: AC = Σ horas + Σ costos con fecha ≤ hoy).
     *
     * @param  list<array{0: string, 1: string, 2: int}>  $costos  [tipo, concepto, peso]; el último recibe el resto exacto
     */
    public function costoReal(int $acObjetivo, int $desdeDia, int $hastaDia, array $costos): self
    {
        $total = 0;
        $tareas = $this->tareas;

        for ($dia = $desdeDia; $dia <= $hastaDia; $dia += 7) {
            foreach (array_values($this->miembros) as $j => $miembro) {
                if ($miembro->fecha_baja !== null && $miembro->fecha_baja->lt($this->dia($dia))) {
                    continue;
                }

                foreach ([0, 2] as $desfase) {
                    $fecha = $this->dia(min($dia + $desfase, $hastaDia));
                    $tarea = collect($tareas)->first(fn (Tarea $t) => $t->inicio_planificado->lte($fecha) && $t->fin_planificado->gte($fecha)) ?? $tareas[$j % count($tareas)];
                    $costo = 8 * $miembro->costo_hora_centavos;
                    RegistroHoras::query()->create([
                        'proyecto_id' => $this->proyecto->id,
                        'tarea_id' => $tarea->id,
                        'miembro_id' => $miembro->id,
                        'fecha' => $fecha,
                        'horas' => 8.0,
                        'costo_centavos' => $costo,
                        'descripcion' => 'Trabajo en '.mb_strtolower($tarea->titulo),
                    ]);
                    $total += $costo;
                }
            }
        }

        $resto = $acObjetivo - $total;
        if ($resto <= 0) {
            throw new LogicException("Las horas de {$this->proyecto->codigo} ya superan el costo real objetivo: ajusta los datos.");
        }

        $pesos = array_sum(array_column($costos, 2));
        foreach ($costos as $i => [$tipo, $concepto, $peso]) {
            $monto = $i === array_key_last($costos) ? $resto : (int) round(($acObjetivo - $total) * $peso / $pesos);
            $resto -= $monto;
            CostoReal::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'fecha' => $this->dia($desdeDia + 10 * ($i + 1)),
                'concepto' => $concepto,
                'tipo' => $tipo,
                'monto_centavos' => $monto,
                'tarea_id' => $tareas[$i % count($tareas)]->id,
                'partida_id' => null,
            ]);
        }

        return $this;
    }

    /**
     * @param  list<array{0: string, 1: PrioridadIncidente, 2: EstadoIncidente, 3: bool, 4: int}>  $incidentes  [título, prioridad, estado, del cliente, día]
     */
    public function incidentes(array $incidentes): self
    {
        $responsables = array_values($this->miembros);

        foreach ($incidentes as $i => [$titulo, $prioridad, $estado, $delCliente, $dia]) {
            $resuelto = in_array($estado, [EstadoIncidente::Resuelto, EstadoIncidente::Cerrado], true);
            Incidente::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'codigo' => sprintf('INC-%02d', $i + 1),
                'titulo' => $titulo,
                'descripcion' => 'Reportado durante las pruebas con usuarios.',
                'prioridad' => $prioridad,
                'estado' => $estado,
                'responsable_miembro_id' => $responsables[$i % count($responsables)]->id,
                'tarea_id' => $this->tareas[$i % max(1, count($this->tareas))]->id ?? null,
                'reportado_por_cliente' => $delCliente,
                'reportado_en' => $this->dia($dia)->setTime(9, 30),
                'resuelto_en' => $resuelto ? $this->dia($dia + 2)->setTime(17, 0) : null,
                'resolucion' => $resuelto ? 'Corregido y verificado con el usuario.' : null,
            ]);
        }

        return $this;
    }

    /**
     * @param  list<array{0: string, 1: EstadoEntregableProducto, 2: int, 3?: string}>  $entregables  [nombre, estado, día de presentación, motivo de rechazo]
     */
    public function entregablesAlCliente(array $entregables): self
    {
        $raices = array_values(array_filter($this->elementos, fn (ElementoAlcance $e) => $e->padre_id === null));

        foreach ($entregables as $i => $datos) {
            [$nombre, $estado, $dia] = $datos;
            $decidido = in_array($estado, [EstadoEntregableProducto::Aceptado, EstadoEntregableProducto::Rechazado], true);
            EntregableProducto::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'elemento_alcance_id' => $raices[$i % count($raices)]->id,
                'nombre' => $nombre,
                'descripcion' => null,
                'estado' => $estado,
                'presentaciones' => $estado === EstadoEntregableProducto::EnTrabajo ? [] : [[
                    'presentado_en' => $this->dia($dia)->setTime(10, 0)->utc()->toIso8601ZuluString(),
                    'resultado' => $decidido ? $estado->value : null,
                    'decidido_en' => $decidido ? $this->dia($dia + 3)->setTime(12, 0)->utc()->toIso8601ZuluString() : null,
                    'decidido_por' => $decidido ? 'Rosa Vega' : null,
                    'motivo' => $datos[3] ?? null,
                ]],
                'aceptado_en' => $estado === EstadoEntregableProducto::Aceptado ? $this->dia($dia + 3)->setTime(12, 0) : null,
            ]);
        }

        return $this;
    }

    /**
     * @param  list<TipoLineaBase>  $lineas
     */
    public function solicitudCambio(string $codigo, string $titulo, EstadoSolicitudCambio $estado, array $lineas, int $dias, int $costoCentavos, int $dia): SolicitudCambio
    {
        $decidida = in_array($estado, [EstadoSolicitudCambio::Aprobada, EstadoSolicitudCambio::Rechazada], true);

        return SolicitudCambio::query()->create([
            'proyecto_id' => $this->proyecto->id,
            'codigo' => $codigo,
            'titulo' => $titulo,
            'descripcion' => "Solicitud del área usuaria: {$titulo}.",
            'justificacion' => 'Necesidad detectada durante las pruebas con los usuarios.',
            'lineas_afectadas' => $lineas,
            'impacto' => [
                'alcance' => 'Ajuste del alcance acordado.',
                'cronograma_dias' => $dias,
                'costo_centavos' => $costoCentavos,
                'riesgos' => 'Aumenta la carga del equipo en las próximas semanas.',
                'calidad' => 'Sin impacto si se mantienen las pruebas de regresión.',
            ],
            'estado' => $estado,
            'solicitada_por' => $this->persona(),
            'solicitada_en' => $this->dia($dia)->setTime(9, 0),
            'decision' => $decidida ? [
                'por' => $this->persona(),
                'en' => $this->dia($dia + 4)->setTime(16, 0)->utc()->toIso8601ZuluString(),
                'comentario' => $estado === EstadoSolicitudCambio::Aprobada ? 'Aprobada por el comité de control de cambios.' : 'Rechazada: no cabe en el presupuesto disponible.',
            ] : null,
            'lineas_base_generadas' => [],
        ]);
    }

    /**
     * @param  list<array{0: Fase, 1: string, 2: string, 3: bool}>  $lecciones  [fase, título, categoría, positiva]
     */
    public function lecciones(array $lecciones, bool $consolidadas): self
    {
        foreach ($lecciones as $i => [$fase, $titulo, $categoria, $positiva]) {
            LeccionAprendida::query()->create([
                'proyecto_id' => $this->proyecto->id,
                'fase' => $fase,
                'titulo' => $titulo,
                'descripcion' => $positiva ? 'Funcionó bien y conviene repetirlo.' : 'Causó retrasos que se podían haber evitado.',
                'categoria' => $categoria,
                'es_positiva' => $positiva,
                'recomendacion' => $positiva ? 'Mantener la práctica en los próximos proyectos.' : 'Añadir un punto de control en la planificación.',
                'dominios' => [$fase === Fase::Ejecucion ? 'trabajo_proyecto' : 'planificacion'],
                'registrada_por' => $this->persona(),
                'registrada_en' => $this->dia(-40 + 5 * $i)->setTime(18, 0),
                'consolidada' => $consolidadas,
            ]);
        }

        return $this;
    }

    /**
     * Tres cortes de CPI, SPI (calculados) y satisfacción del sponsor (manual); el último, hoy.
     *
     * @param  array{0: float, 1: float, 2: float}  $cpi
     * @param  array{0: float, 1: float, 2: float}  $spi
     * @param  array{0: float, 1: float, 2: float}  $satisfaccion
     */
    public function mediciones(array $cpi, array $spi, array $satisfaccion, int $primerCorte = -60): self
    {
        foreach ([$primerCorte, (int) ($primerCorte / 2), 0] as $i => $dia) {
            foreach (['cpi' => $cpi[$i], 'spi' => $spi[$i], 'satisfaccion_sponsor' => $satisfaccion[$i]] as $indicador => $valor) {
                $manual = $indicador === 'satisfaccion_sponsor';
                MedicionKpi::query()->create([
                    'proyecto_id' => $this->proyecto->id,
                    'indicador' => $indicador,
                    'fecha_corte' => $this->dia($dia),
                    'valor' => $valor,
                    'origen' => $manual ? OrigenMedicion::Manual : OrigenMedicion::Calculado,
                    'registrada_por' => $manual ? $this->persona() : null,
                    'nota' => null,
                ]);
            }
        }

        return $this;
    }

    public function informeCierre(int $bac, int $ac, int $finPlanificado, int $finReal, int $dia): self
    {
        InformeCierre::query()->create([
            'proyecto_id' => $this->proyecto->id,
            'resumen' => 'El proyecto entregó todo el alcance acordado dentro del presupuesto y en plazo.',
            'comparacion' => [
                'alcance' => ['planificado' => count($this->elementos).' elementos', 'real' => count($this->elementos).' elementos', 'comentario' => 'Se entregó todo el alcance de la línea base.'],
                'cronograma' => ['fin_planificado' => $this->dia($finPlanificado)->toDateString(), 'fin_real' => $this->dia($finReal)->toDateString(), 'comentario' => 'Sin retraso respecto a la línea base.'],
                'costo' => ['bac_centavos' => $bac, 'ac_centavos' => $ac, 'comentario' => 'Un 1 % por debajo del presupuesto.'],
                'calidad' => ['criterios_cumplidos' => 3, 'criterios_totales' => 3, 'comentario' => 'Todos los criterios de calidad se cumplieron.'],
            ],
            'conclusiones' => 'Mantener las demostraciones quincenales y la automatización de pruebas en los próximos proyectos.',
            'aprobado_en' => $this->dia($dia)->setTime(11, 0),
            'aprobado_por' => $this->persona(),
        ]);

        return $this;
    }
}
