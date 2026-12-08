# Modelo de datos: Seguimiento, control y cambios (spec 008)

Sin colecciones, campos, índices ni migraciones nuevas: usa los contratos de [la 003](../003-portafolio-fases/data-model.md).

| Colección | Uso |
|---|---|
| `solicitudes_cambio` | Alta, edición, análisis y decisión |
| `lineas_base` | Alta de versiones. De una existente solo cambia `vigente` |
| `actividades` | Al aprobar: fechas planificadas y valor planificado |
| `partidas_presupuesto`, `elementos_alcance` | Al aprobar: alta de una partida; alta de un elemento o cambio de nombre |
| `mediciones_kpi` | Los 14 KPIs que se pueden calcular, salvo los manuales, con `origen: calculado` |
| `riesgos` | `estado` y un elemento más en `seguimientos` |
| `lecciones_aprendidas` | Alta y edición; `consolidada` es de la 009 |
| `registros_horas`, `costos_reales`, `incidentes`, `entregables_producto`, `miembros_equipo`, `indicadores_kpi`, `catalogos` | Solo lectura |

## Solicitud de cambio

| Estado | Puede pasar a | Condición |
|---|---|---|
| `registrada` | `en_analisis` | Análisis de impacto guardado |
| `en_analisis` | `en_analisis`, `aprobada`, `rechazada` | Comentario y, para aprobar, líneas base vigentes |
| `aprobada`, `rechazada` | — | Final |

Hasta el análisis, `lineas_afectadas` es una lista vacía e `impacto` tiene textos vacíos y ceros.

## Entregables de fase

| Clave | Completo si |
|---|---|
| `control.valor_ganado` | Se guardó una medición |
| `control.control_cambios` | No hay solicitudes registradas ni en análisis |
| `control.seguimiento_riesgos` | Cada riesgo abierto tiene un seguimiento de los últimos 30 días |
| `control.lecciones_en_curso` | Hay al menos una lección |
