# Research: Fase de Ejecución (spec 007)

Decisiones de la spec 007. Modo autónomo autorizado por Valentina: en cada duda se adoptó la opción recomendada, salvo que contradijera `prompt.md`, la constitución o un contrato de la 003. D-01 a D-05 son las respuestas de `/speckit-clarify`; D-06 en adelante son decisiones de `/speckit-plan`.

## Decisiones de la aclaración (`/speckit-clarify`)

### D-01. Fases en las que se registra el trabajo
- **Decisión:** dos grupos de reglas. **Trabajo** (tareas, horas, costos e hitos): proyecto en Ejecución o en Seguimiento y control, sin cerrar. **Entrega** (incidentes y entregables al cliente): además en Cierre. Nada con el proyecto cerrado.
- **Justificación:** el PMBOK 7 trata el trabajo y su medición como dominios que se solapan; la 008 mide el valor ganado mientras el trabajo continúa. La 009 comprueba que todos los entregables estén aceptados, así que en Cierre todavía se presentan y deciden.
- **Alternativas descartadas:** solo en Ejecución (la 008 no tendría avance nuevo que medir en su fase).

### D-02. Avance real de una actividad
- **Decisión:** media simple de los avances de sus tareas (redondeada); fecha real de inicio, la primera de sus tareas; fecha real de fin, la última, solo con todas sus tareas hechas. Sin tareas: avance 0 y sin fechas reales. Los hitos se marcan como cumplidos a mano.
- **Justificación:** la 008 usa `actividades.porcentaje_avance` e `inicio_real` para el valor ganado y `hito_cumplido_en` para los hitos (`CalculadoraIndicadores`). Ponderar por horas exigiría estimaciones que el contrato no tiene.

### D-03. Reglas de los entregables de la Ejecución
- **Decisión:** `ejecucion.tareas`: ≥ 1 tarea y todas con responsable. `ejecucion.registro_trabajo`: ≥ 1 registro de horas. `ejecucion.registro_incidentes` (opcional): ≥ 1 incidente. `ejecucion.entregas_cliente`: ≥ 1 entregable al cliente y todos presentados o aceptados.
- **Justificación:** las descripciones del catálogo inicial de la 003 ("trabajo organizado en tareas con su responsable", "horas y costos reales registrados contra las tareas", "entregables presentados al cliente").

### D-04. Entregable rechazado
- **Decisión:** el estado queda `rechazado` y la interfaz lo explica como "Rechazado (vuelve a trabajo)"; se puede editar y presentar de nuevo. Cada presentación guarda su resultado, fecha, quién decidió y motivo. La aceptación es definitiva (`aceptado_en`).
- **Justificación:** el enum del contrato tiene `rechazado`; conservarlo deja ver el motivo hasta la nueva presentación. El KPI de entregables aceptados (010) cuenta los presentados y los aceptados.

### D-05. Incidentes
- **Decisión:** no se eliminan (se cierran); responsable obligatorio; código `INC-NN` siguiente al mayor del proyecto, con un reintento si el índice único `incidentes_codigo_unique` rechaza el alta (igual que los riesgos de la 006).

## Decisiones del plan (`/speckit-plan`)

### D-06. Autorización
- **Decisión:** Gates `proyecto.ver` y `proyecto.gestionar` de la 002 en cada acción, como la 004 y la 006: 404 y bitácora al gerente ajeno, 403 de solo lectura al Superadmin. Los registros hijos se buscan dentro del proyecto de la ruta.

### D-07. Reglas y transacción común: `ReglasEjecucion::cambiar()`
- **Decisión:** `ReglasEjecucion` devuelve el impedimento de cada grupo (D-01) y `cambiar($proyectoId, $grupo, fn)` abre la transacción de MongoDB, relee el proyecto, comprueba el impedimento, hace el cambio y sincroniza los entregables de la fase (`EntregablesEjecucion::sincronizar()`, que llama a `EntregablesDeFase::completar()` o `reabrir()` solo cuando cambia el estado). Mismo patrón que la 006 (D-07 y D-08 de la 006).

### D-08. Bitácora
- **Decisión:** se reutiliza `App\Services\Planificacion\BitacoraPlanificacion` (spec 006, misma responsable) para las altas, ediciones y bajas, y `Auditoria` directamente para las acciones con datos propios (mover una tarea, cambiar el estado de un incidente, presentar y decidir un entregable). Códigos `ejecucion.*` (data-model.md).
- **Justificación:** evita duplicar código (SonarQube) sin cambiar archivos de la 006.

### D-09. Concurrencia
- **Decisión:** la decisión sobre un entregable presentado es una actualización condicional (`where estado = presentado`); si no modifica nada, se avisa. El código del incidente se reintenta una vez ante el índice único. El resto: gana la última edición.

### D-10. Fechas
- **Decisión:** fechas reales y de registro como días del calendario a medianoche UTC (cast `immutable_date` del contrato), escritas con `FechasInicio::diaDelCalendario()` y mostradas con `FechasInicio::diaVisible()` (spec 004, reutilizado como en la 006). "Hoy" es `Fechas::ahora()` en la zona de presentación. Los momentos (`reportado_en`, `resuelto_en`, `aceptado_en`, las fechas de las presentaciones) con `now()` y `x-ui.fecha`. **Los tests fijan la fecha y la hora** con `Carbon::setTestNow()`, también en horas de la noche de Ecuador (UTC-5), para no depender del reloj.

### D-11. Importes y horas
- **Decisión:** importes con `App\Services\Planificacion\Importe` (formato español, centavos enteros). Horas como texto con coma decimal (`2,5`) de 0,01 a 24 con hasta dos decimales; se guardan como `float`. Costo de las horas = `round(horas × costo_hora_centavos)`.

### D-12. Tablero Kanban accesible
- **Decisión:** cuatro `<section>` (una por estado) con su `<h2>` y su número de tareas, en una rejilla que pasa a una columna en pantallas estrechas; cada tarjeta es un `x-ui.tarjeta` con su título (enlace a la edición), actividad, responsable, avance ("40 %") y fechas, y un formulario "Mover a" con un `x-formulario.seleccion` y un botón. Sin arrastrar ni JavaScript propio. El orden del documento es el de las columnas.
- **Justificación:** WCAG 2.2 AA (2.1.1 teclado, 2.5.7 movimientos de arrastre: hay alternativa sin arrastrar). Diseño congelado: solo componentes y utilidades de maquetación.

### D-13. Reutilización de piezas de la 006 y la 004
- **Decisión:** los Form Requests extienden `App\Http\Requests\Planificacion\SolicitudPlanificacion` (autoriza `proyecto.gestionar` y trae las reglas de importes, listas y días); las vistas incluyen `planificacion.partes.eliminar` para el diálogo de eliminar. No se modifica ningún archivo de otra spec.
- **Justificación:** misma responsable; menos código duplicado (SonarQube, la 006 tuvo 22 issues nuevos).

### D-14. Pantallas y navegación
- **Decisión:** rutas bajo `/proyectos/{proyecto}/ejecucion…` (`routes/web/ejecucion.php`, grupo `interno`); pantallas: resumen, tablero, hitos, registro de trabajo (horas y costos), incidentes y entregables al cliente; navegación de la fase y el indicador del ciclo de vida en todas. El detalle del proyecto enlaza con el resumen mediante `ejecucion/partes/enlaces-proyecto.blade.php` (docs/contratos.md §8), sin tocar `detalle.blade.php`.

### D-15. Lectura de datos de otras specs
- **Decisión:** se leen sin modificarlos el cronograma y el equipo (006), la línea base de costo vigente (006/008) para el BAC y los catálogos (003). La 007 solo escribe en `actividades` sus campos reales (`porcentaje_avance`, `inicio_real`, `fin_real`, `hito_cumplido_en`), que la 006 deja para la ejecución.

### D-16. Evitar los issues de SonarQube de la 006
- **Decisión:** sin campos ni parámetros sin usar (la bitácora es una clase inyectada, no un trait), métodos con como mucho 3 `return`, sin ternarios anidados y sin la palabra «todo» en comentarios ni identificadores (Sonar la toma por un `TODO`).

### D-17. Sin datos de demostración nuevos ni dependencias
- **Decisión:** PRY-003 y PRY-004 ya tienen tareas, horas, costos, incidentes y entregables coherentes; la verificación usa un proyecto de prueba nuevo. Sin paquetes nuevos.

### D-18. Cardinalidad de métricas (spec 011)
- **Decisión:** la 007 añade 38 rutas en un área (`ejecucion`). El test de la 011 usa las rutas reales más un margen de 150, así que no hace falta tocar la 011 (se comprueba con `composer calidad`).

## Decisiones de la implementación (`/speckit-implement`)

### D-19. Formulario propio para cada hito
- **Decisión:** la pantalla "Avance e hitos" es una tabla de solo lectura con un enlace "Registrar el cumplimiento" por hito, que abre su formulario (`GET /hitos/{actividad}/editar`, ruta 38). Un hito que no lo es, o de otro proyecto, responde 404.
- **Justificación:** un formulario por fila dentro de la tabla repetiría los nombres y los `id` de los campos (`cumplido`, `fecha`) y los errores aparecerían en todas las filas. Es el mismo patrón que el resto de las pantallas.

### D-20. Orden de las tareas en el tablero
- **Decisión:** el orden dentro de una columna lo pone el sistema (al final de la columna al crear o mover la tarea); el formulario no lo pide.
- **Justificación:** sin arrastrar (D-12), pedir un número de orden no aporta y complica el formulario. Se conserva el campo `orden` del contrato.

### D-21. Controladores de horas y de costos separados
- **Decisión:** `TrabajoController` muestra la pantalla común; `HorasController` y `CostoController` gestionan cada registro. Mismo contrato de rutas.
- **Justificación:** controladores pequeños (principio VII) y sin métodos repetidos.

### D-23. Releer el entregable al cliente dentro de la transacción
- **Decisión:** presentar, editar y eliminar releen el entregable dentro de la transacción antes de comprobar su estado. La decisión ya era una actualización condicional (D-09).
- **Justificación:** el subagente `revisor-spec` vio que, con dos pestañas abiertas, el mismo entregable podía presentarse dos veces o editarse ya presentado. Test en `EntregasServiceTest`.

### D-22. Transiciones de los incidentes
- **Decisión:** Abierto → En proceso o Resuelto; En proceso → Resuelto; Resuelto → Cerrado o Abierto (reabrir); Cerrado → Abierto. Al reabrir se borran la fecha y el texto de la resolución (la bitácora los conserva con su valor anterior).
- **Justificación:** FR-016; un incidente sencillo se puede resolver sin pasar por "En proceso".

## Verificación automatizada (T039 y T040)

Hecha por el agente el 08/12/2026 con Playwright 1.65 (Chromium) contra `http://localhost:8081`, con dos proyectos de prueba nuevos de `gerente1@pmbok.local`, creados con las factories y la planificación de la 006 aprobada: **PRY-970** (para el quickstart) y **PRY-971** (vacío, para los estados vacíos). Los proyectos de demostración solo se abrieron.

### Quickstart (T039)

Los 16 escenarios de [quickstart.md](quickstart.md): **61 comprobaciones, 0 fallos**. Los escenarios 2 a 10 se recorren en 0,4 minutos. Entre ellas:

- El tablero crea una tarea por actividad que no es hito. «Desarrollo» queda sin responsable, porque su actividad no lo tiene, y el entregable de tareas sigue pendiente hasta asignarlo.
- Mover a "En progreso" y a "Hecha" pone las fechas reales y el avance 100 %, y la actividad lo refleja.
- 2,5 h de Ana (30,00 $/h) cuestan 75,00; con una licencia de 150,00 el AC es 225,00 (0,8 % del BAC).
- INC-01 pasa por En proceso, Resuelto (exige la resolución) y Cerrado.
- El entregable se rechaza con motivo, vuelve a trabajo y se acepta en la segunda presentación.
- El resumen queda con 4 de 4 y el detalle ofrece "Pasar a Seguimiento y control".
- El valor ganado de la 008 muestra AC 225,00 y EV 10.000,00.
- La bitácora tiene las entradas con el valor anterior y el nuevo.
- Otro gerente recibe 404 en las seis pantallas. El Superadmin las consulta sin acciones y su POST da 403. PRY-002, en Planificación, muestra el tablero en solo lectura con el motivo.

**Hallazgo corregido (007):** con la fecha de mañana y 25 h, el formulario de horas solo marcaba el error de las horas, porque la fecha futura la comprobaba el servicio después. Ahora los Form Requests de horas, costos e hitos validan la fecha no futura junto a los demás campos, y el servicio la sigue comprobando. Tests nuevos en `GuardarTrabajoRequestTest` y `HitosHttpTest`.

### Accesibilidad (T040)

- **axe-core** (WCAG 2.0/2.1/2.2 A y AA) en **22 pantallas × 8 combinaciones** (modo claro y oscuro, 1440 y 768 px, con y sin movimiento reducido), 176 análisis:
  - **0 violaciones**;
  - **sin scroll horizontal** al 200 % (720 y 384 px);
  - pantallas analizadas: los estados vacíos, el detalle del proyecto, el resumen, el tablero, avance e hitos, horas y costos, incidentes, entregables con historial, los cinco formularios con errores, la edición de una tarea con el diálogo de eliminar abierto, el formulario del hito y la edición del incidente.
- **Teclado** (Tab y Mayús+Tab en los dos modos, a 1440 y 768 px):
  - tablero Kanban: 27 paradas; formulario de incidente: 24; entregables: 23;
  - en todas, el primer Tab es "Saltar al contenido", el foco se ve, el orden con Mayús+Tab es el inverso y no hay `tabindex` positivo.
- **Campo de fecha del formulario de horas:** en la cuarta parada (el botón nativo del calendario, dentro del shadow DOM de Chromium) el campo no está en `:focus-visible`. La captura muestra el anillo nativo del navegador alrededor del icono. Es el componente `x-formulario.fecha` del sistema de diseño y es el mismo caso que ya anotó la 006 (su research, "Campos de fecha"); no es algo de la 007 y no se cambia, porque el diseño está congelado.
