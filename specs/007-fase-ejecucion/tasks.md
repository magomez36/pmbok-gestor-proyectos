---
description: "Tareas de la spec 007: fase de Ejecución"
---

# Tareas: Fase de Ejecución

**Entrada**: documentos de diseño de `specs/007-fase-ejecucion/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV): en cada historia se escriben primero y deben fallar. Los tests con MongoDB declaran `uses(Tests\Support\TruncaMongo::class)`, siembran `CatalogoInicialSeeder` y **fijan la fecha** con `Carbon::setTestNow()` (research D-10).

**Ejecución**: todo en Docker. Antes del push: `composer calidad` una sola vez y sin otra suite en paralelo.

**Vistas**: solo `x-formulario.*`/`x-ui.*` y tokens; días con `FechasInicio::diaVisible()` y `x-ui.fecha formato="fecha"`; dinero con `Dinero::formatear()`.

## Formato: `[ID] [P?] [Historia] Descripción`

---

## Fase 1: Setup

- [X] T001 Crear routes/web/ejecucion.php con el grupo `interno`, prefijo y nombre vacíos (contracts/rutas-http.md)

## Fase 2: Fundacional

- [X] T002 [P] Tests de `ReglasEjecucion` (grupos trabajo y entrega por fase, cerrado, pausa; `cambiar()` relee el proyecto, exige el impedimento en el campo `ejecucion`, deshace si falla y sincroniza) en tests/Feature/Ejecucion/ReglasEjecucionTest.php
- [X] T003 [P] Tests de `EntregablesEjecucion` (las 4 reglas de data-model.md con sus motivos; sincronizar idempotente) en tests/Feature/Ejecucion/EntregablesEjecucionTest.php
- [X] T004 [P] Tests unitarios de `Hoy` (día de hoy en la zona de presentación a las 22:00 de Ecuador) y `Horas` (texto "2,5" → 2.5; rango; decimales) en tests/Unit/Ejecucion/
- [X] T005 Implementar `ReglasEjecucion`, `EntregablesEjecucion`, `Hoy` y `Horas` en app/Services/Ejecucion/
- [X] T006 Vistas comunes `partes/pagina` y `partes/navegacion` y controlador base `ControladorEjecucion` en resources/views/ejecucion/partes/ y app/Http/Controllers/Ejecucion/

## Fase 3: Historia 1 - Tablero Kanban (P1) 🎯 MVP

- [X] T007 [P] [US1] Test de `GuardarTareaRequest` y `MoverTareaRequest` en tests/Feature/Ejecucion/GuardarTareaRequestTest.php
- [X] T008 [P] [US1] Test de `TareasService`: alta, edición, mover (inicio y fin real, avance 100 en hecha), eliminar con referencias impedido, generar desde el cronograma, referencias de otro proyecto, bitácora y fallo de la bitácora, en tests/Feature/Ejecucion/TareasServiceTest.php
- [X] T009 [P] [US1] Test HTTP del tablero (columnas con recuento, tarjetas en texto, control "Mover a", estado vacío con "Crear las tareas del cronograma", lectura fuera de fase) en tests/Feature/Ejecucion/TableroHttpTest.php
- [X] T010 [US1] `TareasService` (data-model.md `Tarea.titulo`, `.descripcion`, `.actividad_id` del proyecto y no hito, `.elemento_alcance_id`, `.responsable_miembro_id` sin baja, `.estado`, `.porcentaje_avance`, `.orden`, `.inicio_planificado`, `.fin_planificado`, `.inicio_real`, `.fin_real`) en app/Services/Ejecucion/TareasService.php
- [X] T011 [P] [US1] `GuardarTareaRequest` y `MoverTareaRequest` (data-model.md `Tarea.titulo`, `.porcentaje_avance`, `.estado`, `.inicio_planificado`, `.fin_planificado`) en app/Http/Requests/Ejecucion/
- [X] T012 [US1] `TareaController`, rutas y vistas `tareas/index` (Kanban) y `tareas/formulario`

## Fase 4: Historia 2 - Avance de las actividades e hitos (P1)

- [X] T013 [P] [US2] Test unitario de `CalculoAvance` (media redondeada, fechas reales, sin tareas) en tests/Unit/Ejecucion/CalculoAvanceTest.php
- [X] T014 [P] [US2] Test de `AvanceActividades` (recalcula tras cada cambio de tareas, también al cambiar de actividad; marcar y desmarcar hitos con fecha ≤ hoy; bitácora) en tests/Feature/Ejecucion/AvanceActividadesTest.php
- [X] T015 [P] [US2] Test HTTP de los hitos en tests/Feature/Ejecucion/HitosHttpTest.php
- [X] T016 [US2] `CalculoAvance` y `AvanceActividades` (data-model.md `Actividad.porcentaje_avance`, `.inicio_real`, `.fin_real`, `.hito_cumplido_en`) en app/Services/Ejecucion/
- [X] T017 [US2] `MarcarHitoRequest`, `HitoController`, rutas y vistas `hitos/index` y `hitos/formulario` (research D-19)

## Fase 5: Historia 3 - Horas y costos reales (P1)

- [X] T018 [P] [US3] Test de `GuardarHorasRequest` y `GuardarCostoRequest` en tests/Feature/Ejecucion/GuardarTrabajoRequestTest.php
- [X] T019 [P] [US3] Test de `HorasService` (costo con la tarifa al registrar y no después; miembro fuera del equipo en la fecha; 24 h por día; fecha futura; entregable; bitácora) en tests/Feature/Ejecucion/HorasServiceTest.php
- [X] T020 [P] [US3] Test de `CostosService` (tipo del catálogo, tarea y partida del proyecto, bitácora) en tests/Feature/Ejecucion/CostosServiceTest.php
- [X] T021 [P] [US3] Test HTTP del registro de trabajo (totales, BAC, estados vacíos) en tests/Feature/Ejecucion/TrabajoHttpTest.php
- [X] T022 [US3] `HorasService` (data-model.md `RegistroHoras.tarea_id`, `.miembro_id`, `.fecha`, `.horas`, `.costo_centavos`, `.descripcion`) y `CostosService` (data-model.md `CostoReal.fecha`, `.concepto`, `.tipo`, `.monto_centavos`, `.tarea_id`, `.partida_id`) en app/Services/Ejecucion/
- [X] T023 [P] [US3] `GuardarHorasRequest` y `GuardarCostoRequest` (data-model.md `RegistroHoras.fecha`, `.horas`, `.descripcion`; `CostoReal.fecha`, `.concepto`, `.monto_centavos`) en app/Http/Requests/Ejecucion/
- [X] T024 [US3] `TrabajoController`, `HorasController`, `CostoController` (research D-21), rutas y vistas `trabajo/index`, `trabajo/horas`, `trabajo/costo`

## Fase 6: Historia 4 - Incidentes (P2)

- [X] T025 [P] [US4] Test de `IncidentesService` (código INC-NN con reintento, transiciones, resolución obligatoria, reabrir, orden del listado, bitácora) en tests/Feature/Ejecucion/IncidentesServiceTest.php
- [X] T026 [P] [US4] Test de los Form Requests y HTTP de incidentes en tests/Feature/Ejecucion/IncidentesHttpTest.php
- [X] T027 [US4] `IncidentesService` (data-model.md `Incidente.codigo`, `.titulo`, `.descripcion`, `.prioridad`, `.estado`, `.responsable_miembro_id`, `.tarea_id`, `.reportado_por_cliente`, `.reportado_en`, `.resuelto_en`, `.resolucion`) en app/Services/Ejecucion/IncidentesService.php
- [X] T028 [US4] `GuardarIncidenteRequest`, `CambiarEstadoIncidenteRequest`, `IncidenteController`, rutas y vistas `incidentes/index` y `incidentes/formulario`

## Fase 7: Historia 5 - Entregables al cliente (P1)

- [X] T029 [P] [US5] Test de `EntregasService` (presentar, aceptar, rechazar con motivo, presentar de nuevo, aceptación definitiva, decisión simultánea, editar y eliminar según estado, entregable de fase, bitácora) en tests/Feature/Ejecucion/EntregasServiceTest.php
- [X] T030 [P] [US5] Test de los Form Requests y HTTP de los entregables en tests/Feature/Ejecucion/EntregablesHttpTest.php
- [X] T031 [US5] `EntregasService` (data-model.md `EntregableProducto.nombre`, `.descripcion`, `.elemento_alcance_id`, `.estado`, `.presentaciones`, `.aceptado_en`) en app/Services/Ejecucion/EntregasService.php
- [X] T032 [US5] `GuardarEntregableRequest`, `DecidirEntregableRequest`, `EntregableController`, rutas y vistas `entregables/index`, `entregables/formulario`, `entregables/decision`

## Fase 8: Historia 6 - Aislamiento, resumen y navegación (P1)

- [X] T033 [P] [US6] Test de aislamiento de las 38 rutas (gerente asignado, ajeno con 404 y bitácora, Superadmin con 200/403 y bitácora, invitado, hijo de otro proyecto) en tests/Feature/Ejecucion/AislamientoEjecucionTest.php
- [X] T034 [P] [US6] Test del resumen y de los accesos del detalle del proyecto en tests/Feature/Ejecucion/ResumenEjecucionTest.php
- [X] T035 [P] [US6] Test de integración: Ejecución completa → paso a Seguimiento y control; el valor ganado de la 008 refleja el avance y el costo real, en tests/Feature/Ejecucion/IntegracionEjecucionTest.php
- [X] T036 [US6] `ResumenEjecucion`, `ResumenController`, vista `resumen` y parcial `partes/enlaces-proyecto`

## Fase 9: Pulido

- [X] T037 [P] Fila R-3.5 de docs/trazabilidad.md
- [X] T038 [P] Cobertura de app/Services/Ejecucion ≥ 80 %
- [X] T039 Verificación automatizada del quickstart con Playwright (proyecto de prueba nuevo); resultado en research.md
- [X] T040 Verificación de accesibilidad automatizada con axe-core y el teclado; resultado en research.md
- [ ] T041 `/speckit-converge` y subagente `revisor-spec`; corregir lo que encuentren
- [ ] T042 `composer calidad` con código 0 y `calidad:verificar-marcas` sin marcas; PR con la plantilla

## Dependencias

Fase 1 → Fase 2 → historias. US1 → US2 (el avance depende de las tareas) y US3 (las horas son de tareas). US4 y US5 son independientes tras la fase 2. US6 al final.

## Phase 10: Convergence

- [X] T043 Alinear FR-016 de spec.md con research D-22 (un incidente abierto puede resolverse sin pasar por "En proceso"; tests de `IncidentesServiceTest`) per FR-016 (contradicts)
- [X] T044 Precisar en SC-002 de spec.md que el costo real es el del proyecto (horas más otros costos, el AC que usa la 008; `TrabajoHttpTest` e `IntegracionEjecucionTest`) per SC-002 (partial)
