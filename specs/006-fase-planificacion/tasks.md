---
description: "Tareas de la spec 006: fase de Planificación y líneas base"
---

# Tareas: Fase de Planificación y líneas base

**Entrada**: documentos de diseño de `specs/006-fase-planificacion/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV). En cada historia los tests se escriben primero y **deben fallar** antes de implementar. Los tests que tocan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)` y siembran `CatalogoInicialSeeder` en `beforeEach` (entregables de Planificación y catálogos de valores).

**Organización**: por historia de usuario de la spec. Tras la fase fundacional, la historia 1 (enfoque y equipo) desbloquea las demás; las historias 2 a 8 se pueden hacer en paralelo entre sí salvo las dependencias indicadas; la 9 (aprobación) y la 10 (aislamiento y navegación) cierran sobre todas.

**Ejecución**: todo dentro de Docker. Ejemplo: `docker compose exec app vendor/bin/pest tests/Feature/Planificacion`. Antes de cada push: `docker compose exec app composer calidad`. Nunca los comandos que borran la base.

**Commits**: pequeños, con el formato `test(spec-006): …`, `feat(spec-006): …`, `docs(spec-006): …` (`AGENTS.md`).

**Vistas**: antes de escribirlas se lee `docs/sistema-de-diseno.md` y se consulta la skill `modern-web-guidance`. Solo componentes `x-formulario.*`/`x-ui.*` y tokens; días del calendario con `FechasInicio::diaVisible()` + `x-ui.fecha formato="fecha"`; dinero con `Dinero::formatear()`; sin JS ni estilos propios (el Gantt usa `style` solo para posición y tamaño, research D-14).

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[US1]…[US10]**: historia de [spec.md](spec.md) a la que pertenece.

---

## Fase 1: Setup

**Propósito**: punto de partida verde y archivo de rutas del área.

- [X] T001 Punto de control: `docker compose exec app composer calidad` en verde en la rama (línea base antes de la 006), anotando el número de tests y la cobertura. **Hecho (2026-12-07):** el CI de `main` en `cc4b7e4` está en verde; en local, con la fase 2 ya escrita, código de salida 0, 1444 tests (1404 de `main` + 40 de la fase 2), cobertura total 99,2 %. Una primera ejecución dio 24 fallos en tests ajenos porque otra ejecución de Pest compartía la base `pmbok_testing`; desde entonces las ejecuciones sueltas usan `-e DB_DATABASE=pmbok_testing_006`
- [X] T002 [P] Crear routes/web/planificacion.php con el comentario de cabecera y un grupo `Route::middleware('interno')->prefix('/proyectos/{proyecto}/planificacion')->name('planificacion.')` vacío (contracts/rutas-http.md)

---

## Fase 2: Fundacional (prerrequisitos que bloquean)

**Propósito**: reglas del ciclo de vida, transacción común, sincronización de entregables, importes y la estructura de las pantallas. **Ninguna historia empieza antes de que esta fase termine.**

- [X] T003 [P] Test unitario de `Importe` (vacío, "0", "0,00", "45.000,50", formatos no válidos, máximo; `desdeCentavos`) en tests/Unit/Planificacion/ImporteTest.php
- [X] T004 [P] Test de `ReglasPlanificacion`: `paraPlan()` (cerrado, fase distinta de Planificación, planificación aprobada, sin impedimento) y `paraVivo()` (cerrado); `cambiar()` relee el proyecto dentro de la transacción, lanza `ValidationException` en el campo `planificacion` con el impedimento y deshace todo si la operación falla, en tests/Feature/Planificacion/ReglasPlanificacionTest.php (research D-07, D-08)
- [X] T005 [P] Test de `EntregablesPlanificacion`: `evaluar()` devuelve cumple/motivo de las 9 reglas de FR-003 (data-model → "Entregables de la fase de Planificación"), con los casos frontera (cronograma sin hito, RACI con dos filas una incompleta, criterios solo de calidad, partida solo de reserva); `sincronizar()` completa y reabre (idempotente, una entrada en la bitácora por cambio de estado) y nunca completa `planificacion.lineas_base`, en tests/Feature/Planificacion/EntregablesPlanificacionTest.php
- [X] T006 Implementar `Importe` (delegando en `App\Services\Inicio\ImporteEnTexto`, research D-11) en app/Services/Planificacion/Importe.php
- [X] T007 Implementar `ReglasPlanificacion` (impedimentos, `estaAprobada()`, `cambiar($proyectoId, $grupo, Closure)` y `exigir()`) en app/Services/Planificacion/ReglasPlanificacion.php
- [X] T008 Implementar `EntregablesPlanificacion` (`evaluar()`, `sincronizar()` con comentario y `ReferenciaEntregable` resumidos) en app/Services/Planificacion/EntregablesPlanificacion.php
- [X] T009 Vistas comunes: `partes/pagina` (indicador del ciclo de vida, encabezado con migas `Portafolio › {proyecto} › Planificación › …`, resumen de errores, error del campo `planificacion`, navegación y aviso de solo lectura), `partes/navegacion` (resumen, enfoque, equipo, alcance, cronograma, presupuesto, RACI, riesgos, comunicaciones, criterios; `aria-current` en la actual), `partes/solo-lectura` (motivo y, si la planificación está aprobada, enlaces a `control.cambios.index` y `control.lineas-base.index`) y `partes/casillas` (research D-16) en resources/views/planificacion/partes/

**Punto de control**: base lista; las historias pueden empezar.

---

## Fase 3: Historia 1 - Enfoque de desarrollo y equipo (P1) 🎯 MVP

**Objetivo**: elegir el enfoque (entregable `planificacion.enfoque_desarrollo`) y registrar el equipo.

**Prueba independiente**: proyecto en Planificación sin plan → guardar "Ágil" con justificación → entregable completo y bitácora; dos miembros en el equipo.

### Tests (primero, deben fallar)

- [X] T010 [P] [US1] Test de `GuardarEnfoqueRequest` (enfoque obligatorio y del enum, justificación obligatoria ≤ 2000; data-model.md `PlanProyecto.enfoque`, `PlanProyecto.justificacion_enfoque`) en tests/Feature/Planificacion/GuardarEnfoqueRequestTest.php
- [X] T011 [P] [US1] Test de `PlanService::guardarEnfoque()`: crea el plan la primera vez (criterios vacíos), edita después con anterior y nuevo en la bitácora (`planificacion.enfoque.guardado`), sin cambios no escribe, completa el entregable en la misma transacción, impedimentos de `paraPlan`, fallo de la bitácora que deshace todo; y `elementosQueNoEncajan()` tras cambiar de enfoque, en tests/Feature/Planificacion/PlanServiceTest.php
- [X] T012 [P] [US1] Test de `GuardarMiembroRequest` (data-model.md `MiembroEquipo.nombre`, `.rol`, `.correo`, `.dedicacion_porcentaje`, `.costo_hora_centavos` vía `costo_hora`, `.fecha_alta`, `.fecha_baja`) en tests/Feature/Planificacion/GuardarMiembroRequestTest.php
- [X] T013 [P] [US1] Test de `EquipoService`: alta (capacitaciones vacías), edición, baja; `impedimentoParaEliminar()` con cada referencia (actividad, riesgo, comunicación, RACI, tarea, horas, incidente; research D-19); bitácora `planificacion.miembro.*`; editable en cualquier fase salvo cerrado, en tests/Feature/Planificacion/EquipoServiceTest.php
- [X] T014 [P] [US1] Test HTTP de enfoque y equipo: resumen y pantallas con el indicador del ciclo de vida; formulario del enfoque en lectura con el motivo fuera de Planificación o tras aprobar; lista del equipo con su estado vacío; alta, edición y eliminación con el diálogo de confirmación; eliminación impedida con el motivo; fechas e importes como se escribieron, en tests/Feature/Planificacion/EnfoqueEquipoHttpTest.php

### Implementación

- [X] T015 [US1] `PlanService` (enfoque; los criterios se añaden en US8) en app/Services/Planificacion/PlanService.php
- [X] T016 [US1] `EquipoService` (data-model.md `MiembroEquipo.capacitaciones` vacío al crear y sin tocar) en app/Services/Planificacion/EquipoService.php
- [X] T017 [P] [US1] `GuardarEnfoqueRequest` (data-model.md `PlanProyecto.enfoque`, `PlanProyecto.justificacion_enfoque`) y `GuardarMiembroRequest` (data-model.md `MiembroEquipo.nombre`, `.rol`, `.correo`, `.dedicacion_porcentaje`, `.costo_hora_centavos`, `.fecha_alta`, `.fecha_baja`), con `datosValidados()`, en app/Http/Requests/Planificacion/
- [X] T018 [US1] `ResumenController` (versión mínima: navegación y entregables con `EntregablesPlanificacion::evaluar()`), `EnfoqueController` y `EquipoController`, con sus rutas en routes/web/planificacion.php (app/Http/Controllers/Planificacion/)
- [X] T019 [US1] Vistas `resumen`, `enfoque`, `equipo/index`, `equipo/formulario` en resources/views/planificacion/

**Punto de control**: US1 demostrable.

---

## Fase 4: Historia 2 - Alcance: EDT/WBS o backlog (P1)

**Objetivo**: árbol del alcance (entregable `planificacion.alcance`). Depende de US1 (enfoque).

### Tests (primero)

- [X] T020 [P] [US2] Test unitario de `ArbolAlcance`: tipos por enfoque, padres que no admiten hijos, nivel ≤ 4, ciclos (el propio elemento y un descendiente), orden de hermanos (orden, código), suma de puntos de las épicas y descendientes de un elemento, en tests/Unit/Planificacion/ArbolAlcanceTest.php (research D-12)
- [X] T021 [P] [US2] Test de `GuardarElementoRequest` (data-model.md `ElementoAlcance.tipo`, `.codigo`, `.nombre`, `.descripcion`, `.orden`, `.estimacion_puntos`, `.criterios_aceptacion`) en tests/Feature/Planificacion/GuardarElementoRequestTest.php
- [X] T022 [P] [US2] Test de `AlcanceService`: alta con nivel calculado, código repetido, padre de otro proyecto, mover un elemento recalcula el nivel de sus descendientes, puntos solo en historias, eliminación impedida (hijos, actividades, RACI, tareas, entregables al cliente) y permitida, entregable completo con el primero y reabierto con el último, bitácora `planificacion.elemento.*`, sin enfoque no se puede, en tests/Feature/Planificacion/AlcanceServiceTest.php
- [X] T023 [P] [US2] Test HTTP del alcance: árbol como listas anidadas con código, tipo y nivel; backlog con prioridad y puntos por épica; estado vacío sin enfoque y sin elementos; elementos que no encajan marcados; `?padre=` propone el padre; formulario con errores en línea, en tests/Feature/Planificacion/AlcanceHttpTest.php

### Implementación

- [X] T024 [US2] `ArbolAlcance` en app/Services/Planificacion/ArbolAlcance.php
- [X] T025 [US2] `AlcanceService` (data-model.md `ElementoAlcance.codigo` único en el proyecto, `ElementoAlcance.padre_id`, `ElementoAlcance.nivel` calculado y recalculado en los descendientes) en app/Services/Planificacion/AlcanceService.php
- [X] T026 [P] [US2] `GuardarElementoRequest` (data-model.md `ElementoAlcance.tipo`, `.codigo`, `.nombre`, `.descripcion`, `.orden`, `.estimacion_puntos`, `.criterios_aceptacion`) en app/Http/Requests/Planificacion/GuardarElementoRequest.php
- [X] T027 [US2] `AlcanceController` y rutas en app/Http/Controllers/Planificacion/AlcanceController.php y routes/web/planificacion.php
- [X] T028 [US2] Vistas `alcance/index` (árbol accesible) y `alcance/formulario` en resources/views/planificacion/alcance/

---

## Fase 5: Historia 3 - Cronograma con hitos y Gantt (P1)

**Objetivo**: actividades con dependencias e hitos (entregable `planificacion.cronograma`) y vista de Gantt. Depende de US2 (elementos) y US1 (responsables).

### Tests (primero)

- [X] T029 [P] [US3] Test unitario de `ReglasDependencias`: los cuatro tipos con desfase positivo, cero y negativo; mismo día en fin a inicio; autodependencia; ciclo directo e indirecto; predecesora inexistente; `incumplidas()` sobre todo el cronograma, en tests/Unit/Planificacion/ReglasDependenciasTest.php (research D-13)
- [X] T030 [P] [US3] Test unitario de `PlanoGantt`: rango (primer inicio, último fin), porcentajes de margen y ancho, actividad de un día, hito, marcas de los meses, cronograma vacío, en tests/Unit/Planificacion/PlanoGanttTest.php (research D-14)
- [X] T031 [P] [US3] Test de `GuardarActividadRequest` (data-model.md `Actividad.nombre`, `.inicio_planificado`, `.fin_planificado`, `.es_hito`, `.valor_planificado_centavos` vía `valor_planificado`, `.orden`, `.dependencias`; hito con fechas iguales y valor 0) en tests/Feature/Planificacion/GuardarActividadRequestTest.php
- [X] T032 [P] [US3] Test de `CronogramaService`: alta y edición con elemento y responsable del proyecto (de otro proyecto: error), dependencias validadas, campos reales intactos (`porcentaje_avance` 0, reales null), entregable completo solo con un hito, eliminación impedida (sucesoras, partidas, tareas), bitácora `planificacion.actividad.*`, en tests/Feature/Planificacion/CronogramaServiceTest.php
- [X] T033 [P] [US3] Test HTTP del Gantt: tabla con caption, filas en orden de inicio, fechas iguales a las escritas, duración, predecesoras en texto, barra con `aria-hidden` y `style` solo con posición, hito con ◆ y el texto "Hito"; avisos de dependencias incumplidas y de valor planificado ≠ BAC; estado vacío; formulario con filas de dependencia (mín. 3, existentes + 1, máx. 10), en tests/Feature/Planificacion/CronogramaHttpTest.php

### Implementación

- [X] T034 [P] [US3] `ReglasDependencias` en app/Services/Planificacion/ReglasDependencias.php
- [X] T035 [P] [US3] `PlanoGantt` en app/Services/Planificacion/PlanoGantt.php
- [X] T036 [US3] `CronogramaService` (data-model.md `Actividad.elemento_alcance_id`, `Actividad.responsable_miembro_id` del proyecto, `Actividad.dependencias` con `ReglasDependencias`; `Actividad.porcentaje_avance`, `.inicio_real`, `.fin_real`, `.hito_cumplido_en` sin tocar) en app/Services/Planificacion/CronogramaService.php
- [X] T037 [P] [US3] `GuardarActividadRequest` (data-model.md `Actividad.nombre`, `.inicio_planificado`, `.fin_planificado`, `.es_hito`, `.valor_planificado_centavos`, `.orden`, `.dependencias`) en app/Http/Requests/Planificacion/GuardarActividadRequest.php
- [X] T038 [US3] `CronogramaController` y rutas en app/Http/Controllers/Planificacion/CronogramaController.php y routes/web/planificacion.php
- [X] T039 [US3] Vistas `cronograma/index` (Gantt) y `cronograma/formulario` en resources/views/planificacion/cronograma/

---

## Fase 6: Historia 4 - Presupuesto por partidas (P1)

**Objetivo**: partidas, totales y BAC (entregable `planificacion.presupuesto`).

### Tests (primero)

- [X] T040 [P] [US4] Test de `ResumenPresupuesto`: subtotales por categoría (con su nombre del catálogo), BAC sin reserva, reserva, total, diferencia con el presupuesto preliminar del acta (con y sin acta) y diferencia Σ valor planificado − BAC, con casos numéricos conocidos, en tests/Feature/Planificacion/ResumenPresupuestoTest.php
- [X] T041 [P] [US4] Test de `GuardarPartidaRequest` (data-model.md `PartidaPresupuesto.categoria`, `.descripcion`, `.monto_centavos` vía `monto`, `.es_reserva`) en tests/Feature/Planificacion/GuardarPartidaRequestTest.php
- [X] T042 [P] [US4] Test de `PresupuestoService`: alta, edición y baja; categoría inactiva o inexistente; actividad de otro proyecto o hito; entregable completo con una partida sin reserva y no con solo reserva; bitácora `planificacion.partida.*`, en tests/Feature/Planificacion/PresupuestoServiceTest.php
- [X] T043 [P] [US4] Test HTTP del presupuesto: partidas por categoría, totales en "$ 12.345,67", comparaciones, estado vacío, formulario, en tests/Feature/Planificacion/PresupuestoHttpTest.php

### Implementación

- [X] T044 [US4] `ResumenPresupuesto` en app/Services/Planificacion/ResumenPresupuesto.php
- [X] T045 [US4] `PresupuestoService` (data-model.md `PartidaPresupuesto.categoria` activa del catálogo, `PartidaPresupuesto.actividad_id` del proyecto y no hito) en app/Services/Planificacion/PresupuestoService.php
- [X] T046 [P] [US4] `GuardarPartidaRequest` (data-model.md `PartidaPresupuesto.descripcion`, `.monto_centavos`, `.es_reserva`) en app/Http/Requests/Planificacion/GuardarPartidaRequest.php
- [X] T047 [US4] `PresupuestoController`, rutas y vistas `presupuesto/index` y `presupuesto/formulario` (app/Http/Controllers/Planificacion/, resources/views/planificacion/presupuesto/)

---

## Fase 7: Historia 5 - Matriz RACI (P1)

**Objetivo**: roles por elemento de primer nivel (entregable `planificacion.matriz_raci`). Depende de US1 (equipo) y US2 (alcance).

### Tests (primero)

- [X] T048 [P] [US5] Test de `RaciService`: `matriz()` (filas de nivel 1, columnas de miembros activos más los dados de baja con rol, estado de cada fila); `guardar()` crea, cambia y borra asignaciones; dos Aprobadores rechazado; miembro de otro proyecto rechazado; elemento que no es de nivel 1 rechazado; entregable completo y reabierto al añadir un elemento de nivel 1 (vía `AlcanceService`); bitácora `planificacion.raci.actualizada` con anterior y nuevo, en tests/Feature/Planificacion/RaciServiceTest.php
- [X] T049 [P] [US5] Test HTTP de la RACI: tabla con `th` de fila y de columna, "A · Aprobador", celdas vacías con "Sin rol", estado de cada fila, leyenda, estados vacíos (sin elementos, sin equipo), formulario con una selección por miembro y error de dos Aprobadores, en tests/Feature/Planificacion/RaciHttpTest.php

### Implementación

- [X] T050 [US5] `RaciService` (data-model.md `AsignacionRaci.elemento_alcance_id` de nivel 1, `AsignacionRaci.miembro_id` del proyecto, un solo `A` por elemento) en app/Services/Planificacion/RaciService.php
- [X] T051 [P] [US5] `GuardarRaciRequest` (data-model.md `AsignacionRaci.rol`) en app/Http/Requests/Planificacion/GuardarRaciRequest.php
- [X] T052 [US5] `RaciController`, rutas y vistas `raci/index` y `raci/formulario`

---

## Fase 8: Historia 6 - Registro de riesgos (P1)

**Objetivo**: riesgos con severidad y nivel (entregable `planificacion.registro_riesgos`). Depende de US1 (responsable).

### Tests (primero)

- [X] T053 [P] [US6] Test unitario de `NivelRiesgo::deSeveridad()` con las 25 combinaciones de probabilidad × impacto (SC-004) y sus etiquetas e insignias, en tests/Unit/Planificacion/NivelRiesgoTest.php (research D-03)
- [X] T054 [P] [US6] Test de `GuardarRiesgoRequest` (data-model.md `Riesgo.descripcion`, `.tipo`, `.probabilidad`, `.impacto`, `.estrategia`, `.plan_respuesta`, `.responsable_miembro_id`, `.disparadores`) en tests/Feature/Planificacion/GuardarRiesgoRequestTest.php
- [X] T055 [P] [US6] Test de `RiesgosService`: código R-01, R-02… (el siguiente al mayor; reintento ante el índice único), severidad calculada al crear y al editar (data-model.md `Riesgo.severidad`), estado `identificado` y seguimientos vacíos al crear y sin tocar al editar, tipo del catálogo, responsable del proyecto, eliminación impedida con seguimiento o estado distinto de identificado, entregable completo y reabierto, editable en cualquier fase salvo cerrado, bitácora `planificacion.riesgo.*`, en tests/Feature/Planificacion/RiesgosServiceTest.php
- [X] T056 [P] [US6] Test HTTP del registro: orden por severidad, nivel en texto, recuento por nivel, estado vacío, formulario, en tests/Feature/Planificacion/RiesgosHttpTest.php

### Implementación

- [X] T057 [P] [US6] Enum `NivelRiesgo` en app/Services/Planificacion/NivelRiesgo.php
- [X] T058 [US6] `RiesgosService` (data-model.md `Riesgo.codigo`, `Riesgo.severidad` calculada, `Riesgo.estado` y `Riesgo.seguimientos` iniciales y sin tocar al editar, `Riesgo.tipo` activo del catálogo, `Riesgo.responsable_miembro_id` del proyecto) en app/Services/Planificacion/RiesgosService.php
- [X] T059 [P] [US6] `GuardarRiesgoRequest` (data-model.md `Riesgo.descripcion`, `.probabilidad`, `.impacto`, `.estrategia`, `.plan_respuesta`, `.disparadores`) en app/Http/Requests/Planificacion/GuardarRiesgoRequest.php
- [X] T060 [US6] `RiesgoController`, rutas y vistas `riesgos/index` y `riesgos/formulario`

---

## Fase 9: Historia 7 - Plan de comunicaciones (P1)

**Objetivo**: comunicaciones con audiencia de interesados (entregable `planificacion.plan_comunicaciones`).

### Tests (primero)

- [X] T061 [P] [US7] Test de `GuardarComunicacionRequest` (data-model.md `Comunicacion.informacion`, `.interesado_ids`, `.metodo`, `.frecuencia`, `.formato`) en tests/Feature/Planificacion/GuardarComunicacionRequestTest.php
- [X] T062 [P] [US7] Test de `ComunicacionesService`: alta, edición y baja; interesados de otro proyecto o repetidos; responsable del proyecto; entregable completo y reabierto; bitácora `planificacion.comunicacion.*`; tras el alta, `InteresadosService::impedimentoParaEliminar()` (004) impide borrar a la audiencia, en tests/Feature/Planificacion/ComunicacionesServiceTest.php
- [X] T063 [P] [US7] Test HTTP: lista con la audiencia por nombre, estado vacío que remite a los interesados, crear sin interesados redirige con el motivo, grupo de casillas con leyenda y error, en tests/Feature/Planificacion/ComunicacionesHttpTest.php

### Implementación

- [X] T064 [US7] `ComunicacionesService` (data-model.md `Comunicacion.interesado_ids` del proyecto y sin repetir, `Comunicacion.responsable_miembro_id` del proyecto) en app/Services/Planificacion/ComunicacionesService.php
- [X] T065 [P] [US7] `GuardarComunicacionRequest` (data-model.md `Comunicacion.informacion`, `.metodo`, `.frecuencia`, `.formato`) en app/Http/Requests/Planificacion/GuardarComunicacionRequest.php
- [X] T066 [US7] `ComunicacionController`, rutas y vistas `comunicaciones/index` y `comunicaciones/formulario`

---

## Fase 10: Historia 8 - Criterios de calidad y de aceptación (P1)

**Objetivo**: criterios del plan (entregable `planificacion.criterios_calidad`). Depende de US1 (plan).

### Tests (primero)

- [X] T067 [P] [US8] Test de `GuardarCriterioRequest` por tipo (data-model.md `PlanProyecto.criterios_calidad`, `PlanProyecto.criterios_aceptacion`) en tests/Feature/Planificacion/GuardarCriterioRequestTest.php
- [X] T068 [P] [US8] Test de `PlanService` (criterios): añadir, editar y eliminar por posición; comprobación `original` que avisa si cambió en otra pestaña (research D-20); límite de 30; sin plan no se puede; impedimentos de `paraPlan`; entregable completo solo con los dos tipos; bitácora `planificacion.criterio.*` con `datos.tipo`, en tests/Feature/Planificacion/CriteriosServiceTest.php
- [X] T069 [P] [US8] Test HTTP: dos tablas, estados vacíos, tipo inválido 404, índice inexistente 404, formulario, en tests/Feature/Planificacion/CriteriosHttpTest.php

### Implementación

- [X] T070 [US8] Métodos de criterios en app/Services/Planificacion/PlanService.php
- [X] T071 [P] [US8] `GuardarCriterioRequest` (data-model.md `PlanProyecto.criterios_calidad`, `PlanProyecto.criterios_aceptacion`) en app/Http/Requests/Planificacion/GuardarCriterioRequest.php
- [X] T072 [US8] `CriterioController`, rutas y vistas `criterios/index` y `criterios/formulario`

---

## Fase 11: Historia 9 - Aprobar la planificación y congelar las líneas base (P1)

**Objetivo**: comprobaciones, versión 1 de las tres líneas base y congelación (entregable `planificacion.lineas_base`). Depende de US1-US8.

### Tests (primero)

- [X] T073 [P] [US9] Test de `AprobacionPlanificacion::comprobaciones()`: cada una de las seis de data-model.md con su motivo (fase, cerrado, ya aprobada, entregables previos, tipos por enfoque, actividades sin elemento, dependencias incumplidas, valor planificado ≠ BAC), en tests/Feature/Planificacion/ComprobacionesAprobacionTest.php
- [X] T074 [P] [US9] Test de `AprobacionPlanificacion::aprobar()`: crea las tres líneas base v1 vigentes con el contenido exacto de research D-21 (data-model.md `LineaBase.contenido`, `.version`, `.vigente`, `.aprobada_en`, `.aprobada_por`) y `total_centavos` = BAC; plan aprobado (data-model.md `PlanProyecto.aprobado_en`, `.aprobado_por`); entregable completo; bitácora `planificacion.lineas_base.aprobadas`; rechaza si falla una comprobación; segunda aprobación (secuencial y con el plan ya aprobado por otra petición) con el aviso y sin una segunda v1; fallo de la bitácora sin líneas base; las líneas base no cambian si después cambian las actividades (SC-003), en tests/Feature/Planificacion/AprobacionPlanificacionTest.php
- [X] T075 [P] [US9] Test de congelación: tras aprobar, cada acción de enfoque, alcance, cronograma, presupuesto y criterios devuelve el impedimento (servicio y HTTP, con el aviso y los enlaces a la 008), y equipo, RACI, riesgos y comunicaciones siguen editables, en tests/Feature/Planificacion/CongelacionTest.php
- [X] T076 [P] [US9] Test HTTP de la aprobación: lista de comprobaciones; con alguna fallida no hay botón de confirmar; con todo correcto, `x-ui.confirmacion` con las consecuencias y el foco en Cancelar; tras confirmar, el resumen dice "Líneas base aprobadas", en tests/Feature/Planificacion/AprobacionHttpTest.php

### Implementación

- [X] T077 [US9] `AprobacionPlanificacion` (data-model.md `LineaBase.tipo`, `.version`, `.vigente`, `.aprobada_en`, `.aprobada_por`, `.solicitud_cambio_id`, `.motivo`, `.contenido`; `PlanProyecto.aprobado_en`, `.aprobado_por`) en app/Services/Planificacion/AprobacionPlanificacion.php
- [X] T078 [US9] `AprobacionController`, rutas y vista `aprobacion` (app/Http/Controllers/Planificacion/, resources/views/planificacion/aprobacion.blade.php)

---

## Fase 12: Historia 10 - Aislamiento, solo lectura y navegación (P1)

**Objetivo**: regla de acceso en las 50 rutas, resumen completo, accesos desde el detalle y paso a Ejecución.

### Tests (primero)

- [X] T079 [P] [US10] Test de aislamiento con un dataset de las 50 rutas de contracts/rutas-http.md: gerente asignado (200/302), gerente ajeno (404 y `acceso.denegado`), Superadmin en consulta (200, sin enlaces de acción) y en gestión (403 con el mensaje de solo lectura), invitado (redirección al login), registro hijo de otro proyecto (404), en tests/Feature/Planificacion/AislamientoPlanificacionTest.php
- [X] T080 [P] [US10] Test de `ResumenPlanificacion` y de la pantalla de resumen: los nueve entregables (y los manuales activos de la fase) con su estado, motivo y enlace; estado de la aprobación, en tests/Feature/Planificacion/ResumenPlanificacionTest.php
- [X] T081 [P] [US10] Test de los accesos del detalle del proyecto (docs/contratos.md §8): la tarjeta "Planificación" con sus tres textos para el gerente asignado y el Superadmin, nada para otro gerente, en tests/Feature/Planificacion/EnlacesDetalleProyectoTest.php
- [X] T082 [P] [US10] Test de integración: proyecto en Planificación → completar las nueve partes con los servicios → `MotorFases::estado()` permite avanzar y el detalle ofrece "Pasar a Ejecución"; con una pendiente, no; las pantallas muestran el indicador del ciclo de vida con qué falta, en tests/Feature/Planificacion/FasePlanificacionCompletaTest.php
- [X] T083 [P] [US10] Test de integración con la 008: tras aprobar, `control.lineas-base.index` lista las tres versiones 1 y `ServicioIndicadores::valorGanado()` (implementación de la 008) da BAC = el del presupuesto y PV = BAC en una fecha de corte posterior al último fin, en tests/Feature/Planificacion/IntegracionControlTest.php
- [X] T084 [P] [US10] Test del gerente reasignado: el nuevo gerente continúa la planificación y el anterior recibe 404; la bitácora conserva quién hizo cada cambio, en tests/Feature/Planificacion/GerenteReasignadoTest.php

### Implementación

- [X] T085 [US10] `ResumenPlanificacion` y versión completa del resumen en app/Services/Planificacion/ResumenPlanificacion.php y resources/views/planificacion/resumen.blade.php
- [X] T086 [US10] Parcial resources/views/planificacion/partes/enlaces-proyecto.blade.php (sin tocar `detalle.blade.php`)
- [X] T087 [US10] Corregir cualquier ruta o vista que falle T079-T084 (sin cambios: solo se ajustó el orden del entregable manual de prueba en el test)

---

## Fase 13: Pulido y transversal

- [X] T088 [P] Actualizar la fila R-3.4 de docs/trazabilidad.md a `cumplido` con los enlaces a los tests (sin tocar filas ajenas)
- [X] T089 [P] Revisar la cobertura de app/Services/Planificacion (≥ 80 %) con `composer calidad` y añadir tests si falta. **Hecho (08/12/2026):** 96,9 % en todo el código de la 006 y 100 % en 19 de los 21 archivos de `app/Services/Planificacion` (`AprobacionPlanificacion` 96 %, `ReglasDependencias` 97,8 %)
- [X] T090 Verificación automatizada del [quickstart.md](quickstart.md) con Playwright en Docker (escenarios 1-17) con un proyecto de prueba, sin modificar los proyectos de demostración, midiendo SC-001 con la ejecución automatizada (indicando que no es el tiempo de una persona); resultado en research.md. **Hecha de forma automatizada (08/12/2026):** 56 comprobaciones, todas correctas; SC-001 en 23,5 s de ejecución automatizada (no es el tiempo de una persona); se corrigió que la RACI perdiera lo elegido tras un error (research → "Verificación automatizada del quickstart")
- [X] T091 Verificación de accesibilidad automatizada: axe-core (WCAG 2.0/2.1/2.2 A y AA) en cada pantalla, en modo claro y oscuro, a 1440 y 768 px y con movimiento reducido; recorrido con el teclado del Gantt, la RACI y un formulario; zoom al 200 %; resultado en research.md. **Hecha de forma automatizada (08/12/2026):** 33 pantallas, 264 análisis, 0 violaciones; 16 recorridos con el teclado correctos; sin scroll horizontal al 200 % en las pantallas de la 006 (el del detalle del proyecto es de la 003, ya conocido). No se usó un lector de pantalla real (research → "Verificación automática de accesibilidad")
- [X] T092 `/speckit-converge` y subagente `revisor-spec`; corregir lo que encuentren. **Hecho (08/12/2026):** converge añadió T094-T096 (hechas) y la segunda pasada no encontró nada; `revisor-spec` no vio bloqueos; se corrigieron la fecha del título del Gantt (ahora con `Fechas::formatear`), el estado de la spec y la comprobación del indicador del ciclo de vida en todas las pantallas. El resto de sus observaciones van en el PR
- [X] T093 `docker compose exec app composer calidad` en verde y `php artisan calidad:verificar-marcas --base=origin/main` sin marcas antes del push; PR con la plantilla. **Estado (08/12/2026):** sin marcas; Pint, Larastan y estilos correctos; 2210 tests correctos y 1 que falla, de la spec 011: `tests/Feature/Observabilidad/MedirPeticionesTest.php:156` exige menos de 2000 series de métricas con todas las rutas y las 50 rutas de la 006 lo llevan a 2434. No se toca (es de otra spec); se avisa a Manuel en el PR

---

## Dependencias y orden

- **Fase 1 → Fase 2 → historias.** La fase 2 bloquea todo.
- **US1** desbloquea US2 (enfoque), US5 y US6 (equipo) y US8 (plan).
- **US2 → US3** (elementos de las actividades) y **US2 → US5** (filas de la RACI). **US3 ↔ US4**: el presupuesto compara con el valor planificado (US4 puede hacerse antes y la comparación se prueba con actividades de factory).
- **US6, US7 y US8** son independientes entre sí tras US1.
- **US9** necesita US1-US8. **US10** al final: prueba todas las rutas y el flujo completo.

## Ejemplos de paralelismo

```text
# Fase 2: los tres tests a la vez, después las piezas
T003, T004, T005  →  T006, T007, T008  →  T009

# Tras US1, tres líneas:
Línea A: US2 (T020-T028) → US3 (T029-T039) → US5 (T048-T052)
Línea B: US4 (T040-T047) → US6 (T053-T060)
Línea C: US7 (T061-T066) → US8 (T067-T072)
```

## Estrategia de implementación

1. **MVP**: fases 1-3 (enfoque y equipo) ya completan un entregable y se pueden demostrar.
2. **Incremento 2**: US2-US5 (alcance, cronograma con Gantt, presupuesto y RACI): la base de las líneas base.
3. **Incremento 3**: US6-US8 (riesgos, comunicaciones y criterios): todos los entregables previos.
4. **Cierre**: US9 (aprobación y congelación), US10 (aislamiento, resumen y accesos), trazabilidad, verificación, converge, revisor y PR.

## Phase 14: Convergence

- [X] T094 Añadir el caso "si la bitácora falla no queda nada" a los tests de CronogramaService, RaciService, RiesgosService, ComunicacionesService y de los criterios (tests/Feature/Planificacion/) per FR-002 (partial)
- [X] T095 Comprobar en tests/Feature/Planificacion/AislamientoPlanificacionTest.php que cada intento de cambio del Superadmin deja su entrada `acceso.denegado` en la bitácora per US10/AC2 (partial)
- [X] T096 Documentar en specs/006-fase-planificacion/research.md la regla de AlcanceService que impide mover dentro de otro un elemento de primer nivel con roles RACI y el punto de prueba `AprobacionPlanificacion::antesDeMarcar()` per plan: D-12, D-09 (unrequested)
