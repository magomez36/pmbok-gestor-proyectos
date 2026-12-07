<!--
Rellena todas las secciones. Si algo no aplica, escribe "No aplica" y por qué.
Lo que no hayas ejecutado o comprobado, márcalo como [NO VERIFICADO]: el PR no se aprueba mientras quede esa marca.
-->

## Spec

- **Spec:** NNN · Nombre de la spec
- **Rama:** `feature/spec-NNN-nombre` o `fix/spec-NNN-descripcion` (según la tabla de `plan.md` §3.4)
<!-- Sustituye RAMA por el nombre de la rama (p. ej. feature/spec-001-base-y-ci) y NNN-nombre por la carpeta de la spec (p. ej. 001-base-y-ci) para que los enlaces funcionen. -->
- **Especificación:** [`specs/NNN-nombre/spec.md`](../blob/RAMA/specs/NNN-nombre/spec.md)
- **Tareas:** [`specs/NNN-nombre/tasks.md`](../blob/RAMA/specs/NNN-nombre/tasks.md)

## Resumen

<!-- Qué cambia y por qué, en 3-5 líneas. Menciona cualquier cambio en los contratos del dominio o en archivos compartidos. -->

## Criterios de aceptación

<!-- Copia los criterios de spec.md. Marca solo los que están cubiertos por tests Y verificados. Indica el test que cubre cada uno. -->

- [ ] Criterio 1 — test: `ruta/al/test`
- [ ] Criterio 2 — test: `ruta/al/test`

## Evidencias

### Tests y cobertura

<!-- Resumen de la ejecución local y enlace al comentario automático del pipeline. -->

- Tests ejecutados: `comando` → resultado
- Cobertura de la lógica nueva: __ %
- Comentario del pipeline / Quality Gate: enlace

### Verificación manual

<!-- Pasos que seguiste en la aplicación levantada en local y resultado de cada uno. -->

1. Paso → resultado

### Capturas

<!-- Capturas o vídeo corto de la funcionalidad, incluidos estados vacíos y errores. -->

## Definición de Terminado

- [ ] Los criterios de aceptación de `spec.md` están cubiertos por tests.
- [ ] Cobertura ≥ 80 % en la lógica nueva (Services y Policies).
- [ ] Quality Gate de SonarQube en verde.
- [ ] 0 issues nuevos de SonarQube.
- [ ] Comentario automático del pipeline publicado en este PR.
- [ ] Sin regresiones de accesibilidad: axe DevTools y teclado en escritorio (1440 px) y tableta (768 px), en modo claro y oscuro, en cada pantalla nueva o cambiada.
- [ ] Las vistas usan solo los componentes y tokens del sistema de diseño (`docs/sistema-de-diseno.md`); no hay cambios visuales (el diseño está congelado); un componente nuevo o modificado solo por funcionalidad o accesibilidad, en un PR propio.
- [ ] `CLAUDE.md`, `AGENTS.md` o el README actualizados si cambió algo relevante.
- [ ] Verificación manual hecha y evidenciada arriba.
- [ ] Sin marcas `[NO VERIFICADO]` en el diff, en `tasks.md` ni en este PR.
- [ ] `/speckit-converge` no añade tareas nuevas.
- [ ] `docs/trazabilidad.md` actualizada con los requisitos de esta spec (`cumplido` solo con evidencia).
- [ ] Solo se modifican archivos de esta spec, o los cambios en archivos ajenos o compartidos están acordados con su responsable.

## Uso de IA

- **Herramientas usadas:** <!-- Claude Code, Copilot, Gemini, etc., o "Ninguna" -->
- **Para qué:** <!-- p. ej., generación de spec/plan/tasks, código, tests, revisión -->
- **Partes generadas o modificadas por IA:** <!-- archivos o secciones -->

- [ ] He revisado todo el código generado por IA y **puedo explicarlo sin el agente**.
- [ ] Todo lo que el agente no ejecutó ni comprobó está marcado como `[NO VERIFICADO]` o ya lo verifiqué yo.
