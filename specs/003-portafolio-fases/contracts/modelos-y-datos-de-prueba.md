# Contrato: modelos, factories y datos de prueba

Lo que las specs 004 a 011 usan para trabajar sin esperar a otra spec (FR-027 a FR-030 y FR-033; research D-15, D-18 y D-22; ADR 0001). Campos e índices de cada modelo: [data-model.md](../data-model.md). Cambiar un modelo, una factory o un seeder después de la 003 es un cambio de contrato.

## Modelos

| Modelo (`App\Models\…`) | Colección | Spec que lo usa |
|---|---|---|
| `Proyecto` | `proyectos` | Todas |
| `DefinicionEntregable`, `EntregableProyecto` | `definiciones_entregables`, `entregables_proyecto` | 003 (vía `EntregablesDeFase`), 005 |
| `Catalogo` | `catalogos` | 006-010 |
| `IndicadorKpi`, `MedicionKpi` | `indicadores_kpi`, `mediciones_kpi` | 005, 008, 010 |
| `ActaConstitucion`, `Interesado` | `actas_constitucion`, `interesados` | 004 |
| `PlanProyecto`, `MiembroEquipo`, `ElementoAlcance`, `Actividad`, `PartidaPresupuesto`, `AsignacionRaci`, `Riesgo`, `Comunicacion`, `LineaBase` | … | 006 (y 007-010 en lectura) |
| `Tarea`, `RegistroHoras`, `CostoReal`, `Incidente`, `EntregableProducto` | … | 007 (y 008-010) |
| `SolicitudCambio`, `LeccionAprendida` | `solicitudes_cambio`, `lecciones_aprendidas` | 008, 009, 010 |
| `InformeCierre` | `informes_cierre` | 009 |

Garantías comunes:

- Todos los modelos de información de un proyecto usan el trait `App\Models\Concerns\PerteneceAProyecto`: `$modelo->proyecto` (belongsTo) e `implements AsignadoAGerente`. Se autorizan con los Gates de la 002 sin Policy propia: `Gate::authorize('proyecto.gestionar', $riesgo)`. Una spec puede crear su Policy en su área extendiendo `PoliticaDeProyecto`.
- Los enums están en `App\Models\Enums\` y tienen `etiqueta()` en español.
- Los modelos **no** tienen lógica de negocio: guardan lo que la spec dueña calcula (severidad, avance, costo de las horas…).
- El estado del ciclo de vida del proyecto (`fase`, `estado`, `fase_iniciada_en`, `cerrado_en`, `transiciones`) solo lo cambia `MotorFases`; las factories y los seeders de la 003 son la única excepción (preparan datos de prueba).

## Factories (`database/factories/`)

Una por modelo. Cada factory de información de un proyecto crea su `Proyecto` si no se le pasa uno, y rellena las referencias necesarias con coherencia (p. ej. un `RegistroHoras` crea su tarea y su miembro **del mismo proyecto**). Datos en español (`APP_FAKER_LOCALE=es_ES`) y valores coherentes (fechas de fin ≥ inicio, `severidad = probabilidad × impacto`, `costo_centavos = horas × costo_hora_centavos`).

Uso:

```php
$proyecto = Proyecto::factory()->paraGerente($gerente)->enFase(Fase::Ejecucion)->create();
$riesgo   = Riesgo::factory()->for($proyecto)->alto()->create();
$horas    = RegistroHoras::factory()->count(5)->for($proyecto)->create();
```

Estados disponibles:

| Factory | Estados |
|---|---|
| `ProyectoFactory` | `paraGerente(User)`, `enFase(Fase)` (con su historial: un avance por cada fase anterior, con su aprobación registrada), `enPausa()`, `cerrado()` (fase de Cierre, estado cerrado y transición de cierre) |
| `DefinicionEntregableFactory` | `manual()`, `automatico(string $spec)`, `opcional()`, `inactivo()`, `deFase(Fase)` |
| `EntregableProyectoFactory` | `completado()`, `reabierto()` |
| `ActaConstitucionFactory` | `aprobada()` |
| `InteresadoFactory` | `patrocinador()`, `cuadrante(string $cuadrante)` (`gestionar_de_cerca` \| `mantener_satisfecho` \| `mantener_informado` \| `monitorear`) |
| `PlanProyectoFactory` | `enfoque(EnfoqueDesarrollo)`, `aprobado()` |
| `MiembroEquipoFactory` | `dadoDeBaja()`, `conCapacitaciones(int $n)` |
| `ElementoAlcanceFactory` | `hijoDe(ElementoAlcance)`, `historia()` |
| `ActividadFactory` | `hito()`, `pasada(int $diasAtras)`, `futura(int $diasAdelante)`, `avance(int $porcentaje)` |
| `RiesgoFactory` | `alto()`, `materializado()`, `cerrado()` |
| `LineaBaseFactory` | `alcance()`, `cronograma()`, `costo()`, `version(int)`, `noVigente()` |
| `TareaFactory` | `estado(EstadoTarea)` |
| `IncidenteFactory` | `delCliente()`, `resuelto()` |
| `EntregableProductoFactory` | `presentado()`, `aceptado()`, `rechazado(string $motivo)` |
| `SolicitudCambioFactory` | `aprobada()`, `rechazada()`, `enAnalisis()` |
| `LeccionAprendidaFactory` | `consolidada()` |
| `InformeCierreFactory` | `aprobado()` |
| `MedicionKpiFactory` | `indicador(string $clave, float $valor)`, `manual()` |

Las factories de `PartidaPresupuesto`, `AsignacionRaci`, `Comunicacion`, `RegistroHoras`, `CostoReal`, `Catalogo` e `IndicadorKpi` no tienen estados.

## Seeders (`database/seeders/Portafolio/`)

| Seeder | Entornos | Qué hace |
|---|---|---|
| `CatalogoInicialSeeder` | Todos | Siembra (idempotente) el catálogo de entregables por fase, los indicadores y los catálogos de valores. La migración `2026_12_06_000003_sembrar_catalogo_inicial.php` llama al mismo servicio (`CatalogoInicial`). |
| `ProyectosDemostracionSeeder` | `local`, `testing` | Los 5 proyectos de D-18 con todos sus datos. Necesita los usuarios de prueba de la 002 (`UsuariosDePruebaSeeder`). Idempotente por código de proyecto. |

`DatabaseSeeder` los llama en este orden: `UsuariosDePruebaSeeder` (002), `CatalogoInicialSeeder`, `ProyectosDemostracionSeeder`.

En los tests (TruncaMongo vacía las colecciones antes de cada uno):

```php
beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);                       // si el test usa el motor de fases o los indicadores
    // o bien, para tener los 5 proyectos con todo:
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
});
```

`ProyectosDemostracionSeeder::CODIGOS` expone los códigos por situación (`PRY-001` … `PRY-005`) para buscarlos en los tests: `Proyecto::query()->where('codigo', 'PRY-003')->firstOrFail()`.

### Qué tiene cada proyecto de demostración

| Información | PRY-001 Inicio | PRY-002 Planificación | PRY-003 Ejecución | PRY-004 Seguimiento | PRY-005 Cierre (cerrado) |
|---|---|---|---|---|---|
| Acta | Borrador | Aprobada | Aprobada | Aprobada | Aprobada |
| Interesados | 4 | 5 | 6 | 6 | 5 |
| Plan, equipo, alcance, cronograma, presupuesto, RACI, riesgos, comunicaciones | — | Sí | Sí | Sí | Sí |
| Líneas base | — | v1 de las tres | v1 de las tres | v1 y v2 (cronograma) | v1 de las tres |
| Tareas, horas, costos, incidentes, entregables al cliente | — | — | Sí | Sí | Sí (todos aceptados) |
| Solicitudes de cambio | — | — | — | 1 aprobada, 1 en análisis | 1 aprobada, 1 rechazada |
| Lecciones aprendidas | — | — | 1 | 3 | 5 consolidadas |
| Informe de cierre | — | — | — | — | Aprobado |
| Mediciones (CPI, SPI, satisfacción) | — | — | 3 cortes | 3 cortes | 3 cortes |
| Entregables de fase | Interesados completo, acta pendiente | Todos completos (lista para pasar a Ejecución) | Inicio y Planificación completos; Ejecución en curso | Hasta Ejecución completos; Seguimiento parcial | Todos completos |
| Historial de fases | — | 1 avance | 2 avances | 3 avances, 1 retroceso (a Ejecución por un cambio de alcance) y su nuevo avance | 4 avances + cierre |
