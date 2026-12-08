# Plan de implementación: Fase de Cierre

**Rama**: `feature/spec-009-fase-cierre` | **Fecha**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/009-fase-cierre/spec.md` y prompt base de `plan.md` §5, con las decisiones propias de la 009:

- contratos de la 003 sin cambios;
- el cierre con `MotorFases::avanzar()` tras volver a comprobar las condiciones;
- los entregables de fase en la transacción;
- auditoría `cierre.*` y Gates `proyecto.*`;
- informe calculado con las líneas base vigentes, lo real y `ServicioIndicadores`;
- lecciones registradas con la pantalla de la 008;
- biblioteca de lecciones sin identificar proyectos ajenos;
- tests con la fecha fijada.

## Resumen

Pantallas y lógica de la **fase de Cierre** sobre los contratos de la 003:

- **Aceptación formal** de los entregables: todos los entregables al cliente (007) aceptados y ninguna solicitud de cambio pendiente (008).
- **Informe final**: comparación de alcance, cronograma, costo (con los indicadores finales del valor ganado de la 008) y calidad. El gerente lo redacta y lo aprueba, y queda fijado.
- **Consolidación de las lecciones aprendidas** registradas con la 008.
- **Aprobación del cierre** del sponsor. Vuelve a comprobar las condiciones y cierra el proyecto con el motor de fases de la 003.
- **Biblioteca de lecciones** de los proyectos cerrados, para todo el portafolio.

Cada cambio es una transacción con su entrada `cierre.*`, y los tres entregables del Cierre se completan con el acto que los cumple y se reabren si su condición deja de cumplirse. Decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4. **Dependencias**: Laravel 13, `mongodb/laravel-mongodb` 5, Tailwind CSS 4; **sin dependencias nuevas**.

**Almacenamiento**: MongoDB 8. La 009 escribe en las colecciones de Cierre de la 003 (`informes_cierre` y el campo `consolidada` de `lecciones_aprendidas`) y en los entregables de fase. Usa los índices existentes (`informes_cierre_unique` y `lecciones_texto`), sin índices ni migraciones nuevas ([data-model.md](data-model.md)).

**Tests**: Pest con `TruncaMongo`, `CatalogoInicialSeeder` y la fecha fijada con `Carbon::setTestNow()` (D-12):

- unitarios de los cálculos puros (comparación del informe);
- de servicio (cada acción con su bitácora, la sincronización de entregables y el fallo de la bitácora);
- de validación (Form Requests);
- HTTP (pantallas, estados vacíos, solo lectura);
- de aislamiento de las 13 rutas;
- de solo lectura del proyecto cerrado en las acciones de las demás fases;
- de integración con el motor de fases, la 007, la 008 y el CMI.

**Tipo de proyecto**: monolito MVC, área `Cierre`.

**Restricciones**:

- Contratos de la 003 sin cambios y diseño congelado.
- Solo archivos del área `Cierre`; se reutilizan sin modificarlas piezas de la 003, la 006 y la 007 (D-09).
- Las reglas de SonarQube que fallaron en la 006 (D-15).

**Alcance**: 13 rutas, unos 7 controladores, 4 Form Requests, unas 10 clases de servicio, unas 11 vistas y unos 16 archivos de tests.

## Constitution Check

| Principio | Cómo se cumple | Estado |
|---|---|---|
| I. PMBOK 7 | Entregables del Cierre del catálogo de la 003 (Entrega, Medición); lecciones como activos de la organización. Sin procesos de la 6.ª edición. | ✅ |
| II. Aislamiento | Gates en cada acción del proyecto; test de aislamiento de las 13 rutas; la biblioteca no identifica proyectos ajenos (D-01). | ✅ |
| III. Trazabilidad | Transacción con bitácora `cierre.*` en cada cambio; el cierre lo registra el motor de fases. No toca las líneas base. | ✅ |
| IV. Test-first | Tests antes de cada pieza; informe con casos numéricos conocidos; cobertura ≥ 80 %. | ✅ |
| V. Calidad continua | `composer calidad` antes del push; CI con SonarQube y 0 issues nuevos. | ✅ |
| VI. Usabilidad y accesibilidad | Estados vacíos, comparación en texto, confirmación antes de cerrar y de reabrir; verificación con Playwright y axe. | ✅ |
| VII. MVC simple | Controllers delgados, Form Requests, Services; Gates de la 002. Sin dependencias. | ✅ |
| VIII. Specs pequeñas | Acotada al Cierre; demostrable con un proyecto de prueba. | ✅ |
| IX. Contratos | Solo el área `Cierre`, `specs/009-…` y la fila R-3.7 de la trazabilidad. Los datos del informe siguen la forma de la 003, con campos añadidos dentro de la comparación (D-07). | ✅ |
| X. Verificación | Tests y verificación automatizada; nada sin verificar. | ✅ |
| XI. IA | Declarada en el PR. | ✅ |

**Resultado**: se supera antes y después del diseño.

## Estructura

```text
app/Http/Controllers/Cierre/   ControladorCierre (base), ResumenController, AceptacionController, InformeController,
                               LeccionesController, AprobacionController, BibliotecaController
app/Http/Requests/Cierre/      RegistrarAceptacionRequest, GuardarInformeRequest, AprobarCierreRequest,
                               FiltrarBibliotecaRequest
app/Services/Cierre/           ReglasCierre, EntregablesCierre, CondicionesCierre, AceptacionFormal, ComparacionCierre (puro),
                               InformeService, LeccionesCierre, CierreProyecto, BibliotecaLecciones, ResumenCierre
resources/views/cierre/        resumen, aceptacion, informe/{show,formulario}, lecciones, aprobacion, biblioteca,
                               partes/{pagina,navegacion,enlaces-proyecto}
routes/web/cierre.php
tests/Feature/Cierre/, tests/Unit/Cierre/
docs/trazabilidad.md           solo la fila R-3.7
```

## Fases

- **Fase 0:** [research.md](research.md), D-01 a D-17. Sin `NEEDS CLARIFICATION`.
- **Fase 1:** [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md) y [quickstart.md](quickstart.md).

## Riesgos

| ID | Riesgo | Mitigación |
|---|---|---|
| R-1 | Un cambio en la 007 o la 008 después de completar un entregable del Cierre. | D-04: comprobación en cada acción y antes de cerrar; aviso en el resumen. |
| R-2 | El motor de fases abre su propia transacción: no se puede anidar. | D-08: la comprobación (con las reaperturas) se confirma antes y después se llama al motor, que vuelve a comprobar los entregables dentro de su transacción. |
| R-3 | Tests que dependen de la hora. | `Carbon::setTestNow()` en todos los tests que usan "hoy", también a las 22:00 de Ecuador. |
| R-4 | Código duplicado con la 006 y la 007 (SonarQube). | Reutilizar sus piezas sin modificarlas (D-09). |
| R-5 | Cardinalidad de métricas (011). | 13 rutas en un área; el test de la 011 tiene margen (D-16). |

## Complexity Tracking

Sin desviaciones.
