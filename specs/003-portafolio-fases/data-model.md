# Modelo de datos: Portafolio, motor de fases y contratos del dominio (spec 003)

Modelo de documentos de MongoDB de la 003 (`prompt.md` §6, constitución, principio VII). Para cada entidad: colección, modelo, campos, **qué se embebe y qué se referencia, con su justificación**, e índices. Las decisiones generales están en [research.md](research.md) (D-07 a D-12, D-15, D-22 y D-23).

Las colecciones de la 002 (`users`, `auditoria`, `password_reset_tokens`) no cambian.

## Convenciones

| Convención | Regla | Decisión |
|---|---|---|
| Colección | En español, en plural y en `snake_case` (`lineas_base`) | D-15 |
| Modelo | `App\Models\<Singular>` (`LineaBase`), conexión `mongodb`, `$fillable` explícito, `HasFactory` | D-15 |
| Clave ajena | Cadena con el `_id` hexadecimal del documento referenciado (`proyecto_id`, `miembro_id`…) | D-07 |
| Dinero | Entero en centavos de USD, sufijo `_centavos` | D-08 |
| Día del calendario | Cast `immutable_date` (medianoche UTC, sin conversión de zona) | D-09 |
| Momento | Sufijo `_en`, cast `immutable_datetime`, UTC; se muestra con `x-ui.fecha` | D-09 |
| Fechas dentro de subdocumentos | Cadena ISO: `AAAA-MM-DD` para días y `AAAA-MM-DDTHH:MM:SSZ` (UTC) para momentos. Los casts de Eloquent no llegan a los subdocumentos | D-09 |
| Persona en un subdocumento | Instantánea `{id, nombre}` del usuario (como el actor de la bitácora): sigue siendo legible si el usuario cambia | D-10 |
| Enumeraciones | `App\Models\Enums\*`, enums respaldados por cadena; se guarda el `value` | D-06 |
| Valores de catálogo | Se guarda la `clave` del valor (p. ej. `tecnico`) de la colección `catalogos` | D-22 |
| Pertenencia a un proyecto | Trait `App\Models\Concerns\PerteneceAProyecto`: relación `proyecto()` e implementación de `AsignadoAGerente` (delega en el proyecto) | D-15 |
| Timestamps | `created_at` y `updated_at` (`immutable_datetime`) salvo que se indique | — |

### Criterio para embeber o referenciar

Se **embebe** cuando los datos están **acotados** (no crecen sin límite), se **leen siempre con el documento padre**, **los escribe el mismo responsable** y no se consultan por separado. Se **referencia** (colección propia con `proyecto_id`) cuando crecen con el uso, se listan, filtran o paginan por sí mismos, los escribe otra spec o se relacionan con varias entidades. Una **instantánea** inmutable (línea base) se embebe aunque copie datos, porque su valor es justamente no cambiar.

## Mapa de entidades

```mermaid
erDiagram
    USERS ||--o{ PROYECTOS : "gerente_id"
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

## Resumen: qué se embebe y qué se referencia

| Entidad (colección) | Spec que la usa | Embebe | Referencia | Justificación |
|---|---|---|---|---|
| Proyecto (`proyectos`) | 003 → todas | Solicitud pendiente; historial de fases | Gerente (`users`) | Historial acotado, de un solo escritor (el motor) y siempre leído con el proyecto; la solicitud embebida permite resolverla con una actualización condicional atómica (FR-022). El gerente es un usuario con vida propia (D-10) |
| Definición de entregable (`definiciones_entregables`) | 003 → 004-009 | Dominios | — | Catálogo global configurable por el Superadmin; los proyectos la referencian por `clave` estable (D-12) |
| Estado de un entregable (`entregables_proyecto`) | 003 → 004-009 | Quién lo completó o reabrió; referencia al documento que lo prueba | Proyecto; definición (por `clave`) | Lo escriben seis specs: documentos pequeños e independientes, sin competir por el documento del proyecto (D-11) |
| Catálogo de valores (`catalogos`) | 003 → 006-010 | Valores | — | Pocos valores por catálogo, siempre leídos juntos (D-22) |
| Indicador (`indicadores_kpi`) | 005, 010 | Meta y umbrales | — | Catálogo global; la 010 lo hace configurable (D-05) |
| Medición de indicador (`mediciones_kpi`) | 005, 008, 010 | — | Proyecto; indicador (por `clave`) | Serie temporal que crece con cada corte; se consulta por proyecto, indicador y rango de fechas (tendencias) |
| Acta de constitución (`actas_constitucion`) | 004 | Sponsor, supuestos, restricciones, aprobación | Proyecto (1:1) | Partes acotadas que siempre se editan con el acta. Colección propia (no embebida en el proyecto) porque la escribe la 004 y se audita aparte |
| Interesado (`interesados`) | 004, 006 | — | Proyecto | Lista que crece, se filtra y pagina (matriz de poder e interés) y a la que se refieren las comunicaciones |
| Plan del proyecto (`planes_proyecto`) | 006 | Criterios de calidad y de aceptación | Proyecto (1:1) | Pocos criterios, siempre editados con el plan |
| Miembro del equipo (`miembros_equipo`) | 006, 007, 010 | Capacitaciones | Proyecto | Al miembro lo referencian RACI, tareas, horas y riesgos; sus capacitaciones son pocas y solo se leen con él |
| Elemento de alcance (`elementos_alcance`) | 006, 007 | Criterios de aceptación | Proyecto; padre (`padre_id`) | Árbol WBS o backlog de tamaño variable, editado elemento a elemento; árbol con referencia al padre |
| Actividad (`actividades`) | 006, 007, 008 | Dependencias | Proyecto; elemento de alcance; responsable | Pocas dependencias por actividad y siempre leídas con ella (Gantt); las actividades se consultan por rango de fechas |
| Partida de presupuesto (`partidas_presupuesto`) | 006, 008 | — | Proyecto; actividad | Partidas editadas una a una y sumadas por categoría |
| Asignación RACI (`asignaciones_raci`) | 006 | — | Proyecto; elemento; miembro | Relación muchos a muchos entre elementos y miembros |
| Riesgo (`riesgos`) | 006, 008, 010 | Disparadores; seguimientos | Proyecto; responsable | Seguimientos acotados y leídos con el riesgo; el riesgo se filtra por estado y severidad (KPI de riesgos altos abiertos) |
| Comunicación (`comunicaciones`) | 006 | — | Proyecto; interesados (`interesado_ids`) | Entradas del plan editadas una a una; la audiencia son interesados que ya existen |
| Línea base (`lineas_base`) | 006, 008, 009 | **Instantánea completa** del alcance, cronograma o costo | Proyecto; solicitud de cambio | Una versión aprobada no debe cambiar cuando cambian las actividades o partidas vivas: se copia. Cada versión es un documento (historial completo) |
| Tarea (`tareas`) | 007, 008 | — | Proyecto; actividad; elemento; responsable | Tablero Kanban: muchas tareas que se mueven y filtran por estado |
| Registro de horas (`registros_horas`) | 007, 008 | Costo calculado al registrar | Proyecto; tarea; miembro | Crece cada día; se agrega por fecha para el costo real (AC) |
| Costo real (`costos_reales`) | 007, 008 | — | Proyecto; tarea; partida | Crece con el uso; se agrega por fecha |
| Incidente (`incidentes`) | 007, 010 | — | Proyecto; tarea; responsable | Se filtra por estado y prioridad (KPI de incidentes del cliente) |
| Entregable al cliente (`entregables_producto`) | 007, 009, 010 | Historial de presentaciones | Proyecto; elemento de alcance | Pocas presentaciones por entregable, leídas con él (aceptación y rechazos con motivo) |
| Solicitud de cambio (`solicitudes_cambio`) | 008, 009, 010 | Análisis de impacto; decisión | Proyecto; líneas base generadas | El impacto y la decisión son parte de la solicitud; las líneas base nuevas son documentos propios |
| Lección aprendida (`lecciones_aprendidas`) | 008, 009, 010 | Autor (instantánea) | Proyecto | Se consultan también entre proyectos (009: "disponibles para otros proyectos"), con búsqueda de texto |
| Informe de cierre (`informes_cierre`) | 009 | Comparación con las líneas base; aprobación | Proyecto (1:1) | Documento único que se lee entero |

## Portafolio y motor de fases (los usa esta spec)

### Colección `proyectos` (modelo `App\Models\Proyecto`)

Implementa `AsignadoAGerente` (devuelve `gerente_id`).

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | — |
| `codigo` | string | Único; mayúsculas, sin espacios alrededor; `^[A-Z0-9-]{3,20}$`; no cambia tras el alta (FR-001, FR-003) |
| `nombre` | string | Obligatorio, ≤ 150 |
| `descripcion` | string\|null | ≤ 2000 |
| `gerente_id` | string | `_id` de un usuario con rol Administrador activo al asignarlo |
| `estado` | `EstadoProyecto` | `en_curso` \| `en_pausa` \| `cerrado` (D-03) |
| `fase` | `Fase` | `inicio` \| `planificacion` \| `ejecucion` \| `seguimiento_control` \| `cierre` |
| `fase_iniciada_en` | datetime | Momento de entrada en la fase actual ("días en la fase", spec 005) |
| `solicitud_pendiente` | subdocumento\|null | Ver abajo; como mucho una (FR-016) |
| `transiciones` | list<subdocumento> | Historial de solo añadir, en orden cronológico (FR-021) |
| `cerrado_en` | datetime\|null | Al aprobar el paso de la fase de Cierre |
| `created_at`, `updated_at` | datetime | — |

**`solicitud_pendiente`** (embebido): `{id: string (ULID), tipo: 'avance'|'cierre', desde: Fase, hacia: Fase|null, solicitada_por: {id, nombre}, solicitada_en: ISO, comentario: string}`.

**`transiciones[]`** (embebido, inmutable):

| Campo | Tipo | Notas |
|---|---|---|
| `id` | string (ULID) | El de la solicitud, o uno nuevo en un retroceso |
| `tipo` | `TipoTransicion` | `avance` \| `retroceso` \| `cierre` |
| `resultado` | `ResultadoTransicion` | `aprobada` \| `rechazada` (un retroceso siempre es `aprobada`) |
| `desde`, `hacia` | Fase, Fase\|null | `hacia` es `null` en el cierre |
| `solicitada_por`, `solicitada_en`, `comentario_solicitud` | {id, nombre}, ISO, string | En un retroceso, los de quien lo registra |
| `resuelta_por`, `resuelta_en`, `comentario_resolucion` | {id, nombre}, ISO, string | El responsable, la fecha y el comentario de la aprobación (FR-017) o el motivo del rechazo o del retroceso |
| `entregables_completos` | list<string> | Claves de los entregables obligatorios completos al aprobar (D-12); vacío en rechazos y retrocesos |

**Relaciones:** `gerente()` (belongsTo `User`), y `hasMany`/`hasOne` con cada entidad de los contratos (`acta()`, `interesados()`, `plan()`, `miembros()`, `elementosAlcance()`, `actividades()`, `partidas()`, `asignacionesRaci()`, `riesgos()`, `comunicaciones()`, `lineasBase()`, `tareas()`, `registrosHoras()`, `costos()`, `incidentes()`, `entregablesProducto()`, `solicitudesCambio()`, `lecciones()`, `informeCierre()`, `mediciones()`, `entregables()` (estado de los entregables de fase)).

**Transiciones de estado:**

```text
fase:    inicio → planificacion → ejecucion → seguimiento_control → cierre
           ↑______________↓ (retroceso: una fase, solo PMO, con motivo)

estado:  en_curso ⇄ en_pausa        (Superadmin, edición)
         en_curso → cerrado         (aprobación del paso de la fase de Cierre; final)
```

| Operación | Requisitos previos | Efecto |
|---|---|---|
| Solicitar paso (gerente) | `en_curso`; sin `solicitud_pendiente`; obligatorios activos de la fase completos | Se guarda `solicitud_pendiente` |
| Aprobar (PMO) | `solicitud_pendiente.id` igual al del formulario; `en_curso`; obligatorios completos | Se añade la transición `aprobada`; `fase` = siguiente y `fase_iniciada_en` = ahora (o `estado` = `cerrado` y `cerrado_en` = ahora si era el cierre); `solicitud_pendiente` = null |
| Rechazar (PMO) | `solicitud_pendiente.id` igual al del formulario | Se añade la transición `rechazada`; `solicitud_pendiente` = null |
| Retroceder (PMO) | `en_curso`; sin solicitud; la fase no es `inicio` | Se añade la transición `retroceso`; `fase` = anterior; `fase_iniciada_en` = ahora |

**Índices:**

| Nombre | Claves | Para qué |
|---|---|---|
| `proyectos_codigo_unique` | `{codigo: 1}` único | FR-001 |
| `proyectos_nombre` | `{nombre: 1}` | Listado del Superadmin ordenado por nombre |
| `proyectos_gerente` | `{gerente_id: 1, nombre: 1}` | Listado del gerente (`limitarConsulta`) y filtro por gerente |
| `proyectos_fase` | `{fase: 1, nombre: 1}` | Filtro por fase y conteo por fase en la portada |
| `proyectos_estado` | `{estado: 1, nombre: 1}` | Filtro por estado |
| `proyectos_solicitud` | `{'solicitud_pendiente.solicitada_en': 1}` disperso | Solicitudes pendientes en la portada de la PMO |

### Colección `definiciones_entregables` (modelo `DefinicionEntregable`)

| Campo | Tipo | Reglas |
|---|---|---|
| `clave` | string | Única y estable. Catálogo inicial: `<area>.<nombre>`; las del Superadmin: `personalizado.<ulid>` |
| `fase` | `Fase` | — |
| `nombre` | string | ≤ 150 |
| `descripcion` | string | ≤ 1000; en las automáticas explica qué lo cumple |
| `dominios` | list<`DominioDesempeno`> | Al menos uno (FR-012, R-3.2) |
| `obligatorio` | bool | — |
| `activo` | bool | Los inactivos no cuentan ni se muestran en los proyectos |
| `modo` | `ModoCumplimiento` | `automatico` \| `manual` (D-04); no cambia |
| `spec` | string\|null | Spec que lo cumple en modo automático (`'004'`…) |
| `orden` | int | Orden dentro de la fase |

Índices: `definiciones_clave_unique` `{clave: 1}` único; `definiciones_fase` `{fase: 1, orden: 1}`.

**Catálogo inicial** (`CatalogoInicial`, modo `automatico`, todos activos):

| Clave | Fase | Nombre | Dominios | Obligatorio | Spec |
|---|---|---|---|---|---|
| `inicio.acta_constitucion` | Inicio | Acta de constitución aprobada por el sponsor | Enfoque de desarrollo y ciclo de vida, Interesados | Sí | 004 |
| `inicio.registro_interesados` | Inicio | Registro de interesados con su poder e interés | Interesados | Sí | 004 |
| `planificacion.enfoque_desarrollo` | Planificación | Enfoque de desarrollo elegido | Enfoque de desarrollo y ciclo de vida | Sí | 006 |
| `planificacion.alcance` | Planificación | Alcance desglosado (EDT/WBS o backlog) | Planificación | Sí | 006 |
| `planificacion.cronograma` | Planificación | Cronograma con hitos | Planificación | Sí | 006 |
| `planificacion.presupuesto` | Planificación | Presupuesto por partidas | Planificación, Medición | Sí | 006 |
| `planificacion.matriz_raci` | Planificación | Matriz de roles (RACI) | Equipo | Sí | 006 |
| `planificacion.registro_riesgos` | Planificación | Registro de riesgos con respuesta y responsable | Incertidumbre | Sí | 006 |
| `planificacion.plan_comunicaciones` | Planificación | Plan de comunicaciones | Interesados, Planificación | Sí | 006 |
| `planificacion.criterios_calidad` | Planificación | Criterios de calidad y de aceptación | Entrega, Planificación | Sí | 006 |
| `planificacion.lineas_base` | Planificación | Líneas base de alcance, cronograma y costo aprobadas | Planificación, Medición | Sí | 006 |
| `ejecucion.tareas` | Ejecución | Tareas con responsable, estado y avance | Trabajo del proyecto, Equipo | Sí | 007 |
| `ejecucion.registro_trabajo` | Ejecución | Horas y costos reales registrados | Trabajo del proyecto, Medición | Sí | 007 |
| `ejecucion.registro_incidentes` | Ejecución | Registro de incidentes | Trabajo del proyecto | No | 007 |
| `ejecucion.entregas_cliente` | Ejecución | Entregables presentados al cliente | Entrega | Sí | 007 |
| `control.valor_ganado` | Seguimiento y control | Medición del valor ganado con fecha de corte | Medición | Sí | 008 |
| `control.control_cambios` | Seguimiento y control | Solicitudes de cambio resueltas | Medición, Incertidumbre | Sí | 008 |
| `control.seguimiento_riesgos` | Seguimiento y control | Seguimiento de riesgos actualizado | Incertidumbre | Sí | 008 |
| `control.lecciones_en_curso` | Seguimiento y control | Lecciones aprendidas en curso | Equipo, Medición | No | 008 |
| `cierre.aceptacion_entregables` | Cierre | Aceptación formal de todos los entregables | Entrega | Sí | 009 |
| `cierre.informe_final` | Cierre | Informe final frente a las líneas base | Medición, Entrega | Sí | 009 |
| `cierre.lecciones_aprendidas` | Cierre | Lecciones aprendidas consolidadas | Medición | Sí | 009 |

Las specs dueñas pueden ajustar nombres, obligatoriedad o añadir claves con un PR de contrato (nueva migración de datos).

### Colección `entregables_proyecto` (modelo `EntregableProyecto`)

| Campo | Tipo | Notas |
|---|---|---|
| `proyecto_id` | string | — |
| `clave` | string | De `definiciones_entregables` |
| `fase` | `Fase` | Copia de la fase de la definición (filtrar sin unir) |
| `completado` | bool | Sin documento = pendiente |
| `completado_en`, `completado_por`, `comentario` | datetime\|null, {id, nombre}\|null, string\|null | En el modo automático, `completado_por` es quien hizo la acción que lo cumplió |
| `referencia` | {tipo, id, descripcion}\|null | Documento que lo prueba (p. ej. `{tipo: 'Acta de constitución', id: …}`) |
| `reabierto_en`, `reabierto_por`, `motivo_reapertura` | datetime\|null, {id, nombre}\|null, string\|null | Última reapertura |

Índices: `entregables_proyecto_clave_unique` `{proyecto_id: 1, clave: 1}` único; `entregables_proyecto_fase` `{proyecto_id: 1, fase: 1, completado: 1}`.

### Colección `catalogos` (modelo `Catalogo`)

`{tipo: string único, nombre: string, valores: list<{clave, nombre, activo}>}`. Índice `catalogos_tipo_unique`. Valores iniciales:

| `tipo` | Valores |
|---|---|
| `tipos_riesgo` | `tecnico` Técnico · `externo` Externo · `organizacional` Organizacional · `gestion` De gestión del proyecto |
| `categorias_presupuesto` | `personal` Personal · `equipos` Equipos y hardware · `software` Software y licencias · `servicios` Servicios externos · `capacitacion` Capacitación · `contingencia` Reserva de contingencia · `otros` Otros |
| `tipos_costo` | `material` Material · `servicio` Servicio · `licencia` Licencia · `viaje` Viajes · `otro` Otro |
| `categorias_leccion` | `tecnica` Técnica · `gestion` Gestión · `equipo` Equipo · `interesados` Interesados · `calidad` Calidad |

### Colección `indicadores_kpi` (modelo `IndicadorKpi`)

| Campo | Tipo | Notas |
|---|---|---|
| `clave` | string | Única (coincide con `KpisProyecto::valores()`) |
| `nombre`, `descripcion` | string | — |
| `perspectiva` | `PerspectivaCmi` | `financiera` \| `cliente` \| `procesos` \| `aprendizaje` |
| `unidad` | `UnidadIndicador` | `indice` \| `porcentaje` \| `cantidad` \| `puntuacion` \| `horas` |
| `sentido` | `SentidoIndicador` | `mayor_es_mejor` \| `menor_es_mejor` |
| `meta` | float | — |
| `umbral_verde`, `umbral_amarillo` | float | Mayor es mejor: verde si valor ≥ `umbral_verde`, amarillo si ≥ `umbral_amarillo`, rojo si no. Menor es mejor: verde si ≤ `umbral_verde`, amarillo si ≤ `umbral_amarillo`, rojo si no |
| `activo`, `orden` | bool, int | — |

Índices: `indicadores_clave_unique`; `indicadores_perspectiva` `{perspectiva: 1, orden: 1}`.

Catálogo inicial (`CatalogoInicial`; la 010 hace configurables meta y umbrales):

| Clave | Perspectiva | Unidad | Sentido | Meta | Verde | Amarillo |
|---|---|---|---|---|---|---|
| `cpi` | Financiera | índice | mayor | 1,00 | 0,95 | 0,85 |
| `desviacion_presupuesto` | Financiera | porcentaje | menor | 0 | 5 | 15 |
| `eac_frente_bac` | Financiera | índice | menor | 1,00 | 1,05 | 1,15 |
| `entregables_aceptados` | Cliente | porcentaje | mayor | 100 | 90 | 70 |
| `satisfaccion_sponsor` | Cliente | puntuación (1-5) | mayor | 5 | 4 | 3 |
| `incidentes_cliente_abiertos` | Cliente | cantidad | menor | 0 | 2 | 5 |
| `spi` | Procesos | índice | mayor | 1,00 | 0,95 | 0,85 |
| `hitos_cumplidos` | Procesos | porcentaje | mayor | 100 | 90 | 70 |
| `cambios_aprobados` | Procesos | cantidad | menor | 0 | 3 | 6 |
| `cambios_rechazados` | Procesos | cantidad | menor | 0 | 2 | 4 |
| `riesgos_altos_abiertos` | Procesos | cantidad | menor | 0 | 1 | 3 |
| `lecciones_registradas` | Aprendizaje | cantidad | mayor | 5 | 3 | 1 |
| `horas_capacitacion` | Aprendizaje | horas por miembro | mayor | 16 | 8 | 4 |
| `rotacion_equipo` | Aprendizaje | porcentaje | menor | 0 | 10 | 25 |

### Colección `mediciones_kpi` (modelo `MedicionKpi`)

`{proyecto_id, indicador: clave, fecha_corte: date, valor: float, origen: 'calculado'|'manual', registrada_por: {id, nombre}|null, nota: string|null, created_at}`. Las de origen `calculado` las guarda la 008 en cada corte; las `manual` (p. ej. `satisfaccion_sponsor`) las registra el gerente (010). Índice único `mediciones_unique` `{proyecto_id: 1, indicador: 1, fecha_corte: 1}` (tendencia de un indicador ordenada por fecha).

## Contratos del dominio para las specs 004 a 011 (sin pantallas ni lógica en la 003)

Todas estas colecciones tienen `proyecto_id` y usan el trait `PerteneceAProyecto`. Todo índice empieza por `proyecto_id` (D-23).

### Inicio (spec 004)

**`actas_constitucion`** (`ActaConstitucion`, 1:1)

| Campo | Tipo | Embebido / referencia |
|---|---|---|
| `objetivo`, `justificacion`, `alcance_alto_nivel` | string | — |
| `presupuesto_preliminar_centavos` | int | — |
| `fecha_inicio_preliminar`, `fecha_fin_preliminar` | date | — |
| `patrocinador` | `{nombre, cargo, correo}` | Embebido: el sponsor del acta no es usuario del sistema |
| `supuestos`, `restricciones` | list<string> | Embebido (acotado) |
| `estado` | `EstadoActa` | `borrador` \| `aprobada` |
| `aprobacion` | `{aprobada_por: string (sponsor), aprobada_en: ISO, comentario, registrada_por: {id, nombre}}`\|null | Embebido |

Índice: `actas_proyecto_unique` `{proyecto_id: 1}` único.

**`interesados`** (`Interesado`): `nombre`, `cargo`, `organizacion`, `correo` (null), `es_interno` (bool), `poder` (int 1-5), `interes` (int 1-5), `estrategia` (string: estrategia de involucramiento), `es_patrocinador` (bool). Índice `interesados_proyecto` `{proyecto_id: 1, nombre: 1}`.

### Planificación (spec 006)

**`planes_proyecto`** (`PlanProyecto`, 1:1): `enfoque` (`EnfoqueDesarrollo`: `predictivo` \| `agil` \| `hibrido`), `justificacion_enfoque`, `criterios_calidad` (embebido: list<`{descripcion, metrica, objetivo}`>), `criterios_aceptacion` (embebido: list<`{descripcion}`>), `aprobado_en` (datetime\|null), `aprobado_por` ({id, nombre}\|null). Índice `planes_proyecto_unique` `{proyecto_id: 1}` único.

**`miembros_equipo`** (`MiembroEquipo`): `nombre`, `rol` (string), `correo` (null), `dedicacion_porcentaje` (int 1-100), `costo_hora_centavos` (int), `fecha_alta` (date), `fecha_baja` (date\|null; rotación), `capacitaciones` (embebido: list<`{nombre, horas: float, fecha: AAAA-MM-DD}`>). Índice `miembros_proyecto` `{proyecto_id: 1, nombre: 1}`. Los miembros no son usuarios del sistema (solo hay dos roles).

**`elementos_alcance`** (`ElementoAlcance`): `tipo` (`TipoElementoAlcance`: `entregable` \| `paquete_trabajo` \| `epica` \| `historia`), `codigo` (`1.2.1` en WBS, `HU-07` en backlog), `nombre`, `descripcion` (null), `padre_id` (string\|null, referencia al padre), `nivel` (int, 1 = raíz), `orden` (int; prioridad en el backlog), `estimacion_puntos` (int\|null), `criterios_aceptacion` (embebido: list<string>). Índice `elementos_proyecto` `{proyecto_id: 1, padre_id: 1, orden: 1}`.

**`actividades`** (`Actividad`): `elemento_alcance_id` (null), `nombre`, `inicio_planificado`, `fin_planificado` (date), `es_hito` (bool), `dependencias` (embebido: list<`{actividad_id, tipo: TipoDependencia (fs|ss|ff|sf), desfase_dias: int}`>), `valor_planificado_centavos` (int), `porcentaje_avance` (int 0-100), `inicio_real`, `fin_real` (date\|null), `hito_cumplido_en` (date\|null), `responsable_miembro_id` (null), `orden` (int). Índices: `actividades_proyecto` `{proyecto_id: 1, inicio_planificado: 1}`; `actividades_hitos` `{proyecto_id: 1, es_hito: 1, fin_planificado: 1}`.

**`partidas_presupuesto`** (`PartidaPresupuesto`): `categoria` (clave de `categorias_presupuesto`), `descripcion`, `monto_centavos`, `actividad_id` (null), `es_reserva` (bool). Índice `partidas_proyecto` `{proyecto_id: 1, categoria: 1}`.

**`asignaciones_raci`** (`AsignacionRaci`): `elemento_alcance_id`, `miembro_id`, `rol` (`RolRaci`: `R` \| `A` \| `C` \| `I`). Índice único `raci_unique` `{proyecto_id: 1, elemento_alcance_id: 1, miembro_id: 1}`.

**`riesgos`** (`Riesgo`): `codigo` (`R-01`), `descripcion`, `tipo` (clave de `tipos_riesgo`), `probabilidad`, `impacto` (int 1-5), `severidad` (int 1-25, la calcula la 006), `estrategia` (`EstrategiaRiesgo`: `evitar` \| `mitigar` \| `transferir` \| `aceptar` \| `escalar` \| `explotar` \| `mejorar` \| `compartir`), `plan_respuesta`, `responsable_miembro_id` (null), `disparadores` (embebido: list<string>), `estado` (`EstadoRiesgo`: `identificado` \| `en_seguimiento` \| `materializado` \| `cerrado`), `seguimientos` (embebido: list<`{fecha: AAAA-MM-DD, estado, nota, registrado_por: {id, nombre}}`>). Índices: `riesgos_codigo_unique` `{proyecto_id: 1, codigo: 1}` único; `riesgos_estado` `{proyecto_id: 1, estado: 1, severidad: -1}`.

**`comunicaciones`** (`Comunicacion`): `informacion` (qué se comunica), `interesado_ids` (list<string>, referencias a la audiencia), `metodo`, `frecuencia`, `formato` (strings), `responsable_miembro_id` (null). Índice `comunicaciones_proyecto` `{proyecto_id: 1}`.

**`lineas_base`** (`LineaBase`): `tipo` (`TipoLineaBase`: `alcance` \| `cronograma` \| `costo`), `version` (int ≥ 1), `vigente` (bool; una por tipo), `aprobada_en` (datetime), `aprobada_por` ({id, nombre}), `solicitud_cambio_id` (string\|null; null en la versión 1), `motivo` (null), `contenido` (embebido, instantánea):
- `alcance`: `{elementos: list<{id, codigo, nombre, tipo}>}`
- `cronograma`: `{actividades: list<{id, nombre, inicio: AAAA-MM-DD, fin: AAAA-MM-DD, es_hito, valor_planificado_centavos}>}`
- `costo`: `{partidas: list<{id, categoria, descripcion, monto_centavos, es_reserva}>, total_centavos}` (`total_centavos` sin la reserva = BAC)

Una versión no se modifica: un cambio aprobado crea un documento nuevo con `version + 1`, marca el anterior como no vigente y conserva el historial (principio III). Índices: `lineas_base_version_unique` `{proyecto_id: 1, tipo: 1, version: 1}` único; `lineas_base_vigente` `{proyecto_id: 1, tipo: 1, vigente: 1}`.

### Ejecución (spec 007)

**`tareas`** (`Tarea`): `actividad_id`, `elemento_alcance_id`, `responsable_miembro_id` (null), `titulo`, `descripcion` (null), `estado` (`EstadoTarea`: `por_hacer` \| `en_progreso` \| `en_revision` \| `hecha`), `porcentaje_avance` (int 0-100), `orden` (int; posición en la columna), `inicio_planificado`, `fin_planificado`, `inicio_real`, `fin_real` (date\|null). Índices: `tareas_tablero` `{proyecto_id: 1, estado: 1, orden: 1}`; `tareas_actividad` `{proyecto_id: 1, actividad_id: 1}`.

**`registros_horas`** (`RegistroHoras`): `tarea_id`, `miembro_id`, `fecha` (date), `horas` (float > 0), `costo_centavos` (int; horas × `costo_hora_centavos` del miembro al registrar: instantánea para que un cambio de tarifa no altere el pasado), `descripcion` (null). Índices: `horas_fecha` `{proyecto_id: 1, fecha: 1}`; `horas_tarea` `{proyecto_id: 1, tarea_id: 1}`.

**`costos_reales`** (`CostoReal`): `fecha` (date), `concepto`, `tipo` (clave de `tipos_costo`), `monto_centavos`, `tarea_id`, `partida_id` (null). Índice `costos_fecha` `{proyecto_id: 1, fecha: 1}`.

**`incidentes`** (`Incidente`): `codigo` (`INC-01`), `titulo`, `descripcion`, `prioridad` (`PrioridadIncidente`: `baja` \| `media` \| `alta` \| `critica`), `estado` (`EstadoIncidente`: `abierto` \| `en_proceso` \| `resuelto` \| `cerrado`), `responsable_miembro_id`, `tarea_id` (null), `reportado_por_cliente` (bool), `reportado_en` (datetime), `resuelto_en` (datetime\|null), `resolucion` (null). Índices: `incidentes_codigo_unique` `{proyecto_id: 1, codigo: 1}` único; `incidentes_estado` `{proyecto_id: 1, estado: 1, prioridad: 1}`.

**`entregables_producto`** (`EntregableProducto`): `elemento_alcance_id` (null), `nombre`, `descripcion` (null), `estado` (`EstadoEntregableProducto`: `en_trabajo` \| `presentado` \| `aceptado` \| `rechazado`), `presentaciones` (embebido: list<`{presentado_en: ISO, resultado: 'aceptado'|'rechazado'|null, decidido_en: ISO|null, decidido_por: string|null (cliente), motivo: string|null}`>), `aceptado_en` (datetime\|null). Índice `entregables_producto_estado` `{proyecto_id: 1, estado: 1}`.

### Seguimiento y control (spec 008)

**`solicitudes_cambio`** (`SolicitudCambio`): `codigo` (`SC-01`), `titulo`, `descripcion`, `justificacion`, `lineas_afectadas` (list<`TipoLineaBase`>), `impacto` (embebido: `{alcance: string, cronograma_dias: int, costo_centavos: int, riesgos: string, calidad: string}`), `estado` (`EstadoSolicitudCambio`: `registrada` \| `en_analisis` \| `aprobada` \| `rechazada`), `solicitada_por` ({id, nombre}), `solicitada_en` (datetime), `decision` (embebido: `{por: {id, nombre}, en: ISO, comentario}`\|null), `lineas_base_generadas` (list<string>: referencias a `lineas_base`). Índices: `solicitudes_codigo_unique` `{proyecto_id: 1, codigo: 1}` único; `solicitudes_estado` `{proyecto_id: 1, estado: 1}`.

**`lecciones_aprendidas`** (`LeccionAprendida`): `fase` (`Fase`), `titulo`, `descripcion`, `categoria` (clave de `categorias_leccion`), `es_positiva` (bool: lo que funcionó / lo que mejorar), `recomendacion`, `dominios` (list<`DominioDesempeno`>), `registrada_por` ({id, nombre}), `registrada_en` (datetime), `consolidada` (bool; la marca la 009). Índices: `lecciones_proyecto` `{proyecto_id: 1, fase: 1}`; `lecciones_texto` índice de texto sobre `titulo`, `descripcion` y `recomendacion` con `default_language: 'spanish'` (búsqueda entre proyectos en la 009).

Seguimiento de riesgos y mediciones de valor ganado: en `riesgos.seguimientos` y `mediciones_kpi`.

### Cierre (spec 009)

**`informes_cierre`** (`InformeCierre`, 1:1): `resumen`, `comparacion` (embebido: `{alcance: {planificado, real, comentario}, cronograma: {fin_planificado: AAAA-MM-DD, fin_real: AAAA-MM-DD, comentario}, costo: {bac_centavos, ac_centavos, comentario}, calidad: {criterios_cumplidos: int, criterios_totales: int, comentario}}`), `conclusiones`, `aprobado_en` (datetime\|null), `aprobado_por` ({id, nombre}\|null). Índice `informes_cierre_unique` `{proyecto_id: 1}` único.

El cierre del proyecto en sí (estado `cerrado`) lo hace el motor de fases al aprobar el paso de la fase de Cierre.

## Índices

Los índices de la colección `proyectos`, `definiciones_entregables`, `entregables_proyecto`, `catalogos`, `indicadores_kpi` y `mediciones_kpi` los crea `2026_12_06_000001_crear_indices_de_portafolio.php`; los del resto, `2026_12_06_000002_crear_indices_de_contratos.php`; el catálogo inicial lo siembra `2026_12_06_000003_sembrar_catalogo_inicial.php` (D-12). Los nombres y las claves son los de cada tabla de arriba. Reglas comunes:

- Toda consulta de las specs 004-010 se hace dentro de un proyecto: los índices empiezan por `proyecto_id` y siguen con el campo de filtro y después el de orden (regla igualdad → orden → rango).
- Las relaciones 1:1 llevan un índice único en `proyecto_id`, que impide un segundo documento por proyecto.
- Los códigos visibles (`R-01`, `INC-01`, `SC-01`) son únicos dentro del proyecto.
- No se crean índices "por si acaso": cada uno responde a una consulta descrita en esta spec o en el `plan.md` de la spec que usa la colección. Una spec que necesite otro lo añade en un PR de contrato.

## Acciones que registra la 003 en la bitácora

Formato `<area>.<elemento>.<verbo>` (contrato de auditoría de la 002). `elemento_tipo` y la descripción entre paréntesis.

| Código | Descripción | Elemento | Cambios |
|---|---|---|---|
| `portafolio.proyecto.creado` | Alta de proyecto | Proyecto ("CÓDIGO · Nombre") | codigo, nombre, descripcion, gerente_id, estado, fase |
| `portafolio.proyecto.editado` | Edición de datos del proyecto | Proyecto | nombre, descripcion |
| `portafolio.proyecto.gerente_cambiado` | Cambio de gerente del proyecto | Proyecto | gerente_id (y nombres en `datos`) |
| `portafolio.proyecto.pausado` / `portafolio.proyecto.reanudado` | Pausa / reanudación del proyecto | Proyecto | estado |
| `portafolio.fase.solicitada` | Solicitud de paso de fase | Proyecto | — (`datos`: desde, hacia, comentario) |
| `portafolio.fase.aprobada` | Aprobación de paso de fase | Proyecto | fase (anterior → nueva) |
| `portafolio.fase.rechazada` | Rechazo de paso de fase | Proyecto | — (`datos`: motivo) |
| `portafolio.fase.retrocedida` | Retroceso de fase | Proyecto | fase |
| `portafolio.proyecto.cerrado` | Cierre del proyecto | Proyecto | estado, cerrado_en |
| `portafolio.entregable.completado` | Entregable de fase completado | Entregable de fase ("Nombre · CÓDIGO") | completado |
| `portafolio.entregable.reabierto` | Entregable de fase reabierto | Entregable de fase | completado (`datos`: motivo) |
| `portafolio.definicion_entregable.creada` | Alta de entregable de fase | Definición de entregable | todos los campos |
| `portafolio.definicion_entregable.editada` | Edición de entregable de fase | Definición de entregable | campos cambiados |

Todas llevan `proyectoId` salvo las de definiciones (globales). Las denegaciones las registra la 002 (`acceso.denegado`).
