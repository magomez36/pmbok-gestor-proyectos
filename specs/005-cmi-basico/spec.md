# Especificación: CMI básico de proyecto y de portafolio

**Rama**: `feature/spec-005-cmi-basico`

**Carpeta**: `specs/005-cmi-basico`

**Creada**: 2026-12-07

**Estado**: En desarrollo

**Entrada**: descripción de `plan.md` §4 (spec 005): "Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol."

## Clarifications

### Session 2026-12-07

Modo autónomo autorizado por Davide: en cada pregunta se adoptó la opción recomendada (registrado en `research.md`, D-01 a D-06).

- Q: ¿Cómo se calcula la salud de un proyecto? → A: Es el peor semáforo entre el desempeño del costo (CPI) y el del cronograma (SPI), con los umbrales por defecto del catálogo de indicadores: verde desde 0,95, amarillo desde 0,85 y rojo por debajo (decisión D-05 de la spec 003).
- Q: ¿Qué salud tiene un proyecto sin mediciones? → A: Verde, con el texto "Sin mediciones todavía" para que nadie lo lea como un buen resultado medido (D-05 de la 003). Si el proyecto ya está en Ejecución o después, la falta de mediciones es además una alerta.
- Q: ¿De dónde salen el CPI y el SPI mientras no exista el cálculo del valor ganado (spec 008)? → A: De la última medición guardada de cada indicador. Cuando la 008 esté disponible, se usa su cálculo a la fecha de hoy, sin cambiar las pantallas.
- Q: ¿Qué es una alerta? → A: Salud roja, salud amarilla, proyecto en pausa o falta de mediciones desde Ejecución. Un proyecto cerrado no genera alertas, porque ya no admite acciones.
- Q: ¿Qué ve un gerente al abrir "Cuadro de mando" si tiene varios proyectos? → A: El resumen de los suyos, con el enlace al cuadro de mando de cada uno. La distribución por gerente solo tiene sentido para el Superadmin.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios son los dos roles de la spec 002:

- **Gerente de proyecto** (rol Administrador): ve el cuadro de mando de los proyectos que tiene asignados.
- **Superadmin** (líder de la PMO): ve el cuadro de mando del portafolio y el de cualquier proyecto, en modo lectura.

Dominio de desempeño del PMBOK 7: **Medición**.

### Historia 1 - Cuadro de mando de un proyecto (Prioridad: P1)

El gerente abre el cuadro de mando de su proyecto y ve de un vistazo la fase actual, los días que lleva en ella, los entregables completos y pendientes de la fase, el semáforo de salud con el CPI y el SPI que lo explican, y las alertas.

**Por qué esta prioridad**: es la información que el gerente necesita para decidir dónde actuar y cierra el MVP (`prompt.md` §4 y §10).

**Prueba independiente**: con los datos de demostración, abrir el cuadro de `PRY-003` como su gerente y comprobar que la salud es roja (CPI 0,82) y que la fase, los días y los entregables coinciden con el detalle del proyecto.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Ejecución con CPI 0,82 y SPI 0,93, **cuando** su gerente abre el cuadro, **entonces** ve la fase "Ejecución", los días en la fase, el semáforo rojo y los dos índices, cada uno con su propio semáforo.
2. **Dado** un proyecto con CPI 0,97 y SPI 0,89, **cuando** se abre su cuadro, **entonces** la salud es amarilla y el texto dice que la causa es el cronograma.
3. **Dado** un proyecto en Inicio sin mediciones, **cuando** se abre su cuadro, **entonces** la salud es verde con "Sin mediciones todavía", el CPI y el SPI aparecen como "Sin datos" y no hay errores.
4. **Dado** un proyecto con uno solo de los dos índices, **cuando** se abre su cuadro, **entonces** la salud se decide con el índice disponible y el otro aparece como "Sin datos".
5. **Dada** una fase con entregables completos y pendientes, **cuando** se abre el cuadro, **entonces** se ven cuántos hay de cada tipo y la lista de todos con su estado y si son obligatorios.
6. **Dado** un proyecto cerrado, **cuando** se abre su cuadro, **entonces** se puede consultar, dice cuándo se cerró en lugar de los días en la fase y no muestra alertas.

---

### Historia 2 - Cuadro de mando del portafolio (Prioridad: P1)

El Superadmin abre el cuadro de mando del portafolio y ve cuántos proyectos hay y con qué salud, cómo se reparten por fase y por gerente, cuáles tienen alertas y por qué, y entra al cuadro de mando de cualquiera.

**Por qué esta prioridad**: es la visión consolidada que pide `prompt.md` §2 y §4 para la PMO.

**Prueba independiente**: con los 5 proyectos de demostración, abrir el cuadro como Superadmin y contrastar cada cifra con el portafolio.

**Escenarios de aceptación**:

1. **Dados** los 5 proyectos de demostración, **cuando** el Superadmin abre el cuadro, **entonces** ve 4 proyectos abiertos y 1 cerrado y, entre los abiertos, 2 en verde, 1 en amarillo y 1 en rojo.
2. **Dados** proyectos en varias fases, **cuando** abre el cuadro, **entonces** la distribución por fase cuenta los proyectos abiertos de cada una de las cinco fases, también las que tienen cero, y los cerrados aparte.
3. **Dados** proyectos de varios gerentes, **cuando** abre el cuadro, **entonces** la distribución por gerente muestra los proyectos abiertos de cada uno y cuántos están en verde, amarillo y rojo.
4. **Dados** proyectos con alertas, **cuando** abre el cuadro, **entonces** los ve ordenados de peor a mejor salud, con el motivo de cada alerta y el enlace al cuadro del proyecto.
5. **Dado** un portafolio sin proyectos, **cuando** abre el cuadro, **entonces** un estado vacío explica qué aparecerá y ofrece crear el primero.
6. **Dada** cualquier gráfica del cuadro, **cuando** no se puede ver o no hay JavaScript, **entonces** los mismos datos están en una tabla.

---

### Historia 3 - Cada persona ve solo lo que le corresponde (Prioridad: P1)

Un gerente ve el resumen y los cuadros de mando de sus proyectos, y nunca los de otros. El Superadmin los ve todos sin poder cambiar nada.

**Por qué esta prioridad**: el aislamiento es un criterio de aceptación de `prompt.md` §8.

**Prueba independiente**: con dos gerentes de prueba, intentar abrir el cuadro de un proyecto ajeno.

**Escenarios de aceptación**:

1. **Dado** un gerente, **cuando** abre el cuadro de un proyecto ajeno, **entonces** recibe "no encontrado" (404), sin saber si existe, y el intento queda en la bitácora.
2. **Dado** un gerente, **cuando** abre "Cuadro de mando", **entonces** solo cuentan y aparecen sus proyectos y no hay distribución por gerente.
3. **Dado** el Superadmin, **cuando** abre el cuadro de cualquier proyecto, **entonces** lo ve sin ninguna acción que lo modifique.
4. **Dado** un gerente sin proyectos, **cuando** abre "Cuadro de mando", **entonces** un estado vacío le explica que la PMO debe asignarle uno.
5. **Dada** una persona sin sesión, **cuando** abre cualquier cuadro, **entonces** va al inicio de sesión.

---

### Historia 4 - Llegar al cuadro desde la portada (Prioridad: P2)

La tarjeta "Cuadro de mando" de la portada deja de decir "Próximamente" y lleva al cuadro de cada rol. La sección del cuadro de mando de la portada muestra el resumen de salud.

**Por qué esta prioridad**: sin ella la funcionalidad existe pero no se encuentra.

**Prueba independiente**: entrar con cada rol y llegar al cuadro desde la portada.

**Escenarios de aceptación**:

1. **Dado** cualquiera de los dos roles, **cuando** abre la portada, **entonces** la tarjeta "Cuadro de mando" es un enlace y no dice "Próximamente".
2. **Dados** proyectos visibles para la persona, **cuando** abre la portada, **entonces** ve cuántos proyectos abiertos tiene en verde, amarillo y rojo, y un enlace al cuadro completo.
3. **Dada** una persona sin proyectos visibles, **cuando** abre la portada, **entonces** se mantiene el estado vacío que ya existía.

### Casos límite

- CPI o SPI nulos (sin costo real o sin valor planificado): "Sin datos", nunca un cero ni un error.
- Valor justo en el umbral (0,95 y 0,85): cuenta como el color mejor. La comparación usa el valor con dos decimales, el mismo que se ve.
- Catálogo de indicadores sin la definición de CPI o SPI: se usan los umbrales por defecto.
- Proyecto cuyo gerente ya no existe o está desactivado: cuenta en el portafolio como "Sin gerente" o con su nombre.
- Fase sin entregables activos: "0 de 0" con un estado vacío que lo explica.
- Muchos proyectos: la lista completa se pagina y las cifras siguen contando todos.
- Cambio entre modo claro y oscuro con el cuadro abierto: las gráficas cambian de color sin recargar.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Cuadro de un proyecto**

- **FR-001**: El sistema DEBE mostrar la fase actual, el estado del proyecto y los días naturales en la fase, con el mismo cálculo que el portafolio.
- **FR-002**: El sistema DEBE mostrar los entregables completos y pendientes de la fase actual, su total y la lista con el estado y la obligatoriedad de cada uno.
- **FR-003**: El sistema DEBE mostrar la salud con un semáforo verde, amarillo o rojo y un texto que explique la causa.
- **FR-004**: El sistema DEBE mostrar el CPI y el SPI con dos decimales, su semáforo propio y la fecha de corte de los datos; si uno no se puede calcular, "Sin datos".
- **FR-005**: El sistema DEBE calcular la salud como el peor semáforo entre CPI y SPI con los umbrales del catálogo de indicadores; sin ninguno de los dos, verde con "Sin mediciones todavía".
- **FR-006**: El sistema DEBE mostrar las alertas del proyecto con su motivo.
- **FR-007**: El cuadro DEBE incluir el indicador de progreso del ciclo de vida y un enlace al detalle del proyecto.
- **FR-008**: El cuadro de un proyecto cerrado DEBE poder consultarse, con la fecha de cierre y sin alertas.

**Cuadro del portafolio**

- **FR-009**: El sistema DEBE mostrar cuántos proyectos abiertos hay, cuántos en cada color y cuántos cerrados.
- **FR-010**: El sistema DEBE mostrar la distribución de los proyectos abiertos por fase (las cinco, en orden) y por gerente (solo al Superadmin).
- **FR-011**: El sistema DEBE listar los proyectos con alertas, de peor a mejor salud, con los motivos y el enlace a su cuadro.
- **FR-012**: El sistema DEBE listar todos los proyectos visibles, paginados, con su fase, días, entregables, salud y el enlace a su cuadro.
- **FR-013**: Cada gráfica DEBE tener los mismos datos en una tabla y distinguir los datos sin depender solo del color.

**Acceso**

- **FR-014**: Un gerente DEBE ver solo los cuadros y las cifras de sus proyectos; un proyecto ajeno responde "no encontrado" y queda en la bitácora.
- **FR-015**: El Superadmin DEBE ver todos los cuadros en modo lectura.
- **FR-016**: La portada de cada rol DEBE enlazar al cuadro de mando y resumir la salud de los proyectos abiertos visibles.

**Presentación**

- **FR-017**: Las pantallas DEBEN cumplir WCAG 2.2 AA en modo claro y oscuro, en escritorio y tableta, y las gráficas DEBEN adaptarse al modo sin recargar.

### Entidades clave

- **Proyecto**: fase, estado, inicio de la fase y gerente (spec 003).
- **Entregable de la fase**: definición y estado en el proyecto (spec 003).
- **Indicador**: definición del CPI y del SPI con sus umbrales (catálogo de la spec 003).
- **Medición**: valor de un indicador en una fecha de corte (spec 003; las guarda la 008).
- **Salud**: color, causa y cifras. Se calcula al mostrarla y no se guarda.

## Criterios de éxito *(obligatorio)*

- **SC-001**: Una persona identifica en menos de 10 segundos qué proyectos necesitan atención y por qué.
- **SC-002**: El 100 % de las cifras de los cuadros coincide con los registros de los 5 proyectos de demostración.
- **SC-003**: El 100 % de los intentos de un gerente sobre proyectos ajenos recibe "no encontrado".
- **SC-004**: Desde la portada se llega al cuadro de un proyecto en 2 clics.
- **SC-005**: La revisión automática de accesibilidad no encuentra problemas en ninguna pantalla nueva, en los dos modos.
- **SC-006**: El número de consultas del cuadro del portafolio no crece con el número de proyectos.

## Supuestos

- Los umbrales son los que trae el catálogo; su pantalla de configuración es de la spec 010.
- Quedan fuera y son de la 010: las cuatro perspectivas, las tendencias, el ranking de salud, el presupuesto total frente al ejecutado y la exportación.
- El cálculo del valor ganado es de la spec 008.
- Solo se consulta: la spec no guarda datos, así que no añade entradas a la bitácora (salvo las de acceso denegado, que ya registra la 002).
