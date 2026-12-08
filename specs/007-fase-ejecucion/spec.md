# Especificación: Fase de Ejecución

**Rama**: `feature/spec-007-fase-ejecucion`

**Carpeta**: `specs/007-fase-ejecucion`

**Creada**: 2026-12-08

**Estado**: Aclarada (2026-12-08), lista para el plan

**Entrada**: descripción de `plan.md` §4 (spec 007): "En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base."

## Clarifications

### Session 2026-12-08

Modo autónomo autorizado por Valentina: en cada pregunta se adoptó la opción recomendada, según `plan.md`, el PMBOK 7 y los contratos de la 003 (registrado en `research.md`, D-01 a D-05). Ninguna decisión cambia un contrato de la 003 ni el comportamiento de otra spec.

- Q: ¿En qué fases se puede registrar el trabajo de la ejecución? → A: Tareas, horas, costos e hitos en Ejecución y en Seguimiento y control (el trabajo sigue mientras la 008 mide); incidentes y entregables al cliente también en Cierre, porque la 009 comprueba la aceptación de todos los entregables. Nada con el proyecto cerrado (FR-001).
- Q: ¿Cómo se calcula el avance real de una actividad a partir de sus tareas? → A: Media simple de los avances de sus tareas, redondeada al entero; fecha real de inicio, la primera de sus tareas; fecha real de fin, la última cuando todas están hechas. Ponderar por horas exigiría estimaciones que el contrato no tiene, y la 008 solo necesita el porcentaje y la fecha real de inicio (FR-008).
- Q: ¿Cuándo se completa cada entregable de la Ejecución? → A: Tareas: al menos una y todas con responsable. Horas y costos: al menos un registro de horas (las horas llevan su costo; los otros costos son opcionales). Incidentes (opcional): al menos uno. Entregables al cliente: al menos uno y todos presentados o aceptados, ninguno en trabajo ni rechazado (FR-003).
- Q: ¿Qué estado tiene un entregable que el cliente rechaza? → A: "Rechazado", que la interfaz explica como "vuelve a trabajo": se puede corregir y presentar de nuevo, y el historial de presentaciones conserva cada decisión con su motivo. La aceptación es definitiva (FR-019).
- Q: ¿Se pueden eliminar los incidentes y quién es su responsable? → A: No se eliminan (son un registro: se cierran); el responsable es obligatorio, porque la spec pide "prioridad, responsable y resolución" (FR-015, FR-016).
- Q (`/speckit-converge`): ¿Un incidente abierto puede resolverse sin pasar por "En proceso"? → A: Sí; un incidente sencillo se resuelve al momento. Ningún otro salto está permitido (FR-016, research D-22).
- Q (`/speckit-converge`): ¿El costo real de SC-002 es el de cada actividad o el del proyecto? → A: El del proyecto (AC = horas más otros costos), que es el que usa el valor ganado de la 008; las horas se registran por tarea, pero no se reparte un costo real por actividad (SC-002).

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son los dos roles de la spec 002:

- **Gerente de proyecto** (rol Administrador): organiza el trabajo de sus proyectos, registra lo que hace su equipo (los miembros del equipo no son usuarios del sistema: el gerente registra por ellos) y presenta los entregables al cliente.
- **Superadmin** (líder de la PMO): consulta la ejecución de cualquier proyecto en modo lectura.

Dominios de desempeño del PMBOK 7 a los que contribuye la spec: **Trabajo del proyecto** (tareas, horas, costos e incidentes), **Equipo** (responsables), **Entrega** (presentación y aceptación de entregables) y **Medición** (avance y costo real para el valor ganado de la spec 008). Así lo indica el catálogo inicial de entregables de la spec 003.

### Historia 1 - Tablero Kanban de tareas (Prioridad: P1)

El gerente organiza el trabajo en tareas: título, descripción, actividad del cronograma o elemento del alcance al que pertenece, responsable (miembro del equipo), fechas planificadas, porcentaje de avance y estado (Por hacer, En progreso, En revisión, Hecha). Las ve en un tablero con una columna por estado y las mueve entre columnas. Puede crear de una vez una tarea por cada actividad del cronograma que aún no tiene ninguna.

**Por qué esta prioridad**: las tareas son el primer entregable obligatorio de la Ejecución y la fuente del avance real que mide la spec 008.

**Prueba independiente**: con un proyecto en Ejecución, crear las tareas desde el cronograma, asignar responsables, mover una a "En progreso" y luego a "Hecha", y comprobar que el entregable "Tareas con responsable, estado y avance" queda completo y que la actividad refleja el avance y las fechas reales.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Ejecución con cronograma, **cuando** el gerente crea las tareas desde el cronograma, **entonces** se crea una tarea por cada actividad que no es un hito y no tiene tareas, con su nombre, su elemento del alcance, su responsable y sus fechas planificadas, en "Por hacer" y con avance 0; y la operación queda en la bitácora.
2. **Dado** una tarea en "Por hacer", **cuando** el gerente la mueve a otra columna por primera vez, **entonces** se guarda su fecha real de inicio (hoy); **cuando** la mueve a "Hecha", **entonces** su avance pasa a 100 % y se guarda su fecha real de fin; **cuando** la saca de "Hecha", **entonces** se borra la fecha real de fin.
3. **Dado** el formulario de una tarea, **cuando** el título está vacío, el avance no es un entero de 0 a 100, la fecha planificada de fin es anterior a la de inicio, o la actividad, el elemento o el responsable no son del proyecto, **entonces** el formulario muestra el error junto al campo y conserva lo escrito.
4. **Dado** un proyecto con al menos una tarea y todas con responsable, **cuando** se guarda el cambio, **entonces** el entregable "Tareas con responsable, estado y avance" queda completo; si después aparece una tarea sin responsable o no queda ninguna, se reabre.
5. **Dado** el tablero, **cuando** una persona lo recorre con el teclado o un lector de pantalla, **entonces** cada columna es una sección con su título y su número de tareas, cada tarjeta dice su título, responsable, avance y fechas en texto, y se puede mover de columna con un control accesible (sin arrastrar).
6. **Dado** una tarea con horas, costos o incidentes registrados, **cuando** el gerente intenta eliminarla, **entonces** el sistema no lo permite y explica qué lo impide; una tarea sin registros se elimina tras confirmarlo.

---

### Historia 2 - Avance real de las actividades e hitos cumplidos (Prioridad: P1)

El avance y las fechas reales de cada actividad del cronograma se calculan a partir de sus tareas, y el gerente marca los hitos como cumplidos con su fecha. Así la spec 008 mide el valor ganado y los hitos cumplidos sin pedir nada más.

**Por qué esta prioridad**: es el criterio clave de la spec en `plan.md` §4: "el avance real y el costo real (AC) quedan disponibles para el cálculo de valor ganado".

**Prueba independiente**: con una actividad de dos tareas, poner una al 100 % y otra al 50 % y comprobar que la actividad queda al 75 % con su fecha real de inicio; terminar las dos y comprobar la fecha real de fin; marcar un hito como cumplido y comprobar que la medición de valor ganado de la 008 refleja el avance.

**Escenarios de aceptación**:

1. **Dado** una actividad con tareas, **cuando** cambia el avance, el estado o las fechas de cualquiera de sus tareas, **entonces** el avance de la actividad es la media de los avances de sus tareas (redondeada al entero), su fecha real de inicio es la primera fecha real de inicio de sus tareas, y su fecha real de fin es la última fecha real de fin cuando todas sus tareas están hechas (si no, no tiene fecha real de fin).
2. **Dado** un hito del cronograma, **cuando** el gerente lo marca como cumplido con una fecha que no es posterior a hoy, **entonces** el hito guarda esa fecha de cumplimiento y queda con avance 100 %; **cuando** desmarca el cumplimiento, el hito vuelve a 0 % y sin fecha.
3. **Dado** un proyecto con avance registrado, **cuando** la spec 008 calcula el valor ganado en una fecha de corte, **entonces** usa el avance y las fechas reales de las actividades que registró esta spec.

---

### Historia 3 - Registro de horas y costos reales (Prioridad: P1)

El gerente registra las horas que dedica cada miembro del equipo a una tarea (fecha, horas y una descripción opcional); el costo se calcula con la tarifa por hora del miembro en ese momento. También registra otros costos reales: fecha, concepto, tipo de costo (del catálogo), importe y, opcionalmente, la tarea y la partida del presupuesto.

**Por qué esta prioridad**: es el segundo entregable obligatorio de la Ejecución y el costo real (AC) del valor ganado.

**Prueba independiente**: registrar 2,5 h de un miembro de 30 $/h y comprobar que cuesta 75 $; registrar un costo de licencias; comprobar los totales y que el entregable "Horas y costos reales registrados" queda completo.

**Escenarios de aceptación**:

1. **Dado** una tarea del proyecto, **cuando** el gerente registra horas de un miembro, **entonces** el registro guarda el costo calculado con la tarifa del miembro en ese momento (un cambio posterior de la tarifa no lo altera) y queda en la bitácora; con el primer registro de horas el entregable "Horas y costos reales registrados" queda completo.
2. **Dado** el formulario de horas, **cuando** la fecha es posterior a hoy, las horas no son mayores que 0 ni como mucho 24, el miembro no estaba en el equipo en esa fecha o, con este registro, ese miembro superaría 24 horas en ese día, **entonces** el formulario muestra el error junto al campo.
3. **Dado** el formulario de un costo real, **cuando** el importe no es positivo, el tipo no es del catálogo, la fecha es posterior a hoy o la tarea o la partida no son del proyecto, **entonces** el formulario muestra el error junto al campo.
4. **Dado** los registros, **cuando** se abre la pantalla, **entonces** se ven las horas y los costos con sus totales (horas, costo de las horas, otros costos y costo real total) y su comparación con el presupuesto hasta la conclusión (BAC) de la línea base de costo.
5. **Dado** un registro de horas o de costo, **cuando** el gerente lo corrige o lo elimina tras confirmarlo, **entonces** el cambio queda en la bitácora con los valores anterior y nuevo; si se elimina el último registro de horas, el entregable se reabre.

---

### Historia 4 - Registro de incidentes (Prioridad: P2)

El gerente registra los incidentes del proyecto: título, descripción, prioridad (Baja, Media, Alta, Crítica), responsable, tarea afectada (opcional) y si lo reportó el cliente. El sistema asigna un código (INC-01, INC-02…) y la fecha del reporte. El incidente avanza por sus estados (Abierto → En proceso → Resuelto → Cerrado); al resolverlo se registra la resolución.

**Por qué esta prioridad**: es un entregable opcional de la Ejecución, pero alimenta el indicador de incidentes del cliente de la spec 010.

**Prueba independiente**: registrar un incidente reportado por el cliente, pasarlo a "En proceso", resolverlo con su resolución y cerrarlo; comprobar el código, las fechas y la bitácora.

**Escenarios de aceptación**:

1. **Dado** un proyecto, **cuando** el gerente registra el primer incidente, **entonces** recibe el código INC-01, queda "Abierto" con la fecha del reporte, el entregable "Registro de incidentes" queda completo y todo queda en la bitácora.
2. **Dado** un incidente, **cuando** el gerente lo resuelve sin escribir la resolución, **entonces** el sistema no lo permite; con la resolución, guarda la fecha de resolución.
3. **Dado** un incidente resuelto o cerrado, **cuando** el gerente lo reabre, **entonces** vuelve a "Abierto" y pierde la fecha de resolución (la bitácora la conserva).
4. **Dado** el registro, **cuando** se abre, **entonces** los incidentes se listan primero los abiertos y por prioridad, con su prioridad y su estado en texto, y el número de abiertos y de reportados por el cliente.

---

### Historia 5 - Entregables presentados al cliente (Prioridad: P1)

El gerente registra los entregables que se presentan al cliente (nombre, descripción y elemento del alcance opcional), los presenta y registra la decisión del cliente: aceptado (con el nombre de quien acepta) o rechazado (con el motivo). Un entregable rechazado vuelve a trabajo y se puede presentar de nuevo; el historial de presentaciones se conserva.

**Por qué esta prioridad**: es el último entregable obligatorio de la Ejecución y la base de la aceptación formal del cierre (spec 009) y del indicador de entregables aceptados.

**Prueba independiente**: crear un entregable, presentarlo, rechazarlo con un motivo, presentarlo de nuevo y aceptarlo; comprobar el historial, el estado y que el entregable de fase "Entregables presentados al cliente" queda completo.

**Escenarios de aceptación**:

1. **Dado** un entregable en trabajo o rechazado, **cuando** el gerente lo presenta, **entonces** pasa a "Presentado" y se añade una presentación con su fecha.
2. **Dado** un entregable presentado, **cuando** el gerente registra el rechazo, **entonces** el motivo es obligatorio, el entregable queda "Rechazado (vuelve a trabajo)" y la presentación guarda el resultado, la fecha, quién decidió y el motivo.
3. **Dado** un entregable presentado, **cuando** el gerente registra la aceptación con el nombre de quien acepta por parte del cliente, **entonces** queda "Aceptado" con su fecha de aceptación y ya no se puede presentar, rechazar ni eliminar.
4. **Dado** un proyecto con al menos un entregable, **cuando** todos están presentados o aceptados, **entonces** el entregable de fase "Entregables presentados al cliente" queda completo; si alguno vuelve a trabajo (rechazado) o se añade uno nuevo, se reabre.
5. **Dado** dos decisiones a la vez sobre la misma presentación (dos pestañas), **cuando** llegan las dos, **entonces** solo cuenta la primera y la segunda recibe un aviso.

---

### Historia 6 - Aislamiento, solo lectura y navegación (Prioridad: P1)

Un gerente solo ve y gestiona la ejecución de sus proyectos; para él, la de un proyecto ajeno no existe. El Superadmin la consulta toda, pero no puede cambiar nada. Desde el detalle del proyecto se llega a la ejecución, que muestra el estado de sus entregables de fase y qué falta para avanzar.

**Por qué esta prioridad**: es el primer criterio de aceptación de `prompt.md` §8 (R-8.1) y el principio II de la constitución.

**Prueba independiente**: tests automáticos de cada pantalla y acción: el gerente asignado puede, un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora, el Superadmin lee pero recibe "acceso de solo lectura" al intentar cambiar algo.

**Escenarios de aceptación**:

1. **Dado** un gerente y un proyecto ajeno, **cuando** intenta ver o cambiar cualquier parte de su ejecución, **entonces** el sistema responde como si el proyecto no existiera y el intento queda en la bitácora.
2. **Dado** el Superadmin, **cuando** abre cualquier pantalla de la ejecución, **entonces** la ve completa y sin acciones; si intenta cambiar algo, el sistema lo deniega con el mensaje de solo lectura y el intento queda en la bitácora.
3. **Dado** el detalle de un proyecto (spec 003), **cuando** lo abre quien puede verlo, **entonces** la sección "Accesos del proyecto" muestra la tarjeta de la ejecución con su estado y lleva al resumen de la ejecución.
4. **Dado** un proyecto en Ejecución con sus entregables obligatorios completos, **cuando** el gerente abre el detalle del proyecto, **entonces** puede registrar el paso a Seguimiento y control (spec 003).

### Casos límite

- **Proyecto en Inicio o Planificación**: la ejecución se puede consultar pero no cambiar; la pantalla explica que el trabajo se registra a partir de la fase de Ejecución.
- **Proyecto en Seguimiento y control**: el trabajo continúa (tareas, horas, costos, incidentes y entregables), porque la spec 008 mide sobre él.
- **Proyecto en Cierre**: solo se pueden presentar y decidir entregables y gestionar incidentes (la aceptación formal del cierre la comprueba la spec 009); tareas, horas y costos quedan en lectura.
- **Proyecto cerrado**: todo se puede consultar y nada se puede cambiar.
- **Proyecto en pausa**: el trabajo sigue disponible (la pausa solo impide cambiar de fase).
- **Tarea sin actividad del cronograma** (trabajo no planificado): se permite; no cuenta en el avance de ninguna actividad.
- **Miembro dado de baja**: no se le pueden registrar horas después de su fecha de baja ni asignarle tareas nuevas.
- **Cambio de la tarifa de un miembro**: no altera el costo de las horas ya registradas.
- **Actividad cuyas tareas se eliminan todas**: vuelve a avance 0 y sin fechas reales.
- **Entregable aceptado**: es definitivo; si el cliente cambia de opinión, se registra un entregable nuevo.
- **Dos personas editan lo mismo a la vez**: gana la última que guarda; la bitácora conserva ambas versiones. Dos decisiones sobre la misma presentación: solo cuenta la primera.
- **La bitácora no puede escribirse**: ninguna acción de esta spec se da por hecha.
- **Gerente reasignado**: el gerente nuevo continúa con lo registrado; la bitácora conserva quién hizo cada cambio.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Reglas generales**

- **FR-001**: Solo el gerente asignado MUST poder cambiar la ejecución de su proyecto. Las tareas, las horas, los costos y los hitos MUST cambiarse solo con el proyecto en Ejecución o en Seguimiento y control y sin cerrar. Los incidentes y los entregables al cliente MUST cambiarse con el proyecto en Ejecución, Seguimiento y control o Cierre y sin cerrar. Cuando algo no se puede cambiar, la pantalla MUST mostrarlo en modo lectura con el motivo.
- **FR-002**: Cada cambio de esta spec MUST quedar en la bitácora, dentro de la misma operación que el cambio, con quién, qué, cuándo y los valores anterior y nuevo. Si la bitácora no puede escribirse, el cambio MUST NOT darse por hecho.
- **FR-003**: Los cuatro entregables de la Ejecución del catálogo de la spec 003 MUST completarse o reabrirse en la misma operación que el cambio que cumple o deja de cumplir su regla:

  | Entregable | Regla |
  |---|---|
  | Tareas con responsable, estado y avance | Hay al menos una tarea y todas tienen responsable |
  | Horas y costos reales registrados | Hay al menos un registro de horas |
  | Registro de incidentes (opcional) | Hay al menos un incidente registrado |
  | Entregables presentados al cliente | Hay al menos un entregable al cliente y todos están presentados o aceptados |

**Tareas y avance**

- **FR-004**: El gerente MUST poder crear, editar y eliminar tareas: título (obligatorio, máximo 150), descripción (opcional, máximo 2000), actividad (opcional, del proyecto y que no sea un hito), elemento del alcance (opcional, del proyecto; si se elige una actividad con elemento y no se indica, se toma el de la actividad), responsable (opcional, miembro del equipo del proyecto sin baja), fechas planificadas de inicio y fin (opcionales; el fin no anterior al inicio), avance (entero de 0 a 100) y estado.
- **FR-005**: El sistema MUST crear de una vez una tarea por cada actividad del cronograma que no es un hito y no tiene tareas, con su nombre, su elemento del alcance, su responsable y sus fechas planificadas.
- **FR-006**: El tablero MUST mostrar una columna por estado con su número de tareas y, en cada tarjeta, el título, la actividad, el responsable, el avance y las fechas, en texto. Mover una tarea de columna MUST hacerse con un control accesible desde la tarjeta.
- **FR-007**: Al salir una tarea de "Por hacer" por primera vez MUST guardarse su fecha real de inicio (hoy en la zona horaria de presentación); al pasar a "Hecha", su avance MUST ser 100 y MUST guardarse su fecha real de fin; al salir de "Hecha" MUST borrarse la fecha real de fin.
- **FR-008**: Tras cualquier cambio de las tareas de una actividad, la actividad MUST guardar su avance (media redondeada de los avances de sus tareas), su fecha real de inicio (la primera de sus tareas) y su fecha real de fin (la última, solo si todas sus tareas están hechas). Una actividad sin tareas MUST quedar con avance 0 y sin fechas reales.
- **FR-009**: El gerente MUST poder marcar un hito como cumplido con una fecha no posterior a hoy (avance 100 %) y desmarcarlo (avance 0 %, sin fecha).
- **FR-010**: MUST NOT poder eliminarse una tarea con horas, costos o incidentes registrados; el sistema MUST explicar el motivo.

**Horas y costos reales**

- **FR-011**: El gerente MUST poder registrar, editar y eliminar horas: tarea (del proyecto), miembro (del equipo del proyecto y en el equipo en esa fecha), fecha (no posterior a hoy), horas (mayor que 0 y como mucho 24, con hasta dos decimales) y descripción (opcional, máximo 500). La suma de horas de un miembro en un día MUST NOT superar 24.
- **FR-012**: El costo de un registro de horas MUST calcularse como horas × tarifa por hora del miembro en el momento de registrarlo o editarlo, redondeado al centavo, y MUST NOT cambiar si después cambia la tarifa.
- **FR-013**: El gerente MUST poder registrar, editar y eliminar costos reales: fecha (no posterior a hoy), concepto (obligatorio, máximo 500), tipo (del catálogo de tipos de costo activos), importe (positivo, máximo 1.000 millones de dólares), tarea (opcional, del proyecto) y partida del presupuesto (opcional, del proyecto).
- **FR-014**: La pantalla de horas y costos MUST mostrar los registros más recientes primero, con los totales de horas, costo de las horas, otros costos y costo real total, y la comparación con el BAC de la línea base de costo vigente si existe.

**Incidentes**

- **FR-015**: El gerente MUST poder registrar y editar incidentes: título (obligatorio, máximo 150), descripción (obligatoria, máximo 2000), prioridad, responsable (obligatorio, miembro del equipo del proyecto), tarea (opcional, del proyecto) y si lo reportó el cliente. El sistema MUST asignar el código (INC-01, INC-02…, el siguiente al mayor del proyecto) y la fecha del reporte.
- **FR-016**: Los estados MUST seguir Abierto → En proceso → Resuelto → Cerrado, y un incidente abierto MUST poder resolverse directamente, sin pasar por En proceso (research D-22); ningún otro salto MUST permitirse; resolver MUST exigir la resolución (máximo 2000) y guardar la fecha de resolución; reabrir un incidente resuelto o cerrado MUST devolverlo a Abierto sin fecha de resolución. Los incidentes no se eliminan.
- **FR-017**: El registro MUST listar primero los incidentes no cerrados por prioridad (de Crítica a Baja) y después los cerrados, con su prioridad y su estado en texto, y el número de abiertos y de reportados por el cliente.

**Entregables al cliente**

- **FR-018**: El gerente MUST poder crear, editar y eliminar entregables al cliente: nombre (obligatorio, máximo 150), descripción (opcional, máximo 2000) y elemento del alcance (opcional, del proyecto). Solo se pueden editar y eliminar los que nunca se presentaron o están en trabajo; un entregable presentado alguna vez no se elimina.
- **FR-019**: Presentar un entregable en trabajo o rechazado MUST pasarlo a Presentado y añadir una presentación con su fecha. Registrar la decisión sobre un entregable presentado MUST guardar en esa presentación el resultado, la fecha, quién decidió (nombre del cliente, obligatorio, máximo 150) y, si es un rechazo, el motivo (obligatorio, máximo 1000). Un rechazo MUST dejar el entregable Rechazado (vuelve a trabajo); una aceptación MUST dejarlo Aceptado con su fecha de aceptación, de forma definitiva.
- **FR-020**: Si dos decisiones llegan a la vez sobre el mismo entregable presentado, solo MUST contar la primera.

**Acceso, trazabilidad y navegación**

- **FR-021**: Todas las pantallas y acciones de esta spec MUST aplicar la regla de acceso por proyecto de la spec 002: el gerente asignado gestiona; un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora; el Superadmin solo lee y recibe "acceso de solo lectura" si intenta cambiar algo. Un elemento de otro proyecto en la dirección MUST responder "no encontrado".
- **FR-022**: Toda pantalla de esta spec MUST mostrar el indicador del ciclo de vida del proyecto, enlazar con el detalle del proyecto y con las demás pantallas de la ejecución.
- **FR-023**: Una pantalla de resumen de la ejecución MUST mostrar los entregables de la fase con su estado y el motivo de los pendientes, y las cifras clave: tareas por estado, horas y costo real, incidentes abiertos y entregables por estado.
- **FR-024**: Desde el detalle del proyecto MUST poder llegarse al resumen de la ejecución, con su estado, a través de la sección "Accesos del proyecto" (`docs/contratos.md` §8).
- **FR-025**: Las fechas MUST mostrarse en la zona horaria de presentación del sistema (el mismo día que se escribió) y los importes con el formato de moneda del sistema.
- **FR-026**: Cada regla de acceso y cada criterio de aceptación de esta spec MUST estar cubierto por tests automáticos, incluido el caso denegado para cada rol.

### Entidades clave

Todas están definidas por la spec 003 (contratos del dominio) y esta spec no las cambia.

- **Tarea**: trabajo de una actividad o de un elemento del alcance, con responsable, estado, avance, fechas planificadas y reales.
- **Registro de horas**: horas de un miembro en una tarea y una fecha, con su costo fijado al registrar.
- **Costo real**: gasto que no son horas, con su tipo, su importe y, opcionalmente, su tarea y su partida.
- **Incidente**: problema del proyecto con código, prioridad, estado, responsable, tarea, si lo reportó el cliente y su resolución.
- **Entregable al cliente**: producto que se presenta al cliente, con su estado y el historial de presentaciones y decisiones.
- **Actividad** (spec 006): esta spec escribe solo su avance, sus fechas reales y la fecha de cumplimiento de los hitos.
- **Entregables de la Ejecución** (spec 003): los cuatro que esta spec completa o reabre.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un gerente crea las tareas del cronograma, asigna responsables y registra las horas de una semana de un equipo de cuatro personas en menos de 15 minutos.
- **SC-002**: En el 100 % de los casos, el avance de cada actividad es la media de sus tareas y el costo real del proyecto (el AC que usa la spec 008) es la suma del costo de sus horas y de sus otros costos (comprobado con casos numéricos conocidos).
- **SC-003**: El 100 % de los registros de horas conservan su costo aunque cambie la tarifa del miembro.
- **SC-004**: El valor ganado y el costo real de la spec 008 reflejan lo registrado por esta spec (comprobado con un test de integración).
- **SC-005**: El 100 % de las combinaciones de rol, asignación y acción están cubiertas por tests con el caso permitido y el denegado.
- **SC-006**: El 100 % de las acciones dejan su entrada en la bitácora con los valores anterior y nuevo.
- **SC-007**: Las pantallas de esta spec, incluido el tablero, no tienen errores en una revisión automática de accesibilidad WCAG 2.2 AA en modo claro y oscuro, y se pueden usar enteras solo con el teclado.
- **SC-008**: La cobertura de la lógica nueva (servicios y reglas de autorización) es ≥ 80 %.

## Supuestos

- Los roles, la regla de acceso por proyecto, la bitácora, el motor de fases, los entregables de fase, el indicador del ciclo de vida, los catálogos de valores y la estructura de todas las entidades son los de las specs 002 y 003, sin cambios.
- Los miembros del equipo no son usuarios del sistema (spec 003): el gerente registra el trabajo de su equipo.
- El cronograma, el equipo y el presupuesto son los de la spec 006; esta spec solo escribe el avance, las fechas reales y el cumplimiento de los hitos de las actividades.
- El valor ganado, las solicitudes de cambio y el seguimiento de riesgos son de la spec 008; la aceptación formal de todos los entregables y el informe final, de la spec 009.
- La moneda es el dólar estadounidense (USD).
- Quedan fuera de esta spec: arrastrar tarjetas con el ratón, subtareas, adjuntos, registro de horas por los propios miembros y la satisfacción del cliente (spec 010).
