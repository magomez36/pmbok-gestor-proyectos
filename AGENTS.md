# AGENTS.md

Reglas comunes para **cualquier agente de IA** que trabaje en este repositorio (Claude Code, Copilot, Gemini, Codex, Cursor, etc.) y para las personas que los usan. Si una instrucción de un agente contradice este archivo, manda este archivo.

## Proyecto

Aplicación web para gestionar proyectos de software según el **PMBOK 7.ª edición**, desarrollada con **Spec-Driven Development** y **GitHub Spec Kit 1.4.9**. Proyecto académico (UTPL) de un equipo de tres personas: Manuel (líder), Valentina y Davide.

| Documento | Para qué |
|---|---|
| [`prompt.md`](prompt.md) | Requisitos del producto (enunciado del taller). |
| [`plan.md`](plan.md) | Roadmap: specs, ramas, responsables, dependencias y Definición de Terminado. |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Cómo empezar una spec, pedir revisión e integrar. |
| [`docs/adr/`](docs/adr/) | Decisiones de arquitectura. |
| [`.specify/memory/constitution.md`](.specify/memory/constitution.md) | Constitución del proyecto: principios no negociables. |

### Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Flujo de ramas

- **Una spec = una rama = un PR.** La rama se llama `feature/spec-NNN-nombre` y el número y el nombre se toman **solo** de la tabla de `plan.md` §3.4. Nunca se calculan ni se inventan. La carpeta de la spec sigue siendo `specs/NNN-nombre`.
- **Nunca** se hacen commits ni push directos a `main`. `main` está protegido en GitHub: PR obligatorio, sin force push y sin borrado.
- No se hace `git push --force` ni `git reset --hard`. Para actualizar la rama: `git fetch origin` y `git rebase origin/main`; si hay que reescribir una rama ya publicada, lo hace la persona, no el agente.
- La rama se actualiza sobre `main` con frecuencia (al menos al empezar cada sesión de trabajo) para detectar conflictos pronto.
- Correcciones a una spec ya integrada en `main`: `fix/spec-NNN-descripcion`.
- Cambios que no son de una spec: `docs/descripcion` (documentación general) o `chore/descripcion` (configuración y mantenimiento).
- El agente **no** hace push ni crea o fusiona PR sin que la persona lo pida de forma explícita.

## Ciclo de Spec Kit (sin saltarse pasos)

Los comandos de Spec Kit 1.4.9 son skills con guion. El orden es el que exigen las propias skills:

1. `git switch main && git pull` y después `git switch -c feature/spec-NNN-nombre` (Spec Kit **no** crea la rama).
2. `/speckit-specify` indicando siempre el directorio: `SPECIFY_FEATURE_DIRECTORY=specs/NNN-nombre`. Si no se indica, Spec Kit calcula el número a partir de `specs/` y varias ramas paralelas acabarían con el mismo.
3. `/speckit-clarify`: no quedan marcas `[NEEDS CLARIFICATION]`.
4. `/speckit-plan`: el cómo, respetando la constitución.
5. `/speckit-checklist` (opcional): lo revisa y marca una persona; el agente nunca marca casillas de un checklist.
6. `/speckit-tasks`: tests antes de la implementación.
7. `/speckit-analyze`: no se implementa con inconsistencias críticas.
8. `/speckit-implement`.
9. `/speckit-converge`: si añade tareas, se vuelve al paso 8 hasta que no quede trabajo pendiente.
10. PR contra `main` con la plantilla de `.github/pull_request_template.md`.

`/speckit-constitution` se ejecuta una sola vez para todo el proyecto, antes de la spec 001. Solo se modifica con acuerdo del equipo.

## Commits

- Pequeños, de un solo propósito, y que compilen y pasen los tests.
- Formato convencional, en español:
  - `feat(spec-NNN): …` funcionalidad nueva de una spec
  - `fix(spec-NNN): …` corrección
  - `test(spec-NNN): …` solo tests
  - `refactor(spec-NNN): …` reestructuración sin cambio de comportamiento
  - `docs(spec-NNN): …` artefactos de Spec Kit (`spec.md`, `plan.md`, `tasks.md`…) o documentación de la spec
  - `docs: …` y `chore: …` cambios generales fuera de una spec
- No se versionan secretos (`.env`, credenciales, tokens).

## Regla de verificación: `[NO VERIFICADO]`

- Todo lo que **no se ejecutó ni se comprobó** (un test que no se corrió, un comando que falló, un comportamiento que se supone pero no se probó) se marca con `[NO VERIFICADO]` en el lugar donde se afirma: `tasks.md`, la descripción del PR o un comentario en el código.
- Un agente **nunca** afirma que algo funciona si no lo ha ejecutado. Si no puede comprobarlo, lo marca.
- **Nada marcado como `[NO VERIFICADO]` se integra.** El PR no se aprueba mientras quede la marca, y desde la spec 001 el CI falla si el diff del PR la contiene (excepto en los documentos que definen la regla: `AGENTS.md`, `CONTRIBUTING.md`, `plan.md`, `.github/`, `docs/` y `specs/001-base-y-ci/`). Lo comprueba `php artisan calidad:verificar-marcas`, que puedes ejecutar en local antes de cada push.

## Límites entre specs

- Cada spec modifica solo los archivos que le pertenecen según la tabla de abajo. Si necesita tocar un archivo de otra spec o un archivo compartido, se acuerda antes con su responsable.
- Los **contratos del dominio** de la spec 003 (modelos, factories, seeders e interfaz del servicio de valor ganado y KPIs) no se cambian dentro de una spec de la Ola 2. Un cambio de contrato va en un PR propio, pequeño, que revisan los responsables de las specs afectadas (ver [ADR 0001](docs/adr/0001-trabajo-paralelo-contract-first.md)).
- No se añaden dependencias (paquetes de Composer o npm) sin justificarlas en el `plan.md` de la spec.

## Propiedad de archivos

Las rutas se completan en la **spec 001**, cuando exista la estructura de carpetas de la aplicación. Hasta entonces, cada spec es dueña solo de su directorio `specs/NNN-nombre/`.

| Spec | Responsable | Directorios y archivos propios | Archivos compartidos que modifica |
|---|---|---|---|
| 001 Base y CI | Manuel | `specs/001-base-y-ci/` · *por definir en la spec 001* | *por definir* |
| 002 Usuarios y roles | Manuel | `specs/002-usuarios-roles/` · *por definir en la spec 001* | *por definir* |
| 003 Portafolio, fases y contratos | Manuel | `specs/003-portafolio-fases/` · *por definir en la spec 001* | *por definir* |
| 004 Fase de Inicio | Valentina | `specs/004-fase-inicio/` · *por definir en la spec 001* | *por definir* |
| 005 CMI básico | Davide | `specs/005-cmi-basico/` · *por definir en la spec 001* | *por definir* |
| 006 Planificación | Valentina | `specs/006-fase-planificacion/` · *por definir en la spec 001* | *por definir* |
| 007 Ejecución | Valentina | `specs/007-fase-ejecucion/` · *por definir en la spec 001* | *por definir* |
| 008 Seguimiento y control | Davide | `specs/008-seguimiento-control/` · *por definir en la spec 001* | *por definir* |
| 009 Cierre | Valentina | `specs/009-fase-cierre/` · *por definir en la spec 001* | *por definir* |
| 010 CMI completo | Davide | `specs/010-cmi-completo/` · *por definir en la spec 001* | *por definir* |
| 011 Observabilidad | Manuel | `specs/011-observabilidad/` · *por definir en la spec 001* | *por definir* |
| 012 UX, accesibilidad y entrega | Davide | `specs/012-ux-accesibilidad-entrega/` · *por definir en la spec 001* | *por definir* |

## Responsabilidad de las personas

- Cada persona es responsable del código que integra, aunque lo haya generado un agente, y debe poder **explicarlo sin el agente**.
- El uso de IA se declara en cada PR (sección correspondiente de la plantilla).
