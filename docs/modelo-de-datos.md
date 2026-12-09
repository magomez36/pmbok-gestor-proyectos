# Modelo de datos de MongoDB

Resumen del modelo de documentos de toda la aplicación (spec 012, `prompt.md` §6 y §9.2). Los campos de cada colección, sus tipos y sus reglas están en el [`data-model.md` de la spec 003](../specs/003-portafolio-fases/data-model.md) (contratos del dominio) y en el [de la spec 002](../specs/002-usuarios-roles/data-model.md) (usuarios y bitácora); cada spec de fase documenta además cómo usa sus colecciones. Los índices se crean con migraciones en `database/migrations/`.

## Convenciones

| Convención | Regla |
|---|---|
| Colección | En español, en plural y en `snake_case` (`lineas_base`), con su modelo `App\Models\<Singular>` |
| Referencia | Cadena con el `_id` hexadecimal del documento referenciado (`proyecto_id`, `miembro_id`…) |
| Dinero | Entero en centavos de USD, sufijo `_centavos`: nunca decimales en coma flotante |
| Fechas | Se guardan en UTC; los días como fecha a medianoche y los momentos con sufijo `_en`. Se muestran en la zona de `APP_DISPLAY_TIMEZONE` |
| Persona dentro de un documento | Instantánea `{id, nombre}`, que sigue siendo legible si el usuario cambia |
| Enumeraciones y catálogos | Se guarda el valor del enum (`App\Models\Enums\*`) o la `clave` del valor de catálogo |
| Transacciones | MongoDB corre como réplica de un nodo: cada cambio y su entrada en la bitácora van en la misma transacción |

## Qué se embebe y qué se referencia

Se **embebe** lo que está acotado, se lee siempre con su documento padre y lo escribe el mismo responsable. Se **referencia** (colección propia con `proyecto_id`) lo que crece con el uso, se lista o filtra por sí mismo, lo escribe otra spec o se relaciona con varias entidades. Una **línea base** se embebe entera como instantánea aunque copie datos, porque su valor es no cambiar.

## Mapa de colecciones

```mermaid
erDiagram
    USERS ||--o{ PROYECTOS : "gerente_id"
    USERS ||--o{ AUDITORIA : "actor_id"
    PROYECTOS ||--o{ AUDITORIA : "proyecto_id"
    PROYECTOS ||--o{ ENTREGABLES_PROYECTO : "proyecto_id"
    DEFINICIONES_ENTREGABLES ||--o{ ENTREGABLES_PROYECTO : "clave"
    PROYECTOS ||--o| ACTAS_CONSTITUCION : "proyecto_id"
    PROYECTOS ||--o| PLANES_PROYECTO : "proyecto_id"
    PROYECTOS ||--o| INFORMES_CIERRE : "proyecto_id"
    PROYECTOS ||--o{ INTERESADOS : "proyecto_id"
    PROYECTOS ||--o{ MIEMBROS_EQUIPO : "proyecto_id"
    PROYECTOS ||--o{ ELEMENTOS_ALCANCE : "proyecto_id"
    ELEMENTOS_ALCANCE ||--o{ ELEMENTOS_ALCANCE : "padre_id"
    PROYECTOS ||--o{ ACTIVIDADES : "proyecto_id"
    ELEMENTOS_ALCANCE ||--o{ ACTIVIDADES : "elemento_alcance_id"
    PROYECTOS ||--o{ PARTIDAS_PRESUPUESTO : "proyecto_id"
    ELEMENTOS_ALCANCE ||--o{ ASIGNACIONES_RACI : "elemento_alcance_id"
    MIEMBROS_EQUIPO ||--o{ ASIGNACIONES_RACI : "miembro_id"
    PROYECTOS ||--o{ RIESGOS : "proyecto_id"
    PROYECTOS ||--o{ COMUNICACIONES : "proyecto_id"
    INTERESADOS }o--o{ COMUNICACIONES : "interesado_ids"
    PROYECTOS ||--o{ LINEAS_BASE : "proyecto_id"
    SOLICITUDES_CAMBIO ||--o{ LINEAS_BASE : "solicitud_cambio_id"
    PROYECTOS ||--o{ TAREAS : "proyecto_id"
    ACTIVIDADES ||--o{ TAREAS : "actividad_id"
    TAREAS ||--o{ REGISTROS_HORAS : "tarea_id"
    MIEMBROS_EQUIPO ||--o{ REGISTROS_HORAS : "miembro_id"
    PROYECTOS ||--o{ COSTOS_REALES : "proyecto_id"
    PROYECTOS ||--o{ INCIDENTES : "proyecto_id"
    PROYECTOS ||--o{ ENTREGABLES_PRODUCTO : "proyecto_id"
    PROYECTOS ||--o{ SOLICITUDES_CAMBIO : "proyecto_id"
    PROYECTOS ||--o{ LECCIONES_APRENDIDAS : "proyecto_id"
    PROYECTOS ||--o{ MEDICIONES_KPI : "proyecto_id"
    INDICADORES_KPI ||--o{ MEDICIONES_KPI : "indicador"
```

## Colecciones

| Colección | Specs | Embebe | Referencia | Índices |
|---|---|---|---|---|
| `users` | 002 | — | — | `email` único; `rol` + `activo` |
| `password_reset_tokens` | 002 | — | Usuario (por correo) | `email`; caducidad a la hora (TTL) |
| `auditoria` | 002 → todas | Actor (instantánea), cambios anterior y nuevo | Usuario, proyecto y elemento auditado | Por fecha; actor, acción, tipo, elemento y proyecto con la fecha |
| `proyectos` | 003 → todas | Historial de fases con su aprobación | Gerente | `codigo` único; nombre; gerente, fase y estado con el nombre; cambios de fase recientes |
| `definiciones_entregables` | 003 → 004-009 | Dominios de desempeño | — | `clave` única; fase + orden |
| `entregables_proyecto` | 003 → 004-009 | Quién lo completó o reabrió | Proyecto; definición por `clave` | `proyecto_id` + `clave` único; proyecto + fase + completado |
| `catalogos` | 003, 010 | Valores | — | `tipo` único |
| `indicadores_kpi` | 003, 005, 010 | Meta y umbrales | — | `clave` única; perspectiva + orden |
| `mediciones_kpi` | 005, 008, 010 | — | Proyecto; indicador por `clave` | proyecto + indicador + fecha de corte, único |
| `actas_constitucion` | 004 | Sponsor, supuestos, restricciones, aprobación | Proyecto (1:1) | `proyecto_id` único |
| `interesados` | 004, 006 | — | Proyecto | proyecto + nombre |
| `planes_proyecto` | 006 | Criterios de calidad y de aceptación | Proyecto (1:1) | `proyecto_id` único |
| `miembros_equipo` | 006, 007, 010 | Capacitaciones | Proyecto | proyecto + nombre |
| `elementos_alcance` | 006, 007 | Criterios de aceptación | Proyecto; padre (árbol EDT o backlog) | proyecto + padre + orden |
| `actividades` | 006, 007, 008 | Dependencias | Proyecto; elemento; responsable | proyecto + inicio; hitos por fecha de fin |
| `partidas_presupuesto` | 006, 008 | — | Proyecto; actividad | proyecto + categoría |
| `asignaciones_raci` | 006 | — | Proyecto; elemento; miembro | proyecto + elemento + miembro, único |
| `riesgos` | 006, 008, 010 | Disparadores y seguimientos | Proyecto; responsable | código único por proyecto; proyecto + estado + severidad |
| `comunicaciones` | 006 | — | Proyecto; interesados | proyecto |
| `lineas_base` | 006, 008, 009 | **Instantánea** del alcance, cronograma o costo | Proyecto; solicitud de cambio | proyecto + tipo + versión, único; vigente por tipo |
| `tareas` | 007, 008 | — | Proyecto; actividad; elemento; responsable | tablero (proyecto + estado + orden); por actividad |
| `registros_horas` | 007, 008 | Costo calculado al registrar | Proyecto; tarea; miembro | proyecto + fecha; proyecto + tarea |
| `costos_reales` | 007, 008 | — | Proyecto; tarea; partida | proyecto + fecha |
| `incidentes` | 007, 010 | — | Proyecto; tarea; responsable | código único por proyecto; proyecto + estado + prioridad |
| `entregables_producto` | 007, 009, 010 | Historial de presentaciones al cliente | Proyecto; elemento de alcance | proyecto + estado |
| `solicitudes_cambio` | 008, 009, 010 | Análisis de impacto y decisión | Proyecto; líneas base generadas | código único por proyecto; proyecto + estado |
| `lecciones_aprendidas` | 008, 009, 010 | Autor (instantánea) | Proyecto | proyecto + fase |
| `informes_cierre` | 009 | Comparación con las líneas base y aprobación | Proyecto (1:1) | `proyecto_id` único |

## Reglas de los índices

- Toda consulta de una pantalla de proyecto se hace dentro del proyecto: los índices empiezan por `proyecto_id`, siguen con el campo de filtro y terminan con el de orden (igualdad → orden → rango).
- Las relaciones 1:1 llevan un índice único en `proyecto_id`, que impide un segundo documento por proyecto.
- Los códigos visibles (`R-01`, `INC-01`, `SC-01`) son únicos dentro de su proyecto.
- No hay índices "por si acaso": cada uno responde a una consulta descrita en la spec que usa la colección. Se crean en `2026_12_05_000001_crear_indices_de_acceso.php`, `2026_12_06_000001_crear_indices_de_portafolio.php` y `2026_12_06_000002_crear_indices_de_contratos.php`; `2026_12_06_000003_sembrar_catalogo_inicial.php` siembra los 22 entregables, los 14 indicadores y los 4 catálogos.
