# Especificación: Fase de Cierre

**Rama**: `feature/spec-009-fase-cierre`

**Carpeta**: `specs/009-fase-cierre`

**Creada**: 2026-12-08

**Estado**: Aclarada (2026-12-08), lista para el plan

**Entrada**: descripción de `plan.md` §4 (spec 009): "Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio."

## Clarifications

### Session 2026-12-08

Modo autónomo autorizado por Valentina: en cada pregunta se adoptó la opción recomendada, según `plan.md`, la constitución, `docs/contratos.md` y el PMBOK 7 (registrado en `research.md`, D-01 a D-05). Ninguna decisión cambia un contrato de la 003 ni el comportamiento de otra spec.

- Q: ¿Qué ve de otro proyecto un gerente en la biblioteca de lecciones, si el principio II le impide acceder a proyectos ajenos? → A: Ve el contenido de la lección (título, descripción, recomendación, tipo, categoría, fase, dominios y año de cierre), que es un activo de la organización que `plan.md` quiere compartir, pero no el código, el nombre ni el enlace del proyecto: aparece como "Otro proyecto del portafolio". El Superadmin y el gerente del proyecto ven el proyecto (FR-015, FR-016).
- Q: ¿Quién aprueba el informe final y quién aprueba el cierre? → A: El gerente aprueba el informe, que queda fijado (como el resto de los documentos del proyecto, `aprobado_por` es quien lo aprueba en el sistema); la aprobación del cierre la da el sponsor y el gerente la registra con su fecha, nombre, rol y comentario, como en los demás pasos de fase de la 003 (FR-008, FR-011).
- Q: ¿Cuándo cuenta como terminado un elemento del alcance en el informe? → A: Un elemento final de la línea base de alcance (sin hijos) cuenta como terminado si tiene al menos una actividad que no es hito y todas están al 100 %; uno sin actividades cuenta como no terminado y el informe lo dice (FR-006).
- Q: ¿Qué pasa si, con un entregable del Cierre ya completo, su condición deja de cumplirse por un cambio hecho en otra pantalla (un entregable rechazado en la 007, una solicitud nueva o una lección nueva en la 008)? → A: Esta spec vuelve a comprobar las tres condiciones en cada una de sus acciones y al intentar cerrar, y reabre el entregable que ya no se cumple, con el motivo. Las pantallas del cierre muestran siempre la situación real aunque el entregable siga marcado (FR-003, FR-012).
- Q: ¿Se registran las lecciones de cierre con un formulario propio de esta spec? → A: No: se registran con la pantalla de lecciones de la spec 008, que las guarda con la fase actual (Cierre); esta spec enlaza con ella, las consolida y no duplica el formulario (FR-009).

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son los dos roles de la spec 002:

- **Gerente de proyecto** (rol Administrador): prepara el cierre de sus proyectos y registra la aprobación del cierre que da el sponsor.
- **Superadmin** (líder de la PMO): consulta el cierre de cualquier proyecto en modo lectura.

Las dos personas consultan la biblioteca de lecciones aprendidas de los proyectos cerrados.

Dominios de desempeño del PMBOK 7 a los que contribuye la spec: **Entrega** (aceptación formal de los entregables), **Medición** (informe final frente a las líneas base, con los indicadores finales del valor ganado) y, con las lecciones aprendidas, **Equipo** y **Planificación** de los proyectos siguientes. Así lo indica el catálogo inicial de entregables de la spec 003 (`cierre.aceptacion_entregables`, `cierre.informe_final`, `cierre.lecciones_aprendidas`).

### Historia 1 - Aceptación formal de los entregables (Prioridad: P1)

El gerente revisa que todos los entregables al cliente (spec 007) están aceptados y que no queda ninguna solicitud de cambio pendiente (spec 008), y registra la aceptación formal: quién la da por parte del cliente, con qué rol, en qué fecha y con qué comentario.

**Por qué esta prioridad**: es el primer criterio clave de `plan.md` §4: "no se puede cerrar con entregables sin aceptar ni con cambios pendientes".

**Prueba independiente**: con un proyecto en Cierre con todos sus entregables aceptados y sin cambios pendientes, registrar la aceptación formal y comprobar que el entregable "Aceptación formal de todos los entregables" queda completo; con un entregable presentado sin decidir o una solicitud en análisis, comprobar que no se puede y que el sistema dice qué falta.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Cierre con al menos un entregable al cliente, todos aceptados, y sin solicitudes de cambio registradas ni en análisis, **cuando** el gerente registra la aceptación formal con el nombre y el rol de quien acepta, la fecha (no posterior a hoy) y un comentario, **entonces** el entregable de fase queda completo con esa referencia y la acción queda en la bitácora.
2. **Dado** un entregable al cliente en trabajo, presentado o rechazado, o ninguno, **cuando** el gerente abre la aceptación formal, **entonces** ve la lista de entregables con su estado y el motivo por el que no se puede registrar, y la acción no está disponible.
3. **Dado** una solicitud de cambio registrada o en análisis, **cuando** el gerente abre la aceptación formal, **entonces** la ve en la lista de pendientes y no puede registrar la aceptación hasta que se decida.
4. **Dado** el formulario de la aceptación, **cuando** falta el nombre, el rol o el comentario, o la fecha es posterior a hoy, **entonces** el formulario muestra el error junto al campo y conserva lo escrito.

---

### Historia 2 - Informe final frente a las líneas base (Prioridad: P1)

El gerente prepara el informe final. El sistema calcula la comparación entre las líneas base vigentes (spec 006, con los cambios aprobados de la 008) y el resultado real (specs 007 y 008): alcance (elementos planificados y terminados), cronograma (fin planificado y fin real, hitos cumplidos), costo (presupuesto, costo real y los indicadores finales del valor ganado: valor ganado, CPI, SPI y estimación a la conclusión) y calidad (los criterios de calidad del plan que el gerente marca como cumplidos). El gerente escribe el resumen, un comentario por cada dimensión y las conclusiones, y aprueba el informe, que queda fijado.

**Por qué esta prioridad**: el informe final es un entregable obligatorio del Cierre y el principal resultado del dominio de Medición en el cierre.

**Prueba independiente**: con un proyecto en Cierre con líneas base y registros reales conocidos, guardar el informe y comprobar las cifras de cada dimensión; aprobarlo y comprobar que el entregable "Informe final frente a las líneas base" queda completo y que el informe ya no se puede editar.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Cierre, **cuando** el gerente abre el informe final, **entonces** ve la comparación calculada en las cuatro dimensiones, con cada cifra planificada junto a la real y la diferencia en texto.
2. **Dado** el formulario del informe, **cuando** el gerente escribe el resumen, las conclusiones, los comentarios y marca los criterios de calidad cumplidos, y lo guarda, **entonces** el informe guarda el texto y una foto de la comparación de ese momento, y la acción queda en la bitácora con los valores anterior y nuevo.
3. **Dado** un informe guardado, **cuando** el gerente lo aprueba, **entonces** la comparación se recalcula por última vez, el informe queda aprobado con la fecha y quién lo aprobó, ya no se puede editar y el entregable de fase queda completo.
4. **Dado** un informe aprobado de un proyecto sin cerrar, **cuando** el gerente lo reabre tras confirmarlo, **entonces** vuelve a ser editable y el entregable de fase se reabre con el motivo.
5. **Dado** el formulario, **cuando** falta el resumen o las conclusiones, o algún texto supera su longitud, **entonces** el formulario muestra el error junto al campo y conserva lo escrito.

---

### Historia 3 - Consolidación de las lecciones aprendidas (Prioridad: P1)

El gerente ve todas las lecciones aprendidas del proyecto (las registradas durante el seguimiento en la spec 008 y las del cierre), agrupadas por fase, y las consolida: quedan fijadas como el registro final del proyecto.

**Por qué esta prioridad**: es el tercer entregable obligatorio del Cierre y lo que permite que las lecciones lleguen a otros proyectos.

**Prueba independiente**: con un proyecto en Cierre con lecciones de varias fases, registrar una lección de cierre, consolidarlas y comprobar que todas quedan consolidadas, que ya no se pueden editar y que el entregable "Lecciones aprendidas consolidadas" queda completo.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Cierre, **cuando** el gerente abre las lecciones, **entonces** las ve agrupadas por fase, cada una con su tipo (lo que funcionó o lo que mejorar), categoría, recomendación y si está consolidada, y tiene un acceso para registrar una lección de cierre.
2. **Dado** al menos una lección sin consolidar, **cuando** el gerente las consolida tras confirmarlo, **entonces** todas las lecciones del proyecto quedan consolidadas, la acción queda en la bitácora con cuáles se consolidaron y el entregable de fase queda completo.
3. **Dado** un proyecto sin ninguna lección, **cuando** el gerente intenta consolidar, **entonces** el sistema no lo permite y explica que hace falta al menos una.
4. **Dado** lecciones consolidadas, **cuando** se registra una lección nueva, **entonces** el entregable de fase se reabre en la siguiente comprobación y la pantalla muestra cuántas faltan por consolidar.

---

### Historia 4 - Aprobación del cierre y archivo del proyecto (Prioridad: P1)

Con los tres entregables del Cierre completos, el gerente registra la aprobación del cierre que da el sponsor (fecha, nombre, rol y comentario). Antes de cerrar, el sistema vuelve a comprobar que todo sigue cumpliéndose. El proyecto queda cerrado y archivado en solo lectura para todos: se puede consultar entero y sigue contando en los cuadros de mando del portafolio.

**Por qué esta prioridad**: es el objetivo de la fase y el último paso del ciclo de vida del proyecto.

**Prueba independiente**: completar los tres entregables, registrar la aprobación del cierre y comprobar que el proyecto queda cerrado con su fecha, que el historial de fases tiene el cierre con la aprobación y que ninguna pantalla de ninguna fase permite cambiar nada.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Cierre con los tres entregables completos y las condiciones vigentes, **cuando** el gerente registra la aprobación del cierre y lo confirma, **entonces** el proyecto queda cerrado con su fecha de cierre y la aprobación en el historial de fases, y la acción queda en la bitácora.
2. **Dado** un entregable del Cierre pendiente, **cuando** el gerente abre la aprobación del cierre, **entonces** ve qué falta y la acción no está disponible.
3. **Dado** un entregable completo cuya condición dejó de cumplirse (por ejemplo, un entregable al cliente rechazado después de la aceptación formal, una solicitud de cambio nueva o una lección sin consolidar), **cuando** el gerente intenta cerrar, **entonces** el sistema reabre ese entregable con el motivo, no cierra el proyecto y explica qué falta.
4. **Dado** un proyecto cerrado, **cuando** cualquier persona abre sus pantallas de cualquier fase, **entonces** las ve en modo lectura con el aviso de que el proyecto está cerrado, y cualquier intento de cambio se rechaza sin cambiar nada.
5. **Dado** un proyecto cerrado, **cuando** el Superadmin consulta el portafolio y los cuadros de mando, **entonces** el proyecto aparece como cerrado y cuenta en ellos.

---

### Historia 5 - Biblioteca de lecciones aprendidas del portafolio (Prioridad: P2)

Las lecciones consolidadas de los proyectos cerrados quedan disponibles para los demás proyectos: cualquier persona del sistema puede buscarlas por texto y filtrarlas por categoría, tipo, fase y dominio de desempeño.

**Por qué esta prioridad**: cumple "sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio", pero no bloquea el cierre.

**Prueba independiente**: con dos proyectos cerrados de gerentes distintos, buscar una palabra de una lección y comprobar que aparece, que la de un proyecto sin cerrar no aparece y que un gerente solo ve el nombre y el enlace de los proyectos que puede consultar.

**Escenarios de aceptación**:

1. **Dado** lecciones consolidadas de proyectos cerrados, **cuando** una persona abre la biblioteca, **entonces** las ve de la más reciente a la más antigua, con su título, descripción, recomendación, tipo, categoría, fase, dominios y año de cierre del proyecto, paginadas.
2. **Dado** la biblioteca, **cuando** la persona busca un texto o filtra por categoría, tipo, fase o dominio, **entonces** solo ve las lecciones que cumplen todo lo elegido; sin resultados, ve un mensaje que lo explica.
3. **Dado** una lección de un proyecto que la persona no puede consultar, **cuando** la ve en la biblioteca, **entonces** el proyecto se muestra como "Otro proyecto del portafolio", sin nombre, código ni enlace; con uno que sí puede consultar, se muestran su código, su nombre y el enlace.
4. **Dado** un proyecto sin cerrar, **cuando** alguien abre la biblioteca, **entonces** sus lecciones no aparecen, aunque estén consolidadas.

---

### Historia 6 - Aislamiento, solo lectura y navegación (Prioridad: P1)

Cada pantalla del cierre aplica la regla de acceso por proyecto, muestra el indicador del ciclo de vida y se enlaza con las demás; un resumen del cierre reúne los tres entregables con lo que falta.

**Por qué esta prioridad**: es el primer criterio de aceptación de `prompt.md` §8 (R-8.1) y el principio II de la constitución.

**Prueba independiente**: tests automáticos de cada pantalla y acción: el gerente asignado puede, un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora, el Superadmin lee pero recibe "acceso de solo lectura" al intentar cambiar algo.

**Escenarios de aceptación**:

1. **Dado** un gerente ajeno, **cuando** abre cualquier pantalla o envía cualquier acción del cierre de un proyecto, **entonces** recibe "no encontrado", no cambia nada y el intento queda en la bitácora.
2. **Dado** el Superadmin, **cuando** abre las pantallas del cierre, **entonces** las ve sin acciones; **cuando** intenta cambiar algo, **entonces** recibe "acceso de solo lectura" y el intento queda en la bitácora.
3. **Dado** el gerente asignado, **cuando** abre el resumen del cierre, **entonces** ve los tres entregables con su estado y el motivo de los pendientes, y los accesos a cada pantalla.
4. **Dado** el detalle de un proyecto, **cuando** una persona que puede consultarlo lo abre, **entonces** ve en "Accesos del proyecto" el acceso al cierre, con su estado, y el acceso a la biblioteca de lecciones.

---

### Casos límite

- **Proyecto en Inicio, Planificación, Ejecución o Seguimiento y control**: el cierre se puede consultar pero no cambiar; la pantalla explica que el cierre se prepara en la fase de Cierre.
- **Proyecto en pausa**: el cierre se puede consultar pero no cambiar, porque la pausa impide cambiar de fase y cerrar.
- **Proyecto que vuelve de Cierre a Seguimiento y control**: lo registrado en el cierre se conserva y vuelve a ser editable al volver a la fase de Cierre.
- **Sin entregables al cliente**: la aceptación formal no se puede registrar (hace falta al menos uno aceptado).
- **Proyecto sin líneas base vigentes o sin criterios de calidad**: el informe se puede preparar; la comparación indica "sin línea base" o "sin criterios de calidad" en esa dimensión.
- **Actividades sin terminar**: el fin real queda como "sin terminar" y el informe lo dice.
- **Dos aprobaciones del informe o dos cierres a la vez**: solo cuenta el primero; el segundo recibe un aviso.
- **La bitácora no puede escribirse**: ninguna acción de esta spec se da por hecha.
- **Gerente reasignado**: el gerente nuevo continúa con lo registrado; la bitácora conserva quién hizo cada cambio.
- **Proyecto cerrado**: no se puede reabrir (el ciclo de vida de la spec 003 no lo permite).

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Reglas generales**

- **FR-001**: Solo el gerente asignado MUST poder cambiar el cierre de su proyecto, y solo con el proyecto en la fase de Cierre, en curso (ni en pausa ni cerrado). Cuando algo no se puede cambiar, la pantalla MUST mostrarlo en modo lectura con el motivo.
- **FR-002**: Cada cambio de esta spec MUST quedar en la bitácora, dentro de la misma operación que el cambio, con quién, qué, cuándo y los valores anterior y nuevo. Si la bitácora no puede escribirse, el cambio MUST NOT darse por hecho.
- **FR-003**: Los tres entregables del Cierre del catálogo de la spec 003 MUST completarse en la misma operación que el acto que los cumple (aceptación formal, aprobación del informe, consolidación de las lecciones) y MUST reabrirse, con el motivo, cuando su condición deje de cumplirse (comprobado en cada acción del cierre y al intentar cerrar).

**Aceptación formal**

- **FR-004**: La aceptación formal MUST exigir al menos un entregable al cliente, todos aceptados, y ninguna solicitud de cambio registrada ni en análisis; la pantalla MUST listar los entregables con su estado y las solicitudes pendientes.
- **FR-005**: La aceptación formal MUST registrar el nombre (máximo 150) y el rol (máximo 150) de quien acepta por parte del cliente, la fecha (no posterior a hoy) y un comentario (máximo 1000), todos obligatorios.

**Informe final**

- **FR-006**: El informe MUST calcular la comparación con las líneas base vigentes:
  - **alcance**: elementos finales (sin hijos) de la línea base de alcance, y cuántos están terminados (al menos una actividad que no es hito y todas al 100 %);
  - **cronograma**: fin planificado (el último fin de la línea base de cronograma), fin real (el último fin real de las actividades, si todas están terminadas), diferencia en días e hitos cumplidos de los planificados;
  - **costo**: presupuesto (BAC de la línea base de costo), costo real (AC) y los indicadores del valor ganado de la spec 008 a la fecha de hoy (valor ganado, CPI, SPI y estimación a la conclusión);
  - **calidad**: criterios de calidad del plan cumplidos de los totales, según la evaluación del gerente.
- **FR-007**: El gerente MUST poder guardar el resumen (obligatorio, máximo 2000), las conclusiones (obligatorias, máximo 2000), un comentario por dimensión (opcional, máximo 1000) y qué criterios de calidad se cumplieron. Al guardar, el informe MUST guardar una foto de la comparación.
- **FR-008**: Aprobar el informe MUST recalcular la comparación, guardar la fecha y quién lo aprobó y fijarlo (no editable). Reabrir un informe aprobado de un proyecto sin cerrar MUST quitar la aprobación y reabrir el entregable de fase. Si dos aprobaciones llegan a la vez, solo MUST contar la primera.

**Lecciones aprendidas**

- **FR-009**: La pantalla de lecciones MUST mostrar todas las lecciones del proyecto agrupadas por fase y enlazar con el registro de lecciones de la spec 008, que las registra con la fase actual (Cierre).
- **FR-010**: Consolidar MUST exigir al menos una lección y marcar como consolidadas todas las del proyecto en una sola operación; las lecciones consolidadas MUST NOT poder editarse (regla de la spec 008).

**Aprobación del cierre**

- **FR-011**: La aprobación del cierre MUST pedir la fecha (no posterior a hoy), el nombre y el rol de quien aprueba y un comentario, y MUST pedir una confirmación porque no se puede deshacer.
- **FR-012**: Antes de cerrar, el sistema MUST volver a comprobar las condiciones de los tres entregables; si alguna dejó de cumplirse, MUST reabrir ese entregable, no cerrar y explicar qué falta.
- **FR-013**: El cierre MUST hacerse con el motor de fases de la spec 003 (estado cerrado, fecha de cierre y transición con la aprobación), sin cambiar su comportamiento.
- **FR-014**: Un proyecto cerrado MUST poder consultarse entero y MUST NOT admitir cambios en ninguna pantalla de ninguna spec; esta spec MUST comprobarlo con tests sobre las acciones de las demás fases.

**Biblioteca de lecciones**

- **FR-015**: La biblioteca MUST mostrar a todas las personas con sesión las lecciones consolidadas de los proyectos cerrados, de la más reciente a la más antigua, paginadas, con búsqueda de texto y filtros por categoría, tipo, fase y dominio.
- **FR-016**: La biblioteca MUST mostrar el código, el nombre y el enlace del proyecto solo a quien puede consultarlo; a los demás, "Otro proyecto del portafolio".

**Acceso, trazabilidad y navegación**

- **FR-017**: Todas las pantallas y acciones del cierre de un proyecto MUST aplicar la regla de acceso por proyecto de la spec 002: el gerente asignado gestiona; un gerente ajeno recibe "no encontrado" y el intento queda en la bitácora; el Superadmin solo lee y recibe "acceso de solo lectura" si intenta cambiar algo.
- **FR-018**: Toda pantalla del cierre de un proyecto MUST mostrar el indicador del ciclo de vida, enlazar con el detalle del proyecto y con las demás pantallas del cierre.
- **FR-019**: Un resumen del cierre MUST mostrar los tres entregables con su estado y el motivo de los pendientes, y si el proyecto está cerrado, la fecha y la aprobación del cierre.
- **FR-020**: Desde el detalle del proyecto MUST poder llegarse al resumen del cierre y a la biblioteca a través de "Accesos del proyecto" (`docs/contratos.md` §8).
- **FR-021**: Las fechas MUST mostrarse en la zona horaria de presentación del sistema y los importes con el formato de moneda del sistema.
- **FR-022**: Cada regla de acceso y cada criterio de aceptación de esta spec MUST estar cubierto por tests automáticos, incluido el caso denegado para cada rol.

### Entidades clave

Todas están definidas por la spec 003 (contratos del dominio) y esta spec no las cambia.

- **Informe de cierre** (uno por proyecto): resumen, comparación con las líneas base (alcance, cronograma, costo y calidad), conclusiones y aprobación.
- **Lección aprendida** (spec 008): esta spec solo marca las lecciones como consolidadas.
- **Entregable al cliente** (spec 007) y **solicitud de cambio** (spec 008): se leen para la aceptación formal.
- **Líneas base, actividades, plan del proyecto** (spec 006) y **valor ganado** (spec 008): se leen para el informe.
- **Entregables del Cierre** (spec 003): los tres que esta spec completa o reabre; la aceptación formal se guarda como su referencia.
- **Proyecto** (spec 003): su cierre lo hace el motor de fases.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un gerente con todo preparado registra la aceptación formal, aprueba el informe, consolida las lecciones y cierra el proyecto en menos de 10 minutos.
- **SC-002**: En el 100 % de los casos numéricos conocidos, las cifras del informe coinciden con las líneas base vigentes, lo registrado en la ejecución y el valor ganado de la spec 008.
- **SC-003**: En el 100 % de los intentos, un proyecto no se cierra con un entregable sin aceptar, una solicitud de cambio pendiente, el informe sin aprobar o una lección sin consolidar.
- **SC-004**: El 100 % de las acciones de cambio de todas las specs se rechazan en un proyecto cerrado (comprobado con tests sobre una muestra de cada fase).
- **SC-005**: El 100 % de las combinaciones de rol, asignación y acción están cubiertas por tests con el caso permitido y el denegado.
- **SC-006**: El 100 % de las acciones dejan su entrada en la bitácora con los valores anterior y nuevo.
- **SC-007**: Las pantallas de esta spec no tienen errores en una revisión automática de accesibilidad WCAG 2.2 AA en modo claro y oscuro, y se pueden usar enteras solo con el teclado.
- **SC-008**: La cobertura de la lógica nueva (servicios y reglas de autorización) es ≥ 80 %.

## Supuestos

- Los roles, la regla de acceso por proyecto, la bitácora, el motor de fases, los entregables de fase, el indicador del ciclo de vida, los catálogos y la estructura de todas las entidades son los de las specs 002 y 003, sin cambios.
- Las lecciones aprendidas se registran con la pantalla de la spec 008, que las guarda con la fase actual; esta spec no duplica ese formulario.
- Los entregables al cliente se presentan y deciden en la spec 007, que lo permite también en la fase de Cierre; las solicitudes de cambio se deciden en la spec 008.
- El informe se aprueba por el gerente (lo fija); la aprobación del cierre la da el sponsor y la registra el gerente, como el resto de las aprobaciones de fase de la spec 003.
- La moneda es el dólar estadounidense (USD).
- Quedan fuera de esta spec: reabrir un proyecto cerrado, exportar el informe a PDF (la exportación es de la spec 010), adjuntar documentos y la firma electrónica.
