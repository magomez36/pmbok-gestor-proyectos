# Constitución del Gestor de proyectos de software PMBOK

Esta constitución fija los principios no negociables que deben cumplir todas las specs, planes,
tareas, implementaciones y Pull Requests del proyecto. Desarrolla lo decidido en `plan.md`,
`AGENTS.md`, `CONTRIBUTING.md` y `docs/adr/0001-trabajo-paralelo-contract-first.md`.

## Principios fundamentales

### I. Marco PMBOK 7.ª edición

- El ciclo de vida de cada proyecto MUST ser Inicio → Planificación → Ejecución →
  Seguimiento y control → Cierre, recorrido en ese orden.
- Cada entregable MUST asociarse a uno o más de los 8 dominios de desempeño del PMBOK 7
  (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del
  proyecto, entrega, medición, incertidumbre).
- Un proyecto MUST NOT avanzar de fase sin los entregables obligatorios de la fase actual y
  sin una aprobación registrada con fecha, responsable y comentario.
- El trabajo MUST NOT estructurarse por los 49 procesos ni las 10 áreas de conocimiento de la
  6.ª edición, salvo petición expresa.

**Justificación:** es el marco que exige `prompt.md` y el que da sentido al flujo estricto
de fases del producto.

### II. Aislamiento por proyecto y mínimo privilegio

- El Superadmin (líder de la PMO) MUST poder consultar todo el portafolio.
- El Administrador (gerente de proyecto) MUST ver y gestionar solo los proyectos que tiene
  asignados y MUST NOT acceder a los de otros gerentes.
- Toda consulta y toda acción MUST autorizarse por proyecto mediante Policies o Gates, y cada
  regla de autorización MUST estar cubierta por tests, incluido el caso de acceso denegado.

**Justificación:** el aislamiento es un criterio de aceptación explícito de `prompt.md` §8.

### III. Trazabilidad

- Toda acción relevante MUST quedar en la bitácora de auditoría con quién, qué, cuándo y los
  valores anterior y nuevo.
- Las líneas base de alcance, cronograma y costo MUST cambiar solo mediante solicitudes de
  cambio aprobadas, que generan una nueva versión y conservan el historial.

**Justificación:** sin trazabilidad no hay control de cambios ni medición fiable frente a
la línea base.

### IV. Test-first (NO NEGOCIABLE)

- Los tests MUST escribirse antes de la implementación y fallar antes de que exista el código
  que los hace pasar.
- La cobertura MUST ser ≥ 80 % en la lógica de negocio (Services) y en las Policies.
- Los cálculos de valor ganado (EVM) y de KPIs MUST probarse con casos numéricos conocidos.
- Cada criterio de aceptación de una spec MUST estar cubierto por al menos un test.

**Justificación:** es la base de la Definición de Terminado y del Quality Gate.

### V. Calidad continua

- Cada Pull Request MUST ejecutar el pipeline de CI: análisis estático, tests con cobertura,
  SonarQube con Quality Gate bloqueante y, cuando exista (spec 011), monitoreo con Prometheus
  y Grafana.
- El pipeline MUST publicar en el PR un comentario automático con los resultados.
- Un PR con el Quality Gate en rojo MUST NOT integrarse.

**Justificación:** `prompt.md` §7 exige esta retroalimentación automática en cada PR.

### VI. Usabilidad y accesibilidad

- La interfaz MUST cumplir las 10 heurísticas de Nielsen y WCAG 2.2 nivel AA (contraste,
  navegación por teclado, etiquetas en formularios, foco visible).
- La interfaz MUST estar completamente en español y ser responsive (escritorio y tableta como
  mínimo).
- La navegación MUST guiarse por fases, mostrando en qué fase está el proyecto y qué falta
  para avanzar.
- Las specs MUST NOT introducir regresiones de accesibilidad.

**Justificación:** son requisitos de `prompt.md` §5 y de la revisión final de la spec 012.

### VII. Arquitectura MVC simple

- La aplicación MUST seguir MVC en Laravel: Controllers delgados, Policies para la
  autorización, Form Requests para la validación y Services para la lógica de negocio.
- La base de datos MUST ser MongoDB con el paquete oficial `mongodb/laravel-mongodb`, y el
  modelo de documentos (qué se embebe, qué se referencia e índices) MUST documentarse.
- MUST NOT añadirse dependencias ni capas sin justificarlas en el `plan.md` de la spec.

**Justificación:** mantener la arquitectura simple y predecible para un equipo de tres
personas que trabaja en paralelo.

### VIII. Specs pequeñas e incrementales

- Cada spec MUST producir valor utilizable y demostrable con datos semilla.
- Las iteraciones de `plan.md` son los hitos de entrega, con el MVP primero (roles,
  proyectos, fase de Inicio y CMI básico).
- Cada spec MUST recorrer el ciclo completo de Spec Kit sin saltarse pasos: specify →
  clarify → plan → (checklist) → tasks → analyze → implement → converge → PR.

**Justificación:** specs pequeñas se revisan mejor y reducen el riesgo de integración.

### IX. Trabajo paralelo por contratos (NO NEGOCIABLE)

- Cada spec MUST modificar solo los archivos que le asigna la tabla "Propiedad de archivos"
  de `AGENTS.md`. Tocar un archivo ajeno o compartido MUST acordarse antes con su
  responsable.
- Los contratos del dominio de la spec 003 (modelos de MongoDB, factories y seeders) y la
  interfaz del servicio de valor ganado y KPIs MUST cambiar solo mediante un PR propio,
  revisado por los responsables de las specs afectadas.
- El número y el nombre de rama de cada spec MUST tomarse de la tabla de `plan.md` §3.4.

**Justificación:** es lo que permite que las specs 004 a 011 avancen a la vez sin
bloquearse (ADR 0001).

### X. Verificación obligatoria (NO NEGOCIABLE)

- Todo lo que no se ejecutó ni se comprobó MUST marcarse como `[NO VERIFICADO]` en
  `tasks.md`, en el PR o en el código.
- Un PR que contenga `[NO VERIFICADO]` o criterios de aceptación sin evidencia (tests,
  verificación manual o capturas) MUST NOT integrarse.
- `main` MUST cambiar solo mediante un PR aprobado por otra persona del equipo; las líneas
  base del producto solo cambian como establece el principio III.

**Justificación:** separa lo comprobado de lo supuesto, algo crítico cuando parte del
código lo generan agentes de IA.

### XI. Uso responsable de IA (NO NEGOCIABLE)

- Los agentes de IA son herramientas: la persona autora MUST ser responsable de todo el
  código que integra, lo haya generado o no un agente.
- La persona autora MUST entender su código y poder explicarlo sin el agente; si no puede,
  el PR MUST NOT aprobarse.
- Cada PR MUST declarar el uso de IA (herramientas, para qué y qué partes).

**Justificación:** es un proyecto académico; la evaluación recae sobre lo que cada persona
sabe hacer y explicar.

## Restricciones técnicas

- **Backend:** Laravel (última versión estable), MVC según el principio VII.
- **Frontend:** vistas Blade con Tailwind CSS; gráficas del CMI con una librería de gráficos
  en JavaScript.
- **Base de datos:** MongoDB con `mongodb/laravel-mongodb`.
- **Tests:** Pest o PHPUnit, unitarios y de integración.
- **Entorno local:** Docker Compose con la aplicación, MongoDB, SonarQube, Prometheus y Grafana.
- **CI/CD:** GitHub Actions con Pint, Larastan, tests con cobertura, SonarQube con Quality
  Gate bloqueante, monitoreo en un entorno efímero y comentario automático en el PR.
- **Secretos:** MUST NOT versionarse (`.env`, credenciales, tokens).

## Flujo de desarrollo y puertas de calidad

- **Ramas:** una spec = una rama `feature/spec-NNN-nombre` = un PR contra `main` (la carpeta de
  la spec sigue siendo `specs/NNN-nombre`). Correcciones a una spec integrada:
  `fix/spec-NNN-descripcion`; documentación: `docs/descripcion`; configuración y mantenimiento:
  `chore/descripcion`. `main` está protegido
  en GitHub (PR obligatorio, sin force push ni borrado).
- **Commits:** pequeños y con formato convencional (`feat(spec-NNN): …`, `fix(spec-NNN): …`,
  `test(spec-NNN): …`, `docs: …`, `chore: …`).
- **Puerta de plan:** `/speckit-plan` MUST comprobar el cumplimiento de esta constitución;
  cualquier desviación MUST justificarse por escrito en el plan.
- **Puerta de implementación:** no se implementa con inconsistencias críticas de
  `/speckit-analyze` ni con checklists sin revisar.
- **Definición de Terminado:** la de `CONTRIBUTING.md`, que incluye tests de los criterios,
  cobertura ≥ 80 %, Quality Gate en verde, comentario del pipeline, sin regresiones de
  accesibilidad, verificación manual evidenciada, sin `[NO VERIFICADO]` y
  `/speckit-converge` sin tareas nuevas.
- **Revisión:** otra persona del equipo revisa en un máximo de 24 horas; el autor corrige las
  observaciones de su PR.

## Gobernanza

- Esta constitución prevalece sobre cualquier otra práctica, guía o instrucción de un agente.
  `AGENTS.md`, `CONTRIBUTING.md` y `plan.md` la desarrollan y MUST mantenerse coherentes
  con ella.
- **Enmiendas:** se proponen en un PR propio que modifica solo este archivo (y los documentos
  que haya que sincronizar), con la justificación del cambio, y MUST aprobarlas las tres
  personas del equipo.
- **Régimen transitorio:** la constitución es un borrador del líder hasta que el equipo se
  incorpore tras la spec 003. En ese momento Valentina y Davide MUST revisarla y ratificarla
  (o proponer cambios mediante una enmienda). Hasta la ratificación, el líder aprueba las
  enmiendas; desde la ratificación aplica la regla de aprobación por las tres personas.
- **Versionado semántico:** MAJOR si se elimina o redefine un principio de forma
  incompatible; MINOR si se añade un principio o sección o se amplía de forma material;
  PATCH para aclaraciones y correcciones de redacción.
- **Cumplimiento:** cada revisión de PR MUST verificar el cumplimiento de esta constitución;
  el subagente `revisor-spec` y `/speckit-analyze` ayudan, pero no sustituyen a la revisión
  de una persona.

**Versión**: 1.0.1 | **Ratificada**: 2026-12-05 | **Última enmienda**: 2026-12-05
