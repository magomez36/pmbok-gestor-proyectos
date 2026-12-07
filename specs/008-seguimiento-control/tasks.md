---
description: "Tareas de la spec 008: Seguimiento, control y cambios"
---

# Tareas: Seguimiento, control y cambios

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md)

**Tests**: obligatorios y antes del código (principio IV).

## Fase 1: Indicadores (bloquea la historia 1)

- [X] T001 [P] Tests de `CalculoValorGanado` y `SemaforoIndicador` con casos calculados a mano, en tests/Unit/Control/ (FR-001, FR-002, SC-001)
- [X] T002 Test de `CalculadoraIndicadores`: datos de demostración, los 14 KPIs, proyecto sin datos y consultas constantes, en tests/Feature/Control/CalculadoraIndicadoresTest.php (FR-005, SC-002)
- [X] T003 `app/Services/Control/Indicadores/` y registro en app/Providers/AppServiceProvider.php

## Fase 2: Historia 1 - Valor ganado (P1)

- [X] T004 [US1] Tests del servicio y de la pantalla, en tests/Feature/Control/ValorGanadoTest.php (FR-001 a FR-004)
- [X] T005 [US1] `ReglasControl`, `EntregablesControl`, `MedicionesService`, controlador, rutas y vista

## Fase 3: Historia 2 - Solicitudes de cambio (P1)

- [X] T006 [US2] Tests del trámite y de la aprobación: versiones, planificación, transacción y bitácora, en tests/Feature/Control/CambiosServiceTest.php (FR-006 a FR-010, SC-003)
- [X] T007 [US2] Tests HTTP de los formularios, en tests/Feature/Control/CambiosHttpTest.php
- [X] T008 [US2] `CambiosService`, `AplicacionCambio`, `ImporteConSigno`, controladores, Form Requests y vistas

## Fase 4: Historia 3 - Versiones de las líneas base (P2)

- [X] T009 [US3] Test y pantallas del historial, en tests/Feature/Control/LineasBaseTest.php (FR-011)

## Fase 5: Historias 4 y 5 - Riesgos y lecciones (P2, P3)

- [X] T010 [US4] Tests, servicio y pantallas del seguimiento de riesgos, en tests/Feature/Control/RiesgosTest.php (FR-012, FR-013)
- [X] T011 [US5] Tests, servicio y pantallas de las lecciones, en tests/Feature/Control/LeccionesTest.php (FR-014)

## Fase 6: Cierre

- [X] T012 Matriz rol × ruta, registros de otro proyecto y proyecto cerrado, en tests/Feature/Control/AislamientoControlTest.php (FR-016, FR-017, SC-004)
- [X] T013 docs/trazabilidad.md y CLAUDE.md
- [X] T014 Verificación en el navegador ([quickstart.md](quickstart.md)) y accesibilidad con axe en los dos modos (FR-019, SC-005)
- [X] T015 `/speckit-converge`, `composer calidad`, `calidad:verificar-marcas`, push y PR

## Cobertura

FR-015 y FR-018 se comprueban en los tests de cada servicio (T004, T006, T010 y T011).
