# Roadmap de especificaciones (SDD + Spec Kit)

Hoja de ruta para construir la aplicación descrita en [`prompt.md`](prompt.md) con **Spec-Driven Development (SDD)** usando **GitHub Spec Kit**. Divide el producto en especificaciones pequeñas e independientes. Cada una recorre el ciclo de Spec Kit y termina en un Pull Request que pasa el pipeline.

> Los comandos corresponden a **Spec Kit 1.4.9** con Claude Code. Esta versión instala cada comando como una skill con guion (`/speckit-specify`, `/speckit-plan`, etc.); la sintaxis antigua con punto (`/speckit.specify`) ya no se usa. La extensión git de Spec Kit **no** está instalada: los comandos no crean ramas, se crean a mano (paso 0).

---

## 1. Ciclo de trabajo por especificación

Cada spec sigue este ciclo, sin saltarse pasos. Este orden es el que exigen las propias skills de `.claude/skills/speckit-*`:

| # | Comando | Resultado | Regla |
|---|---|---|---|
| 0 | `git switch -c feature/spec-NNN-nombre` | Rama de la spec, creada desde `main` actualizado | El nombre de la rama se toma de la tabla §3.4; nunca se calcula. La carpeta de la spec sigue siendo `specs/NNN-nombre`. |
| 1 | `/speckit-specify` | `specs/NNN-nombre/spec.md` | Solo el **qué** y el **por qué** (usuarios, historias, criterios). Sin tecnología. Indicar siempre `SPECIFY_FEATURE_DIRECTORY=specs/NNN-nombre` (ver nota). |
| 2 | `/speckit-clarify` | Preguntas resueltas dentro de `spec.md` | Antes de `/speckit-plan`. Ninguna marca `[NEEDS CLARIFICATION]` puede quedar abierta. |
| 3 | `/speckit-plan` | `plan.md`, `data-model.md`, `contracts/`, `research.md`, `quickstart.md` | Aquí entra el **cómo**: Laravel, MongoDB, etc. Debe respetar la constitución. |
| 4 | `/speckit-checklist` | `checklists/<tema>.md`: checklist de calidad del requisito (UX, seguridad, PMBOK) | Opcional, recomendado en las specs 004 a 010. Lo revisa y marca **una persona**; el agente nunca marca casillas. `/speckit-implement` se detiene si quedan casillas sin marcar. |
| 5 | `/speckit-tasks` | `tasks.md` con tareas ordenadas; las paralelas se marcan `[P]` | Los tests van antes de la implementación (TDD). |
| 6 | `/speckit-analyze` | Informe de consistencia entre spec, plan y tasks | Solo con `tasks.md` completo. No se implementa si hay inconsistencias críticas. |
| 7 | `/speckit-implement` | Código y tests | Ejecuta las tareas de `tasks.md`. |
| 8 | `/speckit-converge` | Tareas pendientes añadidas a `tasks.md` | Solo después de implement. Compara el código con spec, plan y tasks; si añade tareas, se vuelve al paso 7 hasta que no quede nada. |
| 9 | Pull Request | PR contra `main` con la plantilla | El PR muestra el comentario automático del pipeline, el Quality Gate pasa y hay 0 issues nuevos de SonarQube. |

> **Nota sobre la numeración.** Con `feature_numbering: sequential`, `/speckit-specify` toma el siguiente número libre en `specs/`. Como las specs 004-011 salen de `main` a la vez, todas calcularían el mismo número. Por eso se indica siempre el directorio de forma explícita; por ejemplo: `/speckit-specify SPECIFY_FEATURE_DIRECTORY=specs/006-fase-planificacion <descripción>`.

**Definición de terminado (DoD) de cada spec:** criterios de aceptación cubiertos por tests, cobertura ≥ 80 % en la lógica nueva, Quality Gate de SonarQube en verde, 0 issues nuevos de SonarQube, comentario del pipeline publicado en el PR, sin regresiones de accesibilidad, vistas construidas solo con los componentes y tokens del sistema de diseño (`docs/sistema-de-diseno.md`) y `CLAUDE.md` o el README actualizados si cambió algo relevante.

---

## 2. Preparación (una sola vez)

> **Hecho** en la rama `chore/preparacion-sdd` con Spec Kit 1.4.9 (`.specify/` y `.claude/skills/speckit-*`). Se deja como referencia.

```bash
# Instalar el CLI de Spec Kit e inicializar el proyecto para Claude Code
uv tool install specify-cli --from git+https://github.com/github/spec-kit.git
specify init . --ai claude
git init   # si aún no es un repositorio
```

### 2.1 Constitución: `/speckit-constitution`

La constitución fija los principios que **todas** las specs y los planes deben cumplir. Prompt sugerido:

```text
/speckit-constitution Crea la constitución del proyecto "Gestor de proyectos de software PMBOK" con estos principios no negociables:

1. Marco PMBOK 7.ª edición: el ciclo de vida del proyecto es Inicio → Planificación → Ejecución → Seguimiento y control → Cierre. Cada entregable se asocia a uno o más de los 8 dominios de desempeño. No se avanza de fase sin los entregables obligatorios y una aprobación registrada.
2. Aislamiento por proyecto y mínimo privilegio: el Superadmin (líder de la PMO) ve todo el portafolio; el Administrador (gerente de proyecto) solo ve y gestiona los proyectos que tiene asignados. Toda acción se autoriza por proyecto y se prueba con tests.
3. Trazabilidad: toda acción relevante queda en una bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo). Las líneas base solo cambian mediante solicitudes de cambio aprobadas.
4. Test-first: los tests se escriben antes de la implementación. La cobertura es ≥ 80 % en la lógica de negocio y en las Policies. Los cálculos de EVM y KPIs se prueban con casos numéricos conocidos.
5. Calidad continua: cada Pull Request ejecuta el pipeline de CI (análisis estático, tests, SonarQube con Quality Gate bloqueante y, cuando exista, monitoreo con Prometheus y Grafana) y publica un comentario automático con los resultados.
6. Usabilidad y accesibilidad: heurísticas de Nielsen, WCAG 2.2 AA, interfaz en español, responsive y navegación guiada por fases.
7. Arquitectura MVC simple en Laravel: Controllers delgados, Policies para la autorización, Form Requests para la validación y Services para la lógica de negocio. MongoDB como base de datos. No añadir dependencias ni capas sin justificarlas en el plan.
8. Specs pequeñas y entregables de forma incremental: cada spec produce valor utilizable y demostrable con datos semilla.
```

---

## 3. Roadmap

### 3.1 Iteraciones (hitos de entrega)

Las iteraciones son los **hitos de entrega**: lo que se puede demostrar al terminar cada una. Se mantienen porque `prompt.md` §10 pide un plan por iteraciones con el MVP primero.

| Iteración | Specs | Resultado demostrable |
|---|---|---|
| **1. MVP** | 001 a 005 | Login por rol, portafolio de proyectos, fase de Inicio completa con su aprobación y CMI básico (proyecto y portafolio). Pipeline de calidad comentando cada PR. |
| **2. Planificar y ejecutar** | 006, 007 | Planificación con líneas base y ejecución con tareas, horas, costos e incidentes. |
| **3. Controlar y cerrar** | 008, 009 | Valor ganado, control de cambios sobre las líneas base y cierre formal del proyecto. |
| **4. Gestión y operación** | 010 a 012 | CMI completo con las 4 perspectivas y exportación, observabilidad en cada PR y en producción, y auditoría final de UX y accesibilidad. |

### 3.2 Olas de trabajo (organización en paralelo)

Las olas indican **cómo se organiza el trabajo** del equipo. Gracias a los contratos del dominio de la spec 003 (ver [ADR 0001](docs/adr/0001-trabajo-paralelo-contract-first.md)), las specs 004 a 011 no dependen unas de otras y se desarrollan a la vez.

| Ola | Specs | Forma de trabajo | Iteraciones que completa |
|---|---|---|---|
| **Ola 1. Cimientos** | 001 → 002 → 003 | Secuencial, Manuel. Cada spec en su propia rama y su PR, en ese orden; la siguiente empieza cuando la anterior está en `main`. | Parte de la iteración 1 (base, roles, portafolio y contratos). |
| **Ola 2. Funcionalidad en paralelo** | 004, 005, 006, 007, 008, 009, 010, 011 | En paralelo, cada persona con sus specs. Se priorizan **004 y 005** para cerrar antes el MVP. | Iteración 1 (con 004 y 005), iteración 2 (006, 007), iteración 3 (008, 009) y parte de la 4 (010, 011). |
| **Ola 3. Cierre** | 012 | Cuando 004-011 están en `main`. | Iteración 4. |

Mientras se hace la Ola 1, Valentina y Davide pueden adelantar `/speckit-specify` y `/speckit-clarify` de sus specs, que no dependen de la tecnología. Cuando la 003 está en `main`, hacen rebase y siguen con `/speckit-plan` (ver `CONTRIBUTING.md`).

### 3.3 Dependencias

```mermaid
flowchart LR
  C[Constitución] --> S001[001 Base y CI]
  S001 --> S002[002 Usuarios y roles]
  S002 --> S003[003 Portafolio, fases y contratos del dominio]
  S003 --> S004[004 Fase Inicio]
  S003 --> S005[005 CMI básico]
  S003 --> S006[006 Planificación]
  S003 --> S007[007 Ejecución]
  S003 --> S008[008 Seguimiento y control]
  S003 --> S009[009 Cierre]
  S003 --> S010[010 CMI completo]
  S003 --> S011[011 Observabilidad]
  S004 --> S012[012 UX, accesibilidad y entrega]
  S005 --> S012
  S006 --> S012
  S007 --> S012
  S008 --> S012
  S009 --> S012
  S010 --> S012
  S011 --> S012
```

### 3.4 Resumen de specs, ramas y responsables

Esta tabla es la **única fuente de verdad** para el número, la rama y el directorio de cada spec. Nadie calcula números: la rama es `feature/spec-NNN-nombre` y el directorio es `specs/NNN-nombre`, exactamente como aparecen aquí.

**Convención de nombres de rama:**

| Tipo de cambio | Rama | Ejemplo |
|---|---|---|
| Spec nueva | `feature/spec-NNN-nombre` (nombre de esta tabla) | `feature/spec-001-base-y-ci` |
| Corrección de una spec ya integrada en `main` | `fix/spec-NNN-descripcion` | `fix/spec-004-validacion-acta` |
| Documentación general | `docs/descripcion` | `docs/guia-de-uso` |
| Configuración y mantenimiento | `chore/descripcion` | `chore/formato-ramas` |

La rama y la carpeta de la spec son independientes: Spec Kit localiza la spec por `SPECIFY_FEATURE_DIRECTORY` o por `.specify/feature.json`, no por el nombre de la rama.

| ID | Rama | Directorio | Spec | Iteración | Ola | Depende de | Responsable |
|---|---|---|---|---|---|---|---|
| 001 | `feature/spec-001-base-y-ci` | `specs/001-base-y-ci/` | Base técnica y pipeline de calidad | 1 | 1 | Constitución | Manuel |
| 002 | `feature/spec-002-usuarios-roles` | `specs/002-usuarios-roles/` | Usuarios, roles, aislamiento y auditoría | 1 | 1 | 001 | Manuel |
| 003 | `feature/spec-003-portafolio-fases` | `specs/003-portafolio-fases/` | Portafolio, motor de fases y contratos del dominio | 1 | 1 | 002 | Manuel |
| 004 | `feature/spec-004-fase-inicio` | `specs/004-fase-inicio/` | Fase de Inicio | 1 | 2 | 003 | Valentina |
| 005 | `feature/spec-005-cmi-basico` | `specs/005-cmi-basico/` | CMI básico de proyecto y de portafolio | 1 | 2 | 003 | Davide |
| 006 | `feature/spec-006-fase-planificacion` | `specs/006-fase-planificacion/` | Fase de Planificación y líneas base | 2 | 2 | 003 | Valentina |
| 007 | `feature/spec-007-fase-ejecucion` | `specs/007-fase-ejecucion/` | Fase de Ejecución | 2 | 2 | 003 | Valentina |
| 008 | `feature/spec-008-seguimiento-control` | `specs/008-seguimiento-control/` | Seguimiento, control y cambios | 3 | 2 | 003 | Davide |
| 009 | `feature/spec-009-fase-cierre` | `specs/009-fase-cierre/` | Fase de Cierre | 3 | 2 | 003 | Valentina |
| 010 | `feature/spec-010-cmi-completo` | `specs/010-cmi-completo/` | CMI completo (Balanced Scorecard) | 4 | 2 | 003 | Davide |
| 011 | `feature/spec-011-observabilidad` | `specs/011-observabilidad/` | Monitoreo con Prometheus y Grafana en CI/CD | 4 | 2 | 003 | Manuel |
| 012 | `feature/spec-012-ux-accesibilidad-entrega` | `specs/012-ux-accesibilidad-entrega/` | Auditoría de UX y accesibilidad, demo y documentación | 4 | 3 | 004 a 011 | Davide |

Reparto de carga: Manuel 001, 002, 003 y 011; Valentina 004, 006, 007 y 009; Davide 005, 008, 010 y 012.

**Reglas de la arquitectura de trabajo** (detalle en el ADR 0001):

- Las specs 001, 002 y 003 se mantienen separadas, cada una en su propia rama y su PR, y se hacen en ese orden.
- Las specs 004 a 011 dependen **solo** de la 003. Usan los modelos, factories y seeders de los contratos del dominio en lugar de esperar a la spec que, en el flujo del producto, crearía esos datos.
- Si una spec de la Ola 2 necesita cambiar un contrato, lo hace en un PR propio, pequeño, que revisan los responsables de las specs afectadas.

---

## 4. Detalle de cada spec

Cada bloque incluye un prompt listo para `/speckit-specify`. Como pide Spec Kit, **los prompts describen el qué y el por qué, no la tecnología**; el stack se indica en `/speckit-plan` (sección 5).

Las specs 004 a 011 trabajan sobre los **contratos del dominio** de la spec 003: usan sus modelos, factories y seeders, y no dependen de que otra spec de la Ola 2 esté terminada.

### 001 · Base técnica y pipeline de calidad

- **Objetivo:** tener desde el primer PR un esqueleto ejecutable y la retroalimentación automática de calidad exigida en `prompt.md` §7.
- **Incluye:** esqueleto de la aplicación con una página de estado, entorno local reproducible, pipeline de PR (análisis estático, tests con cobertura, SonarQube con Quality Gate bloqueante) y comentario automático en el PR con los resultados. También un check de CI que **falla si el diff del PR contiene la marca `[NO VERIFICADO]`** (ver `AGENTS.md`); el check excluye los documentos que definen la regla (`AGENTS.md`, `CONTRIBUTING.md`, `plan.md`, `CLAUDE.md`, `.github/`, `docs/`, `specs/001-base-y-ci/` —cuya spec trata de la propia marca—, `.claude/` y `.specify/memory/`). Al crear la estructura de carpetas, la 001 completa la tabla "Propiedad de archivos" de `AGENTS.md`.
- **No incluye:** Prometheus y Grafana (spec 011).
- **Criterios clave:** un PR de prueba muestra el comentario con tests, cobertura y el estado del Quality Gate con su enlace; si el Quality Gate falla, el merge queda bloqueado; un PR con `[NO VERIFICADO]` en su diff no pasa el pipeline.

```text
/speckit-specify Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse. Cada PR debe ejecutar el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. Al terminar, el PR debe recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate con un enlace al detalle. El sistema debe poder levantarse en local con un solo comando y mostrar una página de estado. Además, el flujo de integración debe rechazar cualquier PR cuyos cambios contengan la marca [NO VERIFICADO], que el equipo usa para señalar lo que aún no se ha comprobado.
```

### 002 · Usuarios, roles, aislamiento y auditoría

- **Objetivo:** implementar los dos roles y la regla de que cada gerente solo accede a sus proyectos.
- **Incluye:** inicio de sesión y recuperación de contraseña; gestión de usuarios por el Superadmin (crear, desactivar, asignar rol); bitácora de auditoría consultable por el Superadmin.
- **Criterios clave:** un gerente que intenta acceder a un proyecto ajeno recibe acceso denegado (test); cada alta, baja o cambio de rol queda en la auditoría.

```text
/speckit-specify Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin.
```

### 003 · Portafolio, motor de fases y contratos del dominio

- **Objetivo:** dar de alta los proyectos y crear el mecanismo genérico de fases con aprobación de paso, que reutilizarán las specs 004 a 009. Además, publicar los **contratos del dominio** que permiten desarrollar en paralelo las specs 004 a 011 ([ADR 0001](docs/adr/0001-trabajo-paralelo-contract-first.md)).
- **Incluye:** alta y edición de proyectos por el Superadmin, asignación de gerente, listado del portafolio con filtros, las 5 fases en orden, una lista configurable de entregables obligatorios por fase, el paso de fase que realiza el gerente con el registro de la aprobación, y un indicador de progreso del ciclo de vida.
- **Contratos del dominio:** modelos de MongoDB, factories y seeders de **todas** las entidades que usarán las specs 004 a 011: acta de constitución, interesados, líneas base (alcance, cronograma y costo, con versiones), WBS/backlog, cronograma, presupuesto, RACI, riesgos, comunicaciones, tareas, horas, costos, incidentes, solicitudes de cambio, lecciones aprendidas y KPIs. Incluye también la **interfaz** del servicio de valor ganado y KPIs (firma de los métodos, sin implementar): la 008 la implementa y la 010 la usa con un doble de prueba. Solo estructura y datos de prueba: **sin pantallas ni lógica de negocio**.
- **Criterios clave:** no se puede avanzar de fase con entregables obligatorios pendientes; la aprobación guarda la fecha, el responsable y un comentario; no se puede saltar ni retroceder de fase sin un registro; los seeders generan datos coherentes de todas las entidades de los contratos para proyectos en cada fase; el modelo de documentos (qué se embebe y qué se referencia) y los índices de cada entidad están documentados.

```text
/speckit-specify El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar. Para que el resto de funcionalidades se pueda construir en paralelo, esta especificación también define la estructura de toda la información de un proyecto (acta de constitución, interesados, líneas base, desglose del trabajo o backlog, cronograma, presupuesto, matriz RACI, riesgos, comunicaciones, tareas, horas, costos, incidentes, solicitudes de cambio, lecciones aprendidas e indicadores) y datos de prueba realistas de cada una, sin pantallas ni reglas de negocio para ellas.
```

### 004 · Fase de Inicio

- **Objetivo:** cubrir los entregables de Inicio (dominios de desempeño **Interesados** y **Enfoque de desarrollo y ciclo de vida**).
- **Incluye:** acta de constitución, registro de interesados con su matriz de poder e interés, y la aprobación del sponsor.
- **Criterios clave:** con el acta aprobada y al menos un interesado registrado, la fase cumple sus entregables obligatorios; los cambios en el acta se auditan.

```text
/speckit-specify En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación.
```

### 005 · CMI básico (cierre del MVP)

- **Objetivo:** mostrar desde el MVP un cuadro de mando por proyecto y uno del portafolio con los datos disponibles hasta ese momento.
- **Incluye:** CMI de proyecto (fase actual, días en la fase, entregables completos o pendientes, salud general) y CMI de portafolio (proyectos por fase y por gerente, proyectos con alertas, acceso al detalle de cada proyecto).
- **Contratos que usa:** proyectos, fases y entregables de la 003 y sus seeders; no espera a la 004.
- **Criterios clave:** cada rol ve solo su CMI; los datos coinciden con los registros; el semáforo usa umbrales por defecto.

```text
/speckit-specify Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol.
```

### 006 · Fase de Planificación y líneas base

- **Objetivo:** cubrir la Planificación (dominios **Planificación**, **Equipo** e **Incertidumbre**) y fijar las líneas base de alcance, cronograma y costo.
- **Incluye:** elección del enfoque (predictivo, ágil o híbrido); EDT/WBS o backlog según el enfoque; cronograma con hitos en vista Gantt; presupuesto por partidas; matriz RACI; registro de riesgos; plan de comunicaciones; criterios de calidad y de aceptación; aprobación y congelación de las líneas base.
- **Criterios clave:** después de aprobadas, las líneas base no se pueden editar directamente (solo mediante cambios, en la spec 008); el registro de riesgos calcula la severidad (probabilidad × impacto).

```text
/speckit-specify En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos en vista de diagrama de Gantt, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas.
```

### 007 · Fase de Ejecución

- **Objetivo:** registrar el trabajo real (dominios **Trabajo del proyecto**, **Entrega** y **Equipo**).
- **Incluye:** tareas vinculadas al cronograma o al backlog en vista Kanban, registro de horas y costos reales, registro de incidentes y entrega de entregables con aceptación del cliente.
- **Criterios clave:** el avance real y el costo real (AC) quedan disponibles para el cálculo de valor ganado; un entregable rechazado vuelve a trabajo con un motivo.

```text
/speckit-specify En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base.
```

### 008 · Seguimiento, control y cambios

- **Objetivo:** medir el desempeño frente a las líneas base (dominios **Medición** e **Incertidumbre**) y gobernar los cambios.
- **Incluye:** valor ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) con fecha de corte; semáforos con umbrales; solicitudes de cambio con análisis de impacto y aprobación, que generan una nueva versión de la línea base; seguimiento de riesgos (estado, disparadores, riesgos materializados); lecciones aprendidas en curso.
- **Criterios clave:** el cálculo de EVM se valida con tests sobre casos numéricos conocidos; una solicitud de cambio aprobada crea una nueva versión de la línea base y conserva el historial.
- **Contratos que usa:** implementa la interfaz del servicio de valor ganado y KPIs definida en la 003, sobre las líneas base, tareas, horas y costos de los seeders.

```text
/speckit-specify Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen.
```

### 009 · Fase de Cierre

- **Objetivo:** cerrar formalmente el proyecto (dominios **Entrega** y **Medición**).
- **Incluye:** comprobación de que todos los entregables están aceptados, informe final comparado con las líneas base, lecciones aprendidas consolidadas, aprobación del cierre y archivo del proyecto en solo lectura.
- **Criterios clave:** no se puede cerrar con entregables sin aceptar ni con cambios pendientes; un proyecto cerrado no admite ediciones pero sigue consultable y cuenta en el CMI del portafolio.

```text
/speckit-specify Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio.
```

### 010 · CMI completo (Balanced Scorecard)

- **Objetivo:** completar los cuadros de mando de `prompt.md` §4.
- **Incluye:** las 4 perspectivas (financiera, cliente e interesados, procesos internos, aprendizaje y crecimiento) con KPIs, metas y umbrales configurables por el Superadmin; la pantalla para que el Superadmin edite los catálogos de valores (tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de lecciones; estructura y valores iniciales en la 003, R-2.5); tendencias en el tiempo; ranking de salud del portafolio; presupuesto total frente al ejecutado; exportación a PDF y Excel.
- **Contratos que usa:** la interfaz del servicio de valor ganado y KPIs de la 003, con un doble de prueba mientras la 008 no esté en `main`. Cuando la 008 se integre, un test de integración confirma que el CMI usa la implementación real.
- **Criterios clave:** los KPIs coinciden con los cálculos del servicio de valor ganado (spec 008); un cambio de umbral se refleja en los semáforos; los archivos exportados contienen los mismos datos que se ven en pantalla.

```text
/speckit-specify Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El Superadmin también puede editar los catálogos de valores que usan los proyectos (tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de lecciones aprendidas). El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y a Excel.
```

### 011 · Observabilidad en CI/CD

- **Objetivo:** cumplir `prompt.md` §7.4 y §7.5: métricas de Prometheus y Grafana visibles en cada PR, y monitoreo en producción.
- **Incluye:** exposición de métricas de la aplicación, entorno efímero por PR, prueba de carga corta, panel de Grafana versionado, ampliación del comentario del PR con las métricas, y alertas básicas en producción.
- **Criterios clave:** el comentario del PR incluye la latencia p95, la tasa de errores, las peticiones por segundo y la memoria, más el enlace o la captura del panel; una alerta se dispara ante una tasa de errores por encima del umbral.

```text
/speckit-specify Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción. En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos.
```

### 012 · Auditoría de UX y accesibilidad, demo y documentación

- **Objetivo:** cerrar los criterios de aceptación transversales de `prompt.md` §5, §8 y §9.
- **Incluye:** auditoría con las heurísticas de Nielsen y WCAG 2.2 AA y la corrección de lo encontrado; datos semilla de demostración (1 superadmin, 3 gerentes y 5 proyectos en distintas fases y estados de salud); README final; diagrama de arquitectura; modelo de datos; guía de uso por rol.
- **Criterios clave:** sin errores críticos en la revisión automática de accesibilidad; la demo se levanta con un comando y muestra todos los estados.

```text
/speckit-specify Antes de la entrega final necesitamos garantizar que la aplicación es fácil de usar y accesible: evaluarla con las heurísticas de Nielsen y con WCAG 2.2 nivel AA y corregir lo encontrado (contraste, navegación por teclado, etiquetas, foco visible, mensajes de error y estados vacíos). También necesitamos datos de demostración con un Superadmin, tres gerentes y cinco proyectos en distintas fases y estados de salud, una guía breve de uso para cada rol y la documentación de instalación, arquitectura y modelo de datos.
```

---

## 5. Prompt base para `/speckit-plan`

Se reutiliza en cada spec añadiendo al final las decisiones técnicas propias de esa spec:

```text
/speckit-plan Stack: Laravel (última versión estable) con arquitectura MVC: Controllers delgados, Policies para la autorización por proyecto, Form Requests para la validación y Services para la lógica de negocio. Vistas Blade con Tailwind CSS y una librería de gráficos en JavaScript para los cuadros de mando. Base de datos MongoDB con el paquete oficial mongodb/laravel-mongodb: documenta en data-model.md qué se embebe y qué se referencia, y los índices. Tests con Pest o PHPUnit escritos antes de la implementación, con cobertura ≥ 80 % en Services y Policies. Entorno local con Docker Compose. CI en GitHub Actions con Pint, Larastan, tests con cobertura, SonarQube con Quality Gate bloqueante y comentario automático en el PR. Interfaz en español, WCAG 2.2 AA.
```

## 6. Apoyo de las skills instaladas

| Momento | Skill | Uso |
|---|---|---|
| `/speckit-specify` y `/speckit-clarify` (004 a 010) | `pmbok-project-management` | Validar entregables, terminología y dominios de la 7.ª edición. |
| `/speckit-plan` (001, 003, 008, 011) | `senior-architect` | Decisiones de arquitectura, modelo de datos en MongoDB y ADRs. |
| `/speckit-implement` (vistas de todas las specs, 012) | `modern-web-guidance` | Formularios, diálogos, tablas, accesibilidad y rendimiento web. |
