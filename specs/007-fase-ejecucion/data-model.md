# Modelo de datos: Fase de Ejecución (spec 007)

La 007 **no crea colecciones, campos, índices ni migraciones**: usa los contratos de la spec 003 tal como están ([data-model de la 003](../003-portafolio-fases/data-model.md) → "Ejecución (spec 007)"). Aquí se documenta qué escribe, con qué reglas y qué índices sirven a cada consulta. Criterio de embeber o referenciar: el de la 003, sin cambios.

## Colecciones que escribe la 007

| Colección (modelo) | Embebe | Referencia | Qué escribe | Índice que usa |
|---|---|---|---|---|
| `tareas` (`Tarea`) | — | Proyecto, actividad, elemento, responsable | Todo | `tareas_tablero` `{proyecto_id, estado, orden}`; `tareas_actividad` |
| `registros_horas` (`RegistroHoras`) | Costo calculado al registrar | Proyecto, tarea, miembro | Todo | `horas_fecha`, `horas_tarea` |
| `costos_reales` (`CostoReal`) | — | Proyecto, tarea, partida | Todo | `costos_fecha` |
| `incidentes` (`Incidente`) | — | Proyecto, tarea, responsable | Todo (no se borran) | `incidentes_codigo_unique`, `incidentes_estado` |
| `entregables_producto` (`EntregableProducto`) | `presentaciones[]` | Proyecto, elemento | Todo | `entregables_producto_estado` |
| `actividades` (`Actividad`, de la 006) | — | — | **Solo** `porcentaje_avance`, `inicio_real`, `fin_real`, `hito_cumplido_en` | `actividades_proyecto`, `actividades_hitos` |

**Solo lectura:** `proyectos`, `miembros_equipo`, `elementos_alcance`, `partidas_presupuesto`, `lineas_base` (BAC), `catalogos` (`tipos_costo`), `definiciones_entregables`.

## Reglas

### Tarea
`titulo` (≤ 150), `descripcion` (null o ≤ 2000), `actividad_id` (null o actividad del proyecto que no es hito), `elemento_alcance_id` (null o del proyecto; si falta y la actividad tiene elemento, el de la actividad), `responsable_miembro_id` (null o miembro del proyecto sin baja), `estado` (`EstadoTarea`), `porcentaje_avance` (0-100; 100 en `hecha`), `orden` (≥ 1, posición en la columna), `inicio_planificado`/`fin_planificado` (null o días; fin ≥ inicio), `inicio_real` (se fija al salir de `por_hacer` por primera vez), `fin_real` (se fija al pasar a `hecha` y se borra al salir).

```text
por_hacer ⇄ en_progreso ⇄ en_revision ⇄ hecha   (cualquier columna a cualquier otra)
  salir de por_hacer por primera vez → inicio_real = hoy
  entrar en hecha → avance 100, fin_real = hoy;  salir de hecha → fin_real = null
```

### Avance de la actividad (D-02)
Tras cada cambio de sus tareas: `porcentaje_avance` = media redondeada de las tareas; `inicio_real` = mínimo de `inicio_real` de las tareas; `fin_real` = máximo de `fin_real` si todas están `hecha`, si no null. Sin tareas: 0 y null. Hitos: `hito_cumplido_en` = día ≤ hoy, `porcentaje_avance` 100, `inicio_real` = `fin_real` = ese día; al desmarcar, 0 y null.

### Registro de horas
`tarea_id` (del proyecto), `miembro_id` (del proyecto; `fecha_alta` ≤ fecha y sin `fecha_baja` anterior a la fecha), `fecha` (≤ hoy), `horas` (0 < h ≤ 24, dos decimales; suma del miembro en el día ≤ 24), `costo_centavos` = `round(horas × costo_hora_centavos)` al registrar o editar, `descripcion` (null o ≤ 500).

### Costo real
`fecha` (≤ hoy), `concepto` (≤ 500), `tipo` (clave activa de `tipos_costo`), `monto_centavos` (> 0, ≤ 100.000.000.000), `tarea_id` (null o del proyecto), `partida_id` (null o del proyecto).

### Incidente
`codigo` (`INC-NN`), `titulo` (≤ 150), `descripcion` (≤ 2000), `prioridad`, `responsable_miembro_id` (obligatorio, del proyecto), `tarea_id` (null o del proyecto), `reportado_por_cliente`, `reportado_en` (= ahora), `estado`, `resuelto_en`, `resolucion` (≤ 2000).

```text
abierto → en_proceso → resuelto (exige resolución; resuelto_en = ahora) → cerrado
resuelto | cerrado → abierto (reabrir: resuelto_en = null; la bitácora conserva la resolución)
```

### Entregable al cliente
`nombre` (≤ 150), `descripcion` (null o ≤ 2000), `elemento_alcance_id` (null o del proyecto), `estado`, `presentaciones[]` = `{presentado_en: ISO, resultado: aceptado|rechazado|null, decidido_en: ISO|null, decidido_por: string|null, motivo: string|null}`, `aceptado_en`.

```text
en_trabajo | rechazado → presentado (se añade una presentación)
presentado → aceptado (decidido_por; aceptado_en = ahora; definitivo)
presentado → rechazado (decidido_por y motivo; "vuelve a trabajo")
```
Editar y eliminar: solo sin presentaciones o en `en_trabajo`/`rechazado` (eliminar: solo sin presentaciones).

## Entregables de la fase de Ejecución (FR-003, D-03)

| Clave | Se cumple cuando | Motivo si no |
|---|---|---|
| `ejecucion.tareas` | ≥ 1 tarea y todas con responsable | "Todavía no hay tareas." / "N tareas sin responsable." |
| `ejecucion.registro_trabajo` | ≥ 1 registro de horas | "Todavía no hay horas registradas." |
| `ejecucion.registro_incidentes` | ≥ 1 incidente | "Todavía no hay incidentes registrados." |
| `ejecucion.entregas_cliente` | ≥ 1 entregable al cliente y todos presentados o aceptados | "Todavía no hay entregables al cliente." / "N entregables sin presentar." |

## Acciones que registra la 007 en la bitácora

| Código | Elemento |
|---|---|
| `ejecucion.tarea.{creada,editada,eliminada}`, `ejecucion.tarea.movida` (cambios de estado, avance y fechas reales), `ejecucion.tareas.generadas` (desde el cronograma; `datos`: número y actividades) | Tarea · "{título} ({código})" o Proyecto |
| `ejecucion.actividad.avance` (avance y fechas reales recalculados), `ejecucion.hito.{cumplido,desmarcado}` | Actividad · "{nombre} ({código})" |
| `ejecucion.horas.{registradas,editadas,eliminadas}` | Registro de horas · "{miembro}, {fecha} ({código})" |
| `ejecucion.costo.{registrado,editado,eliminado}` | Costo real · "{concepto} ({código})" |
| `ejecucion.incidente.{registrado,editado}`, `ejecucion.incidente.estado` | Incidente · "{INC-NN} ({código})" |
| `ejecucion.entregable.{creado,editado,eliminado,presentado,aceptado,rechazado}` | Entregable al cliente · "{nombre} ({código})" |

Además, los entregables de fase completados o reabiertos (`portafolio.entregable.*`) y las denegaciones (`acceso.denegado`).
