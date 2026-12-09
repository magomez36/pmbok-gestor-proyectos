# Plan de implementación: Auditoría de UX y accesibilidad, demo y documentación

**Rama**: `feature/spec-012-ux-accesibilidad-entrega` | **Fecha**: 2026-12-09 | **Spec**: [spec.md](spec.md)

## Resumen

Cierra los criterios transversales de `prompt.md` §5, §8 y §9. Tres partes:

1. **Auditoría** con las 10 heurísticas de Nielsen y WCAG 2.2 AA ([auditoria.md](auditoria.md)), con una revisión automática versionada (`tests/Accesibilidad/auditoria.mjs`: Playwright y axe-core) que recorre todas las pantallas y que el CI ejecuta en cada PR contra el entorno temporal. Las correcciones van en el layout (menú fijo) y en `app.css` (reflujo a 320 px).
2. **Guía de uso** por rol en la aplicación (área `Demo`, `/guia`) y en `docs/guia-de-uso.md`.
3. **Demo y documentación**: tests que garantizan los datos de demostración de las specs 002 y 003; `docs/arquitectura.md`, `docs/modelo-de-datos.md` y el README final.

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (Laravel 13); JavaScript (Node 26 en CI) para la revisión automática.

**Dependencias principales**: las de la aplicación. **Nuevas (solo desarrollo, npm)**: `playwright` 1.65.2 (Apache-2.0), para manejar Chromium, y `axe-core` ^4.14 (MPL-2.0), el motor de reglas WCAG que usan axe DevTools y Lighthouse. No llegan a la imagen de producción: la etapa `assets` de `docker/produccion/Dockerfile` las instala con `npm ci` (sin descargar navegadores: ninguno de los dos paquetes tiene script de instalación), pero de esa etapa solo se copia `public/build`. Justificación en research D-02.

**Almacenamiento**: MongoDB; sin colecciones ni índices nuevos.

**Tests**: Pest (Feature y Unit en `tests/*/Demo/`) y la revisión automática (`npm run accesibilidad`).

**Plataforma**: Docker Compose en local; GitHub Actions en CI.

**Rendimiento**: la guía hace una consulta (proyectos de demostración visibles). La revisión tarda unos 5 minutos con las cinco combinaciones y unos 3 en el CI (tres combinaciones).

**Restricciones**: diseño congelado (no se cambian componentes ni tokens); solo se tocan los archivos compartidos de la fila 012 de `AGENTS.md` y los que se avisan en el PR.

## Comprobación de la constitución

| Principio | Cómo se cumple | Estado |
|---|---|---|
| Spec-Driven Development | spec → plan → tasks → implementación, con clarificaciones registradas | ✅ |
| Tests antes de la implementación | Tests de la guía, el menú y la demo; revisión automática | ✅ |
| MVC con Policies, Form Requests y Services | `GuiaController` delgado, `VerGuiaRequest`, `GuiaDeUso`; la guía no necesita Policy (es para cualquier persona con sesión) | ✅ |
| Aislamiento por proyecto | El recorrido usa `AccesoProyectos::limitarConsulta()` | ✅ |
| Accesibilidad WCAG 2.2 AA | Es el objeto de la spec | ✅ |
| Sistema de diseño congelado | Sin componentes ni tokens nuevos; las reglas de `app.css` solo actúan por debajo de 40rem | ✅ |
| Marca de no verificado | Todo lo afirmado se ejecutó; ver tasks.md | ✅ |

## Estructura

```text
app/Http/Controllers/Demo/GuiaController.php
app/Http/Requests/Demo/VerGuiaRequest.php
app/Services/Demo/{GuiaDeUso,SeccionGuia,PasoGuia,ProyectoDeRecorrido}.php
resources/views/demo/guia.blade.php
routes/web/demo.php
tests/Feature/Demo/{GuiaDeUso,MenuPrincipal,DatosDemostracion}Test.php
tests/Unit/Demo/PasoGuiaTest.php
tests/Accesibilidad/auditoria.mjs          (nuevo, se añade a la fila 012 de AGENTS.md)
docs/{guia-de-uso,arquitectura,modelo-de-datos}.md   (nuevos)
```

Archivos compartidos que se modifican: `resources/views/layouts/app.blade.php` (menú), `resources/css/app.css` (reflujo), `README.md`, `package.json` y `package-lock.json` (dependencias de desarrollo y script), `.github/workflows/ci.yml` (paso de accesibilidad y tiempo máximo del job, de Manuel), `AGENTS.md`, `CLAUDE.md` y `docs/trazabilidad.md`. Se quita `resources/views/cmi/partes/menu.blade.php` (área `Cmi`, de Davide), que el menú fijo sustituye.

## Riesgos

| Riesgo | Efecto | Mitigación |
|---|---|---|
| La revisión alarga el CI | El job se acerca a su límite | Tres combinaciones en CI (claro 1440, oscuro 768, claro 320) y límite del job a 30 min |
| Una pantalla nueva rompe la accesibilidad | Se descubre tarde | El recorrido sigue enlaces: cualquier pantalla nueva entra sola en la revisión |
| Cambio de los datos de demostración | Tests de la demo rojos | Los tests describen lo que pide el enunciado, no los detalles de cada proyecto |
