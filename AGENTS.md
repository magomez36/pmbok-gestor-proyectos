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
| [`docs/sistema-de-diseno.md`](docs/sistema-de-diseno.md) | Sistema de diseño: tokens y componentes Blade con los que se construyen todas las pantallas. |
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
- **Nada marcado como `[NO VERIFICADO]` se integra.** El PR no se aprueba mientras quede la marca, y desde la spec 001 el CI falla si el diff del PR la contiene (excepto en los documentos que definen la regla: `AGENTS.md`, `CONTRIBUTING.md`, `plan.md`, `CLAUDE.md`, `.github/`, `docs/`, `specs/001-base-y-ci/`, `.claude/` y `.specify/memory/`). Lo comprueba `php artisan calidad:verificar-marcas`, que puedes ejecutar en local antes de cada push.

## Definición de Terminado

La lista completa está en [`CONTRIBUTING.md`](CONTRIBUTING.md#definición-de-terminado-dod) y en `plan.md` §1. Entre otras cosas, el Quality Gate de SonarQube en verde y **0 issues nuevos de SonarQube**: el CI falla con un solo issue nuevo, de cualquier severidad, y lo lista en el comentario del PR.

## Límites entre specs

- Cada spec modifica solo los archivos que le pertenecen según la tabla de abajo. Si necesita tocar un archivo de otra spec o un archivo compartido, se acuerda antes con su responsable.
- Los **contratos del dominio** de la spec 003 (modelos, factories, seeders e interfaz del servicio de valor ganado y KPIs) no se cambian dentro de una spec de la Ola 2. Un cambio de contrato va en un PR propio, pequeño, que revisan los responsables de las specs afectadas (ver [ADR 0001](docs/adr/0001-trabajo-paralelo-contract-first.md)).
- No se añaden dependencias (paquetes de Composer o npm) sin justificarlas en el `plan.md` de la spec.

## Sistema de diseño

Las pantallas se construyen con el sistema de diseño: tokens en `resources/css/app.css` y componentes Blade en `resources/views/components/` (`formulario/` y `ui/`). La guía, con un ejemplo de cada componente, está en [`docs/sistema-de-diseno.md`](docs/sistema-de-diseno.md) y el catálogo vivo en `/sistema-de-diseno`. **Léela antes de crear o cambiar una vista.**

- **El diseño visual está congelado** hasta la entrega: las specs 004 a 012 usan los componentes tal como están y no proponen cambios visuales. Solo se admite un cambio de componente si es necesario para la funcionalidad o la accesibilidad, en un PR propio que aprueba Manuel ([guía](docs/sistema-de-diseno.md#diseño-congelado)).

- Las specs 004 a 012 construyen sus pantallas **solo** con estos componentes y las clases de los tokens (`bg-primario`, `text-error`, `max-w-formulario`, `rounded-tarjeta`…). No crean estilos ni colores propios: nada de colores hexadecimales, `rgb()`, `hsl()`, colores con nombre, `style="…"` con colores, bloques `<style>` ni clases de la paleta por defecto de Tailwind (`bg-blue-700`, `text-white`…), que además no existe en este proyecto.
- Toda vista empieza por `x-ui.encabezado-pagina` (el único `<h1>`; la pantalla de inicio, por `x-ui.bienvenida`), usa `x-formulario.resumen-errores` en los formularios, `x-ui.tabla` con su estado vacío para los listados, `x-ui.paginacion` (no `->links()`) y `x-ui.confirmacion` antes de cualquier acción destructiva. El indicador de fases va en `@section('progreso-ciclo')` con `x-ui.progreso-fases`.
- **Modo oscuro:** las specs **no hacen nada especial**: basta con usar los tokens, que tienen valor claro y oscuro con contraste AA en los dos modos. Nada de la variante `dark:` de Tailwind, `prefers-color-scheme` ni colores distintos por modo en las vistas. El modo sigue al sistema operativo y la persona puede cambiarlo con el botón del sol y la luna del encabezado.
- **Gráficas de los CMI (specs 005 y 010):** toman sus colores de los tokens, nunca de valores escritos en el código, con `colorDeToken()` de `resources/js/tema.js`, y se repintan con el evento `tema:cambio` ([guía](docs/sistema-de-diseno.md#gráficos-de-los-cmi-specs-005-y-010)). Un color de serie nuevo es un token nuevo (PR propio).
- **Fechas visibles:** se guardan en UTC (`app.timezone` no se cambia) y se muestran **siempre** en la zona de presentación (`app.display_timezone`) con el componente `x-ui.fecha` o, fuera de un `<time>` (un texto oculto, un correo), con `App\Support\Fechas::formatear()`. Nada de `->timezone(…)->format(…)` en las vistas. Las fechas que escribe la persona (filtros, formularios) se interpretan en esa misma zona con `Fechas::zona()`.
- **Movimiento:** las animaciones y transiciones están en los componentes y en `app.css`, duran como mucho 300 ms y respetan `prefers-reduced-motion`; las vistas no añaden animaciones propias. El botón que envía un formulario POST pasa solo a cargando (`aria-busy`) con `resources/js/botones.js`.
- Un **componente o token nuevo o modificado** (solo por funcionalidad o accesibilidad, ver arriba) necesita un **PR propio** (rama `chore/sistema-de-diseno-…`), con tests en `tests/Feature/Diseno/`, su ejemplo en el catálogo y su sección en la guía; lo revisa el responsable del sistema de diseño (Manuel). No se cambia dentro de una spec, tampoco en la 012. Mientras tanto, la spec usa lo existente y lo indica en su PR.
- El job `calidad` del CI ejecuta `composer estilos` (`php artisan calidad:verificar-estilos`) y **falla** si una vista Blade fuera de `resources/views/components/` escribe colores a mano. Ejecútalo en local antes de cada push (también forma parte de `composer calidad`).
- Antes de pedir revisión, la pantalla pasa axe DevTools sin problemas y se recorre entera con el teclado en escritorio (1440 px) y tableta (768 px), **en modo claro y en modo oscuro**, y con movimiento reducido ([guía](docs/sistema-de-diseno.md#cómo-verificar-la-accesibilidad)).

## Propiedad de archivos

La estructura se organiza por **área funcional** (research.md D-21 de la spec 001): cada spec usa el mismo nombre de área en todas las capas. Para un área `Area` (por ejemplo, `Inicio`), la spec es dueña de:

| Capa | Ruta |
|---|---|
| Controladores | `app/Http/Controllers/Area/` |
| Validación (Form Requests) | `app/Http/Requests/Area/` |
| Autorización (Policies) | `app/Policies/Area/` |
| Lógica de negocio | `app/Services/Area/` |
| Vistas Blade | `resources/views/area/` (en minúsculas) |
| Rutas | `routes/web/area.php` (lo carga `routes/web.php`; nadie edita ese archivo) |
| Tests | `tests/Feature/Area/` y `tests/Unit/Area/` |
| Spec | `specs/NNN-nombre/` |

| Spec | Responsable | Área y archivos propios | Archivos compartidos que modifica |
|---|---|---|---|
| 001 Base y CI | Manuel | Áreas `Estado` y `Calidad` (incluye `app/Console/Commands/Calidad/`, `tests/Fixtures/Calidad/` y `tests/Support/`). Además, la base compartida: `routes/web.php`, `resources/views/layouts/`, `resources/css/app.css`, `resources/js/app.js`, `bootstrap/`, `config/`, `docker/`, `compose.yaml`, `.github/`, `composer.json` y `composer.lock`, `package.json` y `package-lock.json`, `vite.config.js`, `artisan`, `public/`, `routes/console.php`, `app/Http/Controllers/Controller.php`, `app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php`, `phpunit.xml`, `phpstan.neon`, `pint.json`, `sonar-project.properties`, `tests/Pest.php`, `tests/TestCase.php`, `VERSION`, `.env.example`, `.dockerignore`, `.editorconfig`, `.gitattributes`, `.npmrc`, `CLAUDE.md` y `README.md` | — (crea la base) |
| 002 Usuarios y roles | Manuel | Área `Acceso` (incluye `app/Http/Middleware/Acceso/`, `app/Notifications/Acceso/` y `database/seeders/Acceso/`); `app/Models/User.php`, `app/Models/Rol.php`, `app/Models/RegistroAuditoria.php`, sus factories y la migración `database/migrations/2026_12_05_000001_crear_indices_de_acceso.php`; `lang/es/` y `lang/es.json` (mensajes en español); `resources/views/errors/` (páginas de error en español); `resources/views/components/formulario/` (componentes de formulario accesibles; desde el sistema de diseño se rigen por sus reglas) | `config/auth.php`, `resources/views/layouts/` (menú según el rol), `app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php`, `routes/web/estado.php` (quita la redirección provisional de `/`, que pasa a ser de la 002); además, de la 001 (research D-28 de la 002): `compose.yaml`, `.github/workflows/ci.yml`, `.env.example`, `docker/app/entrypoint.sh`, `phpunit.xml`, `README.md`, `CLAUDE.md`, `tests/Support/` (`TruncaMongo`) y `tests/Feature/Estado/EstadoPaginaTest.php` |
| 003 Portafolio, fases y contratos | Manuel | Área `Portafolio` (incluye `app/Services/Portafolio/Fases/`, `resources/views/portafolio/partes/progreso-ciclo.blade.php`, que incluyen las demás specs, y `database/seeders/Portafolio/`); **contratos del dominio** ([guía](docs/contratos.md)): `app/Models/` (salvo los de la 002), con `app/Models/Enums/`, `app/Models/Concerns/` y `app/Models/Casts/`; `app/Contracts/` (interfaz del servicio de valor ganado y KPIs); `app/Support/Dinero.php`; `database/factories/`, `database/seeders/` (salvo los de la 002) y `database/migrations/` (índices y catálogo inicial); `tests/Dobles/` (doble de indicadores) | `app/Providers/AppServiceProvider.php`, `resources/views/layouts/`, `database/seeders/DatabaseSeeder.php`; de la 002, `app/Http/Controllers/Acceso/InicioController.php` y `resources/views/acceso/panel/` (portada); de la 001, `config/database.php`, `.github/workflows/ci.yml` y el área `Calidad` (issues nuevos de SonarQube) |
| 004 Fase de Inicio | Valentina | Área `Inicio`: `app/Http/Controllers/Inicio/`, `app/Http/Requests/Inicio/`, `app/Policies/Inicio/`, `app/Services/Inicio/`, `resources/views/inicio/`, `routes/web/inicio.php`, `tests/Feature/Inicio/`, `tests/Unit/Inicio/` y `specs/004-fase-inicio/` | — |
| 005 CMI básico | Davide | Área `Cmi`: `app/Http/Controllers/Cmi/`, `app/Http/Requests/Cmi/`, `app/Policies/Cmi/`, `app/Services/Cmi/`, `resources/views/cmi/`, `routes/web/cmi.php`, `tests/Feature/Cmi/`, `tests/Unit/Cmi/`, `resources/js/cmi/` (gráficas) y `specs/005-cmi-basico/` (la primera parte) | `package.json` (librería de gráficos, justificada en su `plan.md`), `resources/js/app.js`; de la 002, la tarjeta y la sección del cuadro de mando en `resources/views/acceso/panel/` |
| 006 Planificación | Valentina | Área `Planificacion`: `app/Http/Controllers/Planificacion/`, `app/Http/Requests/Planificacion/`, `app/Policies/Planificacion/`, `app/Services/Planificacion/`, `resources/views/planificacion/`, `routes/web/planificacion.php`, `tests/Feature/Planificacion/`, `tests/Unit/Planificacion/` y `specs/006-fase-planificacion/` | — |
| 007 Ejecución | Valentina | Área `Ejecucion`: `app/Http/Controllers/Ejecucion/`, `app/Http/Requests/Ejecucion/`, `app/Policies/Ejecucion/`, `app/Services/Ejecucion/`, `resources/views/ejecucion/`, `routes/web/ejecucion.php`, `tests/Feature/Ejecucion/`, `tests/Unit/Ejecucion/` y `specs/007-fase-ejecucion/` | — |
| 008 Seguimiento y control | Davide | Área `Control`: `app/Http/Controllers/Control/`, `app/Http/Requests/Control/`, `app/Policies/Control/`, `app/Services/Control/`, `resources/views/control/`, `routes/web/control.php`, `tests/Feature/Control/`, `tests/Unit/Control/` y `specs/008-seguimiento-control/`, con la implementación de la interfaz de valor ganado de `app/Contracts/` (en `app/Services/Control/`) | `app/Providers/AppServiceProvider.php` (binding de la implementación) |
| 009 Cierre | Valentina | Área `Cierre`: `app/Http/Controllers/Cierre/`, `app/Http/Requests/Cierre/`, `app/Policies/Cierre/`, `app/Services/Cierre/`, `resources/views/cierre/`, `routes/web/cierre.php`, `tests/Feature/Cierre/`, `tests/Unit/Cierre/` y `specs/009-fase-cierre/` | — |
| 010 CMI completo | Davide | Área `Cmi` (amplía lo de la 005, mismas carpetas) y `specs/010-cmi-completo/`; incluye las pantallas de umbrales de KPI y de catálogos de valores (R-2.5) | `composer.json` y `composer.lock` (Dompdf y OpenSpout, justificadas en su `plan.md`), `app/Providers/AppServiceProvider.php` (registro de su Policy) |
| 011 Observabilidad | Manuel | Área `Observabilidad`: `app/Http/Controllers/Observabilidad/`, `app/Http/Middleware/Observabilidad/`, `app/Console/Commands/Observabilidad/`, `app/Http/Requests/Observabilidad/`, `app/Policies/Observabilidad/`, `app/Services/Observabilidad/`, `resources/views/observabilidad/`, `routes/web/observabilidad.php`, `tests/Feature/Observabilidad/`, `tests/Unit/Observabilidad/`, `tests/Fixtures/Observabilidad/` y `specs/011-observabilidad/`; área `Despliegue` (`app/Console/Commands/Despliegue/`, `app/Services/Despliegue/`, `tests/Feature/Despliegue/` y `tests/Unit/Despliegue/`); `config/observabilidad.php` y `config/despliegue.php`; `docker/prometheus/`, `docker/grafana/`, `docker/produccion/`, `docker/efimero/` y `docker/k6/`; `docs/despliegue.md` | `compose.yaml`, `bootstrap/app.php` (proxy de confianza y *middleware*); de la 001 (research D-30 de la 011): `.github/workflows/ci.yml` (monitoreo del PR y despliegue), `docker/app/Dockerfile` (APCu), `.dockerignore`, `config/app.php` (`commit`), `config/database.php` (`dsn`), `composer.json` y `composer.lock`, `.env.example`, `README.md`, `CLAUDE.md`, el área `Estado` (`commit`) y el área `Calidad` (comentario del PR) |
| 012 UX, accesibilidad y entrega | Davide | Área `Demo`: `app/Http/Controllers/Demo/`, `app/Http/Requests/Demo/`, `app/Policies/Demo/`, `app/Services/Demo/`, `resources/views/demo/`, `routes/web/demo.php`, `tests/Feature/Demo/`, `tests/Unit/Demo/` y `specs/012-ux-accesibilidad-entrega/`; `database/seeders/Demo/`; `tests/Accesibilidad/` (revisión automática); `docs/guia-de-uso.md`, `docs/arquitectura.md` y `docs/modelo-de-datos.md` | `resources/views/layouts/`, `resources/css/app.css`, `README.md`, `database/seeders/DatabaseSeeder.php`; además (research D-02 y D-06 de la 012): `package.json` y `package-lock.json` (Playwright y axe-core, de desarrollo), `.github/workflows/ci.yml` (paso de accesibilidad) |
| Sistema de diseño (PR propios, ver "Sistema de diseño") | Manuel | Área `Diseno` (catálogo `/sistema-de-diseno`: `app/Http/Controllers/Diseno/`, `app/Http/Requests/Diseno/`, `resources/views/diseno/`, `routes/web/diseno.php`, `tests/Feature/Diseno/`); `resources/views/components/` (`formulario/` y `ui/`); los tokens de `resources/css/app.css`; `resources/js/tema.js` y `resources/views/layouts/partes/` (modo oscuro); `resources/js/botones.js` (botón cargando); `app/Support/Fechas.php` (fechas visibles); `docs/sistema-de-diseno.md`; el check `calidad:verificar-estilos` (área `Calidad`) | `resources/views/layouts/`, `resources/js/app.js`, `composer.json` (script `estilos`), `.github/workflows/ci.yml`, las vistas de las specs 001 y 002 que rediseña |

Reglas:

- Todas las specs actualizan `docs/trazabilidad.md` (solo las filas de sus requisitos).
- Una spec que añade una dependencia (justificada en su `plan.md`) modifica `composer.json`/`composer.lock` o `package.json`/`package-lock.json`. Los conflictos en los lock se resuelven regenerándolos tras el rebase, nunca a mano.
- Las specs que necesiten textos de validación añaden claves en `lang/es/` (propiedad de la 002) sin cambiar las existentes.
- Los archivos compartidos de la columna derecha se tocan solo en lo necesario para la spec y se avisa a su dueño en el PR. Cualquier otro archivo ajeno se acuerda antes con su responsable.
- Los cambios en `app/Models/`, `app/Contracts/`, `database/factories/` o `database/seeders/` después de la 003 son cambios de contrato: van en un PR propio (ver "Límites entre specs").
- Si una spec necesita un área o un archivo nuevo que no encaja en la tabla, se añade aquí en su PR.
- Toda ruta interna usa el grupo de middleware `interno` (`auth`, `auth.session` y cuenta activa) y toda acción relevante se registra con el servicio `App\Services\Acceso\Auditoria\Auditoria` dentro de la misma transacción que el cambio (contratos de la 002: [`specs/002-usuarios-roles/contracts/`](specs/002-usuarios-roles/contracts/)).
- Los tests que usan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)`; no se usa `RefreshDatabase` (research D-24 de la 002).

## Responsabilidad de las personas

- Cada persona es responsable del código que integra, aunque lo haya generado un agente, y debe poder **explicarlo sin el agente**.
- El uso de IA se declara en cada PR (sección correspondiente de la plantilla).
