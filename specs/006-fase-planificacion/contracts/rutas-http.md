# Contrato: rutas HTTP de la fase de Planificación (spec 006)

Todas en `routes/web/planificacion.php`, grupo de middleware `interno` (002), prefijo `/proyectos/{proyecto}/planificacion` y nombre `planificacion.`. `{proyecto}` se resuelve por `_id`; los demás parámetros se buscan **dentro** del proyecto.

## Respuestas comunes

| Situación | Respuesta |
|---|---|
| Invitado | 302 a `/login` |
| Gerente de otro proyecto (cualquier ruta) | 404 y entrada `acceso.denegado` en la bitácora (Gates de la 002) |
| Id de un elemento de otro proyecto | 404 |
| Superadmin en una ruta de consulta (GET de listados y resumen) | 200, sin acciones de edición |
| Superadmin en una ruta de gestión (formularios GET y POST/PUT/DELETE) | 403 "Como Superadmin tienes acceso de solo lectura al contenido de los proyectos." y entrada en la bitácora |
| Gerente asignado con impedimento de fase (D-07) en una ruta de gestión | 302 al listado de esa pantalla con el motivo como error (campo `planificacion`) |
| Validación | 302 atrás con los errores en línea y `old()` |

## Rutas

| Método | URI (tras el prefijo) | Nombre | Permiso | Grupo de regla | Resultado |
|---|---|---|---|---|---|
| GET | `/` | `resumen` | ver | — | Resumen: entregables de la fase, estado de la aprobación y accesos |
| GET | `/enfoque` | `enfoque.edit` | ver | plan | Enfoque (formulario si se puede cambiar; si no, lectura con el motivo) |
| PUT | `/enfoque` | `enfoque.update` | gestionar | plan | Guarda; 302 a `enfoque.edit` |
| GET | `/equipo` | `equipo.index` | ver | — | Lista del equipo |
| GET | `/equipo/crear` | `equipo.create` | gestionar | vivo | Formulario |
| POST | `/equipo` | `equipo.store` | gestionar | vivo | 302 a `equipo.index` |
| GET | `/equipo/{miembro}/editar` | `equipo.edit` | gestionar | vivo | Formulario + diálogo de eliminación (si se puede) |
| PUT | `/equipo/{miembro}` | `equipo.update` | gestionar | vivo | 302 a `equipo.index` |
| DELETE | `/equipo/{miembro}` | `equipo.destroy` | gestionar | vivo | 302 a `equipo.index`; si tiene referencias, 302 a la edición con el motivo |
| GET | `/alcance` | `alcance.index` | ver | — | Árbol de la EDT o backlog |
| GET | `/alcance/crear` | `alcance.create` | gestionar | plan | Formulario (`?padre=` propone el padre) |
| POST | `/alcance` | `alcance.store` | gestionar | plan | 302 a `alcance.index` |
| GET | `/alcance/{elemento}/editar` | `alcance.edit` | gestionar | plan | Formulario + diálogo |
| PUT | `/alcance/{elemento}` | `alcance.update` | gestionar | plan | 302 a `alcance.index` |
| DELETE | `/alcance/{elemento}` | `alcance.destroy` | gestionar | plan | 302 a `alcance.index` |
| GET | `/cronograma` | `cronograma.index` | ver | — | Gantt |
| GET | `/cronograma/crear` | `cronograma.create` | gestionar | plan | Formulario |
| POST | `/cronograma` | `cronograma.store` | gestionar | plan | 302 a `cronograma.index` |
| GET | `/cronograma/{actividad}/editar` | `cronograma.edit` | gestionar | plan | Formulario + diálogo |
| PUT | `/cronograma/{actividad}` | `cronograma.update` | gestionar | plan | 302 a `cronograma.index` |
| DELETE | `/cronograma/{actividad}` | `cronograma.destroy` | gestionar | plan | 302 a `cronograma.index` |
| GET | `/presupuesto` | `presupuesto.index` | ver | — | Partidas por categoría y totales |
| GET | `/presupuesto/crear` | `presupuesto.create` | gestionar | plan | Formulario |
| POST | `/presupuesto` | `presupuesto.store` | gestionar | plan | 302 a `presupuesto.index` |
| GET | `/presupuesto/{partida}/editar` | `presupuesto.edit` | gestionar | plan | Formulario + diálogo |
| PUT | `/presupuesto/{partida}` | `presupuesto.update` | gestionar | plan | 302 a `presupuesto.index` |
| DELETE | `/presupuesto/{partida}` | `presupuesto.destroy` | gestionar | plan | 302 a `presupuesto.index` |
| GET | `/raci` | `raci.index` | ver | — | Matriz RACI |
| GET | `/raci/{elemento}/editar` | `raci.edit` | gestionar | vivo | Roles de un elemento de nivel 1 (otro nivel: 404) |
| PUT | `/raci/{elemento}` | `raci.update` | gestionar | vivo | 302 a `raci.index` |
| GET | `/riesgos` | `riesgos.index` | ver | — | Registro por severidad |
| GET | `/riesgos/crear` | `riesgos.create` | gestionar | vivo | Formulario |
| POST | `/riesgos` | `riesgos.store` | gestionar | vivo | 302 a `riesgos.index` |
| GET | `/riesgos/{riesgo}/editar` | `riesgos.edit` | gestionar | vivo | Formulario + diálogo (si no tiene seguimiento) |
| PUT | `/riesgos/{riesgo}` | `riesgos.update` | gestionar | vivo | 302 a `riesgos.index` |
| DELETE | `/riesgos/{riesgo}` | `riesgos.destroy` | gestionar | vivo | 302 a `riesgos.index` |
| GET | `/comunicaciones` | `comunicaciones.index` | ver | — | Plan de comunicaciones |
| GET | `/comunicaciones/crear` | `comunicaciones.create` | gestionar | vivo | Formulario (sin interesados: 302 al listado con el motivo) |
| POST | `/comunicaciones` | `comunicaciones.store` | gestionar | vivo | 302 a `comunicaciones.index` |
| GET | `/comunicaciones/{comunicacion}/editar` | `comunicaciones.edit` | gestionar | vivo | Formulario + diálogo |
| PUT | `/comunicaciones/{comunicacion}` | `comunicaciones.update` | gestionar | vivo | 302 a `comunicaciones.index` |
| DELETE | `/comunicaciones/{comunicacion}` | `comunicaciones.destroy` | gestionar | vivo | 302 a `comunicaciones.index` |
| GET | `/criterios` | `criterios.index` | ver | — | Criterios de calidad y de aceptación |
| GET | `/criterios/{tipo}/crear` | `criterios.create` | gestionar | plan | `tipo` = `calidad` \| `aceptacion` (otro: 404); sin plan: 302 con el motivo |
| POST | `/criterios/{tipo}` | `criterios.store` | gestionar | plan | 302 a `criterios.index` |
| GET | `/criterios/{tipo}/{indice}/editar` | `criterios.edit` | gestionar | plan | Formulario + diálogo (índice inexistente: 404) |
| PUT | `/criterios/{tipo}/{indice}` | `criterios.update` | gestionar | plan | 302 a `criterios.index`; si el criterio cambió en otra pestaña, aviso |
| DELETE | `/criterios/{tipo}/{indice}` | `criterios.destroy` | gestionar | plan | Igual |
| GET | `/aprobacion` | `aprobacion.create` | gestionar | plan | Comprobaciones y confirmación (si alguna falla, sin botón de confirmar) |
| POST | `/aprobacion` | `aprobacion.store` | gestionar | plan | 302 a `resumen` con "Planificación aprobada…"; si falta algo o ya estaba aprobada, 302 a `aprobacion.create` o `resumen` con el motivo |

Total: 50 rutas.

## Campos de los formularios

| Formulario | Campos (`name`) |
|---|---|
| Enfoque | `enfoque` (predictivo\|agil\|hibrido), `justificacion_enfoque` |
| Miembro | `nombre`, `rol`, `correo`, `dedicacion_porcentaje`, `costo_hora` (texto, "45,50"), `fecha_alta`, `fecha_baja` |
| Elemento | `tipo`, `codigo`, `nombre`, `descripcion`, `padre_id`, `orden`, `estimacion_puntos`, `criterios_aceptacion` (una línea por criterio) |
| Actividad | `nombre`, `elemento_alcance_id`, `inicio_planificado`, `fin_planificado`, `es_hito` (si\|no), `valor_planificado` (texto), `responsable_miembro_id`, `orden`, `dependencias[i][actividad_id]`, `dependencias[i][tipo]`, `dependencias[i][desfase_dias]` |
| Partida | `categoria`, `descripcion`, `monto` (texto), `actividad_id`, `es_reserva` (si\|no) |
| RACI | `roles[{miembro_id}]` (R\|A\|C\|I o vacío) |
| Riesgo | `descripcion`, `tipo`, `probabilidad` (1-5), `impacto` (1-5), `estrategia`, `plan_respuesta`, `responsable_miembro_id`, `disparadores` (una línea por disparador) |
| Comunicación | `informacion`, `interesado_ids[]`, `metodo`, `frecuencia`, `formato`, `responsable_miembro_id` |
| Criterio de calidad | `descripcion`, `metrica`, `objetivo` (+ `original` al editar o borrar) |
| Criterio de aceptación | `descripcion` (+ `original`) |
| Aprobación | — (solo la confirmación) |

## Parcial para el detalle del proyecto (docs/contratos.md §8)

`resources/views/planificacion/partes/enlaces-proyecto.blade.php`, recibe `$proyecto`; con `@can('proyecto.ver', $proyecto)` pinta un `x-ui.acceso-rapido` "Planificación" (icono `proyectos`) que lleva a `planificacion.resumen`, con el texto:

- sin plan ni entregables de la fase: "Enfoque, alcance, cronograma, presupuesto, equipo, riesgos y líneas base.";
- en preparación: "{n} de {total} entregables de la Planificación completos.";
- aprobada: "Líneas base aprobadas el {fecha}.".
