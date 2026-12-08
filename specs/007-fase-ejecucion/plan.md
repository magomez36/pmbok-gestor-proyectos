# Plan de implementación: Fase de Ejecución

**Rama**: `feature/spec-007-fase-ejecucion` | **Fecha**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/007-fase-ejecucion/spec.md` y prompt base de `plan.md` §5, con las decisiones propias de la 007 (contratos de la 003 sin cambios, entregables de fase en la transacción, auditoría `ejecucion.*`, Gates `proyecto.*`, Kanban accesible sin arrastrar, escritura solo de los campos reales de las actividades, tests con la fecha fijada).

## Resumen

Pantallas y lógica de la **fase de Ejecución** sobre los contratos de la 003:

- **Tablero Kanban** de tareas, que se pueden crear de una vez desde el cronograma, con un control accesible para moverlas.
- **Avance y fechas reales de las actividades**, calculados a partir de sus tareas, e **hitos cumplidos**.
- **Registro de horas**, con el costo fijado con la tarifa del miembro, y de **costos reales**, con totales y comparación con el BAC.
- **Incidentes** con código, prioridad, estados y resolución.
- **Entregables al cliente** con presentaciones, aceptación y rechazo con motivo.

Cada cambio es una transacción con su entrada `ejecucion.*` y la sincronización de los cuatro entregables de la fase. Así la spec 008 calcula el valor ganado con el avance y el costo real registrados. Decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4. **Dependencias**: Laravel 13, `mongodb/laravel-mongodb` 5, Tailwind CSS 4; **sin dependencias nuevas**.

**Almacenamiento**: MongoDB 8; colecciones de Ejecución de la 003 y campos reales de `actividades`; sin índices ni migraciones nuevas ([data-model.md](data-model.md)).

**Tests**: Pest con `TruncaMongo`, `CatalogoInicialSeeder` y la fecha fijada con `Carbon::setTestNow()` (D-10):

- unitarios de las reglas puras (avance de la actividad, horas en texto, transiciones);
- de servicio (cada acción con su bitácora, la sincronización de entregables y el fallo de la bitácora);
- de validación (Form Requests);
- HTTP (tablero, estados vacíos, solo lectura);
- de aislamiento de las 38 rutas;
- de integración con el motor de fases y con el valor ganado de la 008.

**Tipo de proyecto**: monolito MVC, área `Ejecucion`.

**Restricciones**:

- Contratos de la 003 sin cambios y diseño congelado.
- Solo archivos del área `Ejecucion`; se reutilizan sin modificarlas piezas de la 004 y la 006 (D-13).
- Las reglas de SonarQube que fallaron en la 006 (D-16).

**Alcance**: 38 rutas, 9 controladores, 9 Form Requests, 12 clases de servicio, 17 vistas y 20 archivos de tests.

## Constitution Check

| Principio | Cómo se cumple | Estado |
|---|---|---|
| I. PMBOK 7 | Entregables de la Ejecución del catálogo de la 003 (Trabajo del proyecto, Equipo, Entrega, Medición). Sin procesos de la 6.ª edición. | ✅ |
| II. Aislamiento | Gates en cada acción, hijos dentro del proyecto, test de aislamiento de las 38 rutas. | ✅ |
| III. Trazabilidad | Transacción con bitácora `ejecucion.*` en cada cambio. No toca las líneas base. | ✅ |
| IV. Test-first | Tests antes de cada pieza; avance y costos con casos numéricos conocidos; cobertura ≥ 80 %. | ✅ |
| V. Calidad continua | `composer calidad` antes del push; CI con SonarQube y 0 issues nuevos. | ✅ |
| VI. Usabilidad y accesibilidad | Kanban accesible sin arrastrar (D-12); estados vacíos; confirmación antes de eliminar; verificación con Playwright y axe. | ✅ |
| VII. MVC simple | Controllers delgados, Form Requests, Services; Gates de la 002 (D-06). Sin dependencias. | ✅ |
| VIII. Specs pequeñas | Acotada a la Ejecución; demostrable con un proyecto de prueba. | ✅ |
| IX. Contratos | Solo el área `Ejecucion`, `specs/007-…` y la fila R-3.5 de la trazabilidad. Escribe los campos reales de `actividades` que el contrato deja para la ejecución. | ✅ |
| X. Verificación | Tests y verificación automatizada; nada sin verificar. | ✅ |
| XI. IA | Declarada en el PR. | ✅ |

**Resultado**: se supera antes y después del diseño.

## Estructura

```text
app/Http/Controllers/Ejecucion/   ControladorEjecucion (base), ResumenController, TareaController, HitoController,
                                  TrabajoController (lista de horas y costos), HorasController, CostoController,
                                  IncidenteController, EntregableController
app/Http/Requests/Ejecucion/      GuardarTareaRequest, MoverTareaRequest, MarcarHitoRequest, GuardarHorasRequest,
                                  GuardarCostoRequest, GuardarIncidenteRequest, CambiarEstadoIncidenteRequest,
                                  GuardarEntregableRequest, DecidirEntregableRequest
app/Services/Ejecucion/           ReglasEjecucion, EntregablesEjecucion, Hoy, Horas (texto → número), AvanceActividades,
                                  CalculoAvance (puro), TareasService, HorasService, CostosService, IncidentesService,
                                  EntregasService, ResumenEjecucion
resources/views/ejecucion/        resumen, tareas/{index,formulario}, hitos/{index,formulario}, trabajo/{index,horas,costo},
                                  incidentes/{index,formulario}, entregables/{index,formulario,decision},
                                  partes/{pagina,navegacion,dia,enlaces-proyecto}
routes/web/ejecucion.php
tests/Feature/Ejecucion/, tests/Unit/Ejecucion/
docs/trazabilidad.md              solo la fila R-3.5
```

## Fases

- **Fase 0:** [research.md](research.md), D-01 a D-18. Sin `NEEDS CLARIFICATION`.
- **Fase 1:** [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md) y [quickstart.md](quickstart.md).

## Riesgos

| ID | Riesgo | Mitigación |
|---|---|---|
| R-1 | La 008 lee los campos reales de las actividades: un error aquí distorsiona el valor ganado. | Test de integración con `ServicioIndicadores::valorGanado()`. |
| R-2 | Tests que dependen de la hora (como el de la 005 entre las 00:00 y las 05:00 UTC). | `Carbon::setTestNow()` en todos los tests que usan "hoy", también a las 22:00 de Ecuador. |
| R-3 | Código duplicado con la 006 (SonarQube). | Reutilizar sus piezas sin modificarlas (D-13). |
| R-4 | Cardinalidad de métricas (011). | 38 rutas en un área; el test de la 011 tiene margen de 150 (D-18). |

## Complexity Tracking

Sin desviaciones.
