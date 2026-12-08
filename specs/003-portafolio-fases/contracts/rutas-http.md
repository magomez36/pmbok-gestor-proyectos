# Contrato HTTP: rutas de la spec 003

Todas las rutas están en `routes/web/portafolio.php`, dentro del grupo de middleware `interno` (spec 002). Respuestas HTML (Blade) en español, construidas solo con el sistema de diseño (D-21). Los formularios usan `POST` con token CSRF (`PUT` con `@method`). Un `{proyecto}` o `{definicion}` inexistente → `404`.

Las denegaciones siguen la matriz de la 002 (D-14 de esta spec): gerente con un proyecto ajeno → `404`; Superadmin que intenta gestionar el contenido → `403` "Como Superadmin tienes acceso de solo lectura al contenido de los proyectos."; gerente que intenta administrar → `403`. Todas quedan en la bitácora como `acceso.denegado`.

Toda pantalla de un proyecto incluye el indicador de progreso en `@section('progreso-ciclo')` ([motor-fases.md](motor-fases.md#indicador-de-progreso)).

## Portafolio

| Método | Ruta | Nombre | Habilidad | Respuesta |
|---|---|---|---|---|
| GET | `/proyectos?buscar=&fase=&gerente=&estado=&page=` | `proyectos.index` | `viewAny` | Superadmin: todos; gerente: solo los suyos (`limitarConsulta`) y sin el filtro de gerente. Tabla paginada (25, por nombre): código, nombre (enlace al detalle), gerente, fase (insignia), estado (insignia), días en la fase, "Entregables obligatorios: N de M".  Filtros combinables que se conservan al paginar; valores no válidos → errores en línea. Estado vacío: sin proyectos (con "Nuevo proyecto" si es Superadmin) o sin resultados ("Quitar filtros"). |
| GET | `/proyectos/crear` | `proyectos.create` | `create` | Formulario: código, nombre, descripción y gerente (selección con los gerentes activos). |
| POST | `/proyectos` | `proyectos.store` | `create` | `302` al detalle con aviso "Proyecto creado en la fase Inicio y asignado a {gerente}." Errores en línea con los datos conservados: "Ya existe un proyecto con el código {código}.", "Elige un gerente de proyecto activo." |
| GET | `/proyectos/{proyecto}` | `proyectos.show` | `view` | Detalle: datos generales (`x-ui.datos`); tarjeta "Fase actual" con los entregables de la fase (nombre, dominios, obligatorio u opcional, estado con fecha y responsable, y botones de los manuales para el gerente); acciones de fase según el rol y el estado (ver [motor-fases.md](motor-fases.md#acciones-en-la-pantalla)); sección "Accesos del proyecto" con las tarjetas que aportan las specs de fase, seguimiento y CMI (punto de extensión, [docs/contratos.md §8](../../../docs/contratos.md#8-accesos-desde-el-detalle-del-proyecto); solo si alguna pinta algo); historial de fases (tabla, de la más reciente a la más antigua). |
| GET | `/proyectos/{proyecto}/editar` | `proyectos.edit` | `administrar` | Formulario: nombre, descripción, gerente y estado (En curso / En pausa). Código solo de lectura. Aviso si el gerente actual está desactivado: sigue en la selección como "{nombre} (desactivado)" y se puede mantener; un gerente nuevo debe estar activo. Proyecto cerrado → `403` "El proyecto está cerrado: ya no admite cambios." |
| PUT | `/proyectos/{proyecto}` | `proyectos.update` | `administrar` | `302` al detalle con aviso "Proyecto actualizado." Registra por separado edición, cambio de gerente y pausa/reanudación. |

## Paso de fase

Todas las rutas de esta sección usan la habilidad `cambiarFase` (`AccesoProyectos::gestionar`): el gerente asignado puede; el Superadmin recibe 403 "Como Superadmin tienes acceso de solo lectura…"; un gerente ajeno, 404.

| Método | Ruta | Nombre | Respuesta |
|---|---|---|---|
| GET | `/proyectos/{proyecto}/fase/avanzar` | `proyectos.fase.avanzar.formulario` | Página "Pasar a {fase siguiente}" (en Cierre, "Cerrar el proyecto": el formulario se envía por GET con `revisar=1` a esta misma ruta, que valida y muestra `x-ui.confirmacion` explicando que el cierre es definitivo; research D-28). Muestra los entregables obligatorios completos y pide la aprobación: `fecha_aprobacion` (fecha, obligatoria, no posterior a hoy), `aprobado_por` (nombre, obligatorio, ≤ 150), `rol_aprobador` (obligatorio, ≤ 150; p. ej. "Sponsor", "Comité de dirección") y `comentario` (obligatorio, ≤ 1000); campo oculto `fase` con la fase actual. Si faltan entregables, redirige al detalle con el error. |
| POST | `/proyectos/{proyecto}/fase/avanzar` | `proyectos.fase.avanzar` | `302` al detalle con aviso "El proyecto pasó a {fase}." o "Proyecto cerrado." Errores en `fase`: "Faltan entregables obligatorios: …", "La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo.", "El proyecto está en pausa: no se puede cambiar de fase.", "El proyecto está cerrado." Errores de campo en línea, conservando lo escrito. |
| GET | `/proyectos/{proyecto}/fase/retroceder` | `proyectos.fase.retroceder.confirmar` | Formulario del motivo; enviado por GET con `revisar=1` a esta misma ruta, valida y muestra la confirmación (`x-ui.confirmacion`, research D-28): explica que el proyecto volverá a {fase anterior}, que los entregables completos no se reabren y que quedará registrado; campo `motivo` (obligatorio, ≤ 1000) y oculto `fase`; el foco inicial en "Cancelar". |
| POST | `/proyectos/{proyecto}/fase/retroceder` | `proyectos.fase.retroceder` | `302` al detalle con aviso "El proyecto volvió a {fase}." Errores en `fase`: "El proyecto está en la primera fase.", la fase cambió, pausa o cierre. |

## Entregables de la fase (modo manual)

| Método | Ruta | Nombre | Habilidad | Respuesta |
|---|---|---|---|---|
| GET | `/proyectos/{proyecto}/entregables/{clave}/completar` | `proyectos.entregables.completar.formulario` | `gestionarEntregables` | Página con el campo `comentario` (research D-29). Si no se puede completar a mano, `302` al detalle con el error en `entregable`. |
| POST | `/proyectos/{proyecto}/entregables/{clave}/completar` | `proyectos.entregables.completar` | `gestionarEntregables` | Campo `comentario` (obligatorio, ≤ 1000). Solo entregables manuales y activos. `302` con aviso "Entregable completado." Clave automática → error "Este entregable se completa automáticamente cuando se cumple: {descripción}." |
| GET | `/proyectos/{proyecto}/entregables/{clave}/reabrir` | `proyectos.entregables.reabrir.formulario` | `gestionarEntregables` | Página con el campo `comentario` (el motivo; research D-29). Si no se puede reabrir, `302` al detalle con el error en `entregable`. |
| POST | `/proyectos/{proyecto}/entregables/{clave}/reabrir` | `proyectos.entregables.reabrir` | `gestionarEntregables` | Campo `comentario` (motivo, obligatorio). `302` con aviso "Entregable reabierto." |

## Configuración de entregables por fase (solo Superadmin; `DefinicionEntregablePolicy`)

| Método | Ruta | Nombre | Habilidad | Respuesta |
|---|---|---|---|---|
| GET | `/configuracion/entregables` | `entregables.index` | `viewAny` | Una tabla por fase, en orden: nombre, dominios, obligatorio, activo, modo ("Automático (spec 004)" o "Manual") y "Editar". Botón "Nuevo entregable". |
| GET | `/configuracion/entregables/crear?fase=` | `entregables.create` | `create` | Formulario: fase, nombre, descripción, dominios (casillas, al menos uno), obligatorio, orden. Se crea en modo manual y activo. |
| POST | `/configuracion/entregables` | `entregables.store` | `create` | `302` al índice con aviso "Entregable creado en la fase {fase}." |
| GET | `/configuracion/entregables/{definicion}/editar` | `entregables.edit` | `update` | Formulario: nombre, descripción, dominios, obligatorio, activo y orden. Fase y modo solo de lectura. |
| PUT | `/configuracion/entregables/{definicion}` | `entregables.update` | `update` | `302` al índice con aviso "Entregable actualizado." |

No hay ruta para borrar definiciones (FR-014).

## Pantalla de inicio (ruta `inicio` de la 002, contenido nuevo)

- **Superadmin**: la tarjeta "Portafolio" enlaza a `proyectos.index` y "Entregables por fase" a `entregables.index`; la sección "Portafolio de proyectos" muestra el número de proyectos por fase (`x-ui.indicadores`) y los 5 cambios de fase más recientes (proyecto, fase actual, gerente y desde cuándo, enlace al detalle), o un estado vacío con "Nuevo proyecto". El cuadro de mando sigue como estado vacío (spec 005).
- **Gerente**: "Mis proyectos" lista sus proyectos (código, nombre, fase y qué falta) con enlace a cada uno, o el estado vacío de la 002. "Mi cuadro de mando" sigue como estado vacío.

## Menú (layout)

- Superadmin: "Portafolio" (`proyectos.index`) y "Entregables por fase" (`entregables.index`), además de los de la 002.
- Gerente: "Mis proyectos" (`proyectos.index`).
