---
description: "Tareas de la spec 009: fase de Cierre"
---

# Tareas: Fase de Cierre

**Entrada**: documentos de diseño de `specs/009-fase-cierre/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV): en cada historia se escriben primero y deben fallar. Los tests con MongoDB declaran `uses(Tests\Support\TruncaMongo::class)`, siembran `CatalogoInicialSeeder` y **fijan la fecha** con `Carbon::setTestNow()` (research D-12).

**Ejecución**: todo en Docker. Antes del push: `composer calidad` una sola vez y sin otra suite en paralelo.

**Vistas**: solo `x-formulario.*`/`x-ui.*` y tokens; fechas con `x-ui.fecha`; dinero con `Dinero::formatear()`.

## Formato: `[ID] [P?] [Historia] Descripción`

---

## Fase 1: Setup

- [X] T001 Crear routes/web/cierre.php con el grupo `interno` (contracts/rutas-http.md)

## Fase 2: Fundacional

- [X] T002 [P] Soporte de tests `Cierre` (proyecto en Cierre con planificación completa, entregables al cliente, solicitudes, lecciones, fallo de la bitácora) en tests/Feature/Cierre/Soporte/Cierre.php
- [X] T003 [P] Tests de `ReglasCierre` (impedimento fuera de Cierre, en pausa y cerrado; `cambiar()` relee el proyecto, avisa en el campo `cierre`, deshace si falla la bitácora y sincroniza) en tests/Feature/Cierre/ReglasCierreTest.php
- [X] T004 [P] Tests de `CondicionesCierre` y `EntregablesCierre` (las 3 condiciones de data-model.md con sus motivos; sincronizar solo reabre; idempotente) en tests/Feature/Cierre/EntregablesCierreTest.php
- [X] T005 Implementar `ReglasCierre`, `CondicionesCierre` y `EntregablesCierre` en app/Services/Cierre/
- [X] T006 Vistas comunes `partes/pagina` y `partes/navegacion` y controlador base `ControladorCierre` en resources/views/cierre/partes/ y app/Http/Controllers/Cierre/

## Fase 3: Historia 1 - Aceptación formal (P1) 🎯 MVP

- [X] T007 [P] [US1] Test de `RegistrarAceptacionRequest` (obligatorios, longitudes, fecha ≤ hoy a las 22:00 de Ecuador) en tests/Feature/Cierre/RegistrarAceptacionRequestTest.php
- [X] T008 [P] [US1] Test de `AceptacionFormal` (sin entregables, sin aceptar, solicitudes pendientes, registrada con referencia, bitácora y fallo de la bitácora) en tests/Feature/Cierre/AceptacionFormalTest.php
- [X] T009 [P] [US1] Test HTTP de la aceptación (lista de pendientes, formulario solo si se puede, lectura fuera de fase) en tests/Feature/Cierre/AceptacionHttpTest.php
- [X] T010 [US1] `AceptacionFormal` (data-model.md entregable `cierre.aceptacion_entregables`; research D-11) en app/Services/Cierre/AceptacionFormal.php
- [X] T011 [US1] `RegistrarAceptacionRequest`, `AceptacionController`, rutas y vista `aceptacion`

## Fase 4: Historia 2 - Informe final (P1)

- [X] T012 [P] [US2] Test unitario de `ComparacionCierre` (elementos finales y terminados, fin planificado y real, diferencia, hitos, costo con el valor ganado, calidad, sin línea base) en tests/Unit/Cierre/ComparacionCierreTest.php
- [X] T013 [P] [US2] Test de `InformeService` (alta y edición con foto de la comparación, aprobar con recálculo, aprobación simultánea, reabrir, no editable aprobado, entregable, bitácora y fallo de la bitácora) en tests/Feature/Cierre/InformeServiceTest.php
- [X] T014 [P] [US2] Test de `GuardarInformeRequest` y HTTP del informe (comparación en texto, errores, aprobar y reabrir) en tests/Feature/Cierre/InformeHttpTest.php
- [X] T015 [US2] `ComparacionCierre` (data-model.md `InformeCierre.comparacion`) en app/Services/Cierre/ComparacionCierre.php
- [X] T016 [US2] `InformeService` (data-model.md `InformeCierre.resumen`, `.conclusiones`, `.comparacion`, `.aprobado_en`, `.aprobado_por`) en app/Services/Cierre/InformeService.php
- [X] T017 [US2] `GuardarInformeRequest` (data-model.md `InformeCierre.resumen`, `.conclusiones`), `InformeController`, rutas y vistas `informe/show` e `informe/formulario`

## Fase 5: Historia 3 - Lecciones (P1)

- [X] T018 [P] [US3] Test de `LeccionesCierre` (agrupadas por fase, consolidar todas, sin lecciones, lección nueva reabre, bitácora) en tests/Feature/Cierre/LeccionesCierreTest.php
- [X] T019 [P] [US3] Test HTTP de las lecciones (agrupación, enlace a la 008, confirmación, estado vacío) en tests/Feature/Cierre/LeccionesHttpTest.php
- [X] T020 [US3] `LeccionesCierre` (data-model.md `LeccionAprendida.consolidada`) en app/Services/Cierre/LeccionesCierre.php
- [X] T021 [US3] `LeccionesController`, rutas y vista `lecciones`

## Fase 6: Historia 4 - Aprobación del cierre (P1)

- [X] T022 [P] [US4] Test de `CierreProyecto` (cierra con los tres entregables; condición incumplida reabre y no cierra; pendiente; bitácora del motor; transición con la aprobación) en tests/Feature/Cierre/CierreProyectoTest.php
- [X] T023 [P] [US4] Test HTTP de la aprobación del cierre (errores, confirmación, pendientes, proyecto cerrado) en tests/Feature/Cierre/AprobacionHttpTest.php
- [X] T024 [P] [US4] Test de solo lectura del proyecto cerrado en acciones de las demás fases (Inicio, Planificación, Ejecución, Control) y de que sigue consultable y cuenta en el CMI, en tests/Feature/Cierre/ProyectoCerradoTest.php
- [X] T025 [US4] `CierreProyecto` (research D-08) en app/Services/Cierre/CierreProyecto.php
- [X] T026 [US4] `AprobarCierreRequest`, `AprobacionController`, rutas y vista `aprobacion`

## Fase 7: Historia 5 - Biblioteca (P2)

- [X] T027 [P] [US5] Test de `BibliotecaLecciones` (solo cerrados y consolidadas, texto, filtros, orden, paginación, proyecto visible solo si se puede consultar) en tests/Feature/Cierre/BibliotecaLeccionesTest.php
- [X] T028 [P] [US5] Test HTTP de la biblioteca (gerente, Superadmin, invitado, sin resultados, filtros no válidos) en tests/Feature/Cierre/BibliotecaHttpTest.php
- [X] T029 [US5] `BibliotecaLecciones`, `FiltrarBibliotecaRequest`, `BibliotecaController`, ruta y vista `biblioteca`

## Fase 8: Historia 6 - Aislamiento, resumen y navegación (P1)

- [X] T030 [P] [US6] Test de aislamiento de las 12 rutas del proyecto (gerente asignado, ajeno con 404 y bitácora, Superadmin con 200/403 y bitácora, invitado) en tests/Feature/Cierre/AislamientoCierreTest.php
- [X] T031 [P] [US6] Test del resumen y de los accesos del detalle del proyecto en tests/Feature/Cierre/ResumenCierreTest.php
- [X] T032 [P] [US6] Test de integración: Seguimiento y control → Cierre → aceptación, informe, lecciones y cierre de punta a punta, en tests/Feature/Cierre/IntegracionCierreTest.php
- [X] T033 [US6] `ResumenCierre`, `ResumenController`, vista `resumen` y parcial `partes/enlaces-proyecto`

## Fase 9: Pulido

- [X] T034 [P] Fila R-3.7 de docs/trazabilidad.md
- [X] T035 [P] Cobertura de app/Services/Cierre ≥ 80 %
- [X] T036 Verificación automatizada del quickstart con Playwright (proyecto de prueba nuevo); resultado en research.md
- [X] T037 Verificación de accesibilidad automatizada con axe-core y el teclado; resultado en research.md
- [X] T038 `/speckit-converge` y subagente `revisor-spec`; corregir lo que encuentren
- [X] T039 `composer calidad` con código 0 y `calidad:verificar-marcas` sin marcas; PR con la plantilla

## Dependencias

Fase 1 → Fase 2 → historias. US1, US2 y US3 son independientes tras la fase 2. US4 necesita las tres (los entregables completos). US5 depende de US3 (consolidación) y US4 (proyectos cerrados) solo para la integración; sus tests crean los datos con factories. US6 al final.

## Ejemplos de paralelismo

- Fase 2: T002, T003 y T004 a la vez.
- Cada historia: sus tests [P] a la vez; después la implementación.

## Estrategia

MVP = Fase 1 + Fase 2 + US1. Después US2 y US3, US4 (el cierre), US5 y US6, y el pulido.

## Fase 10: Convergence

- [X] T040 Registrar en la bitácora de la aceptación formal los campos como cambios (anterior vacío, valor nuevo) en app/Services/Cierre/AceptacionFormal.php, con su test en tests/Feature/Cierre/AceptacionFormalTest.php, per SC-006 (partial)
