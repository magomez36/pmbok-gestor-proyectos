---
description: "Tareas de la spec 010: CMI completo"
---

# Tareas: CMI completo (Balanced Scorecard)

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md)

**Tests**: obligatorios y antes del código (principio IV).

## Fase 1: Historia 1 - Cuatro perspectivas (P1)

- [ ] T001 [P] [US1] Tests de `Tendencia` y `FormatoIndicador`, en tests/Unit/Cmi/
- [ ] T002 [US1] Test de las perspectivas con la implementación real de la 008, en tests/Feature/Cmi/PerspectivasProyectoTest.php (FR-001 a FR-003, SC-001)
- [ ] T003 [US1] Servicios y vista de las perspectivas
- [ ] T004 [US1] Tests, servicio y formulario de la satisfacción, en tests/Feature/Cmi/SatisfaccionTest.php (FR-004, FR-011)

## Fase 2: Historia 2 - Portafolio (P1)

- [ ] T005 [US2] Tests, ranking y presupuesto, en tests/Feature/Cmi/RankingTest.php (FR-005, FR-006)

## Fase 3: Historias 3 y 4 - Configuración (P2)

- [ ] T006 [US3] Tests y pantallas de metas y umbrales, en tests/Feature/Cmi/IndicadoresTest.php (FR-007, FR-011, SC-003)
- [ ] T007 [US4] Tests y pantallas de los catálogos, en tests/Feature/Cmi/CatalogosTest.php (FR-008, FR-011)

## Fase 4: Historia 5 - Exportación (P2)

- [ ] T008 [US5] Dependencias, tests, informes y escritores, en tests/Feature/Cmi/ExportacionTest.php (FR-009, FR-010, SC-002)

## Fase 5: Cierre

- [ ] T009 Matriz rol × ruta, en tests/Feature/Cmi/AislamientoCmiTest.php (FR-010, SC-004)
- [ ] T010 docs/trazabilidad.md, CLAUDE.md y AGENTS.md
- [ ] T011 Verificación en el navegador ([quickstart.md](quickstart.md)) y accesibilidad con axe en los dos modos (FR-012, SC-005)
- [ ] T012 `/speckit-converge`, `composer calidad`, `calidad:verificar-marcas`, push y PR
