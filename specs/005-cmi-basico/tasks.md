---
description: "Tareas de la spec 005: CMI básico de proyecto y de portafolio"
---

# Tareas: CMI básico de proyecto y de portafolio

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md)

**Tests**: obligatorios y antes del código (principio IV). Todo se ejecuta en Docker.

## Fase 1: Preparación

- [X] T001 Línea base: `composer calidad` en verde en la rama recién creada
- [ ] T002 Añadir `chart.js` a package.json y package-lock.json (D-07)

## Fase 2: Fundacional

- [ ] T003 [P] Test de `Semaforo` y `EvaluadorSalud`: umbrales exactos, redondeo, peor de los dos, un solo índice, ninguno, umbrales del catálogo y por defecto, en tests/Unit/Cmi/SemaforoTest.php y tests/Feature/Cmi/EvaluadorSaludTest.php
- [ ] T004 [P] Test de `LectorDesempeno`: última medición guardada, sin mediciones, un solo índice, fecha de corte visible y uso del servicio cuando está registrado, en tests/Feature/Cmi/LectorDesempenoTest.php
- [ ] T005 `Semaforo`, `Desempeno`, `Salud` y `EvaluadorSalud` en app/Services/Cmi/
- [ ] T006 `LectorDesempeno` en app/Services/Cmi/

## Fase 3: Historia 1 - Cuadro de un proyecto (P1)

- [ ] T007 [US1] Test de `CuadroDeMando::deProyecto()`: días, alertas de cada tipo y proyecto cerrado, en tests/Feature/Cmi/CuadroDeMandoTest.php (FR-001, FR-005, FR-006, FR-008)
- [ ] T008 [US1] Test HTTP de `cmi.proyecto` con los datos de demostración, en tests/Feature/Cmi/CuadroProyectoHttpTest.php (FR-001 a FR-008)
- [ ] T009 [US1] `FichaCmi` y `CuadroDeMando::deProyecto()` en app/Services/Cmi/
- [ ] T010 [US1] `CuadroProyectoController`, routes/web/cmi.php y resources/views/cmi/proyecto.blade.php

## Fase 4: Historia 2 - Cuadro del portafolio (P1)

- [ ] T011 [US2] Test de `CuadroDeMando::para()`: conteos, fases con cero, gerentes, orden de las alertas y consultas constantes, en tests/Feature/Cmi/ResumenCmiTest.php (FR-009 a FR-011, SC-006)
- [ ] T012 [US2] Test HTTP de `cmi.index` como Superadmin: secciones, tablas de las gráficas, paginación y estado vacío, en tests/Feature/Cmi/CuadroGeneralHttpTest.php (FR-009 a FR-013)
- [ ] T013 [US2] `ResumenCmi` y `CuadroDeMando::para()` en app/Services/Cmi/
- [ ] T014 [US2] `CuadroGeneralController` y resources/views/cmi/general.blade.php
- [ ] T015 [US2] Gráficas en resources/js/cmi/graficas.js y carga diferida en resources/js/app.js (D-08, FR-013, FR-017)

## Fase 5: Historia 3 - Acceso (P1)

- [ ] T016 [US3] Test de aislamiento: matriz rol × ruta, 404 con entrada en la bitácora, sin sesión y cifras limitadas a lo propio, en tests/Feature/Cmi/AislamientoCmiTest.php (FR-014, FR-015)

## Fase 6: Historia 4 - Portada (P2)

- [ ] T017 [US4] Test de la portada de los dos roles, con y sin proyectos, en tests/Feature/Cmi/PortadaCmiTest.php; ajustar tests/Feature/Acceso/InicioTest.php y tests/Feature/Portafolio/ResumenPortafolioTest.php (FR-016)
- [ ] T018 [US4] resources/views/cmi/partes/resumen-portada.blade.php y las dos vistas de resources/views/acceso/panel/

## Fase 7: Cierre

- [ ] T019 [P] docs/trazabilidad.md, AGENTS.md y CLAUDE.md
- [ ] T020 Verificación en el navegador con los datos de demostración ([quickstart.md](quickstart.md), escenarios 1 a 10)
- [ ] T021 Accesibilidad: análisis automático con axe en cada pantalla, en los dos modos, en 1440 y 768 px, y recorrido con el teclado (FR-017, SC-005)
- [ ] T022 `/speckit-converge` y revisión contra la Definición de Terminado
- [ ] T023 `composer calidad` y `calidad:verificar-marcas` en verde; push y PR con la plantilla

## Dependencias

T003-T006 bloquean las historias. La historia 1 va antes que la 2 (comparten `FichaCmi`); la 3 comprueba las dos; la 4 usa el resumen de la 2.

## Cobertura de requisitos

| Requisitos | Tareas |
|---|---|
| FR-001 a FR-008 | T003, T004, T007 a T010 |
| FR-009 a FR-013 | T011 a T015 |
| FR-014, FR-015 | T016 |
| FR-016 | T017, T018 |
| FR-017 | T015, T021 |
| SC-001 | T020 (verificación de una persona) |
| SC-002 a SC-006 | T008, T012, T016, T020, T021, T011 |
