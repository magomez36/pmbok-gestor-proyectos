# Plan de implementación: Fase de Planificación y líneas base

**Rama**: `feature/spec-006-fase-planificacion` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/006-fase-planificacion/spec.md` y prompt base de `plan.md` §5, con las decisiones técnicas propias de la 006 (contratos de la 003 sin cambios, `EntregablesDeFase::completar()`/`reabrir()` dentro de la transacción, auditoría `planificacion.*`, Gates `proyecto.*`, Gantt y RACI accesibles sin dependencias, parcial de accesos del detalle del proyecto).

## Resumen

Se añaden las pantallas y la lógica de la **fase de Planificación** sobre los contratos de la 003: enfoque de desarrollo, equipo, alcance (EDT/WBS o backlog en árbol), cronograma con dependencias e hitos en **vista de Gantt**, presupuesto por partidas con BAC y reserva, **matriz RACI**, registro de riesgos con **severidad calculada**, plan de comunicaciones, criterios de calidad y de aceptación, y la **aprobación** que crea la versión 1 de las líneas base de alcance, cronograma y costo y congela esas partes del plan. Cada acción es una transacción de MongoDB con su entrada en la bitácora (`planificacion.*`) y una sincronización de los nueve entregables de la fase con `EntregablesDeFase` (003). Con todo completo, el detalle del proyecto permite pasar a Ejecución y la 008 puede medir el valor ganado y tramitar cambios. La autorización usa los Gates `proyecto.*` de la 002. Decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (spec 001).

**Dependencias principales**: Laravel 13, `mongodb/laravel-mongodb` 5, Tailwind CSS 4 + Vite. **Sin dependencias nuevas** de Composer ni de npm (D-22).

**Almacenamiento**: MongoDB 8 (réplica de un nodo, transacciones). **Sin colecciones, índices ni migraciones nuevas**: colecciones de Planificación de la 003 ([data-model.md](data-model.md)).

**Tests**: Pest con `TruncaMongo` y `CatalogoInicialSeeder`. Unitarios de las reglas puras (`NivelRiesgo`, `ArbolAlcance`, `ReglasDependencias`, `PlanoGantt`, `Importe`); de servicio (cada alta, edición y baja con su bitácora y la sincronización de entregables; fallo de la bitácora que deshace todo; referencias que impiden borrar; aprobación con sus comprobaciones, contenido de las líneas base y concurrencia); de validación (Form Requests); HTTP (pantallas, estados vacíos, solo lectura, impedimentos); de aislamiento (dataset de las 50 rutas × roles); de integración con el motor de fases (Planificación completa → paso a Ejecución) y con la 008 (las líneas base aprobadas se leen en su historial y en el valor ganado).

**Plataforma**: Docker Compose en local; GitHub Actions + SonarQube Cloud en CI (001).

**Tipo de proyecto**: aplicación web monolítica MVC (Laravel), área `Planificacion`.

**Objetivos de rendimiento**: las pantallas responden como las de la 004 (consultas por `proyecto_id` con los índices de la 003; listados completos de decenas de registros, D-18). La sincronización de entregables hace unas 10 consultas de conteo por cambio.

**Restricciones**: contratos de la 003 sin cambios; diseño visual congelado (solo `x-formulario.*`/`x-ui.*` y tokens; sin JS propio; el Gantt usa `style` solo para posición y tamaño, D-14); solo archivos del área `Planificacion`; el ciclo de vida del proyecto solo lo cambia `MotorFases`; sin transacciones anidadas; nunca comandos que borran la base.

**Alcance**: 50 rutas, 11 controladores, 10 Form Requests, ~14 clases de servicio del área (incluidas 5 puras y 1 enum), ~25 vistas, ~25 archivos de tests.

## Constitution Check

*Puerta: se evalúa antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo se cumple en la 006 | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Los nueve entregables de Planificación del catálogo de la 003 con sus dominios (Planificación, Equipo, Incertidumbre, Enfoque, Interesados, Entrega, Medición). Terminología de la 7.ª edición (enfoque de desarrollo, EDT/backlog, amenazas y oportunidades, líneas base); nada de procesos de la 6.ª. El paso a Ejecución sigue exigiendo entregables y aprobación (motor de la 003). | ✅ |
| II. Aislamiento por proyecto | Gates `proyecto.ver`/`proyecto.gestionar` en cada acción; registros hijos buscados dentro del proyecto; test de aislamiento de las 50 rutas con el caso denegado (D-06). | ✅ |
| III. Trazabilidad | Cada acción en una transacción con su entrada `planificacion.*` (anterior y nuevo); fallo de la bitácora = no hay cambio. **Líneas base:** la 006 crea solo la versión 1 al aprobar y no las modifica nunca; después solo cambian con solicitudes de cambio aprobadas (008) (D-01, D-21). | ✅ |
| IV. Test-first | `tasks.md` pone los tests antes de cada pieza; cobertura ≥ 80 % en `app/Services/Planificacion`. Severidad probada con las 25 combinaciones; BAC y valor planificado con casos numéricos. | ✅ |
| V. Calidad continua | `composer calidad` en local antes de cada push; CI de la 001/003 (Pint, Larastan, estilos, Pest, SonarQube con 0 issues nuevos). | ✅ |
| VI. Usabilidad y accesibilidad | Solo componentes del sistema de diseño; indicador del ciclo de vida y navegación de la fase en todas las pantallas; resumen con qué falta; estados vacíos; errores en línea; confirmación antes de eliminar y de aprobar; Gantt y RACI como tablas accesibles (D-14, D-15); verificación con Playwright + axe en los dos modos. | ✅ |
| VII. MVC simple | Controllers delgados, Form Requests, Services; autorización con los Gates de la 002 sin Policy nueva (D-06, justificado como en la 004). Sin dependencias ni capas nuevas. Modelo de documentos documentado ([data-model.md](data-model.md)). | ✅ |
| VIII. Specs pequeñas | Spec acotada a la Planificación; demostrable con PRY-002 (aprobada) y un proyecto de prueba. Ciclo completo de Spec Kit. | ✅ |
| IX. Trabajo paralelo por contratos | Solo archivos del área `Planificacion` y `specs/006-fase-planificacion/` (+ la fila R-3.4 de `docs/trazabilidad.md`). Sin cambios de contrato. Reutiliza dos clases de la 004 (misma responsable) sin modificarlas (D-10, D-11). Enlaza rutas de la 008 sin modificarlas. | ✅ |
| X. Verificación obligatoria | Tests, verificación automatizada con Playwright y axe (indicando qué fue automatizado) y la marca de no verificado para lo que no se pueda comprobar. | ✅ |
| XI. Uso responsable de IA | El PR declara el uso de IA (sin marcar las casillas por la persona). | ✅ |

**Resultado antes de la fase 0**: la puerta se supera.
**Resultado después de la fase 1**: se mantiene. El diseño no cambia contratos ni añade dependencias.

## Estructura del proyecto

### Documentación (de esta spec)

```text
specs/006-fase-planificacion/
├── spec.md
├── plan.md                 # este archivo
├── research.md             # decisiones D-01 a D-23
├── data-model.md           # uso de los contratos de la 003, reglas, entregables y bitácora
├── quickstart.md           # validación de punta a punta
├── contracts/
│   └── rutas-http.md       # 50 rutas, respuestas y campos
├── checklists/
│   └── requirements.md
└── tasks.md                # /speckit-tasks
```

### Código fuente (raíz del repositorio)

★ = nuevo en la 006; ✎ = archivo existente que se modifica.

```text
app/
├── Http/
│   ├── Controllers/Planificacion/   ★ ResumenController, EnfoqueController, EquipoController, AlcanceController,
│   │                                  CronogramaController, PresupuestoController, RaciController, RiesgoController,
│   │                                  ComunicacionController, CriterioController, AprobacionController
│   └── Requests/Planificacion/      ★ GuardarEnfoqueRequest, GuardarMiembroRequest, GuardarElementoRequest,
│                                      GuardarActividadRequest, GuardarPartidaRequest, GuardarRaciRequest,
│                                      GuardarRiesgoRequest, GuardarComunicacionRequest, GuardarCriterioRequest
└── Services/Planificacion/          ★ ReglasPlanificacion, EntregablesPlanificacion, PlanService, EquipoService,
                                       AlcanceService, CronogramaService, PresupuestoService, RaciService,
                                       RiesgosService, ComunicacionesService, AprobacionPlanificacion,
                                       ResumenPlanificacion; puras: ArbolAlcance, ReglasDependencias, PlanoGantt,
                                       ResumenPresupuesto, Importe; enum NivelRiesgo
resources/views/planificacion/       ★ resumen, enfoque, aprobacion; {equipo,alcance,cronograma,presupuesto,raci,
                                       riesgos,comunicaciones,criterios}/{index,formulario}.blade.php;
                                       partes/{pagina,navegacion,solo-lectura,casillas,enlaces-proyecto}.blade.php
routes/web/planificacion.php         ★
tests/
├── Feature/Planificacion/           ★ un archivo por servicio y por pantalla, AislamientoPlanificacionTest,
│                                      FasePlanificacionCompletaTest, EnlacesDetalleProyectoTest,
│                                      IntegracionControlTest
└── Unit/Planificacion/              ★ NivelRiesgoTest, ArbolAlcanceTest, ReglasDependenciasTest, PlanoGanttTest,
                                       ImporteTest, ResumenPresupuestoTest
docs/trazabilidad.md                 ✎ solo la fila R-3.4
```

**Decisión de estructura**: monolito por áreas (research D-21 de la 001). Todo cuelga del área `Planificacion`, que la tabla de propiedad de `AGENTS.md` asigna a la 006. No hay `app/Policies/Planificacion/` (D-06).

## Fase 0: Research

[research.md](research.md): D-01 a D-05 (aclaraciones) y D-06 a D-23 (plan). No quedan `NEEDS CLARIFICATION`.

## Fase 1: Diseño y contratos

- [data-model.md](data-model.md): uso de las colecciones de Planificación de la 003 sin cambios, reglas, estado de la planificación, entregables, comprobaciones de la aprobación y códigos de la bitácora.
- [contracts/rutas-http.md](contracts/rutas-http.md): 50 rutas, respuestas comunes, campos y parcial del detalle del proyecto.
- [quickstart.md](quickstart.md): tests, 17 escenarios manuales y verificación de accesibilidad.

## Riesgos

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-1 | **Tamaño de la spec** (9 entregables, 50 rutas): más código y más tiempo de suite. | Medio | Patrón común en servicios (`ReglasPlanificacion::cambiar`) y vistas (`partes/pagina`); tests por pantalla; reglas puras con tests unitarios. |
| R-2 | **Gantt sin componente** (D-14): `style` con posiciones en una vista. | Bajo | Solo posición y tamaño (ningún color, lo comprueba `composer estilos`); la información está en texto; se comunica a Manuel en el PR por el diseño congelado. |
| R-3 | **Días del calendario en `x-ui.fecha`** (mismo problema que la 004, D-11 de la 004). | Medio | Reutilizar `FechasInicio::diaVisible()` en todas las vistas; tests de lo escrito = lo visto. |
| R-4 | **Elementos creados por la 008** (un cambio de alcance aprobado añade un elemento de nivel 1 sin RACI) reabren el entregable de la RACI la próxima vez que la 006 sincroniza. | Bajo | Comportamiento documentado en la spec (casos límite). No afecta al avance de fases posteriores. |
| R-5 | **Grupo de casillas sin componente** (D-16). | Bajo | Mismo marcado que la 003 y la 008; se sustituirá cuando exista el componente. |
| R-6 | **Duración de la suite** (ya superaba 300 s con la 004). | Bajo | `process-timeout` de 1200 s (PR #12); tests acotados y datos mínimos con factories. |

## Complexity Tracking

Sin desviaciones de la constitución que justificar.
