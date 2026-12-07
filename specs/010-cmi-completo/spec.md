# Especificación: CMI completo (Balanced Scorecard)

**Rama**: `feature/spec-010-cmi-completo`

**Carpeta**: `specs/010-cmi-completo`

**Creada**: 2026-12-07

**Estado**: Borrador. El plan se hace cuando la 005 esté en `main`, porque esta spec amplía sus pantallas

**Entrada**: descripción de `plan.md` §4 (spec 010): "Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El Superadmin también puede editar los catálogos de valores que usan los proyectos (tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de lecciones aprendidas). El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y a Excel."

## Clarifications

### Session 2026-12-07

Propuestas del agente en modo autónomo: en cada pregunta se adoptó la opción recomendada. Davide las revisa antes del plan.

- Q: ¿La salud de un proyecto cambia al haber 14 indicadores? → A: No. Sigue siendo el peor semáforo entre CPI y SPI, como en la 005. Los demás indicadores muestran su propio semáforo.
- Q: ¿Cómo se ordena el ranking de salud? → A: De peor a mejor: rojo, amarillo, verde y sin datos. Con la misma salud, primero el que tenga el índice más bajo entre CPI y SPI. Solo entran los proyectos abiertos.
- Q: ¿De dónde sale la tendencia? → A: De las mediciones guardadas en cada fecha de corte. No se recalcula el pasado, porque no se guarda la historia del avance.
- Q: ¿Las metas y los umbrales son por proyecto? → A: No. Son los mismos para todo el portafolio, para poder comparar los proyectos.
- Q: ¿Quién registra la satisfacción del sponsor? → A: El gerente del proyecto, de 1 a 5, con su fecha y una nota opcional.
- Q: ¿Se puede borrar un valor de un catálogo? → A: No, porque los proyectos pueden estar usándolo. Se añade, se renombra o se desactiva; un valor desactivado se sigue leyendo donde ya se usó y deja de ofrecerse en los formularios.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios son los dos roles de la spec 002: el **Superadmin**, que ve todo el portafolio y lo configura, y el **gerente de proyecto**, que ve los cuadros de sus proyectos. Dominio de desempeño del PMBOK 7: **Medición**.

### Historia 1 - Ver el proyecto en las cuatro perspectivas (Prioridad: P1)

Quien tiene acceso al proyecto ve sus 14 indicadores agrupados por perspectiva, con valor, meta, semáforo y tendencia.

**Por qué esta prioridad**: es el requisito central de `prompt.md` §4.

**Prueba independiente**: abrir el cuadro de `PRY-003` y comparar sus indicadores con los del servicio de valor ganado.

**Escenarios de aceptación**:

1. **Dado** un proyecto con mediciones, **cuando** se abre su cuadro, **entonces** aparecen las cuatro perspectivas con sus indicadores activos, cada uno con su valor, meta y semáforo.
2. **Dado** un indicador sin valor, **cuando** se muestra, **entonces** dice "Sin datos" y no tiene semáforo.
3. **Dado** un indicador con dos o más mediciones guardadas, **cuando** se muestra su tendencia, **entonces** se ven las mediciones en orden, también como tabla.
4. **Dado** un proyecto propio y abierto, **cuando** el gerente registra la satisfacción del sponsor, **entonces** el indicador usa el último valor registrado.

### Historia 2 - Ver el portafolio completo (Prioridad: P1)

El Superadmin ve el ranking de salud y el presupuesto total frente al ejecutado, y abre el detalle de cada proyecto.

**Por qué esta prioridad**: es el resumen gerencial que pide `prompt.md` §4.

**Prueba independiente**: comprobar el orden del ranking y los totales con los proyectos de demostración.

**Escenarios de aceptación**:

1. **Dados** los proyectos de demostración, **cuando** el Superadmin abre el cuadro general, **entonces** `PRY-003`, en rojo, aparece antes que `PRY-004`, en amarillo.
2. **Dados** varios proyectos, **cuando** se muestra el presupuesto, **entonces** el total y el ejecutado son la suma de los proyectos del cuadro.
3. **Dado** un gerente, **cuando** abre el cuadro general, **entonces** el ranking y los totales solo incluyen sus proyectos.

### Historia 3 - Configurar metas y umbrales (Prioridad: P2)

El Superadmin cambia la meta y los umbrales de cada indicador, y los semáforos los usan desde ese momento.

**Prueba independiente**: cambiar el umbral del CPI y comprobar el semáforo de `PRY-004`.

**Escenarios de aceptación**:

1. **Dado** un umbral nuevo, **cuando** el Superadmin lo guarda, **entonces** los semáforos de los cuadros y del valor ganado lo aplican, y el cambio queda en la bitácora con el valor anterior y el nuevo.
2. **Dado** un indicador en el que más es mejor, **cuando** el umbral verde es menor que el amarillo, **entonces** se rechaza con un mensaje; si menos es mejor, se rechaza lo contrario.

### Historia 4 - Editar los catálogos de valores (Prioridad: P2)

El Superadmin añade, renombra, desactiva y reactiva los tipos de riesgo, las categorías de presupuesto, los tipos de costo y las categorías de lecciones.

**Prueba independiente**: añadir una categoría de lección y desactivar otra.

**Escenarios de aceptación**:

1. **Dado** un valor nuevo, **cuando** se guarda, **entonces** se ofrece en los formularios que usan ese catálogo.
2. **Dado** un valor en uso, **cuando** se desactiva, **entonces** deja de ofrecerse y los registros que lo tenían siguen mostrando su nombre.
3. **Dado** un nombre que ya existe en el catálogo, **cuando** se guarda, **entonces** se rechaza.
4. **Dado** el único valor activo de un catálogo, **cuando** se intenta desactivar, **entonces** se impide y se explica.

### Historia 5 - Exportar los cuadros (Prioridad: P2)

Quien ve un cuadro lo descarga en PDF o en Excel con los mismos datos.

**Prueba independiente**: exportar el cuadro de `PRY-004` en los dos formatos y compararlo con la pantalla.

**Escenarios de aceptación**:

1. **Dado** un cuadro de proyecto o general, **cuando** se exporta, **entonces** el archivo contiene las mismas cifras que la pantalla y la fecha de corte.
2. **Dado** un gerente, **cuando** pide la exportación de un proyecto ajeno, **entonces** recibe "no encontrado".
3. **Dado** un texto que empieza por un signo de fórmula, **cuando** se exporta a Excel, **entonces** aparece como texto y no se ejecuta.

### Casos límite

- Portafolio o gerente sin proyectos: el cuadro y sus exportaciones lo explican, sin errores.
- Proyecto sin líneas base: los indicadores que dependen de ellas aparecen como "Sin datos".
- Proyecto cerrado: se consulta y se exporta, pero no admite registrar la satisfacción del sponsor.
- Indicador con una sola medición: se muestra el valor y se explica que aún no hay tendencia.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El cuadro de un proyecto DEBE mostrar los indicadores activos agrupados en las cuatro perspectivas, con valor, meta y semáforo.
- **FR-002**: Los valores DEBEN ser los del servicio de indicadores, sin otro cálculo propio.
- **FR-003**: El cuadro de un proyecto DEBE mostrar la tendencia de cada indicador con sus mediciones guardadas, con una alternativa en texto.
- **FR-004**: El gerente DEBE poder registrar la satisfacción del sponsor de sus proyectos abiertos, de 1 a 5.
- **FR-005**: El cuadro general DEBE mostrar el ranking de salud de los proyectos abiertos y el acceso a cada uno.
- **FR-006**: El cuadro general DEBE mostrar el presupuesto total frente al ejecutado.
- **FR-007**: Solo el Superadmin DEBE poder cambiar la meta y los umbrales de un indicador, con la validación de su orden.
- **FR-008**: Solo el Superadmin DEBE poder añadir, renombrar, desactivar y reactivar valores de los cuatro catálogos. Ningún valor se borra.
- **FR-009**: Los dos cuadros DEBEN poder exportarse a PDF y a Excel con los mismos datos que la pantalla.
- **FR-010**: Un gerente DEBE ver y exportar solo datos de sus proyectos (404 en los ajenos).
- **FR-011**: Cada cambio de configuración y cada satisfacción registrada DEBEN quedar en la bitácora en la misma operación.
- **FR-012**: Las pantallas DEBEN cumplir WCAG 2.2 AA en modo claro y oscuro, en escritorio y tableta.

### Entidades clave

Todas son de los contratos de la spec 003: indicador, medición, catálogo y proyecto.

## Criterios de éxito *(obligatorio)*

- **SC-001**: El 100 % de los indicadores en pantalla coincide con el servicio de indicadores de la spec 008.
- **SC-002**: El 100 % de las cifras exportadas coincide con las de la pantalla.
- **SC-003**: Un cambio de umbral se refleja en los semáforos en la siguiente consulta.
- **SC-004**: El 100 % de los intentos de un gerente sobre proyectos ajenos recibe "no encontrado".
- **SC-005**: La revisión automática de accesibilidad no encuentra problemas en ninguna pantalla nueva o cambiada, en los dos modos.

## Supuestos

- Amplía los cuadros de la 005, que debe estar en `main` antes del plan. El cálculo es de la 008; mientras no esté en `main`, los tests usan el doble de la 003.
- La configuración de entregables por fase ya existe (003) y no cambia.
- Queda fuera crear indicadores nuevos o cambiar la fórmula de los que existen.
