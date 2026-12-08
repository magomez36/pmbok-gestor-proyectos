# Modelo de datos: Fase de Planificación (spec 006)

La 006 **no crea colecciones, campos, índices ni migraciones**: usa los contratos de la spec 003 tal como están ([data-model de la 003](../003-portafolio-fases/data-model.md) → "Planificación (spec 006)"). Aquí se documenta cómo los usa: qué campos escribe, con qué reglas, qué se embebe y qué se referencia, y qué índices sirven a cada consulta.

## Colecciones que escribe la 006

| Colección (modelo) | Relación | Embebe | Referencia | Qué escribe la 006 |
|---|---|---|---|---|
| `planes_proyecto` (`PlanProyecto`) | 1:1 con el proyecto | `criterios_calidad[]`, `criterios_aceptacion[]` | Proyecto | Enfoque, justificación, criterios y aprobación |
| `miembros_equipo` (`MiembroEquipo`) | N:1 | `capacitaciones[]` (no la escribe la 006) | Proyecto | Alta, edición y baja |
| `elementos_alcance` (`ElementoAlcance`) | N:1, árbol por `padre_id` | `criterios_aceptacion[]` | Proyecto, padre | Alta, edición y baja |
| `actividades` (`Actividad`) | N:1 | `dependencias[]` | Proyecto, elemento, responsable | Datos planificados (no los reales, que son de la 007) |
| `partidas_presupuesto` (`PartidaPresupuesto`) | N:1 | — | Proyecto, actividad | Alta, edición y baja |
| `asignaciones_raci` (`AsignacionRaci`) | N:M elemento × miembro | — | Proyecto, elemento, miembro | Altas, cambios y bajas por elemento |
| `riesgos` (`Riesgo`) | N:1 | `disparadores[]` (`seguimientos[]` es de la 008) | Proyecto, responsable | Registro (estado inicial `identificado`) |
| `comunicaciones` (`Comunicacion`) | N:1 | — | Proyecto, interesados (`interesado_ids[]`), responsable | Alta, edición y baja |
| `lineas_base` (`LineaBase`) | N:1 | `contenido` (instantánea) | Proyecto | Solo la versión 1 de cada tipo, al aprobar |
| `entregables_proyecto` | — | — | — | A través de `EntregablesDeFase::completar()`/`reabrir()` (003) |
| `auditoria` | — | — | — | A través de `Auditoria::registrar()` (002) |

**Solo lectura:** `proyectos` (fase, estado; el ciclo de vida lo cambia `MotorFases`), `actas_constitucion` (presupuesto preliminar), `interesados` (audiencia), `catalogos` (`tipos_riesgo`, `categorias_presupuesto`), `definiciones_entregables`, y para comprobar referencias antes de borrar: `tareas`, `registros_horas`, `incidentes`, `entregables_producto` (007).

El criterio de embeber o referenciar es el de la 003 y no cambia: los criterios, dependencias y disparadores son pocos, siempre se leen y editan con su documento padre; las líneas base son instantáneas inmutables.

## Reglas por entidad

### Plan (`planes_proyecto`)

| Campo | Regla de la 006 |
|---|---|
| `enfoque` | `EnfoqueDesarrollo` obligatorio |
| `justificacion_enfoque` | Obligatoria, ≤ 2000 |
| `criterios_calidad[]` | `{descripcion, metrica, objetivo}`, cada uno obligatorio y ≤ 500; hasta 30 |
| `criterios_aceptacion[]` | `{descripcion}` obligatoria, ≤ 500; hasta 30 |
| `aprobado_en`, `aprobado_por` | `null` hasta la aprobación; después, `now()` y `EntregablesDeFase::actor()`; no vuelven a `null` |

Se crea al guardar el enfoque por primera vez (`criterios_*` = `[]`). Índice usado: `planes_proyecto_unique` (también protege de dos planes a la vez).

### Miembro del equipo (`miembros_equipo`)

`nombre` (≤ 150), `rol` (≤ 150), `correo` (null o correo válido), `dedicacion_porcentaje` (1-100), `costo_hora_centavos` (≥ 0), `fecha_alta` (día), `fecha_baja` (null o día ≥ `fecha_alta`), `capacitaciones` = `[]` al crear (no se toca). Listado: `miembros_proyecto` `{proyecto_id, nombre}`.

### Elemento del alcance (`elementos_alcance`)

| Campo | Regla |
|---|---|
| `tipo` | Según el enfoque (research D-12) |
| `codigo` | Obligatorio, ≤ 20, `^[A-Za-z0-9.\-]+$`, único en el proyecto (no hay índice único en el contrato: lo comprueba el servicio) |
| `nombre` / `descripcion` | ≤ 150 / null o ≤ 2000 |
| `padre_id` | null o elemento del proyecto que admite hijos (no paquete ni historia), sin ciclos |
| `nivel` | Calculado: 1 sin padre; nivel del padre + 1; ≤ 4. Al mover un elemento se recalcula el de sus descendientes |
| `orden` | Entero ≥ 1 (prioridad en el backlog) |
| `estimacion_puntos` | Solo en historias: null o 1-100; en los demás tipos, null |
| `criterios_aceptacion[]` | Una línea por criterio; hasta 20 de ≤ 500 |

Consulta del árbol: `elementos_proyecto` `{proyecto_id, padre_id, orden}`.

### Actividad (`actividades`)

| Campo | Regla |
|---|---|
| `nombre` | ≤ 150 |
| `elemento_alcance_id` | null o elemento del proyecto (obligatorio para aprobar si no es hito) |
| `inicio_planificado`, `fin_planificado` | Días; fin ≥ inicio; en un hito, iguales |
| `es_hito` | bool |
| `valor_planificado_centavos` | ≥ 0; 0 en un hito |
| `responsable_miembro_id` | null o miembro del proyecto |
| `orden` | Entero ≥ 1 |
| `dependencias[]` | ≤ 10 de `{actividad_id, tipo: fs|ss|ff|sf, desfase_dias: -365..365}`; sin la propia actividad, sin ciclos, fechas respetadas (research D-13) |
| `porcentaje_avance`, `inicio_real`, `fin_real`, `hito_cumplido_en` | No los escribe la 006 (al crear: 0 y null) |

Consultas: `actividades_proyecto` `{proyecto_id, inicio_planificado}` (Gantt), `actividades_hitos` (hitos).

### Partida de presupuesto (`partidas_presupuesto`)

`categoria` (clave activa de `categorias_presupuesto`), `descripcion` (≤ 500), `monto_centavos` (> 0, ≤ 100.000.000.000), `actividad_id` (null o actividad del proyecto que no es hito), `es_reserva` (bool). Consulta: `partidas_proyecto` `{proyecto_id, categoria}`.

**Cálculos** (`ResumenPresupuesto`): subtotal por categoría; BAC = Σ partidas sin reserva; reserva = Σ partidas de reserva; total = BAC + reserva; diferencia con `actas_constitucion.presupuesto_preliminar_centavos` (si hay acta); diferencia Σ `actividades.valor_planificado_centavos` − BAC.

### Asignación RACI (`asignaciones_raci`)

`elemento_alcance_id` (elemento de nivel 1 del proyecto), `miembro_id` (miembro del proyecto), `rol` (`RolRaci`). Guardar una fila reemplaza las asignaciones de ese elemento: crea, actualiza o borra una por miembro; como máximo un `A`. El índice único `raci_unique` `{proyecto_id, elemento_alcance_id, miembro_id}` impide duplicados.

### Riesgo (`riesgos`)

| Campo | Regla |
|---|---|
| `codigo` | `R-NN`: el siguiente al mayor del proyecto (`R-01` si no hay); reintento si choca con `riesgos_codigo_unique` |
| `descripcion` | ≤ 1000 |
| `tipo` | Clave activa de `tipos_riesgo` |
| `probabilidad`, `impacto` | 1-5 |
| `severidad` | **Calculada**: probabilidad × impacto (1-25) en cada alta y edición |
| `estrategia` | `EstrategiaRiesgo` |
| `plan_respuesta` | ≤ 2000 |
| `responsable_miembro_id` | Obligatorio, miembro del proyecto |
| `disparadores[]` | Una línea por disparador; hasta 10 de ≤ 500 |
| `estado` | `identificado` al crear; la 006 no lo cambia (008) |
| `seguimientos[]` | `[]` al crear; la 006 no lo toca (008) |

Nivel (no se guarda): `NivelRiesgo::deSeveridad()` → alta 15-25, media 8-14, baja 1-7. Listado por severidad: `riesgos_estado` `{proyecto_id, estado, severidad}` sirve para filtrar; el listado completo ordena en memoria.

### Comunicación (`comunicaciones`)

`informacion` (≤ 500), `interesado_ids` (≥ 1 interesado del proyecto, sin repetir), `metodo`, `frecuencia`, `formato` (≤ 150), `responsable_miembro_id` (null o miembro del proyecto). Índice `comunicaciones_proyecto`.

### Línea base (`lineas_base`), versión 1

Las tres se crean juntas al aprobar (research D-21): `tipo`, `version` = 1, `vigente` = true, `aprobada_en` = `now()`, `aprobada_por` = actor, `solicitud_cambio_id` = null, `motivo` = null, `contenido` según el tipo:

```text
alcance:    {elementos: [{id, codigo, nombre, tipo}]}
cronograma: {actividades: [{id, nombre, inicio: AAAA-MM-DD, fin: AAAA-MM-DD, es_hito, valor_planificado_centavos}]}
costo:      {partidas: [{id, categoria, descripcion, monto_centavos, es_reserva}], total_centavos}   # total = BAC
```

La 006 no las modifica nunca. El índice único `lineas_base_version_unique` impide una segunda versión 1.

## Estado de la planificación

```text
sin plan ──(guardar enfoque)──► en preparación ──(aprobar, con las comprobaciones de FR-025)──► aprobada
                                   ▲    │                                                         │
                                   └────┘ (cambios en Planificación)                               └─ cambios solo con solicitudes de la 008
```

| Grupo | Editable cuando |
|---|---|
| Enfoque, alcance, cronograma, presupuesto, criterios | Proyecto en Planificación, no cerrado, planificación no aprobada (`ReglasPlanificacion::paraPlan`) |
| Equipo, RACI, riesgos, comunicaciones | Proyecto no cerrado (`ReglasPlanificacion::paraVivo`) |

## Entregables de la fase de Planificación

`EntregablesPlanificacion::evaluar($proyecto)` devuelve, por clave, si se cumple y el motivo si no; `sincronizar()` completa o reabre cada uno (FR-003):

| Clave | Se cumple cuando | Motivo si no |
|---|---|---|
| `planificacion.enfoque_desarrollo` | Hay plan con enfoque y justificación | "Falta elegir el enfoque de desarrollo." |
| `planificacion.alcance` | ≥ 1 elemento | "Todavía no hay elementos del alcance." |
| `planificacion.cronograma` | ≥ 1 actividad y ≥ 1 hito | "Falta al menos una actividad." / "Falta al menos un hito." |
| `planificacion.presupuesto` | ≥ 1 partida sin reserva | "Falta al menos una partida que no sea de reserva." |
| `planificacion.matriz_raci` | ≥ 1 elemento de nivel 1 y todos con un `A` y ≥ 1 `R` | "Faltan roles en: 1 Portal (sin Aprobador)…" |
| `planificacion.registro_riesgos` | ≥ 1 riesgo | "Todavía no hay riesgos registrados." |
| `planificacion.plan_comunicaciones` | ≥ 1 comunicación | "Todavía no hay comunicaciones en el plan." |
| `planificacion.criterios_calidad` | ≥ 1 criterio de calidad y ≥ 1 de aceptación | "Falta al menos un criterio de calidad." / "… de aceptación." |
| `planificacion.lineas_base` | Hay versión 1 de las tres líneas base | "Falta aprobar la planificación." (solo la completa la aprobación) |

## Comprobaciones de la aprobación (FR-025)

`AprobacionPlanificacion::comprobaciones($proyecto)` (lista de `{texto, cumple, motivo}`):

1. Proyecto en Planificación, no cerrado, planificación sin aprobar.
2. Los ocho entregables previos completos (con el motivo de cada uno que falte).
3. Todos los elementos del alcance con un tipo permitido por el enfoque.
4. Cada actividad que no es hito, con elemento del alcance.
5. Todas las dependencias respetadas.
6. Σ valor planificado = BAC.

## Acciones que registra la 006 en la bitácora

| Código | Descripción | Elemento (tipo · descripción) | Cambios |
|---|---|---|---|
| `planificacion.enfoque.guardado` | Enfoque de desarrollo guardado | Plan del proyecto · "Plan de {código}" | enfoque, justificacion_enfoque |
| `planificacion.miembro.{creado,editado,eliminado}` | Alta / edición / baja de un miembro del equipo | Miembro del equipo · "{nombre} ({código})" | campos del miembro |
| `planificacion.elemento.{creado,editado,eliminado}` | … de un elemento del alcance | Elemento del alcance · "{código del elemento} {nombre} ({código})" | campos del elemento |
| `planificacion.actividad.{creada,editada,eliminada}` | … de una actividad | Actividad · "{nombre} ({código})" | campos planificados |
| `planificacion.partida.{creada,editada,eliminada}` | … de una partida | Partida de presupuesto · "{descripción} ({código})" | campos de la partida |
| `planificacion.raci.actualizada` | Roles RACI de un elemento | Elemento del alcance | `roles` (mapa miembro → rol, anterior y nuevo) |
| `planificacion.riesgo.{creado,editado,eliminado}` | … de un riesgo | Riesgo · "{R-NN} ({código})" | campos del riesgo, severidad incluida |
| `planificacion.comunicacion.{creada,editada,eliminada}` | … de una comunicación | Comunicación · "{información} ({código})" | campos |
| `planificacion.criterio.{creado,editado,eliminado}` | … de un criterio (`datos.tipo`) | Plan del proyecto | el criterio |
| `planificacion.lineas_base.aprobadas` | Aprobación de la planificación | Plan del proyecto | aprobado_en (`datos`: ids, BAC, número de elementos, actividades y partidas) |

Además, los entregables completados o reabiertos (`portafolio.entregable.*`, de la 003) y las denegaciones (`acceso.denegado`, de la 002).
