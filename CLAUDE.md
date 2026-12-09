# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Las reglas comunes a todos los agentes (flujo de ramas, ciclo de Spec Kit, commits, `[NO VERIFICADO]`, propiedad de archivos y marco PMBOK 7) están en `AGENTS.md`, que se importa aquí:

@AGENTS.md

## Estado del proyecto

- **Preparación SDD terminada:** Spec Kit 1.4.9 (`.specify/`), roadmap en `plan.md`, reglas en `AGENTS.md` y `CONTRIBUTING.md`, ADR 0001 y constitución (`.specify/memory/constitution.md`; borrador del líder hasta su ratificación por el equipo tras la spec 003).
- **Spec 001 (base técnica y CI):** Laravel 13 con MongoDB, Pest, Larastan (nivel 6) y Pint; Docker Compose con FrankenPHP y `mongo:8`; página de estado en `/estado` y `/estado.json`; workflow `.github/workflows/ci.yml` con SonarQube Cloud y comentario en el PR; matriz `docs/trazabilidad.md`.
- **Spec 002 (usuarios, roles, aislamiento y auditoría):** inicio y cierre de sesión, recuperación de contraseña con Mailpit, gestión de usuarios por el Superadmin, regla de acceso por proyecto (`AccesoProyectos`, `PoliticaDeProyecto`, Gates `proyecto.*`) y bitácora de auditoría inmutable y transaccional (MongoDB como réplica de un nodo). Usuarios de prueba con `php artisan db:seed` (credenciales en el README).
- **Sistema de diseño** (rama `chore/sistema-de-diseno`): tokens semánticos en `resources/css/app.css` (la paleta por defecto de Tailwind está eliminada), componentes `x-formulario.*` y `x-ui.*`, layout con el hueco `@section('progreso-ciclo')`, modo oscuro (tokens con valor claro y oscuro y botón de tema sol / luna en el encabezado, que por defecto sigue al sistema), pantalla de inicio con bienvenida y accesos rápidos, fechas visibles con `x-ui.fecha` / `App\Support\Fechas`, catálogo vivo en `/sistema-de-diseno` (cada componente en los dos modos) y pulido final "Degradado contenido" (degradados con AA en todo su recorrido, microinteracciones de 300 ms como mucho con movimiento reducido, botón cargando con `aria-busy` y cambio de tema en círculo con View Transitions). **El diseño visual queda congelado** hasta la entrega. Guía en `docs/sistema-de-diseno.md`; reglas en `AGENTS.md` → "Sistema de diseño"; check `composer estilos` en el CI.
- **Spec 003 (portafolio, fases y contratos del dominio)** (rama `feature/spec-003-portafolio-fases`, en revisión): portafolio con filtros (`/proyectos`), alta y edición de proyectos por el Superadmin, motor de fases (`MotorFases`: el gerente avanza con la aprobación registrada, retrocede con motivo y cierra; actualización condicional contra cambios simultáneos), entregables por fase automáticos (`EntregablesDeFase::completar()` para las specs 004-009) y manuales, configuración de entregables (`/configuracion/entregables`), indicador del ciclo de vida (`portafolio.partes.progreso-ciclo`), portada con datos reales, contratos del dominio (todos los modelos, factories, enums, interfaz `ServicioIndicadores` y su doble en `tests/Dobles/`), 5 proyectos de demostración y el paso de CI que falla con issues nuevos de SonarQube. Guía para el equipo: `docs/contratos.md`.
- **Spec 008 (seguimiento, control y cambios)** (en `main`): pantallas en `/proyectos/{proyecto}/control/…`. `CalculadoraIndicadores` implementa `ServicioIndicadores` (valor ganado y los 14 KPIs) y queda registrada en `AppServiceProvider`. `MedicionesService` guarda la medición de una fecha de corte; `CambiosService` tramita las solicitudes de cambio y `AplicacionCambio` crea, al aprobarlas, la versión nueva de cada línea base y el mismo cambio en la planificación, en una transacción; además, historial de líneas base, seguimiento de riesgos y lecciones en curso. `EntregablesControl` completa los entregables de la fase. Se llega desde el detalle del proyecto con `control.partes.enlaces-proyecto`.
- **Spec 005 (CMI básico)** (rama `feature/spec-005-cmi-basico`, en revisión): cuadro de mando general (`/cuadro-de-mando`, por rol) y de cada proyecto (`/proyectos/{proyecto}/cuadro-de-mando`), solo lectura. `CuadroDeMando` reúne las fichas, `EvaluadorSalud` aplica los umbrales de `indicadores_kpi` y `LectorDesempeno` toma el CPI y el SPI de `ServicioIndicadores` si la 008 ya lo registró y, si no, de la última medición guardada. Gráficas con Chart.js en `resources/js/cmi/`, que leen los datos de las tablas de la página.
- **Spec 010 (CMI completo)** (rama `feature/spec-010-cmi-completo`, en revisión): amplía los cuadros de la 005. `PerspectivasProyecto` evalúa los 14 indicadores por perspectiva con su meta, semáforo y tendencia (mediciones guardadas); `ResumenCmi` añade el ranking de salud y el presupuesto total frente al ejecutado; `SatisfaccionService` registra la satisfacción del sponsor. El Superadmin configura metas y umbrales (`/cuadro-de-mando/indicadores`) y los cuatro catálogos (`/cuadro-de-mando/catalogos`). Exportación en `app/Services/Cmi/Exportacion/`: un `Informe` común que escriben Dompdf (PDF) y OpenSpout (Excel).
- **Spec 011 (observabilidad)** (rama `feature/spec-011-observabilidad`, en curso):
  - Métricas Prometheus en `/metrics` con *bearer token*: `RegistroMetricas` sobre APCu y *middleware* global `MedirPeticiones`.
  - En cada PR: entorno temporal (`docker/efimero/`) con la imagen de producción (`docker/produccion/`), prueba de carga k6, métricas (`observabilidad:metricas-pr`) y captura del panel en el comentario; reglas de alerta probadas con `promtool`.
  - En cada merge a `main`: GHCR, Render Free con prueba de humo, y panel y alertas en Grafana Cloud (`docker/grafana/sincronizar-cloud.sh`).
  - Datos de demostración desplegados con `despliegue:demostracion`.
  - Guía: `docs/despliegue.md`.
- **Spec 012 (UX, accesibilidad y entrega)** (rama `feature/spec-012-ux-accesibilidad-entrega`, en revisión): auditoría con las heurísticas de Nielsen y WCAG 2.2 AA (`specs/012-ux-accesibilidad-entrega/auditoria.md`); revisión automática `tests/Accesibilidad/auditoria.mjs` (Playwright y axe-core: recorre todas las pantallas con los cuatro usuarios de demostración, en claro y oscuro y a 1440, 768 y 320 px) con `npm run accesibilidad` y en el CI contra el entorno temporal; reflujo a 320 px en `app.css`; menú con Cuadro de mando, Lecciones aprendidas y Guía de uso en todas las pantallas; guía por rol en `/guia` (área `Demo`) y `docs/guia-de-uso.md`; `docs/arquitectura.md` y `docs/modelo-de-datos.md`.
- **Siguiente:** entrega final. Actualiza esta sección cuando cambie el estado.

## Comandos habituales

No hace falta PHP ni Node en la máquina: todo corre en el contenedor `app`.

```bash
docker compose up -d                                   # levanta app + MongoDB + Mailpit (http://localhost:8080, correo en :8025)
docker compose exec app php artisan db:seed            # usuarios de prueba (solo local/testing)
docker compose exec app composer calidad               # Pint + Larastan + colores del sistema de diseño + Pest con cobertura (lo mismo que el CI)
docker compose exec app composer estilos               # solo el check de colores de las vistas (docs/sistema-de-diseno.md)
docker compose exec app npm run build                  # recompila CSS y JS tras cambiar clases o tokens
docker compose exec app vendor/bin/pest --filter=Nombre  # un test concreto
docker compose exec app vendor/bin/pint                # corrige el formato
docker compose exec app php artisan calidad:verificar-marcas --base=origin/main
docker run --rm --network pmbok_default -v "$PWD":/app -w /app --user "$(id -u):$(id -g)" -e HOME=/tmp -e URL_BASE=http://app:8000 mcr.microsoft.com/playwright:v1.65.2-noble npm run accesibilidad   # revisión de accesibilidad (spec 012)
docker compose --profile monitoreo up -d               # Prometheus (:9090) y Grafana (:3000) con el panel y las alertas
docker run --rm --entrypoint promtool -v "$PWD/docker/prometheus:/reglas:ro" prom/prometheus:v3.16.0 test rules /reglas/alertas.test.yml
```

El entorno temporal del PR se reproduce en local con `specs/011-observabilidad/quickstart.md` §3. La prueba de carga (`docker/k6/carga.js`) nunca se lanza contra producción.

## Configuración compartida de Claude Code

- `.claude/settings.json`: permisos del equipo. Permite sin preguntar los comandos de git de uso diario y la lectura con `gh`; pregunta antes de `git push`, `gh pr create` y `gh pr merge`; prohíbe el push a `main`, `git push --force`, `git reset --hard` y los comandos que borran la base de datos (`migrate:fresh`, `migrate:reset`, `migrate:refresh`, `migrate:rollback` y `db:wipe`, también dentro de `docker compose exec`). Los tests no los necesitan: usan la base `pmbok_testing` y `TruncaMongo` la limpia desde PHP. Esas reglas bloquean cualquier comando que contenga el texto, incluidos un `grep` o un mensaje de commit que lo mencionen. Las preferencias personales van en `.claude/settings.local.json` (ignorado por git).
- `.claude/agents/revisor-spec.md`: subagente de solo lectura que revisa la rama actual contra su `spec.md`, `tasks.md`, la constitución y la Definición de Terminado. Úsalo antes de pedir revisión de un PR.

## Interfaz

Antes de crear o cambiar una vista, lee `docs/sistema-de-diseno.md` y usa la skill `modern-web-guidance` para el HTML, CSS o JS del cliente. Ninguna vista escribe colores ni estilos propios ni hace nada especial para el modo oscuro (los tokens ya cambian solos); las fechas se muestran con `x-ui.fecha`. Si falta un componente o un token, se propone en un PR propio.

## Skills del proyecto

Hay dos orígenes de skills en `.claude/skills/`. No edites a mano sus carpetas.

**Skills de Spec Kit** (`speckit-*`): las instaló `specify init` y se actualizan con el CLI de Spec Kit (`specify`), no con el CLI `skills`. No aparecen en `skills-lock.json`.

| Skill | Uso |
|---|---|
| `speckit-constitution` | Crear o actualizar la constitución (una vez por proyecto) |
| `speckit-specify` | Crear `spec.md` de una spec (qué y por qué) |
| `speckit-clarify` | Resolver ambigüedades de `spec.md` antes del plan |
| `speckit-plan` | Plan técnico y artefactos de diseño |
| `speckit-checklist` | Checklist de calidad del requisito (lo revisa una persona) |
| `speckit-tasks` | Generar `tasks.md` |
| `speckit-analyze` | Consistencia entre spec, plan y tasks |
| `speckit-implement` | Ejecutar las tareas de `tasks.md` |
| `speckit-converge` | Detectar trabajo pendiente tras implement y añadirlo a `tasks.md` |

**Skills de terceros**: se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. Reinstala o actualiza con el CLI.

```bash
# Instalar una skill para Claude Code en este proyecto
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y

# Quitar una skill (borra su carpeta y su entrada en skills-lock.json)
npx skills remove <nombre> -a claude-code -y
```

En WSL, `npx` debe ser el de Node instalado en Linux (por ejemplo con nvm), no el de Windows (`/mnt/c/...`): el de Windows no puede trabajar sobre rutas de WSL. Compruébalo con `which npx`.

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
