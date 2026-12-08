# Especificación: Fase de Planificación y líneas base

**Rama**: `feature/spec-006-fase-planificacion`

**Carpeta**: `specs/006-fase-planificacion`

**Creada**: 2026-12-07

**Estado**: Implementada y verificada de forma automatizada (2026-12-08), en revisión

**Entrada**: descripción de `plan.md` §4 (spec 006): "En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos en vista de diagrama de Gantt, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas."

## Clarifications

### Session 2026-12-07

Modo autónomo autorizado por Valentina: en cada pregunta se adoptó la opción recomendada, según `plan.md`, el PMBOK 7 y los contratos de la 003 (registrado en `research.md`, D-01 a D-05). Ninguna decisión cambia un contrato de la 003 ni afecta a otra spec.

- Q: ¿Qué queda congelado al aprobar la planificación y se puede retirar la aprobación para corregir algo? → A: Quedan congelados el alcance, el cronograma, el presupuesto, el enfoque y los criterios de calidad y de aceptación (el plan aprobado). La aprobación **no** se puede retirar: el principio III de la constitución dice que las líneas base solo cambian con solicitudes de cambio aprobadas, y la spec 008 ya las admite en cualquier fase en cuanto hay líneas base. El equipo, la matriz RACI, los riesgos y las comunicaciones siguen vivos (FR-001, FR-028).
- Q: ¿Qué filas tiene la matriz RACI y cuándo está completa? → A: Los elementos de primer nivel del alcance (entregables o épicas), como en los datos de demostración de la 003; está completa cuando cada uno tiene exactamente un Aprobador y al menos un Responsable (la regla clásica de "un solo A"). Una matriz por paquete de trabajo o historia sería demasiado grande para la pantalla y no aporta al MVP (FR-018, FR-019).
- Q: ¿A partir de qué severidad un riesgo es alto, medio o bajo? → A: Alta de 15 a 25 (el mismo umbral que usan el indicador de riesgos altos abiertos de la 003 y la 008), media de 8 a 14 y baja de 1 a 7 (FR-021).
- Q: ¿Cómo se relacionan el valor planificado de las actividades y el presupuesto? → A: El gerente escribe el valor planificado de cada actividad; la aprobación exige que su suma sea igual al BAC (presupuesto sin la reserva). Así el valor planificado de la 008 llega al BAC al final del cronograma, como en los datos de demostración (PRY-002: 9.000.000 de centavos en las dos). Mientras se planifica se puede guardar con diferencia, que las pantallas avisan (FR-017, FR-025).
- Q: ¿Quién aprueba la planificación y qué datos se guardan? → A: La registra el gerente asignado tras una confirmación con las consecuencias; se guarda quién (el gerente) y cuándo en el plan y en cada línea base, como prevé el contrato de la 003 (`aprobado_por`, `aprobada_por`). La aprobación formal del sponsor o del comité, con fecha, nombre, rol y comentario, se registra al pasar a Ejecución con el motor de fases de la 003, sin duplicarla aquí (FR-025, FR-026; Supuestos).

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son los dos roles de la spec 002:

- **Gerente de proyecto** (rol Administrador): planifica sus proyectos y aprueba la planificación. Solo trabaja sobre los proyectos que tiene asignados.
- **Superadmin** (líder de la PMO): consulta la planificación de cualquier proyecto en modo lectura (`prompt.md` §2).

Dominios de desempeño del PMBOK 7 a los que contribuye la spec: **Planificación** (alcance, cronograma, presupuesto y líneas base), **Equipo** (equipo del proyecto y matriz RACI), **Incertidumbre** (registro de riesgos), **Enfoque de desarrollo y ciclo de vida** (elección del enfoque), **Interesados** (plan de comunicaciones), **Entrega** (criterios de calidad y de aceptación) y **Medición** (presupuesto y líneas base con las que se medirá el desempeño). Así lo indica el catálogo inicial de entregables de la spec 003.

### Historia 1 - Enfoque de desarrollo y equipo del proyecto (Prioridad: P1)

El gerente elige el enfoque de desarrollo del proyecto (predictivo, ágil o híbrido) y explica por qué, y registra a los miembros del equipo (nombre, rol, correo, dedicación, costo por hora y fecha de incorporación), que después serán los responsables de actividades, riesgos y comunicaciones y aparecerán en la matriz RACI.

**Por qué esta prioridad**: el enfoque decide cómo se descompone el alcance (EDT o backlog) y es el primer entregable obligatorio de la Planificación; sin equipo no hay responsables ni matriz RACI.

**Prueba independiente**: con un proyecto en Planificación sin plan, elegir el enfoque "Ágil" con su justificación, comprobar que el entregable "Enfoque de desarrollo elegido" queda completo y que la bitácora lo registra; registrar dos miembros del equipo y comprobar la lista.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Planificación sin enfoque, **cuando** su gerente elige un enfoque y escribe la justificación, **entonces** el enfoque queda guardado, el entregable "Enfoque de desarrollo elegido" queda completo y ambas cosas quedan en la bitácora en la misma operación.
2. **Dado** el formulario del enfoque, **cuando** el gerente no elige enfoque o deja la justificación vacía, **entonces** el formulario muestra el error junto al campo y conserva lo escrito.
3. **Dado** un enfoque ya elegido y la planificación sin aprobar, **cuando** el gerente lo cambia, **entonces** el cambio se guarda con los valores anterior y nuevo en la bitácora, y la pantalla avisa de los elementos del alcance que ya no encajan con el nuevo enfoque.
4. **Dado** un proyecto, **cuando** el gerente registra un miembro del equipo con sus datos obligatorios, **entonces** el miembro aparece en el equipo y la bitácora lo registra; con una dedicación fuera de 1 a 100 o un costo por hora que no es un importe válido, el formulario muestra el error junto al campo.
5. **Dado** un miembro que es responsable de algo (actividad, riesgo, comunicación, asignación RACI o trabajo de la ejecución), **cuando** el gerente intenta eliminarlo, **entonces** el sistema no lo permite y explica que puede registrar su fecha de baja; un miembro sin referencias se elimina tras confirmarlo.

---

### Historia 2 - Alcance desglosado: EDT/WBS o backlog (Prioridad: P1)

Según el enfoque, el gerente descompone el alcance: en un proyecto **predictivo**, una estructura de desglose del trabajo (EDT/WBS) con entregables y paquetes de trabajo en varios niveles; en un proyecto **ágil**, un backlog priorizado de épicas e historias de usuario con su estimación en puntos; en un proyecto **híbrido**, cualquiera de los cuatro tipos. Cada elemento tiene un código, un nombre, una descripción, su elemento padre, su orden (la prioridad en el backlog) y sus criterios de aceptación.

**Por qué esta prioridad**: el alcance desglosado es la base del cronograma, de la matriz RACI y de la línea base de alcance; es un entregable obligatorio.

**Prueba independiente**: con un proyecto predictivo, crear el entregable "1 Portal" y su paquete de trabajo "1.1 Formularios", comprobar el árbol y que el entregable "Alcance desglosado" queda completo; con un proyecto ágil, crear una épica y dos historias y comprobar que se listan por prioridad.

**Escenarios de aceptación**:

1. **Dado** un proyecto con enfoque elegido, **cuando** el gerente crea el primer elemento del alcance, **entonces** el elemento queda guardado, el entregable "Alcance desglosado (EDT/WBS o backlog)" queda completo y ambas cosas quedan en la bitácora en la misma operación.
2. **Dado** un proyecto predictivo, **cuando** el gerente abre el alcance, **entonces** ve la EDT como un árbol con la jerarquía de cada elemento (código, nombre, tipo y nivel), con los hermanos en su orden; en un proyecto ágil ve el backlog con las épicas y sus historias por prioridad y la suma de puntos de cada épica.
3. **Dado** el formulario de un elemento, **cuando** el gerente repite un código del proyecto, elige un tipo que no corresponde al enfoque, cuelga el elemento de un paquete de trabajo o de una historia (que no tienen hijos), supera los 4 niveles o elige como padre al propio elemento o a uno de sus descendientes, **entonces** el formulario muestra el error junto al campo.
4. **Dado** un elemento con hijos, actividades del cronograma o asignaciones RACI, **cuando** el gerente intenta eliminarlo, **entonces** el sistema no lo permite y explica qué lo impide; un elemento sin referencias se elimina tras confirmarlo y, si era el último, el entregable del alcance se reabre.
5. **Dado** un proyecto sin enfoque, **cuando** el gerente abre el alcance, **entonces** ve un estado vacío que le pide elegir antes el enfoque.

---

### Historia 3 - Cronograma con hitos y vista de Gantt (Prioridad: P1)

El gerente construye el cronograma: actividades con nombre, elemento del alcance al que pertenecen, fechas planificadas de inicio y fin, responsable, valor planificado (la parte del presupuesto que se consume al hacerla) y dependencias con otras actividades (fin a inicio, inicio a inicio, fin a fin o inicio a fin, con días de desfase). Los hitos son actividades de duración cero, sin valor planificado. El cronograma se ve como un diagrama de Gantt.

**Por qué esta prioridad**: el cronograma con hitos es un entregable obligatorio y, con el valor planificado de cada actividad, la base de la medición del valor ganado de la spec 008.

**Prueba independiente**: crear dos actividades encadenadas fin a inicio y un hito al final, ver el Gantt con las barras en su sitio, intentar mover la segunda antes del fin de la primera y comprobar el error, y comprobar que el entregable "Cronograma con hitos" queda completo con el hito.

**Escenarios de aceptación**:

1. **Dado** un proyecto con alcance, **cuando** el gerente registra actividades y al menos un hito, **entonces** el entregable "Cronograma con hitos" queda completo; mientras no haya ningún hito sigue pendiente, y la pantalla dice por qué.
2. **Dado** el formulario de una actividad, **cuando** la fecha de fin es anterior a la de inicio, un hito tiene fechas distintas o valor planificado, una dependencia apunta a la propia actividad, a una actividad de otro proyecto o forma un ciclo, o las fechas no respetan una dependencia (por ejemplo, empieza antes de que termine su predecesora fin a inicio), **entonces** el formulario muestra el error junto al campo y conserva lo escrito.
3. **Dado** un cronograma, **cuando** se abre la vista de Gantt, **entonces** cada actividad aparece en una fila con sus fechas, su duración en días, sus predecesoras y una barra situada en la escala de tiempo del proyecto; los hitos se distinguen por la forma y el texto, no solo por el color; y toda la información de las barras está también en texto.
4. **Dado** una actividad que es predecesora de otra o tiene trabajo de la ejecución, **cuando** el gerente intenta eliminarla, **entonces** el sistema no lo permite y explica qué lo impide.

---

### Historia 4 - Presupuesto por partidas (Prioridad: P1)

El gerente estima el presupuesto por partidas: categoría (del catálogo de categorías de presupuesto), descripción, importe, actividad a la que se asocia (opcional) y si es reserva de contingencia. La pantalla muestra el total por categoría, el presupuesto hasta la conclusión (BAC, sin la reserva), la reserva, el total y su comparación con el presupuesto preliminar del acta y con el valor planificado repartido en las actividades.

**Por qué esta prioridad**: el presupuesto es un entregable obligatorio y la línea base de costo es la referencia del valor ganado (spec 008).

**Prueba independiente**: registrar tres partidas (una de reserva), comprobar los totales y que el entregable "Presupuesto por partidas" queda completo; comprobar el aviso cuando el valor planificado de las actividades no coincide con el BAC.

**Escenarios de aceptación**:

1. **Dado** un proyecto, **cuando** el gerente registra la primera partida que no es de reserva, **entonces** el entregable "Presupuesto por partidas" queda completo y la bitácora lo registra.
2. **Dado** el formulario de una partida, **cuando** el importe no es positivo o no tiene un formato válido, falta la categoría o la descripción, o la actividad elegida es de otro proyecto o es un hito, **entonces** el formulario muestra el error junto al campo.
3. **Dado** un presupuesto, **cuando** se abre la pantalla, **entonces** se ven los totales por categoría, el BAC, la reserva y el total en dólares, la diferencia con el presupuesto preliminar del acta y si el valor planificado de las actividades coincide con el BAC o cuánto falta o sobra.

---

### Historia 5 - Matriz RACI (Prioridad: P1)

El gerente asigna a cada miembro del equipo un rol (Responsable, Aprobador, Consultado o Informado) sobre cada entregable o épica del primer nivel del alcance, y ve la matriz completa con los elementos en filas y los miembros en columnas.

**Por qué esta prioridad**: la matriz RACI es un entregable obligatorio del dominio Equipo.

**Prueba independiente**: con dos elementos de primer nivel y tres miembros, asignar un Aprobador y un Responsable a cada elemento y comprobar que el entregable "Matriz de roles (RACI)" queda completo; quitar el Aprobador de uno y comprobar que vuelve a pendiente.

**Escenarios de aceptación**:

1. **Dado** un elemento de primer nivel, **cuando** el gerente guarda sus asignaciones con más de un Aprobador, **entonces** el formulario muestra el error: cada elemento tiene como máximo un Aprobador.
2. **Dado** un proyecto, **cuando** todos sus elementos de primer nivel tienen exactamente un Aprobador y al menos un Responsable, **entonces** el entregable "Matriz de roles (RACI)" queda completo; si deja de cumplirse (por ejemplo, al añadir un elemento de primer nivel nuevo), se reabre.
3. **Dado** la matriz, **cuando** una persona la recorre con el teclado o un lector de pantalla, **entonces** es una tabla con cabeceras de fila y de columna, cada celda dice el rol con su letra y su nombre, y las celdas vacías lo dicen; la pantalla explica qué falta para completarla.

---

### Historia 6 - Registro de riesgos (Prioridad: P1)

El gerente registra los riesgos del proyecto (amenazas y oportunidades): descripción, tipo (del catálogo de tipos de riesgo), probabilidad (1 a 5), impacto (1 a 5), estrategia de respuesta, plan de respuesta, responsable (miembro del equipo) y disparadores. El sistema asigna un código (R-01, R-02…) y calcula la severidad (probabilidad × impacto) y su nivel (baja, media o alta).

**Por qué esta prioridad**: el registro de riesgos es un entregable obligatorio del dominio Incertidumbre y su severidad alimenta el indicador de riesgos altos abiertos (specs 008 y 010).

**Prueba independiente**: registrar un riesgo con probabilidad 4 e impacto 5 y comprobar que tiene severidad 20, nivel "Alta", código R-01 y que el entregable "Registro de riesgos con respuesta y responsable" queda completo.

**Escenarios de aceptación**:

1. **Dado** un proyecto sin riesgos, **cuando** el gerente registra el primero, **entonces** recibe el código R-01, su severidad es probabilidad × impacto, el entregable del registro de riesgos queda completo y todo queda en la bitácora en la misma operación.
2. **Dado** un riesgo, **cuando** el gerente cambia su probabilidad o su impacto, **entonces** la severidad y el nivel se recalculan y la bitácora guarda los valores anterior y nuevo.
3. **Dado** el formulario, **cuando** la probabilidad o el impacto están fuera de 1 a 5, falta el plan de respuesta, el responsable no es del equipo del proyecto o el tipo no es del catálogo, **entonces** el formulario muestra el error junto al campo.
4. **Dado** el registro, **cuando** se abre, **entonces** los riesgos se listan de mayor a menor severidad con su nivel en texto (no solo con color) y el número de riesgos de cada nivel.
5. **Dado** un riesgo que ya tiene seguimiento (spec 008), **cuando** el gerente intenta eliminarlo, **entonces** el sistema no lo permite; un riesgo sin seguimiento se elimina tras confirmarlo y, si era el último, el entregable se reabre.

---

### Historia 7 - Plan de comunicaciones (Prioridad: P1)

El gerente define el plan de comunicaciones: qué información se comunica, a qué interesados (registrados en la fase de Inicio), con qué método, frecuencia y formato, y quién del equipo es el responsable.

**Por qué esta prioridad**: es un entregable obligatorio (dominios Interesados y Planificación).

**Prueba independiente**: con dos interesados registrados, crear una comunicación dirigida a los dos y comprobar que el entregable "Plan de comunicaciones" queda completo y que el registro de interesados (spec 004) ya no permite borrar a esos interesados.

**Escenarios de aceptación**:

1. **Dado** un proyecto con interesados, **cuando** el gerente registra la primera comunicación con al menos un interesado en la audiencia, **entonces** el entregable "Plan de comunicaciones" queda completo y la bitácora lo registra.
2. **Dado** el formulario, **cuando** no se elige ningún interesado, se elige uno de otro proyecto o faltan la información, el método, la frecuencia o el formato, **entonces** el formulario muestra el error junto al campo.
3. **Dado** un proyecto sin interesados, **cuando** el gerente abre el plan de comunicaciones, **entonces** ve un estado vacío que le remite al registro de interesados.

---

### Historia 8 - Criterios de calidad y de aceptación (Prioridad: P1)

El gerente define los criterios de calidad del proyecto (qué se mide, con qué métrica y con qué objetivo) y los criterios de aceptación generales de los entregables.

**Por qué esta prioridad**: es un entregable obligatorio (dominios Entrega y Planificación) y la base de la comparación de calidad del informe de cierre (spec 009).

**Prueba independiente**: añadir un criterio de calidad y uno de aceptación y comprobar que el entregable "Criterios de calidad y de aceptación" queda completo; eliminar el único criterio de aceptación y comprobar que se reabre.

**Escenarios de aceptación**:

1. **Dado** un proyecto con enfoque elegido, **cuando** el gerente tiene al menos un criterio de calidad y al menos uno de aceptación, **entonces** el entregable "Criterios de calidad y de aceptación" queda completo; con solo uno de los dos tipos sigue pendiente.
2. **Dado** el formulario de un criterio de calidad, **cuando** falta la descripción, la métrica o el objetivo, **entonces** el formulario muestra el error junto al campo.
3. **Dado** un criterio, **cuando** el gerente lo edita o lo elimina tras confirmarlo, **entonces** el cambio queda en la bitácora con los valores anterior y nuevo.

---

### Historia 9 - Aprobar la planificación y congelar las líneas base (Prioridad: P1)

Con todo lo anterior completo, el gerente registra la aprobación de la planificación. El sistema guarda la versión 1 de las líneas base de alcance, cronograma y costo (una copia fija de los elementos del alcance, de las actividades con sus fechas y valor planificado, y de las partidas con el BAC), marca el plan como aprobado y completa el entregable "Líneas base de alcance, cronograma y costo aprobadas". Desde ese momento el alcance, el cronograma, el presupuesto, el enfoque y los criterios no se pueden editar directamente: cualquier cambio se tramita con una solicitud de cambio (spec 008).

**Por qué esta prioridad**: es el criterio clave de la spec en `plan.md` §4, el último entregable obligatorio de la fase y lo que permite medir el desempeño (spec 008).

**Prueba independiente**: con un proyecto con los ocho entregables previos completos, aprobar la planificación y comprobar que existen las tres líneas base en versión 1 vigentes con su contenido, que el entregable queda completo, que el detalle del proyecto permite pasar a Ejecución y que editar una actividad ya no es posible.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Planificación con los ocho entregables previos completos, el valor planificado de las actividades igual al BAC y las dependencias del cronograma respetadas, **cuando** el gerente confirma la aprobación, **entonces** se crean las líneas base de alcance, cronograma y costo en su versión 1, vigentes, con quién y cuándo las aprobó; el plan queda aprobado; el entregable de las líneas base queda completo; y todo queda en la bitácora en la misma operación.
2. **Dado** un proyecto al que le falta algo, **cuando** el gerente abre la aprobación, **entonces** ve la lista de comprobaciones con las que faltan y su motivo, y no puede confirmar; si envía la aprobación igualmente, el sistema la rechaza con el motivo.
3. **Dado** una planificación aprobada, **cuando** el gerente intenta crear, editar o eliminar un elemento del alcance, una actividad, una partida, el enfoque o un criterio, **entonces** el sistema no lo permite y explica que las líneas base solo cambian con una solicitud de cambio aprobada, con un enlace a las solicitudes de cambio.
4. **Dado** dos aprobaciones a la vez (dos pestañas), **cuando** llegan las dos, **entonces** solo cuenta la primera y la segunda recibe un aviso de que la planificación ya está aprobada; nunca hay dos versiones 1 de una línea base.
5. **Dado** una confirmación de aprobación, **cuando** el gerente la abre, **entonces** ve las consecuencias (qué se congela y cómo se cambia después) y el foco empieza en Cancelar.

---

### Historia 10 - Aislamiento, solo lectura y navegación (Prioridad: P1)

Un gerente solo ve y gestiona la planificación de sus proyectos; para él, la de un proyecto ajeno no existe. El Superadmin la consulta toda, pero no puede cambiar nada. Desde el detalle del proyecto se llega a la planificación, que muestra el estado de sus nueve entregables y qué falta para avanzar.

**Por qué esta prioridad**: es el primer criterio de aceptación de `prompt.md` §8 (R-8.1), el principio II de la constitución y la navegación guiada por fases (principio VI).

**Prueba independiente**: tests automáticos para cada pantalla y acción: el gerente asignado puede, un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora, el Superadmin lee pero recibe "acceso de solo lectura" al intentar cambiar algo.

**Escenarios de aceptación**:

1. **Dado** un gerente y un proyecto asignado a otro gerente, **cuando** intenta ver o cambiar cualquier parte de su planificación, **entonces** el sistema responde como si el proyecto no existiera y el intento queda en la bitácora.
2. **Dado** el Superadmin, **cuando** abre cualquier pantalla de la planificación de un proyecto, **entonces** la ve completa, sin acciones de edición; si intenta cambiar algo, el sistema lo deniega con el mensaje de solo lectura y el intento queda en la bitácora.
3. **Dado** el detalle de un proyecto (spec 003), **cuando** lo abre el gerente asignado o el Superadmin, **entonces** la sección "Accesos del proyecto" muestra la tarjeta de la planificación con su estado (cuántos entregables de la Planificación están completos o si las líneas base están aprobadas) y lleva a la pantalla de resumen de la planificación.
4. **Dado** la pantalla de resumen de la planificación, **cuando** se abre, **entonces** muestra los nueve entregables de la Planificación con su estado, el motivo de cada pendiente y un enlace a la pantalla donde se completa, y cada pantalla de la planificación muestra el indicador del ciclo de vida.
5. **Dado** un proyecto en Planificación con los nueve entregables completos, **cuando** el gerente abre el detalle del proyecto, **entonces** puede registrar el paso a Ejecución (spec 003).

### Casos límite

- **Proyecto en Inicio**: la planificación se puede consultar, pero el enfoque, el alcance, el cronograma, el presupuesto y los criterios solo se cambian en la fase de Planificación; la pantalla lo explica.
- **Proyecto en una fase posterior sin líneas base** (datos antiguos o incompletos): se ve en modo lectura, con el motivo; para planificarlo hay que retroceder a Planificación (spec 003).
- **Proyecto cerrado**: todo se puede consultar y nada se puede cambiar; el sistema explica que el proyecto está cerrado.
- **Proyecto en pausa**: el trabajo de esta spec sigue disponible (la pausa solo impide cambiar de fase, spec 003).
- **Proyecto que vuelve a Planificación** (retroceso desde Ejecución) con la planificación aprobada: las líneas base siguen congeladas; los cambios van por solicitudes de cambio.
- **Equipo, matriz RACI, riesgos y comunicaciones** se mantienen vivos durante todo el proyecto (no forman parte de las líneas base): se pueden cambiar en cualquier fase mientras el proyecto no esté cerrado, también después de aprobar la planificación.
- **Cambio de enfoque con elementos que no encajan** (por ejemplo, pasar de predictivo a ágil con una EDT): se permite antes de aprobar; la pantalla del alcance marca los elementos de un tipo que no corresponde y la aprobación no se puede confirmar hasta corregirlos.
- **Un elemento de primer nivel nuevo después de completar la matriz RACI** (también si lo crea una solicitud de cambio de la spec 008): el entregable de la matriz se reabre la próxima vez que se cambie la planificación.
- **Riesgo de oportunidad**: se registra igual que una amenaza; la estrategia (explotar, mejorar, compartir) lo identifica.
- **Valor planificado distinto del BAC**: se puede guardar; la pantalla del presupuesto y la del cronograma lo avisan y la aprobación no se puede confirmar hasta que coincidan.
- **Actividades sin elemento del alcance o sin responsable**: se permiten mientras se planifica; la aprobación exige que cada actividad que no es un hito tenga elemento del alcance.
- **Dos personas editan lo mismo a la vez**: gana la última que guarda; la bitácora conserva ambas versiones. Dos aprobaciones a la vez: solo cuenta la primera.
- **La bitácora no puede escribirse**: ninguna acción de esta spec se da por hecha, ni tampoco el cambio de estado de los entregables ni las líneas base (FR-030 de la spec 002).
- **Gerente reasignado**: el gerente nuevo continúa con la planificación existente; la bitácora conserva quién hizo cada cambio.
- **Interesado eliminado de la audiencia**: el registro de interesados (spec 004) ya impide borrar a un interesado que es audiencia de una comunicación.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Reglas generales**

- **FR-001**: Solo el gerente asignado MUST poder cambiar la planificación de su proyecto. El enfoque, el alcance, el cronograma, el presupuesto y los criterios de calidad y de aceptación MUST cambiarse solo con el proyecto en la fase de Planificación, sin cerrar y con la planificación sin aprobar. El equipo, la matriz RACI, los riesgos y las comunicaciones MUST poder cambiarse en cualquier fase mientras el proyecto no esté cerrado. Cuando algo no se puede cambiar, la pantalla MUST mostrarlo en modo lectura con el motivo.
- **FR-002**: Cada cambio de esta spec MUST quedar en la bitácora, dentro de la misma operación que el cambio, con quién, qué, cuándo y los valores anterior y nuevo. Si la bitácora no puede escribirse, el cambio MUST NOT darse por hecho.
- **FR-003**: Cada uno de los nueve entregables de la Planificación del catálogo de la spec 003 MUST completarse en la misma operación que el cambio que cumple su regla y reabrirse en la misma operación que el cambio que deja de cumplirla:

  | Entregable | Regla |
  |---|---|
  | Enfoque de desarrollo elegido | El plan tiene enfoque y justificación |
  | Alcance desglosado (EDT/WBS o backlog) | Hay al menos un elemento del alcance |
  | Cronograma con hitos | Hay al menos una actividad y al menos un hito |
  | Presupuesto por partidas | Hay al menos una partida que no es de reserva |
  | Matriz de roles (RACI) | Hay al menos un elemento de primer nivel y cada uno tiene exactamente un Aprobador y al menos un Responsable |
  | Registro de riesgos con respuesta y responsable | Hay al menos un riesgo (todos tienen respuesta y responsable) |
  | Plan de comunicaciones | Hay al menos una comunicación |
  | Criterios de calidad y de aceptación | Hay al menos un criterio de calidad y al menos uno de aceptación |
  | Líneas base de alcance, cronograma y costo aprobadas | Las tres líneas base tienen su versión 1 |

**Enfoque y equipo**

- **FR-004**: Cada proyecto MUST tener como máximo un plan, con su enfoque de desarrollo (Predictivo, Ágil o Híbrido) y una justificación obligatoria (máximo 2000 caracteres).
- **FR-005**: El gerente MUST poder registrar, editar y eliminar miembros del equipo: nombre (obligatorio, máximo 150 caracteres), rol (obligatorio, máximo 150), correo (opcional y válido), dedicación (entero de 1 a 100 %), costo por hora (importe en dólares mayor o igual que cero, con hasta dos decimales), fecha de incorporación (obligatoria) y fecha de baja (opcional, no anterior a la de incorporación). Los miembros del equipo no son usuarios del sistema.
- **FR-006**: MUST NOT poder eliminarse un miembro que es responsable de una actividad, un riesgo o una comunicación, tiene asignaciones RACI o tiene trabajo registrado en la ejecución (tareas, horas o incidentes); el sistema MUST explicar el motivo y sugerir la fecha de baja.

**Alcance**

- **FR-007**: El gerente MUST poder crear, editar y eliminar elementos del alcance: tipo, código (obligatorio, único en el proyecto, máximo 20 caracteres, letras, números, puntos y guiones), nombre (obligatorio, máximo 150), descripción (opcional, máximo 2000), elemento padre (opcional, del mismo proyecto), orden (entero positivo; la prioridad en el backlog), estimación en puntos (opcional, solo en historias, entero de 1 a 100) y criterios de aceptación (opcionales, hasta 20, cada uno de máximo 500 caracteres).
- **FR-008**: Los tipos permitidos MUST depender del enfoque: Entregable y Paquete de trabajo en el predictivo; Épica e Historia de usuario en el ágil; los cuatro en el híbrido. Los paquetes de trabajo y las historias MUST NOT tener hijos. El árbol MUST tener como máximo 4 niveles y MUST NOT contener ciclos. El nivel MUST calcularse a partir del padre.
- **FR-009**: La pantalla del alcance MUST mostrar el alcance como un árbol jerárquico accesible (código, nombre, tipo y nivel; cada hermano en su orden, que en el backlog es la prioridad) y, en las épicas, la suma de puntos de sus historias.
- **FR-010**: MUST NOT poder eliminarse un elemento que tiene hijos, actividades del cronograma, asignaciones RACI, tareas o entregables de la ejecución; el sistema MUST explicar el motivo.

**Cronograma**

- **FR-011**: El gerente MUST poder crear, editar y eliminar actividades: nombre (obligatorio, máximo 150), elemento del alcance (opcional, del mismo proyecto), inicio y fin planificados (obligatorios; el fin no anterior al inicio), si es hito, valor planificado (importe en dólares mayor o igual que cero), responsable (opcional, miembro del equipo del proyecto), orden y dependencias (hasta 10: actividad predecesora del mismo proyecto, tipo y desfase en días entre −365 y 365).
- **FR-012**: Un hito MUST tener la misma fecha de inicio y de fin y un valor planificado de cero.
- **FR-013**: Las dependencias MUST NOT apuntar a la propia actividad ni formar ciclos, y las fechas de la actividad MUST respetar las de sus predecesoras: fin a inicio, su inicio no antes del fin de la predecesora más el desfase; inicio a inicio, su inicio no antes del inicio de la predecesora más el desfase; fin a fin, su fin no antes del fin de la predecesora más el desfase; inicio a fin, su fin no antes del inicio de la predecesora más el desfase.
- **FR-014**: La vista de Gantt MUST mostrar cada actividad en una fila, en orden de inicio, con su nombre, su elemento del alcance, sus fechas, su duración en días, sus predecesoras, su valor planificado y una barra en la escala de tiempo del proyecto (de la primera fecha de inicio a la última de fin, con las marcas de los meses). Los hitos MUST distinguirse por la forma y el texto. La información de las barras MUST estar también en texto y la vista MUST cumplir WCAG 2.2 AA en modo claro y oscuro, también en tableta.
- **FR-015**: MUST NOT poder eliminarse una actividad que es predecesora de otra o tiene tareas, partidas o trabajo de la ejecución; el sistema MUST explicar el motivo.

**Presupuesto**

- **FR-016**: El gerente MUST poder crear, editar y eliminar partidas: categoría (obligatoria, del catálogo de categorías de presupuesto activas), descripción (obligatoria, máximo 500), importe (positivo, con hasta dos decimales, máximo 1.000 millones de dólares), actividad (opcional, del mismo proyecto y que no sea un hito) y si es reserva de contingencia.
- **FR-017**: La pantalla del presupuesto MUST mostrar las partidas por categoría con su subtotal, el BAC (suma de las partidas que no son de reserva), la reserva, el total, la diferencia con el presupuesto preliminar del acta y la diferencia entre el valor planificado de las actividades y el BAC. Los importes MUST mostrarse con el formato de moneda del sistema.

**Matriz RACI**

- **FR-018**: El gerente MUST poder fijar, para cada elemento de primer nivel del alcance, el rol de cada miembro del equipo (Responsable, Aprobador, Consultado, Informado o ninguno). Cada elemento MUST tener como máximo un Aprobador.
- **FR-019**: La matriz MUST mostrarse como una tabla accesible con los elementos de primer nivel en filas y los miembros del equipo en columnas, con el rol en texto en cada celda, la leyenda de los roles y qué elementos están incompletos (sin Aprobador o sin Responsable).

**Riesgos**

- **FR-020**: El gerente MUST poder registrar, editar y eliminar riesgos: descripción (obligatoria, máximo 1000), tipo (obligatorio, del catálogo de tipos de riesgo activos), probabilidad (entero de 1 a 5), impacto (entero de 1 a 5), estrategia (Evitar, Mitigar, Transferir, Escalar o Aceptar para amenazas; Explotar, Mejorar, Compartir, Escalar o Aceptar para oportunidades), plan de respuesta (obligatorio, máximo 2000), responsable (obligatorio, miembro del equipo del proyecto) y disparadores (opcionales, hasta 10, de máximo 500 caracteres cada uno).
- **FR-021**: El sistema MUST asignar a cada riesgo un código único en el proyecto (R-01, R-02…: el siguiente al mayor que existe), MUST calcular su severidad como probabilidad × impacto y su nivel: **alta** de 15 a 25, **media** de 8 a 14 y **baja** de 1 a 7. Un riesgo nuevo queda en estado Identificado; el estado y el seguimiento son de la spec 008.
- **FR-022**: El registro MUST listar los riesgos de mayor a menor severidad, con su nivel en texto, y el número de riesgos de cada nivel. MUST NOT poder eliminarse un riesgo con seguimiento registrado.

**Comunicaciones**

- **FR-023**: El gerente MUST poder crear, editar y eliminar comunicaciones: información (obligatoria, máximo 500), audiencia (al menos un interesado del proyecto), método, frecuencia y formato (obligatorios, máximo 150 cada uno) y responsable (opcional, miembro del equipo del proyecto).

**Calidad y aceptación**

- **FR-024**: El gerente MUST poder añadir, editar y eliminar criterios de calidad (descripción, métrica y objetivo, obligatorios, máximo 500 caracteres cada uno; hasta 30) y criterios de aceptación (descripción obligatoria, máximo 500; hasta 30). Requieren que el plan exista (enfoque elegido).

**Aprobación y líneas base**

- **FR-025**: El gerente MUST poder aprobar la planificación solo cuando el proyecto está en Planificación, no está cerrado, la planificación no está aprobada y se cumplen todas estas comprobaciones: los ocho entregables previos completos; todos los elementos del alcance de un tipo permitido por el enfoque; cada actividad que no es hito con su elemento del alcance; las dependencias respetadas; y el valor planificado de las actividades igual al BAC. La pantalla de aprobación MUST mostrar cada comprobación con su estado y el motivo de las que fallan, y MUST pedir confirmación explicando las consecuencias.
- **FR-026**: Al aprobar, MUST crearse en la misma operación la versión 1, vigente, de las líneas base de alcance (los elementos con su código, nombre y tipo), cronograma (las actividades con su nombre, fechas, si es hito y valor planificado) y costo (las partidas con su categoría, descripción, importe y si es reserva, y el BAC), con la fecha y la persona que aprobó; el plan MUST quedar aprobado con la misma fecha y persona; MUST completarse el entregable de las líneas base; y MUST registrarse en la bitácora.
- **FR-027**: Una planificación MUST aprobarse una sola vez: si llegan dos aprobaciones a la vez, solo cuenta la primera y la segunda recibe un aviso.
- **FR-028**: Tras la aprobación, el alcance, el cronograma, el presupuesto, el enfoque y los criterios MUST mostrarse en modo lectura con el aviso de que solo cambian mediante solicitudes de cambio aprobadas (spec 008) y un enlace a ellas y al historial de líneas base.

**Acceso, trazabilidad y navegación**

- **FR-029**: Todas las pantallas y acciones de esta spec MUST aplicar la regla de acceso por proyecto de la spec 002: el gerente asignado gestiona; un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora; el Superadmin solo lee y recibe "acceso de solo lectura" si intenta cambiar algo. Un elemento de otro proyecto en la dirección MUST responder "no encontrado".
- **FR-030**: Toda pantalla de esta spec MUST mostrar el indicador del ciclo de vida del proyecto (spec 003), enlazar con el detalle del proyecto y con las demás pantallas de la planificación.
- **FR-031**: Una pantalla de resumen de la planificación MUST mostrar los nueve entregables de la Planificación con su estado, el motivo de los pendientes y el enlace a la pantalla donde se completan.
- **FR-032**: Desde el detalle del proyecto MUST poder llegarse al resumen de la planificación, con su estado, a través de la sección "Accesos del proyecto" (`docs/contratos.md` §8).
- **FR-033**: Las fechas MUST mostrarse en la zona horaria de presentación del sistema (el mismo día que se escribió) y los importes con el formato de moneda del sistema.
- **FR-034**: Los listados que pueden crecer (equipo, riesgos, comunicaciones, partidas) MUST paginarse de 20 en 20 o mostrarse completos con su recuento si caben en una pantalla; cada listado vacío MUST mostrar un estado vacío que explique qué hacer.
- **FR-035**: Cada regla de acceso y cada criterio de aceptación de esta spec MUST estar cubierto por tests automáticos, incluido el caso denegado para cada rol.

### Entidades clave

Todas están definidas por la spec 003 (contratos del dominio) y esta spec no las cambia.

- **Plan del proyecto**: uno por proyecto. Enfoque de desarrollo, justificación, criterios de calidad (descripción, métrica, objetivo), criterios de aceptación y aprobación (cuándo y quién).
- **Miembro del equipo**: persona del equipo (no usuario del sistema), con rol, correo, dedicación, costo por hora y fechas de incorporación y baja.
- **Elemento del alcance**: nodo de la EDT o del backlog (entregable, paquete de trabajo, épica, historia), con código, nombre, padre, nivel, orden, puntos y criterios de aceptación.
- **Actividad**: tarea del cronograma o hito, con fechas planificadas, dependencias, valor planificado y responsable.
- **Partida de presupuesto**: importe por categoría, opcionalmente asociado a una actividad, que puede ser de reserva.
- **Asignación RACI**: rol de un miembro sobre un elemento del alcance.
- **Riesgo**: amenaza u oportunidad con probabilidad, impacto, severidad calculada, estrategia, plan de respuesta, responsable y disparadores.
- **Comunicación**: qué se comunica, a qué interesados, cómo, cada cuánto, en qué formato y quién es responsable.
- **Línea base**: versión fija (copia) del alcance, del cronograma o del costo, con su número de versión, si está vigente y quién y cuándo la aprobó.
- **Catálogos de valores** (spec 003): tipos de riesgo y categorías de presupuesto.
- **Entregables de la Planificación** (spec 003): los nueve que esta spec completa o reabre.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un gerente completa una planificación mínima (enfoque, 3 elementos del alcance, 3 actividades con un hito, 2 partidas, 2 miembros con su RACI, 1 riesgo, 1 comunicación y un criterio de cada tipo) y la aprueba en menos de 30 minutos.
- **SC-002**: En el 100 % de los casos, un proyecto en Planificación con los nueve entregables completos puede pasar a Ejecución y con cualquiera pendiente no puede (comprobado con tests).
- **SC-003**: El 100 % de las líneas base aprobadas coinciden con los datos de la planificación en el momento de aprobar y no cambian si después cambian los datos vivos (comprobado con tests).
- **SC-004**: El 100 % de los riesgos tienen una severidad igual a probabilidad × impacto (comprobado con tests de las 25 combinaciones).
- **SC-005**: El 100 % de las combinaciones de rol, asignación y acción de esta spec están cubiertas por tests con el caso permitido y el denegado.
- **SC-006**: El 100 % de las acciones de esta spec dejan su entrada en la bitácora con quién, qué, cuándo y los valores anterior y nuevo.
- **SC-007**: Las pantallas de esta spec, incluidos el Gantt y la matriz RACI, no tienen errores en una revisión automática de accesibilidad WCAG 2.2 AA, en modo claro y oscuro, y se pueden usar enteras solo con el teclado.
- **SC-008**: La cobertura de la lógica nueva (servicios y reglas de autorización) es ≥ 80 %.

## Supuestos

- Los roles, la regla de acceso por proyecto, la bitácora, el motor de fases, los entregables de fase, el indicador del ciclo de vida, los catálogos de valores y la estructura de todas las entidades son los de las specs 002 y 003, sin cambios.
- La aprobación de la planificación la registra el gerente; la aprobación formal del sponsor o del comité para pasar a Ejecución se registra en el paso de fase de la spec 003, que ya guarda fecha, nombre, rol y comentario.
- Las líneas base posteriores a la versión 1 las crea la spec 008 con las solicitudes de cambio; el historial de versiones se consulta en sus pantallas.
- Los proyectos de demostración de la spec 003 ya tienen planificación coherente con su fase (PRY-002, en Planificación, con todo aprobado); esta spec no añade datos de demostración.
- La moneda es el dólar estadounidense (USD), como en la spec 003.
- Las capacitaciones de los miembros del equipo (indicador de horas de capacitación) quedan fuera de esta spec.
- Quedan fuera de esta spec: el cálculo de la ruta crítica, la nivelación de recursos, la importación o exportación del cronograma, el seguimiento de riesgos (spec 008) y la edición de los catálogos de valores (spec 010).
