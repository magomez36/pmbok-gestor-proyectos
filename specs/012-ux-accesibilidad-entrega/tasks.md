# Tareas: spec 012

**Entrada**: [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md), [contracts/](contracts/)

Los tests van antes de la implementación de cada historia. `[P]`: se puede hacer en paralelo.

## Fase 1: Preparación

- [X] T001 Rama `feature/spec-012-ux-accesibilidad-entrega` desde `main` al día (specs 001 a 011 integradas) y copia aislada con los datos de demostración para la auditoría

## Fase 2: Historia 1, auditoría y accesibilidad (P1)

- [X] T002 Revisión automática en tests/Accesibilidad/auditoria.mjs (contracts/auditoria-accesibilidad.md), con `playwright` 1.65.2 y `axe-core` como dependencias de desarrollo y el script `npm run accesibilidad` (FR-001 a FR-003; research D-02, D-03)
- [X] T003 Primera pasada: 0 incumplimientos de axe en claro y oscuro a 1440 y 768 px; a 320 px, desbordamiento en 4 tipos de pantalla (auditoria.md H-01)
- [X] T004 Reflujo a 320 px en resources/css/app.css, solo por debajo de 40rem (FR-007; research D-04) y comprobación de las 4 pantallas
- [X] T005 Revisión manual con las 10 heurísticas de Nielsen y los criterios WCAG 2.2 AA no automatizables, en specs/012-ux-accesibilidad-entrega/auditoria.md (FR-014; research D-01)
- [X] T006 Paso «Accesibilidad (axe-core)» del CI contra el entorno temporal, en el artefacto del monitoreo y en el resultado final; tiempo máximo del job a 30 min (FR-004)
- [X] T007 Recorrido con teclado de todas las pantallas (`TECLADO=1`) (SC-002)

## Fase 3: Historia 2, guía de uso y menú (P1)

- [X] T008 [P] Tests en tests/Feature/Demo/MenuPrincipalTest.php: enlaces fijos en cualquier pantalla y sección actual marcada (FR-005, FR-006)
- [X] T009 [P] Tests en tests/Feature/Demo/GuiaDeUsoTest.php y tests/Unit/Demo/PasoGuiaTest.php: guía de cada rol, enlaces según el rol, guía del otro rol, rol inválido, recorrido según el acceso, sin recorrido sin demo, mismas secciones que docs/guia-de-uso.md (FR-008 a FR-010)
- [X] T010 Menú fijo en resources/views/layouts/app.blade.php y retirada de resources/views/cmi/partes/menu.blade.php (research D-06)
- [X] T011 Guía: app/Services/Demo/, app/Http/Requests/Demo/VerGuiaRequest.php, app/Http/Controllers/Demo/GuiaController.php, routes/web/demo.php y resources/views/demo/guia.blade.php (research D-07)
- [X] T012 docs/guia-de-uso.md con los usuarios de prueba, las dos guías y el recorrido

## Fase 4: Historia 3, datos de demostración (P2)

- [X] T013 Tests en tests/Feature/Demo/DatosDemostracionTest.php: usuarios, fases, estados, tres colores de salud y todas las pantallas de cada proyecto sin errores (FR-011, FR-012; research D-05)

## Fase 5: Historia 4, documentación (P2)

- [X] T014 [P] docs/arquitectura.md: contexto, capas, áreas funcionales y CI/CD con diagramas Mermaid (FR-013)
- [X] T015 [P] docs/modelo-de-datos.md: todas las colecciones, qué embeben y referencian, e índices (FR-013)
- [X] T016 README: documentos, guía, demostración, accesibilidad, arquitectura y modelo de datos (FR-013)

## Fase 6: Cierre

- [X] T017 AGENTS.md (fila de la 012 con tests/Accesibilidad/ y los documentos), CLAUDE.md (estado) y docs/trazabilidad.md (R-5.1, R-5.2, R-5.3, R-5.5, R-5.6, R-8.6, R-8.7, R-9.1, R-9.2 y R-9.5) (SC-005)
- [X] T018 `composer calidad` y revisión de marcas en verde
- [X] T019 Revisión automática final con las cinco combinaciones sobre la rama terminada
