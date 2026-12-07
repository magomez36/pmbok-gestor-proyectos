# Especificación: Fase de Inicio

**Rama**: `feature/spec-004-fase-inicio`

**Carpeta**: `specs/004-fase-inicio`

**Creada**: 2026-12-06

**Estado**: Implementada, en revisión. FR-020 queda pendiente de un punto de extensión en el detalle del proyecto de la 003 (research D-15, T040 bloqueada)

**Entrada**: descripción de `plan.md` §4 (spec 004): "En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación."

## Clarifications

### Session 2026-12-06

Modo autónomo autorizado por Valentina: en cada pregunta se adoptó la opción recomendada (registrado en `research.md`, D-01 a D-05).

- Q: ¿Quién figura como la persona que aprobó el acta: el sponsor registrado en el acta o cualquier nombre y rol que escriba el gerente? → A: El sponsor registrado en el acta. El formulario de aprobación muestra su nombre y su cargo (que hace de rol) sin poder cambiarlos; el gerente indica la fecha y el comentario. Así el "aprobado por el sponsor" que exige `prompt.md` §3 se cumple siempre y la aprobación cabe en la estructura del acta de la spec 003 sin cambiarla.
- Q: ¿Qué pasa si el gerente necesita corregir un acta ya aprobada? → A: Puede hacerlo mientras el proyecto está en Inicio, retirando antes la aprobación tras confirmar una advertencia: el acta vuelve a borrador, pierde la aprobación, el entregable del acta se reabre y todo queda en la bitácora. Hace falta una nueva aprobación del sponsor para avanzar.
- Q: ¿A partir de qué valor de la escala de 1 a 5 se considera alto el poder o el interés de un interesado? → A: Desde 3 (el valor medio cuenta como alto), para que ante la duda el interesado reciba más atención (gestión conservadora de interesados).
- Q: ¿En qué fases se puede cambiar el acta y el registro de interesados? → A: El acta solo en Inicio (es el documento que autoriza el proyecto; fuera de Inicio se muestra en modo lectura). El registro de interesados en cualquier fase mientras el proyecto no esté cerrado, porque el PMBOK 7 lo mantiene vivo durante todo el proyecto.
- Q: ¿Eliminar un interesado lo borra o lo deja inactivo? → A: Lo borra, tras confirmarlo; la bitácora conserva todos sus datos. No se puede borrar si forma parte de la audiencia de una comunicación del plan (spec 006), para no dejar referencias rotas.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son los dos roles de la spec 002:

- **Gerente de proyecto** (rol Administrador): elabora el acta de constitución de sus proyectos, registra la aprobación del sponsor y mantiene el registro de interesados. Solo trabaja sobre los proyectos que tiene asignados.
- **Superadmin** (líder de la PMO): consulta el acta, la aprobación, los interesados y la matriz de cualquier proyecto en modo lectura (`prompt.md` §2).

Dominios de desempeño del PMBOK 7 a los que contribuye la spec: **Interesados** (registro, análisis de poder e interés y estrategia de involucramiento) y **Enfoque de desarrollo y ciclo de vida** (el acta autoriza el proyecto y abre su ciclo de vida). Así lo indica el catálogo inicial de entregables de la spec 003.

### Historia 1 - Elaborar el acta de constitución (Prioridad: P1)

El gerente asignado redacta el acta de constitución de su proyecto: objetivo, justificación de negocio, alcance de alto nivel, presupuesto preliminar, fechas preliminares de inicio y fin, sponsor (nombre, cargo y correo), supuestos y restricciones. Puede guardarla y corregirla mientras está en borrador.

**Por qué esta prioridad**: el acta es el documento que autoriza el proyecto y el primer entregable obligatorio de la fase de Inicio (`prompt.md` §3). Sin ella el proyecto no puede avanzar.

**Prueba independiente**: con un gerente de prueba y un proyecto suyo en Inicio sin acta, crear el acta, comprobar que queda en borrador con sus datos, corregir el presupuesto y comprobar en la bitácora los valores anterior y nuevo.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Inicio sin acta, **cuando** su gerente la crea con todos los datos obligatorios, **entonces** el acta queda guardada en estado "Borrador" y la creación queda en la bitácora con sus valores.
2. **Dado** el formulario del acta, **cuando** el gerente deja un dato obligatorio vacío, pone una fecha de fin anterior o igual a la de inicio o un presupuesto que no es un importe positivo, **entonces** el formulario muestra el error junto al campo afectado y conserva lo que ya había escrito.
3. **Dado** un acta en borrador, **cuando** el gerente la corrige, **entonces** el cambio se guarda y la bitácora registra los valores anterior y nuevo de cada campo cambiado.
4. **Dado** un proyecto que ya tiene acta, **cuando** el gerente intenta crear otra, **entonces** el sistema lo lleva a la que ya existe (a su edición si está en borrador, o a su ficha si está aprobada): cada proyecto tiene una sola acta.
5. **Dado** un proyecto en Inicio sin acta, **cuando** el gerente abre la pantalla del acta, **entonces** ve un estado vacío que explica qué es el acta y le ofrece crearla.

---

### Historia 2 - Registrar la aprobación del sponsor (Prioridad: P1)

Cuando el sponsor aprueba el acta (por ejemplo, en un comité), el gerente registra esa aprobación: la fecha en que se aprobó, el nombre y el rol de quien aprobó (el sponsor que figura en el acta) y un comentario. El acta pasa a "Aprobada" y el entregable "Acta de constitución aprobada por el sponsor" de la fase de Inicio queda completo.

**Por qué esta prioridad**: el flujo estricto de `prompt.md` §3 exige la aprobación del sponsor; es uno de los dos entregables obligatorios que permiten pasar a Planificación.

**Prueba independiente**: con un acta en borrador, registrar la aprobación y comprobar el estado del acta, los datos de la aprobación, el entregable completo en el detalle del proyecto y la entrada en la bitácora.

**Escenarios de aceptación**:

1. **Dado** un acta en borrador, **cuando** el gerente registra la aprobación con una fecha que no es posterior a hoy y un comentario, **entonces** el acta pasa a "Aprobada", guarda la fecha, el nombre y el rol de quien aprobó, el comentario y quién registró la aprobación, el entregable de Inicio "Acta de constitución aprobada por el sponsor" queda completo, y todo queda en la bitácora en la misma operación.
2. **Dado** el formulario de aprobación, **cuando** el gerente deja la fecha o el comentario vacíos o pone una fecha futura, **entonces** el formulario muestra el error junto al campo y no se aprueba nada.
3. **Dado** un acta ya aprobada, **cuando** se intenta registrar otra aprobación (por ejemplo, con dos pestañas abiertas), **entonces** el sistema no la registra y avisa de que el acta ya está aprobada.
4. **Dado** un acta aprobada de un proyecto en Inicio, **cuando** el gerente quiere corregirla, **entonces** el sistema le pide antes confirmar que se retira la aprobación y le explica que el acta volverá a borrador y necesitará una nueva aprobación; al confirmar, el acta vuelve a "Borrador", el entregable del acta se reabre, la bitácora registra la aprobación retirada y el gerente puede editarla.

---

### Historia 3 - Registro de interesados (Prioridad: P1)

El gerente registra a los interesados del proyecto: nombre, rol o cargo, organización, correo opcional, si es interno o externo, nivel de poder (1 a 5), nivel de interés (1 a 5), estrategia de involucramiento y si es el sponsor. Puede corregirlos y eliminarlos. Con al menos un interesado registrado, el entregable "Registro de interesados con su poder e interés" de la fase de Inicio queda completo.

**Por qué esta prioridad**: es el segundo entregable obligatorio de Inicio y la base del dominio de desempeño Interesados.

**Prueba independiente**: con un proyecto en Inicio sin interesados, registrar uno, comprobar que el entregable queda completo, eliminarlo y comprobar que el entregable se reabre; todo en la bitácora.

**Escenarios de aceptación**:

1. **Dado** un proyecto sin interesados, **cuando** el gerente registra el primero con todos sus datos obligatorios, **entonces** el interesado queda guardado, el entregable "Registro de interesados con su poder e interés" queda completo y ambas cosas quedan en la bitácora en la misma operación.
2. **Dado** el formulario de un interesado, **cuando** el gerente deja vacío un dato obligatorio, pone un poder o un interés fuera de 1 a 5 o un correo no válido, **entonces** el formulario muestra el error junto al campo y conserva lo escrito.
3. **Dado** un interesado, **cuando** el gerente lo corrige, **entonces** el cambio se guarda y la bitácora registra los valores anterior y nuevo.
4. **Dado** un interesado, **cuando** el gerente lo elimina tras confirmarlo, **entonces** deja de aparecer en el registro y en la matriz, y la bitácora guarda sus datos; si era el último del proyecto, el entregable del registro de interesados se reabre.
5. **Dado** un proyecto sin interesados, **cuando** el gerente abre el registro, **entonces** ve un estado vacío que explica para qué sirve y le ofrece registrar el primero.

---

### Historia 4 - Matriz de poder e interés (Prioridad: P1)

El gerente y el Superadmin ven a los interesados del proyecto clasificados en los cuatro cuadrantes de la matriz de poder e interés: **Gestionar de cerca** (poder alto, interés alto), **Mantener satisfecho** (poder alto, interés bajo), **Mantener informado** (poder bajo, interés alto) y **Monitorear** (poder bajo, interés bajo). Cada cuadrante muestra cuántos interesados tiene y quiénes son, con su estrategia.

**Por qué esta prioridad**: la matriz es lo que pide `prompt.md` §3 ("registro de interesados con poder/interés") y lo que convierte el registro en una herramienta para decidir cómo involucrar a cada interesado.

**Prueba independiente**: con un proyecto con interesados en los cuatro cuadrantes, abrir la matriz y comprobar que cada uno está en su cuadrante, que se puede recorrer entera con el teclado y que un lector de pantalla anuncia el cuadrante, su descripción y cada interesado.

**Escenarios de aceptación**:

1. **Dado** un proyecto con interesados, **cuando** se abre la matriz, **entonces** cada interesado aparece en un único cuadrante según su poder y su interés, y cada cuadrante muestra su nombre, la estrategia recomendada y el número de interesados.
2. **Dado** un cuadrante sin interesados, **cuando** se muestra la matriz, **entonces** el cuadrante indica que está vacío en lugar de quedar en blanco.
3. **Dado** una persona que usa solo el teclado o un lector de pantalla, **cuando** recorre la matriz, **entonces** puede llegar a cada cuadrante y a cada interesado en un orden lógico, sabe en qué cuadrante está y qué significa, y la información no depende solo del color ni de la posición, tanto en modo claro como en modo oscuro.
4. **Dado** un gerente, **cuando** cambia el poder o el interés de un interesado, **entonces** la matriz lo muestra en su nuevo cuadrante.

---

### Historia 5 - Aislamiento y solo lectura (Prioridad: P1)

Un gerente solo ve y gestiona el acta y los interesados de sus proyectos. Para él, los de un proyecto ajeno no existen. El Superadmin los ve todos, pero no puede cambiarlos.

**Por qué esta prioridad**: es el primer criterio de aceptación de `prompt.md` §8 (R-8.1) y el principio II de la constitución.

**Prueba independiente**: con tests automáticos para cada pantalla y acción de esta spec: el gerente asignado puede, un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora, y el Superadmin lee pero recibe "acceso de solo lectura" al intentar cambiar algo.

**Escenarios de aceptación**:

1. **Dado** un gerente y un proyecto asignado a otro gerente, **cuando** intenta ver o cambiar su acta, su aprobación o sus interesados, **entonces** el sistema responde como si el proyecto no existiera y el intento queda en la bitácora.
2. **Dado** el Superadmin, **cuando** abre el acta, el registro de interesados o la matriz de cualquier proyecto, **entonces** los ve completos, sin acciones de edición.
3. **Dado** el Superadmin, **cuando** intenta crear, editar, aprobar o eliminar algo de esta spec, **entonces** el sistema lo deniega con el mensaje de acceso de solo lectura y el intento queda en la bitácora.

---

### Historia 6 - Fase de Inicio completa y paso a Planificación (Prioridad: P1)

Con el acta aprobada y al menos un interesado registrado, los dos entregables obligatorios de Inicio están completos y el detalle del proyecto (spec 003) permite al gerente registrar el paso a Planificación. Las pantallas de esta spec muestran en todo momento la fase del proyecto y qué falta para avanzar.

**Por qué esta prioridad**: es el criterio clave de la spec en `plan.md` §4 y el resultado que necesita el MVP.

**Prueba independiente**: con un proyecto en Inicio, aprobar el acta y registrar un interesado, y comprobar que el detalle del proyecto ofrece "Pasar a Planificación"; con solo uno de los dos, comprobar que no y que la pantalla dice qué falta.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Inicio con el acta aprobada y al menos un interesado, **cuando** el gerente abre el detalle del proyecto, **entonces** los dos entregables obligatorios de Inicio aparecen completos y puede registrar el paso a Planificación.
2. **Dado** un proyecto en Inicio con el acta en borrador o sin interesados, **cuando** el gerente abre cualquier pantalla de esta spec o el detalle del proyecto, **entonces** ve el indicador del ciclo de vida y qué falta para avanzar.
3. **Dado** un proyecto que ya pasó a Planificación (o más allá), **cuando** el gerente abre el acta, **entonces** la ve en modo lectura con un aviso de que el acta solo se cambia en la fase de Inicio; el registro de interesados sigue pudiendo actualizarse.

### Casos límite

- **Proyecto cerrado**: el acta, la aprobación y los interesados se pueden consultar, pero no cambiar; el sistema explica que el proyecto está cerrado.
- **Proyecto en pausa**: el trabajo de esta spec sigue disponible (la pausa solo impide cambiar de fase, spec 003).
- **Proyecto fuera de Inicio sin acta** (datos antiguos o incompletos): el acta no se puede crear fuera de Inicio; la pantalla lo explica y remite al retroceso de fase de la spec 003 si hiciera falta.
- **Eliminar el último interesado de un proyecto que ya está en Planificación o después**: se permite; el entregable de Inicio se reabre, pero no afecta al avance de la fase actual (solo cuentan los entregables de la fase actual, spec 003).
- **Eliminar un interesado que forma parte de la audiencia de una comunicación del plan** (spec 006): no se permite; el sistema explica que primero hay que quitarlo de esas comunicaciones.
- **Dos interesados con el mismo nombre**: se permite (puede haber homónimos); el cargo y la organización los distinguen.
- **Poder o interés en el valor medio (3)**: cuenta como alto, para que ante la duda el interesado reciba más atención.
- **Ningún interesado marcado como sponsor**: se permite; la matriz avisa de que el sponsor del acta no figura en el registro, como recordatorio.
- **Dos personas editan el acta a la vez** (dos pestañas): gana la última que guarda; la bitácora conserva ambas versiones. Dos aprobaciones a la vez: solo cuenta la primera.
- **La bitácora no puede escribirse**: ninguna acción de esta spec se da por hecha, ni tampoco el cambio de estado del entregable (FR-030 de la spec 002).
- **Gerente reasignado**: el gerente nuevo continúa con el acta y los interesados existentes; la bitácora conserva quién hizo cada cambio.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Acta de constitución**

- **FR-001**: Cada proyecto MUST tener como máximo un acta de constitución. El acta tiene objetivo (obligatorio, máximo 2000 caracteres), justificación de negocio (obligatoria, máximo 2000), alcance de alto nivel (obligatorio, máximo 4000), presupuesto preliminar (importe positivo en dólares con hasta dos decimales), fecha preliminar de inicio y fecha preliminar de fin (obligatorias; la de fin posterior a la de inicio), sponsor (nombre y cargo obligatorios, máximo 150 caracteres cada uno; correo opcional y válido), supuestos y restricciones (al menos uno de cada, hasta 20 por lista, cada uno de máximo 500 caracteres) y un estado: **Borrador** o **Aprobada**.
- **FR-002**: Solo el gerente asignado MUST poder crear y editar el acta, y solo mientras el proyecto está en la fase de Inicio y no está cerrado. Fuera de Inicio el acta MUST mostrarse en modo lectura con el motivo.
- **FR-003**: Un acta nueva MUST quedar en estado Borrador.
- **FR-004**: Un acta aprobada MUST NOT editarse directamente. Para corregirla, el gerente MUST retirar antes su aprobación, después de confirmar una advertencia que explica las consecuencias: el acta vuelve a Borrador, pierde la aprobación (que queda en la bitácora) y el entregable del acta se reabre.

**Aprobación del sponsor**

- **FR-005**: El gerente asignado MUST poder registrar la aprobación de un acta en borrador del proyecto en Inicio, indicando la fecha de la aprobación (no posterior a hoy) y un comentario (obligatorio, máximo 1000 caracteres). El nombre y el rol de quien aprobó MUST ser los del sponsor que figura en el acta, que el formulario muestra sin poder cambiarlos.
- **FR-006**: Al registrar la aprobación, el acta MUST pasar a Aprobada y guardar la fecha, el nombre y el rol de quien aprobó, el comentario y quién la registró; en la misma operación MUST completarse el entregable de Inicio "Acta de constitución aprobada por el sponsor", con una referencia al acta.
- **FR-007**: Un acta ya aprobada MUST NOT poder aprobarse de nuevo: si dos registros llegan a la vez, solo cuenta el primero y el segundo recibe un aviso.

**Registro de interesados**

- **FR-008**: El gerente asignado MUST poder registrar, editar y eliminar interesados de su proyecto mientras no esté cerrado, en cualquier fase. Un interesado tiene nombre (obligatorio, máximo 150 caracteres), rol o cargo (obligatorio, máximo 150), organización (obligatoria, máximo 150), correo (opcional y válido), si es interno o externo, poder (entero de 1 a 5), interés (entero de 1 a 5), estrategia de involucramiento (obligatoria, máximo 1000 caracteres) y si es el sponsor.
- **FR-009**: Eliminar un interesado MUST pedir confirmación antes. MUST NOT poder eliminarse un interesado que figura en la audiencia de una comunicación del proyecto; el sistema MUST explicar por qué.
- **FR-010**: Cuando el proyecto pasa a tener al menos un interesado, MUST completarse el entregable de Inicio "Registro de interesados con su poder e interés"; cuando se elimina el último, MUST reabrirse. Ambas cosas en la misma operación que el alta o la baja.
- **FR-011**: El registro de interesados MUST listarse paginado (20 por página) y ordenado por nombre, con nombre, cargo, organización, interno o externo, poder, interés, cuadrante y si es el sponsor.

**Matriz de poder e interés**

- **FR-012**: El sistema MUST clasificar a cada interesado en un único cuadrante: poder alto es 3 o más, interés alto es 3 o más. Cuadrantes: Gestionar de cerca (poder alto, interés alto), Mantener satisfecho (poder alto, interés bajo), Mantener informado (poder bajo, interés alto) y Monitorear (poder bajo, interés bajo).
- **FR-013**: La matriz MUST mostrar los cuatro cuadrantes con su nombre, su estrategia recomendada, el número de interesados y, para cada interesado, su nombre, su cargo, su poder, su interés y un enlace a su ficha. Un cuadrante vacío MUST decirlo.
- **FR-014**: La matriz MUST cumplir WCAG 2.2 AA en modo claro y oscuro: estructura con títulos y listas que un lector de pantalla anuncia, recorrido completo con el teclado en el mismo orden en que se ven los cuadrantes (primero la fila de poder alto y, en cada fila, de interés bajo a alto, como en la matriz clásica), ejes rotulados con texto, foco visible y ninguna información transmitida solo por el color o la posición.
- **FR-015**: El formulario del interesado MUST explicar, como ayuda para elegir el poder y el interés y escribir la estrategia, qué cuadrante corresponde a cada combinación y su estrategia recomendada; la ficha y el registro MUST mostrar el cuadrante resultante de cada interesado.

**Acceso, trazabilidad y navegación**

- **FR-016**: Todas las pantallas y acciones de esta spec MUST aplicar la regla de acceso por proyecto de la spec 002: el gerente asignado gestiona; un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora; el Superadmin solo lee y recibe "acceso de solo lectura" si intenta cambiar algo.
- **FR-017**: El sistema MUST registrar en la bitácora, dentro de la misma operación que el cambio, la creación y la edición del acta (con los valores anterior y nuevo), la aprobación, la retirada de una aprobación por edición, y el alta, la edición y la baja de cada interesado. Si la bitácora no puede escribirse, el cambio MUST NOT darse por hecho.
- **FR-018**: Toda pantalla de esta spec MUST mostrar el indicador del ciclo de vida del proyecto (spec 003) y enlazar con el detalle del proyecto.
- **FR-019**: Las fechas MUST mostrarse en la zona horaria de presentación del sistema y el presupuesto con el formato de moneda del sistema (dólares, separador de miles y dos decimales).
- **FR-020**: Desde el detalle del proyecto MUST poder llegarse al acta y al registro de interesados de ese proyecto.
- **FR-021**: Cada regla de acceso y cada criterio de aceptación de esta spec MUST estar cubierto por tests automáticos, incluido el caso denegado para cada rol.

### Entidades clave

- **Acta de constitución**: una por proyecto. Objetivo, justificación de negocio, alcance de alto nivel, presupuesto preliminar, fechas preliminares, sponsor (nombre, cargo, correo), supuestos, restricciones, estado y aprobación (fecha, quién aprobó y su rol, comentario y quién la registró). Estructura definida por la spec 003.
- **Interesado**: persona o grupo con interés en el proyecto. Nombre, cargo, organización, correo, interno o externo, poder, interés, estrategia de involucramiento y si es el sponsor. Estructura definida por la spec 003.
- **Cuadrante de la matriz**: clasificación calculada (no se guarda) de un interesado según su poder y su interés, con su estrategia recomendada.
- **Entregables de Inicio** (spec 003): "Acta de constitución aprobada por el sponsor" y "Registro de interesados con su poder e interés", que esta spec completa o reabre.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un gerente redacta y guarda un acta completa en menos de 10 minutos, y registra un interesado en menos de 1 minuto.
- **SC-002**: En el 100 % de los casos, un proyecto en Inicio con el acta aprobada y al menos un interesado tiene completos los dos entregables obligatorios de la fase, y con cualquiera de los dos pendiente no puede pasar a Planificación (comprobado con tests).
- **SC-003**: El 100 % de las combinaciones de rol, asignación y acción de esta spec están cubiertas por tests con el caso permitido y el denegado.
- **SC-004**: El 100 % de las acciones de esta spec dejan su entrada en la bitácora con quién, qué, cuándo y los valores anterior y nuevo.
- **SC-005**: Una persona que abre la matriz identifica en menos de 10 segundos qué interesados hay que gestionar de cerca.
- **SC-006**: Las pantallas de esta spec, incluida la matriz, no tienen errores en una revisión automática de accesibilidad WCAG 2.2 AA, en modo claro y oscuro, y se pueden usar enteras solo con el teclado.
- **SC-007**: La cobertura de la lógica nueva (servicios y reglas de autorización) es ≥ 80 %.

## Supuestos

- Los roles, la regla de acceso por proyecto, la bitácora, el motor de fases, los entregables de fase, el indicador del ciclo de vida y la estructura del acta y de los interesados son los de las specs 002 y 003, sin cambios.
- El sponsor que aprueba el acta no es usuario del sistema: el gerente registra la aprobación que obtuvo (por ejemplo, en un comité), igual que en el paso de fase de la spec 003.
- El rol de quien aprueba el acta es el cargo del sponsor registrado en el acta; para que quien aprobó y el acta aprobada coincidan, un acta aprobada no se edita: para cambiar el sponsor hay que retirar antes la aprobación (FR-004).
- El paso a Planificación lo registra el gerente desde el detalle del proyecto (spec 003); esta spec solo completa los entregables que lo permiten.
- Los proyectos de demostración de la spec 003 ya tienen actas e interesados coherentes con su fase; esta spec no añade datos de demostración.
- La moneda es el dólar estadounidense (USD), como en la spec 003.
- El registro de interesados se mantiene durante todo el proyecto (dominio Interesados del PMBOK 7); el acta, en cambio, se fija en Inicio. Los cambios posteriores del acta quedan fuera del alcance (los cambios de las líneas base son de la spec 008).
- Quedan fuera de esta spec el plan de comunicaciones con los interesados (spec 006), la satisfacción del sponsor como indicador (spec 010) y la exportación del acta a PDF.
