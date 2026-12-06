# Especificación: Portafolio, motor de fases y contratos del dominio

**Rama**: `feature/spec-003-portafolio-fases`

**Carpeta**: `specs/003-portafolio-fases`

**Creada**: 2026-12-06

**Estado**: Implementada (en revisión)

**Entrada**: descripción de `plan.md` §4 (spec 003): "El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar. Para que el resto de funcionalidades se pueda construir en paralelo, esta especificación también define la estructura de toda la información de un proyecto (acta de constitución, interesados, líneas base, desglose del trabajo o backlog, cronograma, presupuesto, matriz RACI, riesgos, comunicaciones, tareas, horas, costos, incidentes, solicitudes de cambio, lecciones aprendidas e indicadores) y datos de prueba realistas de cada una, sin pantallas ni reglas de negocio para ellas."

## Clarifications

### Session 2026-12-06

Modo autónomo autorizado por Manuel: en cada pregunta se adoptó la opción recomendada (registrado en `research.md`, D-01 a D-05).

- Q: ¿Quién aprueba el paso de una fase a la siguiente? → A: El gerente asignado realiza el paso cuando los entregables obligatorios están completos y registra la aprobación obtenida: fecha, nombre y rol de quien aprobó (por ejemplo, el sponsor o el comité de dirección) y un comentario (`prompt.md` §3). No hay solicitud que resuelva la PMO: el Superadmin ve los proyectos en modo lectura (`prompt.md` §2). *Corrección de Manuel en el punto de control 1; sustituye la respuesta inicial (aprobación por la PMO).*
- Q: ¿Se puede volver a una fase anterior? → A: Sí. Lo hace el gerente asignado, solo a la fase inmediatamente anterior, con un motivo obligatorio y una confirmación, y queda en el historial y en la bitácora. Nunca se saltan fases y un proyecto cerrado no retrocede. *Corrección de Manuel en el punto de control 1 (`prompt.md` §2); sustituye la respuesta inicial (retroceso por la PMO).*
- Q: ¿Quién pone un proyecto en pausa y qué no se puede hacer mientras lo está? → A: El Superadmin lo pone en pausa o lo reanuda desde la edición del proyecto. Mientras está en pausa no se puede avanzar ni retroceder de fase; el resto del trabajo del gerente no cambia. Pausar y reanudar quedan en la bitácora.
- Q: ¿Cómo se marca como completo un entregable de una fase? → A: Hay dos modos. Los entregables del catálogo inicial los marca la spec dueña (004 a 009) cuando se cumple su regla (por ejemplo, el acta aprobada por el sponsor); el gerente no los marca a mano. Los entregables que añade el Superadmin son manuales: el gerente asignado los marca como completos con un comentario y puede volver a abrirlos.
- Q: ¿Con qué umbrales por defecto se decide el estado de salud (verde, amarillo o rojo) de los proyectos de prueba? → A: Con el peor de los índices de desempeño de costo (CPI) y de cronograma (SPI): verde si es ≥ 0,95, amarillo si está entre 0,85 y 0,95, y rojo si es < 0,85. Un proyecto sin mediciones todavía (antes de Ejecución) se considera verde. Estos umbrales quedan en el catálogo inicial de indicadores, donde la spec 010 los hará configurables.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son los dos roles de la spec 002:

- **Superadmin** (líder de la PMO): da de alta los proyectos, les asigna un gerente, consulta todo el portafolio en modo lectura, y configura los entregables obligatorios de cada fase. Sobre un proyecto, solo puede crearlo, editar sus datos generales (incluido ponerlo en pausa) y asignar o cambiar su gerente (`prompt.md` §2).
- **Gerente de proyecto** (rol Administrador): gestiona de forma completa e independiente solo los proyectos que tiene asignados, incluido el paso de fase cuando su proyecto cumple los entregables obligatorios.

Además, esta spec tiene un tercer "usuario": **el equipo que construye las specs 004 a 011** (Valentina, Davide y Manuel). Necesita la estructura de toda la información de un proyecto y datos de prueba realistas para trabajar en paralelo sin esperar a que otra spec cree esos datos ([ADR 0001](../../docs/adr/0001-trabajo-paralelo-contract-first.md)).

### Historia 1 - Dar de alta proyectos y asignarles un gerente (Prioridad: P1)

El Superadmin registra un proyecto de software con sus datos generales y le asigna un gerente responsable. Más adelante puede corregir esos datos o cambiar de gerente. Cada cambio queda en la bitácora.

**Por qué esta prioridad**: sin proyectos no hay portafolio, ni fases, ni nada que gestionar en las specs siguientes. Es el criterio R-2.1 de `prompt.md`.

**Prueba independiente**: con la cuenta de prueba del Superadmin, crear un proyecto asignado a un gerente, comprobar que aparece en el portafolio en la fase Inicio, cambiarle el gerente y comprobar en la bitácora el alta y la reasignación.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** crea un proyecto con un código, un nombre, una descripción opcional y un gerente activo, **entonces** el proyecto queda en la fase Inicio, en estado "En curso", asignado a ese gerente, y el alta queda en la bitácora con sus valores.
2. **Dado** el Superadmin, **cuando** intenta crear un proyecto con un código que ya existe (sin distinguir mayúsculas y minúsculas), sin nombre o con un gerente que no es un gerente activo, **entonces** el formulario muestra el error junto al campo afectado y conserva lo que ya había escrito.
3. **Dado** un proyecto, **cuando** el Superadmin corrige su nombre o su descripción, **entonces** el cambio se guarda y la bitácora registra los valores anterior y nuevo.
4. **Dado** un proyecto asignado a un gerente, **cuando** el Superadmin lo reasigna a otro gerente activo, **entonces** el nuevo gerente puede verlo y gestionarlo desde su siguiente petición, el anterior deja de verlo, y la bitácora registra el gerente anterior y el nuevo.
5. **Dado** un gerente, **cuando** intenta crear un proyecto, editar sus datos generales, cambiar su gerente o ponerlo en pausa (incluso en un proyecto suyo), **entonces** el sistema lo deniega.
6. **Dado** un proyecto en curso, **cuando** el Superadmin lo pone en pausa (o reanuda uno en pausa), **entonces** el estado cambia, el portafolio lo muestra y la bitácora registra el estado anterior y el nuevo.
7. **Dado** un proyecto cerrado, **cuando** el Superadmin intenta editarlo, **entonces** el sistema no lo permite y explica que el proyecto está cerrado.

---

### Historia 2 - Aislamiento: cada gerente solo ve sus proyectos (Prioridad: P1)

Un gerente solo ve y gestiona los proyectos que tiene asignados. Un proyecto ajeno no existe para él. El Superadmin ve todos los proyectos, pero no hace el trabajo del gerente.

**Por qué esta prioridad**: es el primer criterio de aceptación de `prompt.md` §8 (R-8.1) y el principio II de la constitución. La spec 002 dejó la regla probada con un doble; aquí se aplica a los proyectos reales.

**Prueba independiente**: con los datos de prueba (tres gerentes con proyectos distintos), comprobar con tests automáticos que cada gerente solo ve y modifica lo suyo, y que un proyecto ajeno responde como si no existiera.

**Escenarios de aceptación**:

1. **Dado** un gerente, **cuando** abre el listado de proyectos, **entonces** solo ve los proyectos que tiene asignados.
2. **Dado** un gerente y un proyecto asignado a otro gerente, **cuando** intenta abrirlo, cambiar su fase o cambiar el estado de uno de sus entregables, **entonces** el sistema responde como si el proyecto no existiera y el intento queda en la bitácora.
3. **Dado** el Superadmin, **cuando** abre el listado o el detalle de cualquier proyecto, **entonces** puede consultarlo completo.
4. **Dado** el Superadmin, **cuando** intenta hacer el trabajo del gerente (avanzar o retroceder de fase, o marcar un entregable), **entonces** el sistema lo deniega con un mensaje de acceso de solo lectura.

---

### Historia 3 - Avanzar de fase con los entregables obligatorios y una aprobación registrada (Prioridad: P1)

Cada proyecto recorre en orden Inicio → Planificación → Ejecución → Seguimiento y control → Cierre. El gerente asignado solo puede pasar a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos, y al hacerlo registra la aprobación obtenida: la fecha, el nombre y el rol de quien aprobó (por ejemplo, el sponsor o el comité de dirección) y un comentario. Al pasar la fase de Cierre, el proyecto queda cerrado. Si hace falta, el gerente puede volver a la fase anterior dejando el motivo.

**Por qué esta prioridad**: es el flujo estricto de `prompt.md` §3 y el segundo criterio de aceptación de §8 (R-8.2). El gerente gestiona su proyecto de forma completa e independiente (`prompt.md` §2). Las specs 004 a 009 dependen de este mecanismo.

**Prueba independiente**: con un proyecto de prueba que tiene sus entregables obligatorios completos, registrar el paso como gerente con los datos de la aprobación y comprobar la fase nueva, el historial y la bitácora; con otro que tiene entregables pendientes, comprobar que no se puede avanzar y que la pantalla dice qué falta.

**Escenarios de aceptación**:

1. **Dado** un proyecto cuya fase actual tiene algún entregable obligatorio pendiente, **cuando** el gerente quiere avanzar, **entonces** el sistema no se lo permite y le muestra la lista de entregables obligatorios que faltan.
2. **Dado** un proyecto en curso cuya fase actual tiene todos sus entregables obligatorios completos, **cuando** el gerente registra el paso a la fase siguiente con la fecha de la aprobación, el nombre y el rol de quien aprobó y un comentario, **entonces** el proyecto pasa a la fase siguiente, el historial de fases guarda esos datos junto con quién registró el paso y cuándo, y el paso queda en la bitácora.
3. **Dado** el formulario del paso de fase, **cuando** falta la fecha, el nombre, el rol o el comentario, o la fecha es posterior a hoy, **entonces** el formulario muestra el error junto al campo y conserva lo escrito.
4. **Dado** un gerente que tiene el detalle del proyecto abierto en dos pestañas, **cuando** registra el paso en las dos, **entonces** solo cuenta el primero; en el segundo el sistema avisa de que la fase del proyecto ya cambió y no avanza otra fase.
5. **Dado** cualquier proyecto, **cuando** alguien intenta saltar una fase (por ejemplo, de Inicio a Ejecución), **entonces** el sistema no lo permite: no existe ninguna forma de hacerlo.
6. **Dado** un proyecto en curso que no está en Inicio, **cuando** el gerente lo devuelve a la fase anterior tras confirmar y con un motivo, **entonces** el proyecto queda en esa fase, el historial guarda el retroceso con la fecha, quién lo hizo y el motivo, y queda en la bitácora.
7. **Dado** un proyecto en la fase de Cierre con todos sus entregables obligatorios completos, **cuando** el gerente registra el cierre con los datos de la aprobación tras confirmar, **entonces** el proyecto queda en estado "Cerrado", ya no admite más cambios de fase y el cierre queda en la bitácora.
8. **Dado** un proyecto en pausa o cerrado, **cuando** se intenta avanzar o retroceder de fase, **entonces** el sistema no lo permite y explica el motivo.
9. **Dado** el Superadmin, **cuando** intenta avanzar o retroceder la fase de cualquier proyecto, **entonces** el sistema lo deniega con un mensaje de acceso de solo lectura.

---

### Historia 4 - Ver en todo momento la fase y qué falta para avanzar (Prioridad: P1)

En cada pantalla de un proyecto se ve el progreso del ciclo de vida: las fases completadas, la actual y las pendientes, y qué falta para avanzar a la siguiente.

**Por qué esta prioridad**: es la navegación guiada por fases de `prompt.md` §5 (R-5.4) y el principio VI de la constitución.

**Prueba independiente**: abrir el detalle de proyectos de prueba en distintas fases y comprobar el indicador de progreso, la lista de entregables de la fase actual y el mensaje de qué falta.

**Escenarios de aceptación**:

1. **Dado** un proyecto en cualquier fase, **cuando** se abre su detalle, **entonces** el indicador muestra las cinco fases en orden, marca la actual y las completadas, y bajo la actual dice qué falta para avanzar (por ejemplo, "Faltan 2 entregables obligatorios" o "Lista para pasar a Planificación").
2. **Dado** el detalle de un proyecto, **cuando** se consulta la fase actual, **entonces** se ven todos sus entregables, cuáles son obligatorios, cuáles están completos (con fecha y quién) y a qué dominio de desempeño del PMBOK 7 contribuye cada uno.
3. **Dado** el detalle de un proyecto, **cuando** se consulta el historial de fases, **entonces** se ven todos los avances, retrocesos y el cierre con su fecha, la aprobación registrada (fecha, nombre y rol de quien aprobó), quién lo registró y su comentario o motivo, de la más reciente a la más antigua.
4. **Dado** un proyecto cerrado, **cuando** se abre su detalle, **entonces** el indicador muestra las cinco fases completadas y el proyecto como cerrado.

---

### Historia 5 - Configurar los entregables de cada fase (Prioridad: P2)

El Superadmin decide qué entregables tiene cada fase y cuáles son obligatorios para avanzar, a partir de un catálogo inicial basado en `prompt.md` §3. Puede añadir entregables propios de la organización.

**Por qué esta prioridad**: `prompt.md` §2 le pide al Superadmin definir plantillas; el catálogo inicial ya permite trabajar sin configurar nada.

**Prueba independiente**: con la cuenta del Superadmin, marcar un entregable como opcional, añadir uno nuevo obligatorio a una fase y comprobar el efecto en un proyecto que está en esa fase.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre la configuración de entregables, **entonces** ve, agrupados por fase y en orden, todos los entregables con su nombre, su descripción, sus dominios de desempeño, si es obligatorio y si está activo.
2. **Dado** el Superadmin, **cuando** marca un entregable como obligatorio u opcional, o cambia su nombre, su descripción o sus dominios, **entonces** el cambio se aplica a la fase actual de todos los proyectos desde ese momento y queda en la bitácora con los valores anterior y nuevo.
3. **Dado** el Superadmin, **cuando** añade un entregable nuevo a una fase, con al menos un dominio de desempeño, **entonces** aparece en esa fase de todos los proyectos y queda en la bitácora.
4. **Dado** el Superadmin, **cuando** desactiva un entregable, **entonces** deja de contar para avanzar de fase, sin borrar lo ya registrado en los proyectos.
5. **Dado** un gerente, **cuando** intenta abrir o cambiar la configuración de entregables, **entonces** el sistema lo deniega.
6. **Dado** un entregable manual (añadido por el Superadmin) en la fase actual de un proyecto, **cuando** el gerente asignado lo marca como completo con un comentario, **entonces** queda completo con la fecha, el gerente y el comentario, y queda en la bitácora; si después lo vuelve a abrir con un motivo, vuelve a estar pendiente.
7. **Dado** un entregable del catálogo inicial (lo cumple otra spec), **cuando** el gerente intenta marcarlo a mano, **entonces** el sistema no ofrece esa opción y explica dónde se completa.

---

### Historia 6 - Consultar el portafolio con filtros (Prioridad: P2)

El Superadmin consulta todos los proyectos de la organización y los filtra por fase, por gerente y por estado. El gerente ve la misma pantalla con solo sus proyectos.

**Por qué esta prioridad**: es la visión consolidada que pide `prompt.md` §1 para la PMO. El cuadro de mando con indicadores es de las specs 005 y 010.

**Prueba independiente**: con los datos de prueba, aplicar cada filtro y sus combinaciones y comprobar los resultados.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre el portafolio, **entonces** ve todos los proyectos, paginados y ordenados por nombre, con su código, nombre, gerente, fase actual, estado, días en la fase y entregables obligatorios completos frente al total de su fase.
2. **Dado** el Superadmin, **cuando** filtra por fase, gerente, estado o texto (código o nombre), de forma combinable, **entonces** solo ve los proyectos que cumplen todos los filtros, y los filtros se mantienen al cambiar de página.
3. **Dado** un filtro sin resultados, **cuando** se aplica, **entonces** la pantalla explica que no hay proyectos con esos criterios y ofrece quitar los filtros.
4. **Dado** un portafolio vacío, **cuando** el Superadmin lo abre, **entonces** un estado vacío explica cómo crear el primer proyecto.
5. **Dado** el Superadmin, **cuando** abre la pantalla de inicio, **entonces** ve el resumen del portafolio (proyectos por fase y los cambios de fase más recientes) en lugar de los avisos de "próximamente"; el cuadro de mando sigue anunciado para una versión posterior.
6. **Dado** un gerente, **cuando** abre la pantalla de inicio, **entonces** ve sus proyectos con su fase y qué falta para avanzar.

---

### Historia 7 - Estructura de la información del proyecto y datos de prueba para las specs 004 a 011 (Prioridad: P1)

El equipo necesita que toda la información de un proyecto tenga una estructura acordada (acta de constitución, interesados, líneas base con versiones, desglose del trabajo o backlog, cronograma, presupuesto, matriz RACI, riesgos, comunicaciones, tareas, horas, costos, incidentes, solicitudes de cambio, lecciones aprendidas e indicadores) y datos de prueba realistas de cada una. Además, necesita una forma acordada de pedir los indicadores de valor ganado y del cuadro de mando, aunque su cálculo lo construya la spec 008.

**Por qué esta prioridad**: es la base del trabajo en paralelo del ADR 0001. Sin ella, las specs 004 a 011 se bloquean unas a otras.

**Prueba independiente**: cargar los datos de prueba en un entorno local limpio y comprobar con tests que existen cinco proyectos en fases y estados de salud distintos, repartidos entre los tres gerentes, con datos coherentes de cada tipo de información según su fase.

**Escenarios de aceptación**:

1. **Dado** un entorno local o de pruebas limpio, **cuando** se cargan los datos de prueba, **entonces** existen 5 proyectos repartidos entre los 3 gerentes de prueba, al menos uno en cada fase y con estados de salud distintos (verde, amarillo y rojo).
2. **Dado** un proyecto de prueba en una fase, **cuando** se revisan sus datos, **entonces** tiene la información que corresponde a las fases que ya recorrió (por ejemplo, un proyecto en Ejecución tiene acta aprobada, interesados, líneas base, cronograma, presupuesto, riesgos, tareas, horas y costos) y no tiene la de fases posteriores (por ejemplo, no tiene informe de cierre).
3. **Dado** cualquier tipo de información del proyecto, **cuando** una spec necesita datos de prueba, **entonces** dispone de una forma documentada de generarlos con valores realistas y coherentes con su proyecto.
4. **Dado** cualquier tipo de información del proyecto, **cuando** se consulta la documentación, **entonces** se sabe qué datos tiene, qué guarda dentro de sí y qué relaciona con otros, por qué, y cómo se busca de forma eficiente.
5. **Dado** el entorno de producción, **cuando** se despliega, **entonces** no se cargan datos de prueba; solo el catálogo inicial de entregables y de indicadores.

---

### Casos límite

- **Código de proyecto con mayúsculas, minúsculas o espacios**: se normaliza (mayúsculas, sin espacios alrededor) para que `pry-001` y `PRY-001` sean el mismo código.
- **Gerente desactivado con proyectos asignados**: los proyectos siguen asignados y visibles para el Superadmin, que puede reasignarlos; el formulario de edición avisa de que el gerente actual está desactivado. Mientras no se cambie, el Superadmin puede guardar otros datos del proyecto sin reasignarlo; un gerente nuevo siempre debe estar activo.
- **Entregable que se reabre mientras el gerente rellena el paso de fase**: al registrar el paso se vuelven a comprobar los entregables obligatorios y no se avanza si falta alguno.
- **Entregable obligatorio desactivado o marcado opcional durante la fase**: deja de bloquear el paso desde ese momento.
- **Fase sin entregables obligatorios activos**: se puede avanzar directamente (el registro de la aprobación sigue siendo necesario).
- **Proyecto cerrado**: no admite pasos de fase ni cambios en sus datos generales, pero se puede consultar y sigue en el portafolio.
- **La bitácora no puede escribirse**: el alta, la edición, la reasignación, el avance, el retroceso, el cierre y el cambio de un entregable no se dan por hechos (FR-030 de la spec 002).
- **Dos pasos de fase a la vez** (dos pestañas o un doble envío): solo cuenta el primero; el segundo recibe un aviso de que la fase ya cambió.
- **Reasignación del gerente**: el gerente nuevo continúa desde la fase en la que está el proyecto; el historial conserva quién registró cada paso.
- **Portafolio con muchos proyectos**: el listado se pagina y los filtros responden en el tiempo de SC-004.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Portafolio de proyectos**

- **FR-001**: Solo el Superadmin MUST poder crear proyectos. Un proyecto tiene un código único (sin distinguir mayúsculas y minúsculas; de 3 a 20 caracteres entre letras, números y guiones), un nombre obligatorio (máximo 150 caracteres), una descripción opcional (máximo 2000 caracteres) y un gerente asignado, que MUST ser un gerente de proyecto activo.
- **FR-002**: Todo proyecto nuevo MUST empezar en la fase Inicio y en el estado "En curso".
- **FR-003**: Solo el Superadmin MUST poder editar los datos generales de un proyecto (nombre y descripción) y cambiar su gerente asignado por otro gerente activo. El código no cambia después del alta.
- **FR-004**: El sistema MUST registrar en la bitácora, dentro de la misma operación que el cambio, el alta de un proyecto, la edición de sus datos generales y el cambio de gerente, con los valores anterior y nuevo. Si la bitácora no puede escribirse, el cambio MUST NOT darse por hecho.
- **FR-005**: El portafolio MUST listar los proyectos paginados (25 por página) y ordenados por nombre, con código, nombre, gerente, fase actual, estado, días en la fase actual y entregables obligatorios completos frente al total de la fase actual, y MUST permitir filtrar por fase, gerente, estado y texto (código o nombre), de forma combinable, conservando los filtros al paginar.
- **FR-006**: Un proyecto MUST tener uno de estos estados: **En curso**, **En pausa** o **Cerrado**. Solo el Superadmin MUST poder poner en pausa un proyecto en curso o reanudar uno en pausa, desde la edición del proyecto; queda en la bitácora. Mientras está en pausa MUST NOT poder avanzarse ni retrocederse de fase. Un proyecto solo pasa a "Cerrado" al registrarse el paso de su fase de Cierre.

**Aislamiento por proyecto**

- **FR-007**: El sistema MUST aplicar a los proyectos la regla única de acceso de la spec 002: el Superadmin ve y administra cualquier proyecto pero no gestiona su contenido; un gerente ve y gestiona solo los proyectos que tiene asignados y no los administra.
- **FR-008**: El listado de proyectos, la pantalla de inicio y cualquier otro listado de proyectos MUST mostrar a un gerente solo sus proyectos asignados, y al Superadmin todos.
- **FR-009**: Cuando un gerente intenta acceder a un proyecto que no tiene asignado, el sistema MUST responder como si el proyecto no existiera, y MUST registrar el intento en la bitácora. Cuando el Superadmin intenta gestionar el contenido de un proyecto, o un gerente intenta administrarlo, MUST responder con un mensaje de acceso denegado.
- **FR-010**: Cada regla de acceso sobre los proyectos MUST estar cubierta por tests automáticos con el caso permitido y el denegado para cada rol, incluido el criterio "un gerente no puede ver ni modificar proyectos no asignados".

**Motor de fases**

- **FR-011**: Las fases MUST ser, en este orden: Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Un proyecto MUST estar siempre en exactamente una fase.
- **FR-012**: Cada fase MUST tener una lista de entregables. Cada entregable tiene un nombre, una descripción, uno o más dominios de desempeño del PMBOK 7 (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición e incertidumbre), si es obligatorio para avanzar y si está activo.
- **FR-013**: El sistema MUST incluir un catálogo inicial de entregables por fase basado en `prompt.md` §3, disponible en todos los entornos.
- **FR-014**: Solo el Superadmin MUST poder configurar los entregables: crear entregables nuevos en una fase, cambiar su nombre, su descripción, sus dominios y su orden, marcarlos como obligatorios u opcionales y activarlos o desactivarlos. Los entregables no se borran. Cada cambio MUST quedar en la bitácora.
- **FR-015**: El estado de cada entregable en cada proyecto (pendiente o completo, con la fecha, quién lo completó y un comentario o referencia) MUST quedar registrado, junto con quién y cuándo lo volvió a abrir. Hay dos modos de cumplimiento:
  - **Automático** (los del catálogo inicial): los marca como completos o los vuelve a abrir la spec dueña (004 a 009) cuando se cumple o deja de cumplirse su regla, con un mecanismo documentado y sin modificar esta spec. Nadie los marca a mano.
  - **Manual** (los que añade el Superadmin): el gerente asignado los marca como completos con un comentario obligatorio y los puede volver a abrir con un motivo obligatorio.
  Cada cambio de estado de un entregable MUST quedar en la bitácora.
- **FR-016**: Solo el gerente asignado MUST poder pasar su proyecto a la fase siguiente, y solo cuando el proyecto está en curso y todos los entregables obligatorios y activos de la fase actual están completos. El sistema MUST volver a comprobar esas condiciones al registrar el paso; si no se cumplen, MUST NOT avanzar y MUST indicar el motivo o los entregables que faltan.
- **FR-017**: Todo paso de fase MUST registrar la aprobación obtenida: fecha de la aprobación (no posterior a hoy), nombre y rol de quien aprobó (por ejemplo, el sponsor o el comité de dirección) y un comentario, todos obligatorios, además de quién registró el paso y cuándo (`prompt.md` §3).
- **FR-018**: El Superadmin MUST NOT poder avanzar ni retroceder la fase de un proyecto: su acceso al contenido es de solo lectura (`prompt.md` §2).
- **FR-019**: El sistema MUST impedir saltar fases. Solo el gerente asignado MUST poder devolver un proyecto en curso a la fase inmediatamente anterior, tras una confirmación y con un motivo obligatorio. Todo cambio de fase (avance, retroceso o cierre) MUST quedar registrado en el historial del proyecto y en la bitácora.
- **FR-020**: Al registrarse el paso de la fase de Cierre (tras una confirmación), el proyecto MUST quedar en estado "Cerrado" y MUST NOT admitir más cambios de fase (ni avances ni retrocesos) ni cambios de sus datos generales o de su estado.
- **FR-021**: El historial de fases de cada proyecto MUST conservar todos los avances, retrocesos y el cierre, con la aprobación registrada, quién lo registró, cuándo y el comentario o motivo, y MUST NOT poder modificarse ni borrarse.
- **FR-022**: Si se registran a la vez dos cambios de fase sobre el mismo proyecto (por ejemplo, desde dos pestañas), solo MUST contar el primero; el otro MUST recibir un aviso de que la fase ya cambió y MUST NOT cambiar la fase otra vez.

**Indicador de progreso**

- **FR-023**: Toda pantalla de un proyecto MUST mostrar el indicador de progreso del ciclo de vida con las cinco fases (completadas, actual y pendientes) y, bajo la fase actual, qué falta para avanzar: los entregables obligatorios pendientes, o que el proyecto está listo para pasar a la fase siguiente (o que está en pausa o cerrado).
- **FR-024**: El detalle de un proyecto MUST mostrar los entregables de la fase actual con su estado, si son obligatorios y sus dominios de desempeño, y el historial de fases.

**Pantalla de inicio**

- **FR-025**: La pantalla de inicio del Superadmin MUST mostrar el número de proyectos por fase, los cambios de fase más recientes con acceso a cada proyecto y un acceso al portafolio. El cuadro de mando sigue anunciado para una versión posterior (spec 005).
- **FR-026**: La pantalla de inicio del gerente MUST mostrar sus proyectos con su fase actual y qué falta para avanzar, con acceso a cada uno, o un estado vacío si no tiene ninguno.

**Información del proyecto para las specs 004 a 011 (contratos del dominio)**

- **FR-027**: El sistema MUST definir la estructura de toda la información de un proyecto que usan las specs 004 a 011: acta de constitución (con la aprobación del sponsor), interesados (con poder, interés y estrategia), plan del proyecto (enfoque de desarrollo y criterios de calidad y de aceptación), desglose del trabajo o backlog, cronograma con dependencias e hitos, presupuesto por partidas, equipo del proyecto, matriz RACI, riesgos (con probabilidad, impacto, severidad, respuesta, responsable y seguimiento), plan de comunicaciones, líneas base de alcance, cronograma y costo con versiones, tareas, horas, costos, incidentes, entregables al cliente con su aceptación, solicitudes de cambio con su análisis de impacto, lecciones aprendidas, informe de cierre, y catálogo y mediciones de indicadores.
- **FR-028**: Cada tipo de información MUST pertenecer a un proyecto y MUST respetar la misma regla de acceso que su proyecto.
- **FR-029**: Para cada tipo de información, el sistema MUST ofrecer una forma de generar datos de prueba realistas y coherentes con su proyecto, que las specs usan en sus tests.
- **FR-030**: Esta spec MUST NOT incluir pantallas ni reglas de negocio para esa información (las construyen las specs 004 a 011); solo su estructura, sus relaciones y sus datos de prueba.
- **FR-031**: El sistema MUST definir la forma de pedir, para un proyecto y una fecha de corte, los indicadores de valor ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) y los indicadores del cuadro de mando de `prompt.md` §4 (las cuatro perspectivas), sin calcularlos, junto con un sustituto con valores conocidos que las specs 005 y 010 usan en sus tests hasta que la spec 008 haga el cálculo real.
- **FR-032**: La documentación MUST describir, para cada tipo de información, qué datos guarda dentro de sí y cuáles relaciona con otros, con su justificación, y cómo se busca de forma eficiente.

**Datos de demostración**

- **FR-033**: En los entornos local y de pruebas, el sistema MUST poder cargar 5 proyectos de demostración repartidos entre los 3 gerentes de prueba de la spec 002, en distintas fases (al menos uno en cada una), en distintos estados (en curso, en pausa y cerrado) y con estados de salud distintos (verde, amarillo y rojo), con datos coherentes de cada tipo de información según su fase. Al menos un proyecto MUST tener todos sus entregables obligatorios completos (listo para avanzar) y otro MUST tener entregables obligatorios pendientes, para demostrar el motor de fases. La carga MUST poder repetirse sin duplicar datos, y MUST NOT ejecutarse en otros entornos.
- **FR-034**: El estado de salud de los datos de prueba MUST seguir los umbrales por defecto del catálogo inicial de indicadores: con el peor de CPI y SPI, verde si es ≥ 0,95, amarillo si está entre 0,85 y 0,95 y rojo si es < 0,85; un proyecto sin mediciones se considera verde.

**Interfaz**

- **FR-035**: Todas las pantallas de esta spec MUST construirse con los componentes y tokens del sistema de diseño (sin estilos propios), estar en español, cumplir WCAG 2.2 AA (etiquetas, errores en línea y resumen de errores, foco visible, uso completo con teclado), pedir confirmación antes de las acciones que no se pueden deshacer y mostrar las fechas en la zona horaria de presentación.

### Entidades clave

- **Proyecto**: proyecto de software del portafolio. Código, nombre, descripción, gerente asignado, estado, fase actual, fecha de entrada en la fase actual e historial de fases.
- **Entregable de fase (definición)**: elemento del catálogo de una fase. Clave estable, fase, nombre, descripción, dominios de desempeño, obligatorio, activo, orden y quién lo cumple (la spec dueña o el gerente).
- **Estado de un entregable en un proyecto**: si un entregable de la fase está completo en un proyecto, cuándo, quién lo completó y con qué comentario o referencia.
- **Transición de fase**: avance, retroceso o cierre del proyecto, registrados por el gerente asignado. Tipo, fases de origen y destino, aprobación obtenida (fecha, nombre y rol de quien aprobó; no aplica al retroceso), comentario o motivo, quién la registró y cuándo, y los entregables obligatorios completos en ese momento.
- **Catálogo de valores**: listas que el Superadmin podrá ajustar (tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de lecciones aprendidas), con sus valores iniciales.
- **Información del proyecto** (contratos para las specs 004 a 011): acta de constitución, interesado, plan del proyecto, elemento del desglose del trabajo o del backlog, actividad del cronograma, partida de presupuesto, miembro del equipo, asignación RACI, riesgo, comunicación, línea base (con versiones), tarea, registro de horas, costo, incidente, entregable al cliente, solicitud de cambio, lección aprendida, informe de cierre, indicador (catálogo) y medición de un indicador.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El Superadmin da de alta un proyecto y le asigna un gerente en menos de 1 minuto.
- **SC-002**: En el 100 % de los intentos de avanzar de fase con un entregable obligatorio pendiente o sin los datos de la aprobación, el sistema no lo permite y nombra lo que falta (comprobado con tests).
- **SC-003**: El 100 % de las combinaciones de rol, asignación y acción sobre los proyectos reales están cubiertas por tests con el caso permitido y el denegado, incluido "un gerente no puede ver ni modificar proyectos no asignados".
- **SC-004**: Con 1 000 proyectos en el portafolio, la primera página filtrada aparece en menos de 2 segundos.
- **SC-005**: Una persona que abre un proyecto identifica en menos de 10 segundos en qué fase está y qué falta para avanzar.
- **SC-006**: Con los datos de prueba cargados, cada spec de la 004 a la 011 encuentra al menos un proyecto con datos coherentes de cada tipo de información que necesita, sin crear datos a mano.
- **SC-007**: El 100 % de las acciones de esta spec (alta, edición, reasignación, pausa y reanudación, avance, retroceso y cierre, cambios de entregables y configuración) dejan su entrada en la bitácora.
- **SC-008**: Las pantallas de esta spec no tienen errores críticos en una revisión automática de accesibilidad WCAG 2.2 AA y se pueden usar solo con el teclado.
- **SC-009**: La cobertura de la lógica nueva (servicios y reglas de autorización) es ≥ 80 %.

## Supuestos

- Los roles, la regla de acceso por proyecto, la bitácora y los usuarios de prueba son los de la spec 002, sin cambios.
- Un proyecto tiene un único gerente asignado (supuesto de la spec 002).
- Las fechas previstas, el presupuesto preliminar y el sponsor del proyecto se registran en el acta de constitución (spec 004), no en los datos generales del portafolio, para no duplicarlos.
- El estado de salud de un proyecto (verde, amarillo o rojo) lo calculan los cuadros de mando (specs 005 y 010). Esta spec solo genera datos de prueba que producen estados de salud distintos.
- Los entregables del catálogo inicial que corresponden a otra spec (por ejemplo, el acta aprobada, de la 004) los marca como completos esa spec cuando exista; hasta entonces, los datos de prueba incluyen proyectos con esos entregables ya completos para poder demostrar el paso de fase.
- La moneda del portafolio es el dólar estadounidense (USD), la de Ecuador.
- El modo de solo lectura del contenido de un proyecto cerrado lo aplica la spec 009; esta spec impide los pasos de fase y la edición de sus datos generales.
- No se borran proyectos: un proyecto se cierra o se pone en pausa, para que la bitácora y el portafolio conserven su historia.
- Quedan fuera de esta spec la pantalla para editar los umbrales de los indicadores (spec 010) y la de los catálogos de valores, como los tipos de riesgo (asignada también a la spec 010 en el punto de control 1; research D-22). Aquí solo se definen su estructura y sus valores iniciales.
