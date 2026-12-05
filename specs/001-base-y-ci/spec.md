# Especificación: Base técnica y pipeline de calidad

**Rama**: `feature/spec-001-base-y-ci`

**Carpeta**: `specs/001-base-y-ci`

**Creada**: 2026-12-05

**Estado**: Borrador

**Entrada**: descripción de `plan.md` §4 (spec 001): "Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse. Cada PR debe ejecutar el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. Al terminar, el PR debe recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate con un enlace al detalle. El sistema debe poder levantarse en local con un solo comando y mostrar una página de estado. Además, el flujo de integración debe rechazar cualquier PR cuyos cambios contengan la marca [NO VERIFICADO], que el equipo usa para señalar lo que aún no se ha comprobado."

## Clarifications

### Session 2026-12-05

Modo autónomo autorizado por Manuel: en cada pregunta se adoptó la opción recomendada.

- Q: ¿Qué condiciones debe exigir el umbral de calidad (quality gate) para dejar pasar un PR? → A: El umbral estándar del servicio sobre el código nuevo: cobertura ≥ 80 %, duplicación ≤ 3 % y calificaciones A en fiabilidad, seguridad y mantenibilidad.
- Q: ¿La verificación de la marca de no verificado debe distinguir mayúsculas y minúsculas? → A: No; coincide en cualquier combinación de mayúsculas y minúsculas y con espacios internos flexibles.
- Q: ¿Las herramientas automáticas deben consultar la misma página de estado o un recurso aparte con datos estructurados? → A: Ambas vistas: la página para personas y un recurso de datos estructurados con el mismo contenido y el mismo código de respuesta.
- Q: ¿Qué cobertura debe mostrar el comentario del PR? → A: Las dos: la global (del informe de tests) y la del código nuevo (del análisis de calidad, o "no disponible").

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son las **personas del equipo de desarrollo** (Manuel, Valentina y Davide) y quien revisa sus Pull Requests.

### Historia 1 - Levantar el sistema en local con un solo comando (Prioridad: P1)

Una persona del equipo clona el repositorio, ejecuta un único comando y, tras la espera de arranque, abre en el navegador una página de estado que confirma que el sistema y su base de datos funcionan.

**Por qué esta prioridad**: es la base sobre la que se construyen las demás specs. Sin un entorno reproducible, nadie puede desarrollar ni verificar nada.

**Prueba independiente**: en una máquina con las herramientas de contenedores instaladas, clonar el repositorio, ejecutar el comando documentado y abrir la página de estado.

**Escenarios de aceptación**:

1. **Dado** un repositorio recién clonado y la configuración de ejemplo, **cuando** la persona ejecuta el comando de arranque documentado, **entonces** el sistema y su base de datos quedan en marcha sin pasos manuales adicionales.
2. **Dado** el sistema en marcha, **cuando** la persona abre la página de estado, **entonces** ve, en español, el nombre de la aplicación, su versión, el entorno, la fecha y hora de la comprobación y el estado de la conexión con la base de datos ("operativa").
3. **Dado** el sistema en marcha pero la base de datos detenida, **cuando** la persona abre la página de estado, **entonces** ve el estado de la base de datos como "no disponible" y la página indica que el sistema está degradado.
4. **Dado** el sistema en marcha, **cuando** una herramienta automática consulta el recurso de estado en formato de datos estructurados, **entonces** recibe el mismo contenido que la página, con una respuesta de éxito si todo funciona y una respuesta de error de servicio no disponible si la base de datos no responde.

---

### Historia 2 - Retroalimentación automática de calidad en cada Pull Request (Prioridad: P1)

Cuando una persona abre o actualiza un Pull Request, el flujo de integración analiza el código, ejecuta los tests con cobertura y pasa un análisis de calidad con umbral. El PR muestra un comentario con el resumen y, si el umbral no se cumple, no se puede integrar.

**Por qué esta prioridad**: es el requisito central de `prompt.md` §7 y del principio V de la constitución; todas las specs siguientes dependen de esta retroalimentación.

**Prueba independiente**: abrir un PR de prueba y comprobar las verificaciones, el comentario y el bloqueo cuando se fuerza un fallo.

**Escenarios de aceptación**:

1. **Dado** un PR abierto contra la rama principal, **cuando** se abre o se actualiza, **entonces** se ejecutan, en este orden, el formato del código, el análisis estático, los tests con cobertura y el análisis de calidad con umbral.
2. **Dado** que todos los pasos pasan, **cuando** termina el flujo, **entonces** el PR muestra un comentario con: número de tests (superados, fallidos, omitidos), cobertura global y cobertura del código nuevo, estado del umbral de calidad (aprobado o fallido) y un enlace al detalle del análisis.
3. **Dado** que el código no cumple el formato, tiene errores de análisis estático o algún test falla, **cuando** termina el flujo, **entonces** la verificación correspondiente falla y el PR no se puede integrar.
4. **Dado** que el análisis de calidad no supera el umbral, **cuando** termina el flujo, **entonces** el PR muestra el umbral como fallido con su enlace y no se puede integrar.
5. **Dado** un PR con varias actualizaciones, **cuando** el flujo se ejecuta de nuevo, **entonces** el comentario existente se actualiza con los últimos resultados en lugar de añadirse uno nuevo.

---

### Historia 3 - Rechazo de cambios marcados como no verificados (Prioridad: P2)

Si los cambios de un PR añaden la marca `[NO VERIFICADO]` fuera de los documentos que definen la regla, el flujo de integración falla e indica dónde está la marca.

**Por qué esta prioridad**: hace cumplir automáticamente el principio X de la constitución, sin depender de la memoria de quien revisa.

**Prueba independiente**: abrir un PR que añada la marca en un archivo cualquiera y otro que la añada solo en un documento excluido.

**Escenarios de aceptación**:

1. **Dado** un PR que añade una línea con `[NO VERIFICADO]` en un archivo no excluido, **cuando** se ejecuta el flujo, **entonces** la verificación falla y su salida indica el archivo y la línea.
2. **Dado** un PR que añade la marca solo en documentos excluidos (`AGENTS.md`, `CONTRIBUTING.md`, `plan.md`, `CLAUDE.md`, `.github/`, `docs/`, `specs/001-base-y-ci/` —la spec que define la regla—, `.claude/` o `.specify/memory/`), **cuando** se ejecuta el flujo, **entonces** la verificación pasa.
3. **Dado** un PR que **elimina** líneas que contenían la marca, **cuando** se ejecuta el flujo, **entonces** la verificación pasa.
4. **Dado** que la verificación falla, **cuando** se publica el comentario automático del PR, **entonces** el comentario lo refleja.

---

### Historia 4 - Trazabilidad de requisitos y propiedad de archivos (Prioridad: P3)

El equipo dispone de una matriz que relaciona cada requisito del enunciado con la spec responsable y su estado, y de la tabla de propiedad de archivos completa con la estructura real del sistema, para trabajar en paralelo sin pisarse.

**Por qué esta prioridad**: no aporta funcionalidad, pero es la condición para que las specs 004-011 avancen en paralelo (ADR 0001) y para demostrar qué requisitos están cumplidos.

**Prueba independiente**: revisar que cada requisito de `prompt.md` §2 a §9 aparece en la matriz y que cada carpeta del sistema tiene una spec propietaria.

**Escenarios de aceptación**:

1. **Dado** el enunciado del taller, **cuando** se consulta la matriz de trazabilidad, **entonces** cada requisito de §2 a §9 (incluidos los criterios de aceptación de §8) aparece con su spec responsable y un estado: pendiente, en curso o cumplido con evidencia.
2. **Dado** la estructura de carpetas del sistema creada en esta spec, **cuando** se consulta la tabla "Propiedad de archivos", **entonces** cada spec tiene sus carpetas propias y los archivos compartidos indicados.
3. **Dado** un nuevo PR, **cuando** su autor rellena la plantilla, **entonces** la plantilla le pide actualizar la matriz de trazabilidad.

---

### Casos límite

- **Base de datos no disponible**: la página de estado sigue respondiendo y muestra el estado degradado; no muestra trazas de error ni datos internos.
- **Servicio de análisis de calidad no disponible o sin credenciales** (por ejemplo, un PR desde un fork): el paso de calidad falla de forma visible y el PR no se integra (se prefiere bloquear a aprobar sin análisis); el comentario indica que el análisis no se pudo completar.
- **Informe de cobertura ausente** (por ejemplo, porque los tests no llegaron a ejecutarse): el comentario muestra la cobertura como "no disponible" en lugar de un 0 % engañoso.
- **La marca `[NO VERIFICADO]` en documentos excluidos o en líneas eliminadas**: no hace fallar la verificación.
- **Puerto local ocupado**: la documentación indica cómo cambiar el puerto mediante la configuración de ejemplo.
- **Primera ejecución sin configuración local**: el comando de arranque parte de la configuración de ejemplo versionada y no necesita secretos.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Entorno local y página de estado**

- **FR-001**: El sistema MUST poder levantarse en local, junto con su base de datos, con **un solo comando** documentado en el README.
- **FR-002**: El arranque local MUST funcionar con la configuración de ejemplo versionada, sin secretos reales.
- **FR-003**: El sistema MUST ofrecer una página de estado, accesible sin iniciar sesión, que muestre en español: nombre de la aplicación, versión, entorno, fecha y hora de la comprobación y estado de la base de datos (operativa / no disponible).
- **FR-004**: El sistema MUST ofrecer, además de la página, un recurso de estado en formato de datos estructurados con el mismo contenido. Ambos MUST responder con éxito cuando todo funciona y con un código de error de servicio no disponible cuando la base de datos no responde, y MUST obtener el estado de la misma comprobación.
- **FR-005**: La página de estado MUST NOT mostrar secretos, cadenas de conexión ni trazas de error.
- **FR-006**: La página de estado MUST cumplir WCAG 2.2 AA (contraste, estructura de encabezados, idioma del documento declarado) y ser legible en escritorio y tableta.
- **FR-007**: El entorno local MUST ofrecer, de forma opcional y sin afectar al arranque normal, el servicio de análisis de calidad para uso local.

**Flujo de integración en cada PR**

- **FR-008**: Cada PR contra la rama principal MUST ejecutar automáticamente, en este orden: verificación de formato, análisis estático, tests con informe de cobertura, análisis de calidad con umbral, verificación de la marca `[NO VERIFICADO]` y comentario de resumen.
- **FR-009**: Un fallo en el formato, el análisis estático, los tests, el umbral de calidad o la verificación de la marca MUST impedir integrar el PR. El umbral de calidad MUST ser el estándar del servicio sobre el código nuevo: cobertura ≥ 80 %, duplicación ≤ 3 % y calificaciones A en fiabilidad, seguridad y mantenibilidad.
- **FR-010**: El análisis de calidad MUST usar el informe de cobertura generado por los tests.
- **FR-011**: El PR MUST recibir un comentario automático con: resumen de tests (superados, fallidos, omitidos), cobertura global (del informe de tests) y cobertura del código nuevo (del análisis de calidad, o "no disponible"), estado del umbral de calidad con enlace al detalle y resultado de la verificación de la marca.
- **FR-012**: El comentario MUST publicarse aunque algún paso anterior falle, reflejando qué pasos fallaron, y MUST actualizarse en cada ejecución en lugar de duplicarse.
- **FR-013**: La verificación de la marca MUST considerar solo las **líneas añadidas** por el PR, MUST detectarla sin distinguir mayúsculas y minúsculas y con espacios internos flexibles, y MUST excluir `AGENTS.md`, `CONTRIBUTING.md`, `plan.md`, `CLAUDE.md`, `.github/`, `docs/`, `specs/001-base-y-ci/` (la spec que define la regla necesita nombrar la marca), `.claude/` y `.specify/memory/` (instrucciones de los agentes y constitución, que también la explican; D-25).
- **FR-014**: Cuando la verificación de la marca falla, su salida MUST indicar el archivo y la línea de cada aparición.
- **FR-015**: Los mismos comandos de formato, análisis estático y tests con cobertura del flujo de integración MUST poder ejecutarse en local, y el README MUST documentarlos.

**Gobierno del trabajo en paralelo**

- **FR-016**: El repositorio MUST contener una matriz de trazabilidad (`docs/trazabilidad.md`) con cada requisito de `prompt.md` §2 a §9, la spec responsable y su estado (pendiente / en curso / cumplido con evidencia).
- **FR-017**: `CONTRIBUTING.md` y la plantilla de PR MUST exigir que cada PR actualice la matriz de trazabilidad.
- **FR-018**: La tabla "Propiedad de archivos" de `AGENTS.md` MUST completarse con la estructura de carpetas real creada en esta spec, indicando para cada spec sus carpetas propias y los archivos compartidos.

### Entidades clave

- **Estado del sistema**: resultado de una comprobación de salud; incluye nombre de la aplicación, versión, entorno, momento de la comprobación, estado global (operativo / degradado) y estado de cada dependencia (por ahora, la base de datos).
- **Resultado del flujo de integración**: por cada ejecución sobre un PR; incluye el resultado de cada paso, el resumen de tests, el porcentaje de cobertura, el estado del umbral de calidad con su enlace y las apariciones de la marca `[NO VERIFICADO]`.
- **Requisito trazable**: un requisito del enunciado con su sección de origen, la spec responsable, su estado y la evidencia.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Una persona del equipo con las herramientas de contenedores instaladas pasa de un repositorio recién clonado a ver la página de estado en menos de 10 minutos, ejecutando un solo comando de arranque.
- **SC-002**: El 100 % de los PR contra la rama principal reciben el comentario automático con tests, cobertura y estado del umbral de calidad.
- **SC-003**: El 100 % de los PR con el umbral de calidad fallido, tests fallidos, errores de formato o de análisis estático, o la marca `[NO VERIFICADO]` en líneas añadidas fuera de las exclusiones quedan bloqueados para integrarse.
- **SC-004**: La retroalimentación completa de un PR llega en menos de 15 minutos desde que se abre o actualiza.
- **SC-005**: La cobertura de la lógica nueva de esta spec es ≥ 80 %.
- **SC-006**: La página de estado no tiene errores críticos en una revisión automática de accesibilidad WCAG 2.2 AA.
- **SC-007**: El 100 % de los requisitos de `prompt.md` §2 a §9 aparecen en la matriz de trazabilidad con spec responsable.

## Supuestos

- Las personas del equipo trabajan con Docker (o equivalente compatible) instalado en local; en Windows, a través de WSL.
- El repositorio está alojado en GitHub; el servicio de análisis de calidad en la nube ya está creado y su credencial está guardada como secreto del repositorio (configuración hecha por Manuel).
- El bloqueo efectivo del merge depende de que las verificaciones del flujo se marquen como obligatorias en el ruleset de la rama principal; esa configuración la hace Manuel en GitHub.
- Los PR del equipo se abren desde ramas del mismo repositorio, no desde forks, por lo que tienen acceso a los secretos.
- El monitoreo con métricas y paneles (Prometheus y Grafana) queda fuera de esta spec y se aborda en la spec 011.
- No hay usuarios, roles ni autenticación en esta spec (spec 002); la página de estado es pública porque no expone datos sensibles.
- La versión de la aplicación se toma de una fuente versionada del repositorio.
- La convención de ramas `feature/spec-NNN-nombre` de `plan.md` §3.4 es la que recoge la constitución desde la v1.0.1 (PR #3).
