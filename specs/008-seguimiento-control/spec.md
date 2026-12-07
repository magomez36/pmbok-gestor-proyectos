# Especificación: Seguimiento, control y cambios

**Rama**: `feature/spec-008-seguimiento-control`

**Carpeta**: `specs/008-seguimiento-control`

**Creada**: 2026-12-07

**Estado**: En desarrollo

**Entrada**: descripción de `plan.md` §4 (spec 008): "Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen."

## Clarifications

### Session 2026-12-07

Modo autónomo autorizado por Davide: en cada pregunta se adoptó la opción recomendada (registrado en `research.md`, D-01 a D-08).

- Q: ¿Quién aprueba una solicitud de cambio? → A: La decisión la toma el comité de control de cambios o el sponsor, que no son usuarios del sistema. El gerente del proyecto la registra con un comentario. El Superadmin solo consulta, como en el resto del contenido de los proyectos.
- Q: ¿Qué cambia en las líneas base al aprobar? → A: Se aplica el impacto analizado: los días, a las actividades que elige el gerente; el costo, como una partida nueva asignada a una actividad; el alcance, como un elemento nuevo o la redefinición de uno existente. Cada línea base afectada recibe una versión nueva, y la anterior se conserva.
- Q: ¿Por qué un cambio de costo crea también una versión del cronograma? → A: Porque el valor planificado de cada actividad está en la línea base del cronograma. Si el presupuesto sube y ese valor no, el proyecto nunca podría ganar todo su presupuesto.
- Q: ¿Cómo se calcula el valor planificado de una actividad a medias? → A: En proporción a los días transcurridos, contando el de inicio y el de corte.
- Q: ¿Se puede medir en una fecha pasada? → A: Sí. El costo se limita a lo registrado hasta esa fecha. El avance es el actual, porque no se guarda su historia, salvo en las actividades que empezaron después del corte, que cuentan cero. La pantalla lo avisa.
- Q: ¿Cuándo está actualizado el seguimiento de los riesgos? → A: Cuando cada riesgo abierto tiene un seguimiento de los últimos 30 días.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios son los dos roles de la spec 002: el **gerente de proyecto**, que gestiona el suyo, y el **Superadmin**, que consulta cualquiera. Dominios de desempeño del PMBOK 7: **Medición** e **Incertidumbre**.

### Historia 1 - Medir el desempeño con valor ganado (Prioridad: P1)

El gerente elige una fecha de corte, ve el valor planificado, el ganado, el costo real, las variaciones, los índices y las estimaciones a la conclusión, con su semáforo, y guarda la medición para seguir la tendencia.

**Por qué esta prioridad**: es el cálculo que pide `prompt.md` §3 y §8 y el que usan los cuadros de mando.

**Prueba independiente**: abrir el valor ganado de `PRY-003` y comprobar CPI 0,82 y SPI 0,93.

**Escenarios de aceptación**:

1. **Dado** un proyecto con presupuesto de 100 000, valor planificado de 50 000, ganado de 45 000 y costo real de 56 250, **cuando** se mide, **entonces** CV es −11 250, SV −5 000, CPI 0,80, SPI 0,90, EAC 125 000, ETC 68 750 y VAC −25 000.
2. **Dado** un proyecto sin líneas base, **cuando** se abre la pantalla, **entonces** explica que se aprueban en Planificación y no muestra cifras.
3. **Dado** un proyecto sin costo real, **cuando** se mide, **entonces** el CPI y las estimaciones aparecen como "Sin datos", sin errores.
4. **Dada** una medición, **cuando** el gerente la guarda, **entonces** queda en el historial con su fecha de corte y se completa el entregable "Medición del valor ganado con fecha de corte".
5. **Dada** una medición ya guardada en la misma fecha, **cuando** se guarda otra vez, **entonces** la sustituye.
6. **Dada** una fecha futura, **cuando** se elige como corte, **entonces** se rechaza con un mensaje.

### Historia 2 - Tramitar una solicitud de cambio (Prioridad: P1)

El gerente registra la solicitud, analiza su impacto y registra la decisión. Al aprobarse, las líneas base afectadas reciben una versión nueva.

**Por qué esta prioridad**: criterio de aceptación de `prompt.md` §8.

**Prueba independiente**: aprobar `SC-02` de `PRY-004` y comprobar las tres versiones nuevas, el presupuesto y la bitácora.

**Escenarios de aceptación**:

1. **Dado** un proyecto con líneas base, **cuando** el gerente registra una solicitud, **entonces** recibe el código siguiente y queda "Registrada".
2. **Dada** una solicitud registrada, **cuando** guarda el análisis de impacto, **entonces** queda "En análisis".
3. **Dada** una solicitud sin analizar, **cuando** se intenta decidir, **entonces** el sistema pide antes el análisis.
4. **Dada** una solicitud en análisis, **cuando** se aprueba, **entonces** cada línea base afectada tiene una versión nueva vigente, la anterior se conserva sin cambios y todo queda en la bitácora.
5. **Dada** una aprobación que falla a medias, **cuando** ocurre el error, **entonces** no queda ningún cambio.
6. **Dada** una solicitud en análisis, **cuando** se rechaza con un comentario, **entonces** las líneas base no cambian.
7. **Dada** una solicitud decidida, **cuando** se intenta editar o decidir otra vez, **entonces** el sistema lo impide.

### Historia 3 - Consultar las versiones de las líneas base (Prioridad: P2)

Cualquiera con acceso al proyecto ve las versiones de cada línea base, con su fecha, quién la aprobó, la solicitud que la originó y su contenido.

**Prueba independiente**: abrir las líneas base de `PRY-004` y comparar las versiones 1 y 2 del cronograma.

**Escenarios de aceptación**:

1. **Dado** un proyecto con varias versiones, **cuando** se abre el historial, **entonces** aparecen todas, la vigente está señalada y cada una enlaza a su contenido y a su solicitud de cambio.

### Historia 4 - Seguir los riesgos (Prioridad: P2)

El gerente actualiza el estado de cada riesgo con una nota; cada seguimiento se conserva.

**Prueba independiente**: registrar que un riesgo de `PRY-004` se materializó.

**Escenarios de aceptación**:

1. **Dado** un riesgo abierto, **cuando** el gerente registra un seguimiento, **entonces** cambia su estado, la nota queda en el historial y los seguimientos anteriores se conservan.
2. **Dado** un proyecto en el que cada riesgo abierto tiene un seguimiento de los últimos 30 días, **cuando** se registra el último, **entonces** se completa el entregable "Seguimiento de riesgos actualizado".
3. **Dado** un riesgo con severidad 15 o más sin cerrar, **cuando** se ve la lista, **entonces** aparece primero y señalado como alto.

### Historia 5 - Registrar lecciones aprendidas en curso (Prioridad: P3)

El gerente registra lecciones a medida que surgen y las corrige mientras no estén consolidadas en el cierre.

**Prueba independiente**: registrar una lección en `PRY-003`.

**Escenarios de aceptación**:

1. **Dado** un proyecto abierto, **cuando** el gerente registra una lección, **entonces** queda con la fase actual, su autor y su fecha, y se completa el entregable "Lecciones aprendidas en curso".
2. **Dada** una lección consolidada, **cuando** se intenta editar, **entonces** el sistema lo impide.

### Casos límite

- Proyecto cerrado: todo se consulta y nada se modifica.
- Gerente ajeno: 404 en todas las pantallas; una solicitud, versión, riesgo o lección de otro proyecto también responde 404.
- Reducción de plazo o de costo: se admite con signo negativo, siempre que ninguna actividad termine antes de empezar ni quede con un valor negativo.
- Cambio de cronograma o de costo sin actividades por terminar: no se puede aprobar y se explica.
- Proyecto sin solicitudes de cambio: "Solicitudes de cambio resueltas" se completa al guardar una medición.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Valor ganado**

- **FR-001**: El sistema DEBE calcular BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC en una fecha de corte no futura; lo que no se pueda calcular aparece como "Sin datos".
- **FR-002**: El sistema DEBE mostrar un semáforo del CPI y del SPI con los umbrales del catálogo de indicadores.
- **FR-003**: El gerente DEBE poder guardar la medición de una fecha de corte; guardar otra en la misma fecha la sustituye.
- **FR-004**: El sistema DEBE mostrar las mediciones guardadas del CPI y del SPI, de la más reciente a la más antigua.
- **FR-005**: El sistema DEBE ofrecer a los cuadros de mando los 14 indicadores de cada proyecto y los agregados de un conjunto, sin que el número de consultas crezca con el número de proyectos.

**Solicitudes de cambio y líneas base**

- **FR-006**: El gerente DEBE poder registrar una solicitud con título, descripción y justificación, y corregirla mientras no esté decidida. El sistema le asigna un código correlativo por proyecto.
- **FR-007**: El gerente DEBE poder guardar el análisis de impacto: líneas base afectadas, alcance, días, costo, riesgos y calidad. Los días son distintos de cero solo si afecta al cronograma, y el costo solo si afecta al costo.
- **FR-008**: El gerente DEBE poder registrar la aprobación o el rechazo de una solicitud analizada, con un comentario.
- **FR-009**: Al aprobar, el sistema DEBE crear una versión nueva de cada línea base afectada, aplicar el mismo cambio a la planificación y registrar todo en la bitácora, en una sola operación.
- **FR-010**: Una versión de línea base NO DEBE modificarse salvo para dejar de ser la vigente.
- **FR-011**: El sistema DEBE mostrar el historial de versiones de las líneas base y el contenido de cada una.

**Riesgos y lecciones**

- **FR-012**: El gerente DEBE poder registrar el seguimiento de un riesgo con su estado y una nota; los anteriores se conservan.
- **FR-013**: La lista de riesgos DEBE mostrar primero los abiertos de mayor severidad, con sus disparadores y el último seguimiento.
- **FR-014**: El gerente DEBE poder registrar y corregir lecciones aprendidas, salvo las consolidadas.

**Comunes**

- **FR-015**: El sistema DEBE completar o reabrir los cuatro entregables de Seguimiento y control según su regla, junto con el cambio que la cumple.
- **FR-016**: Un gerente DEBE acceder solo a sus proyectos (404 en los ajenos) y el Superadmin, solo en modo lectura (403 al modificar).
- **FR-017**: Un proyecto cerrado NO DEBE admitir cambios.
- **FR-018**: Cada cambio DEBE quedar en la bitácora en la misma operación.
- **FR-019**: Las pantallas DEBEN cumplir WCAG 2.2 AA en modo claro y oscuro, en escritorio y tableta.

### Entidades clave

Todas son de los contratos de la spec 003: línea base, solicitud de cambio, riesgo, lección aprendida, medición, actividad, partida del presupuesto y elemento del alcance.

## Criterios de éxito *(obligatorio)*

- **SC-001**: El 100 % de los casos numéricos conocidos da el resultado calculado a mano.
- **SC-002**: El CPI y el SPI de los proyectos de demostración coinciden con los documentados en la 003.
- **SC-003**: Después de aprobar un cambio, el 100 % de las versiones anteriores conserva su contenido.
- **SC-004**: El 100 % de los intentos de un gerente sobre proyectos ajenos recibe "no encontrado".
- **SC-005**: La revisión automática de accesibilidad no encuentra problemas en ninguna pantalla nueva, en los dos modos.

## Supuestos

- El avance de las actividades y los costos reales los registra la spec 007; las líneas base iniciales, la 006. Aquí se usan los datos de prueba de la 003.
- Quedan fuera: las gráficas de tendencia y los umbrales configurables (010), la consolidación de lecciones (009) y el alta de riesgos (006).
- Las mediciones manuales, como la satisfacción del sponsor, son de la 010.
