# Contrato: rutas HTTP de la fase de Ejecución (spec 007)

Todas en `routes/web/ejecucion.php`, grupo `interno`, prefijo `/proyectos/{proyecto}/ejecucion` y nombre `ejecucion.`. Los parámetros hijos se buscan dentro del proyecto (otro proyecto → 404).

## Respuestas comunes

| Situación | Respuesta |
|---|---|
| Invitado | 302 a `/iniciar-sesion` |
| Gerente de otro proyecto | 404 y `acceso.denegado` en la bitácora |
| Superadmin en una consulta | 200, sin acciones |
| Superadmin en una gestión (formularios GET y POST/PUT/PATCH/DELETE) | 403 con el mensaje de solo lectura y bitácora |
| Gerente asignado con impedimento de fase (D-01) | 302 a la pantalla de la lista con el motivo (campo `ejecucion`) |
| Hito que no es un hito o registro de otro proyecto | 404 |

## Rutas

| Método | URI | Nombre | Permiso | Grupo |
|---|---|---|---|---|
| GET | `/` | `resumen` | ver | — |
| GET | `/tareas` | `tareas.index` (tablero) | ver | — |
| GET | `/tareas/crear` | `tareas.create` | gestionar | trabajo |
| POST | `/tareas` | `tareas.store` | gestionar | trabajo |
| POST | `/tareas/desde-cronograma` | `tareas.generar` | gestionar | trabajo |
| GET | `/tareas/{tarea}/editar` | `tareas.edit` | gestionar | trabajo |
| PUT | `/tareas/{tarea}` | `tareas.update` | gestionar | trabajo |
| PATCH | `/tareas/{tarea}/estado` | `tareas.mover` | gestionar | trabajo |
| DELETE | `/tareas/{tarea}` | `tareas.destroy` | gestionar | trabajo |
| GET | `/hitos` | `hitos.index` (avance e hitos) | ver | — |
| GET | `/hitos/{actividad}/editar` | `hitos.edit` | gestionar | trabajo |
| PUT | `/hitos/{actividad}` | `hitos.update` | gestionar | trabajo |
| GET | `/trabajo` | `trabajo.index` (horas y costos) | ver | — |
| GET | `/horas/crear` | `horas.create` | gestionar | trabajo |
| POST | `/horas` | `horas.store` | gestionar | trabajo |
| GET | `/horas/{registro}/editar` | `horas.edit` | gestionar | trabajo |
| PUT | `/horas/{registro}` | `horas.update` | gestionar | trabajo |
| DELETE | `/horas/{registro}` | `horas.destroy` | gestionar | trabajo |
| GET | `/costos/crear` | `costos.create` | gestionar | trabajo |
| POST | `/costos` | `costos.store` | gestionar | trabajo |
| GET | `/costos/{costo}/editar` | `costos.edit` | gestionar | trabajo |
| PUT | `/costos/{costo}` | `costos.update` | gestionar | trabajo |
| DELETE | `/costos/{costo}` | `costos.destroy` | gestionar | trabajo |
| GET | `/incidentes` | `incidentes.index` | ver | — |
| GET | `/incidentes/crear` | `incidentes.create` | gestionar | entrega |
| POST | `/incidentes` | `incidentes.store` | gestionar | entrega |
| GET | `/incidentes/{incidente}/editar` | `incidentes.edit` | gestionar | entrega |
| PUT | `/incidentes/{incidente}` | `incidentes.update` | gestionar | entrega |
| PATCH | `/incidentes/{incidente}/estado` | `incidentes.estado` | gestionar | entrega |
| GET | `/entregables` | `entregables.index` | ver | — |
| GET | `/entregables/crear` | `entregables.create` | gestionar | entrega |
| POST | `/entregables` | `entregables.store` | gestionar | entrega |
| GET | `/entregables/{entregable}/editar` | `entregables.edit` | gestionar | entrega |
| PUT | `/entregables/{entregable}` | `entregables.update` | gestionar | entrega |
| DELETE | `/entregables/{entregable}` | `entregables.destroy` | gestionar | entrega |
| POST | `/entregables/{entregable}/presentacion` | `entregables.presentar` | gestionar | entrega |
| GET | `/entregables/{entregable}/decision` | `entregables.decision.create` | gestionar | entrega |
| POST | `/entregables/{entregable}/decision` | `entregables.decision.store` | gestionar | entrega |

Total: 38 rutas (la ruta `hitos.edit` se añadió en la implementación: research D-19).

## Campos de los formularios

| Formulario | Campos |
|---|---|
| Tarea | `titulo`, `descripcion`, `actividad_id`, `elemento_alcance_id`, `responsable_miembro_id`, `inicio_planificado`, `fin_planificado`, `porcentaje_avance`, `estado` (el orden en la columna lo pone el sistema: research D-20) |
| Mover tarea | `estado` |
| Hito | `cumplido` (si\|no), `fecha` |
| Horas | `tarea_id`, `miembro_id`, `fecha`, `horas` ("2,5"), `descripcion` |
| Costo | `fecha`, `concepto`, `tipo`, `monto` ("1.500,00"), `tarea_id`, `partida_id` |
| Incidente | `titulo`, `descripcion`, `prioridad`, `responsable_miembro_id`, `tarea_id`, `reportado_por_cliente` (si\|no) |
| Estado del incidente | `estado`, `resolucion` |
| Entregable | `nombre`, `descripcion`, `elemento_alcance_id` |
| Decisión | `resultado` (aceptado\|rechazado), `decidido_por`, `motivo` |

## Parcial del detalle del proyecto (docs/contratos.md §8)

`resources/views/ejecucion/partes/enlaces-proyecto.blade.php`: con `@can('proyecto.ver')`, una tarjeta "Ejecución" que lleva a `ejecucion.resumen`: "Tareas, horas, costos, incidentes y entregables al cliente." si no hay nada; si no, "{n} de {total} entregables de la Ejecución completos."
