# Modelo de datos: Fase de Cierre (spec 009)

Todas las colecciones son contratos de la spec 003 ([data-model.md](../003-portafolio-fases/data-model.md)); esta spec **no cambia modelos, índices ni migraciones**. Aquí se describe lo que la 009 escribe y lee, y sus reglas.

## Lo que escribe la 009

### `InformeCierre` (`informes_cierre`, 1:1 con el proyecto; índice `informes_cierre_unique`)

| Campo | Tipo | Reglas |
|---|---|---|
| `proyecto_id` | string | El del proyecto de la ruta |
| `resumen` | string | Obligatorio, ≤ 2000 |
| `conclusiones` | string | Obligatorio, ≤ 2000 |
| `comparacion` | documento | Calculado por `ComparacionCierre` al guardar y al aprobar (abajo) |
| `aprobado_en` | datetime\|null | Al aprobar; `null` al reabrir |
| `aprobado_por` | {id, nombre}\|null | La persona que aprueba (`EntregablesDeFase::actor()`) |

**`comparacion`** (D-07). Las claves del contrato, más las añadidas:

| Dimensión | Claves del contrato | Claves añadidas por la 009 |
|---|---|---|
| `alcance` | `planificado` ("4 elementos"), `real` ("3 de 4 elementos terminados"), `comentario` (≤ 1000, opcional) | `elementos_planificados` (int), `elementos_terminados` (int), `sin_linea_base` (bool) |
| `cronograma` | `fin_planificado` (AAAA-MM-DD\|null), `fin_real` (AAAA-MM-DD\|null si hay actividades sin terminar), `comentario` | `diferencia_dias` (int\|null; positivo = retraso), `hitos_planificados` (int), `hitos_cumplidos` (int) |
| `costo` | `bac_centavos` (int), `ac_centavos` (int), `comentario` | `fecha_corte` (AAAA-MM-DD), `pv_centavos`, `ev_centavos` (int), `cpi`, `spi` (float\|null), `eac_centavos` (int\|null) |
| `calidad` | `criterios_cumplidos` (int), `criterios_totales` (int), `comentario` | `criterios` (list<{descripcion, cumplido: bool}>) |

Reglas de cálculo (FR-006; D-03):

- **Alcance:** elementos de la línea base de alcance vigente sin hijos (ningún elemento actual del proyecto los tiene como `padre_id`). Un elemento está terminado si tiene al menos una actividad que no es hito y todas tienen `porcentaje_avance` = 100.
- **Cronograma:** `fin_planificado` es el mayor `fin` de las actividades de la línea base de cronograma vigente. `fin_real` es el mayor `fin_real` de las actividades que no son hito, si todas lo tienen. `diferencia_dias` = `fin_real` − `fin_planificado`. Hitos: los `es_hito` de la línea base y, de ellos, los que tienen `hito_cumplido_en`.
- **Costo:** `ServicioIndicadores::valorGanado($proyecto, Hoy::dia())` (spec 008): `bac`, `ac`, `pv`, `ev`, `cpi`, `spi`, `eac`.
- **Calidad:** los `criterios_calidad` de `PlanProyecto` con la evaluación del gerente (índices marcados como cumplidos).

**Estados:** sin informe → guardado (editable) → aprobado (fijado) → reabierto (editable) → … Con el proyecto cerrado, nada cambia.

### `LeccionAprendida.consolidada` (`lecciones_aprendidas`)

La 009 solo cambia `consolidada` de `false` a `true` (todas las del proyecto a la vez). Las demás reglas son de la 008, que impide editar una lección consolidada.

### Entregables del Cierre (`entregables_proyecto`)

| Clave | Se completa con | Condición vigente (se reabre si deja de cumplirse) | Motivo de la reapertura |
|---|---|---|---|
| `cierre.aceptacion_entregables` | La aceptación formal (referencia: entrada de la bitácora; D-11) | ≥ 1 entregable al cliente, todos `aceptado`; ninguna solicitud `registrada` ni `en_analisis` | "Hay entregables sin aceptar: …" o "Hay solicitudes de cambio pendientes: …" |
| `cierre.informe_final` | La aprobación del informe (referencia: el informe) | El informe existe y está aprobado | "El informe final se reabrió para corregirlo." |
| `cierre.lecciones_aprendidas` | La consolidación (referencia: el proyecto, con el número de lecciones) | ≥ 1 lección y todas consolidadas | "Hay N lecciones sin consolidar." |

## Lo que lee la 009 (sin modificarlo)

| Dato | Spec dueña | Uso |
|---|---|---|
| `EntregableProducto` (estado) | 007 | Aceptación formal |
| `SolicitudCambio` (estado, código, título) | 008 | Aceptación formal |
| `LineaBase` vigente de alcance, cronograma y costo | 006/008 | Informe |
| `Actividad` (avance, fechas reales, hitos) | 006/007 | Informe |
| `PlanProyecto.criterios_calidad` | 006 | Informe |
| `ServicioIndicadores::valorGanado()` | 008 | Informe |
| `LeccionAprendida` | 008 | Lecciones y biblioteca |
| `Proyecto` (fase, estado, `cerrado_en`, transiciones) | 003 | Reglas, resumen y biblioteca |

## Acciones en la bitácora

| Código | Descripción | Elemento | Cambios / datos |
|---|---|---|---|
| `cierre.aceptacion.registrada` | Aceptación formal de los entregables | Proyecto | Datos: fecha, nombre, rol, comentario y los entregables aceptados |
| `cierre.informe.guardado` | Alta o edición del informe final | Informe de cierre | Anterior y nuevo de los textos y de la evaluación de la calidad |
| `cierre.informe.aprobado` | Aprobación del informe final | Informe de cierre | `aprobado_en`, `aprobado_por` |
| `cierre.informe.reabierto` | Reapertura del informe final | Informe de cierre | `aprobado_en`, `aprobado_por` a `null` |
| `cierre.lecciones.consolidadas` | Consolidación de las lecciones aprendidas | Proyecto | `consolidadas`: número antes y después; datos: ids |
