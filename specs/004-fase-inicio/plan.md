# Plan de implementación: Fase de Inicio

**Rama**: `feature/spec-004-fase-inicio` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/004-fase-inicio/spec.md` y prompt base de `plan.md` §5, con las decisiones técnicas propias de la 004 (contratos de la 003 sin cambios, `EntregablesDeFase::completar()` dentro de la transacción, auditoría con códigos `inicio.*`, matriz accesible).

## Resumen

Se añaden las pantallas y la lógica de la **fase de Inicio** sobre los contratos de la 003: el **acta de constitución** (crear, editar en borrador, registrar la aprobación del sponsor con fecha, nombre y rol del sponsor y comentario, y retirar la aprobación para corregirla), el **registro de interesados** (alta, edición, ficha y baja con confirmación) y la **matriz de poder e interés** (cuatro cuadrantes accesibles, sin gráficos). Cada acción es una transacción de MongoDB con su entrada en la bitácora (`inicio.*`) y, cuando cumple o deja de cumplir la regla, con `EntregablesDeFase::completar()`/`reabrir()` de `inicio.acta_constitucion` e `inicio.registro_interesados`. Así, con el acta aprobada y un interesado, el detalle del proyecto de la 003 permite pasar a Planificación. La autorización usa los Gates `proyecto.*` de la 002 (404 al gerente ajeno, solo lectura al Superadmin). Decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (spec 001).

**Dependencias principales**: Laravel 13, `mongodb/laravel-mongodb` 5, Tailwind CSS 4 + Vite. **Sin dependencias nuevas** de Composer ni de npm (D-16).

**Almacenamiento**: MongoDB 8 (réplica de un nodo, transacciones). **Sin colecciones, índices ni migraciones nuevas**: `actas_constitucion` e `interesados` de la 003 ([data-model.md](data-model.md)).

**Tests**: Pest con `TruncaMongo` y `CatalogoInicialSeeder`. Tests de servicio (cada transición del acta, cada alta/baja de interesado, entregables y bitácora en la misma operación, fallo de la bitácora que deshace todo, concurrencia de la aprobación), de autorización (matriz rol × asignación × ruta, 404/403/200), de validación (Form Requests), HTTP de pantallas (estados vacíos, solo lectura, impedimentos) y unitarios (cuadrante, presupuesto, líneas, fechas).

**Plataforma**: Docker Compose en local; GitHub Actions + SonarQube Cloud en CI (001).

**Tipo de proyecto**: aplicación web monolítica MVC (Laravel), área `Inicio`.

**Objetivos de rendimiento**: las pantallas de un proyecto responden como las de la 003 (consultas por `proyecto_id`, índices de la 003). El registro se pagina (20).

**Restricciones**: contratos de la 003 sin cambios (modelos, enums, factories, seeders); diseño visual congelado (solo componentes `x-formulario.*`/`x-ui.*` y tokens; sin JS propio); solo archivos del área `Inicio`; ciclo de vida del proyecto solo lo cambia `MotorFases`; sin transacciones anidadas (`EntregablesDeFase` participa en la de la 004); nunca `migrate:fresh` ni variantes que borran la base.

**Alcance**: 17 rutas, 3 controladores, 3 Form Requests, 6 clases de servicio + 1 enum del área, 13 vistas, 17 archivos de tests.

## Constitution Check

*Puerta: se evalúa antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo se cumple en la 004 | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Entregables de Inicio del catálogo de la 003 con sus dominios (Interesados; Enfoque de desarrollo y ciclo de vida). Terminología de la 7.ª edición (registro de interesados, estrategia de involucramiento, matriz de poder e interés); nada de procesos de la 6.ª. El avance sigue exigiendo entregables y aprobación (motor de la 003). | ✅ |
| II. Aislamiento por proyecto | Gates `proyecto.ver`/`proyecto.gestionar` en cada acción; rutas con ámbito para los interesados; tests de la matriz rol × asignación × ruta con el caso denegado (D-06). | ✅ |
| III. Trazabilidad | Cada acción en una transacción con su entrada `inicio.*` (anterior y nuevo); fallo de la bitácora = no hay cambio (D-08). Sin líneas base en esta spec. | ✅ |
| IV. Test-first | `tasks.md` pone los tests antes de cada pieza; cobertura ≥ 80 % en `app/Services/Inicio`. Sin cálculos EVM. | ✅ |
| V. Calidad continua | `composer calidad` en local antes de cada push; el CI de la 001/003 (Pint, Larastan, estilos, Pest, SonarQube con 0 issues nuevos). | ✅ |
| VI. Usabilidad y accesibilidad | Solo componentes del sistema de diseño; indicador del ciclo de vida en todas las pantallas; estados vacíos; errores en línea; confirmación antes de retirar la aprobación y de eliminar; matriz accesible por diseño (D-13); verificación con axe y teclado en los dos modos en la fase B. | ✅ |
| VII. MVC simple | Controllers delgados, Form Requests, Services; autorización con los Gates de la 002 en lugar de Policies nuevas (D-06, justificado: registrar una Policy exige tocar `AppServiceProvider`). Sin dependencias ni capas nuevas. Modelo de documentos documentado (data-model). | ✅ |
| VIII. Specs pequeñas | Spec acotada a Inicio; demostrable con los datos de la 003 (`PRY-001` en Inicio sin acta aprobada). Ciclo completo de Spec Kit. | ✅ |
| IX. Trabajo paralelo por contratos | Solo archivos del área `Inicio` y `specs/004-fase-inicio/` (+ filas de la 004 en `docs/trazabilidad.md`). Sin cambios de contrato (D-01, D-05, D-14). **FR-020 necesita un cambio en una vista de la 003**: no se hace dentro de la 004 sin acuerdo (ver Riesgos, R-1). | ✅ cumple: la 004 no toca la vista; FR-020 se resuelve con el punto de extensión que añade la 003 en su PR propio (#13, D-15) |
| X. Verificación obligatoria | Fase B: tests, verificación en Docker y la marca de no verificado para lo que no se pueda comprobar. | ✅ |
| XI. Uso responsable de IA | El PR declara el uso de IA. | ✅ |

**Resultado antes de la fase 0**: la puerta se supera, con el punto IX pendiente de la decisión sobre R-1.

**Tras el punto de control 1**: se decidió no tocar la vista de la 003. T040 queda bloqueada y FR-020 pasa a ser una dependencia pendiente de la 003 (también para la 006, la 007 y la 009), anotada en research D-15 y en la descripción del PR. El punto IX se cumple: la 004 solo cambia archivos propios.
**Tras el acuerdo de R-1 (2026-12-07)**: la 003 añade el punto de extensión en su PR propio (#13) y la 004 aporta su parcial; T040 queda hecha sin tocar archivos de la 003 en esta spec.
**Resultado después de la fase 1**: se mantiene. El diseño no cambia contratos ni añade dependencias.

## Estructura del proyecto

### Documentación (de esta spec)

```text
specs/004-fase-inicio/
├── spec.md
├── plan.md                 # este archivo
├── research.md             # decisiones D-01 a D-17
├── data-model.md           # uso de los contratos de la 003, transiciones y cuadrantes
├── quickstart.md           # validación de punta a punta
├── contracts/
│   └── rutas-http.md       # rutas, respuestas y campos
├── checklists/
│   └── requirements.md
└── tasks.md                # /speckit-tasks
```

### Código fuente (raíz del repositorio)

★ = nuevo en la 004; ✎ = archivo existente que se modifica.

```text
app/
├── Http/
│   ├── Controllers/Inicio/       ★ ActaConstitucionController, AprobacionActaController, InteresadoController
│   └── Requests/Inicio/          ★ GuardarActaRequest, AprobarActaRequest, GuardarInteresadoRequest
└── Services/Inicio/              ★ ReglasInicio (impedimentos, D-07), ActaConstitucionService,
                                    InteresadosService, MatrizPoderInteres, CuadranteInteresado (enum),
                                    FechasInicio (día del calendario visible, D-11), ImporteEnTexto (D-10)
resources/views/inicio/           ★ acta/{show,crear,editar,_campos,aprobar,confirmar-retirada}.blade.php
                                    interesados/{index,crear,editar,_campos,show,confirmar-eliminacion,_matriz}.blade.php
routes/web/inicio.php             ★
tests/
├── Feature/Inicio/               ★ ReglasInicioTest, GuardarActaRequestTest, ActaConstitucionServiceTest, ActaHttpTest,
│                                   AprobarActaRequestTest, AprobacionActaServiceTest, AprobacionActaHttpTest,
│                                   GuardarInteresadoRequestTest, InteresadosServiceTest, InteresadosHttpTest,
│                                   MatrizPoderInteresTest, MatrizHttpTest, AislamientoInicioTest, FaseInicioCompletaTest
└── Unit/Inicio/                  ★ CuadranteInteresadoTest, ImporteEnTextoTest, FechasInicioTest
docs/trazabilidad.md              ✎ solo la fila R-3.3 (y la evidencia de la 004 en las filas compartidas)
```

**Decisión de estructura**: monolito por áreas (research D-21 de la 001). Todo cuelga del área `Inicio`, que la tabla de propiedad de `AGENTS.md` asigna a la 004. No hay `app/Policies/Inicio/` (D-06).

## Fase 0: Research

[research.md](research.md): D-01 a D-05 (aclaraciones) y D-06 a D-17 (plan). No quedan `NEEDS CLARIFICATION`.

## Fase 1: Diseño y contratos

- [data-model.md](data-model.md): uso de `ActaConstitucion` e `Interesado` sin cambios, reglas, transiciones del acta, cuadrantes y entregables.
- [contracts/rutas-http.md](contracts/rutas-http.md): 17 rutas, respuestas comunes (404/403/impedimento) y campos de los formularios.
- [quickstart.md](quickstart.md): tests, escenarios manuales y verificación de accesibilidad.

## Riesgos

| ID | Riesgo | Impacto | Mitigación / decisión necesaria |
|---|---|---|---|
| R-1 | **Navegación (FR-020):** el detalle del proyecto (`resources/views/portafolio/proyectos/detalle.blade.php`, spec 003) no enlaza con las pantallas de la 004 y no hay un punto de extensión. Sin un cambio ahí, el gerente solo llega al acta escribiendo la URL. | Alto para la usabilidad (heurística 6: reconocer antes que recordar) y para la demo del MVP | **Decisión de Valentina y Manuel.** Opción recomendada: PR pequeño de Manuel (`chore/enlaces-fases-proyecto` o `fix/spec-003-…`) que añada al detalle un punto de extensión común para las specs 004-009 (p. ej. `@includeIf('inicio.partes.enlaces-proyecto', …)` o una tarjeta "Información de la fase" con un `@stack`); la 004 aporta la parte `resources/views/inicio/partes/enlaces-proyecto.blade.php`. Alternativa: que la 004 toque esa vista en su PR con el visto bueno de Manuel. Mientras tanto, la 004 se implementa y prueba igual; FR-020 queda abierta. **Resuelto (2026-12-07):** Manuel aprueba la opción recomendada; la 003 añade la sección "Accesos del proyecto" con parciales por área en `fix/spec-003-enlaces-fase` (PR #13) y la 004 aporta su parcial (T040). |
| R-2 | **Días del calendario en `x-ui.fecha`:** el componente siempre convierte a la zona de presentación; una fecha guardada a medianoche UTC (D-09 de la 003) se vería un día antes. | Medio (fechas preliminares erróneas) | Ajuste en un solo lugar del área (`FechasInicio::diaVisible()`, D-11) con tests de finales de mes y de año; la aprobación se guarda a las 12:00 UTC. Proponer a Manuel un modo "día" en `x-ui.fecha` para la 006 y la 007. |
| R-3 | **Interesados referenciados por comunicaciones** (spec 006, aún no existe): el bloqueo de la baja depende del campo `interesado_ids` del contrato. | Bajo | Test con `Comunicacion::factory()` del contrato de la 003. |
| R-4 | **Aprobación sin campo de rol en el contrato** (D-01): si la PMO quisiera que aprobara otra persona distinta del sponsor, haría falta un cambio de contrato. | Bajo | Decisión documentada; se puede revisar en un PR de contrato. |
| R-5 | **Matriz sin componente propio** (D-13): se maqueta con utilidades de rejilla y tarjetas existentes. | Bajo | Solo utilidades de maquetación (sin colores); verificación con axe y teclado en los dos modos; el check `composer estilos` lo vigila. |

## Complexity Tracking

Sin desviaciones de la constitución que justificar. El único punto abierto (IX, R-1) es una decisión de coordinación, no una desviación: la 004 no toca archivos ajenos sin acuerdo.
