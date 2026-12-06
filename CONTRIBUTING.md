# Guía de contribución

Cómo trabajamos Manuel, Valentina y Davide en este repositorio. Las reglas para los agentes de IA están en [`AGENTS.md`](AGENTS.md) y también se aplican a las personas.

## Reglas vigentes de la rama `main`

`main` está protegido en GitHub con un **ruleset**:

- Todo cambio entra mediante un **Pull Request**; no se puede hacer push directo a `main`.
- No se permite **force push** ni **borrar** la rama.

Además, cada spec tiene su propia rama y su PR (una spec = una rama = un PR).

## Cómo empezar una spec

El número, la rama y el directorio de cada spec están fijados en la tabla de [`plan.md` §3.4](plan.md#34-resumen-de-specs-ramas-y-responsables). Es la única fuente de verdad: **nadie calcula números**.

| Tipo de cambio | Rama | Ejemplo |
|---|---|---|
| Spec nueva | `feature/spec-NNN-nombre` | `feature/spec-006-fase-planificacion` |
| Corrección de una spec ya integrada | `fix/spec-NNN-descripcion` | `fix/spec-004-validacion-acta` |
| Documentación general | `docs/descripcion` | `docs/guia-de-uso` |
| Configuración y mantenimiento | `chore/descripcion` | `chore/formato-ramas` |

La carpeta de la spec **no** lleva el prefijo: sigue siendo `specs/NNN-nombre` (por ejemplo, `specs/006-fase-planificacion`).

### 1. Actualizar `main` y crear la rama

```bash
git switch main
git pull
git switch -c feature/spec-006-fase-planificacion   # el nombre exacto de la tabla
```

Spec Kit no crea la rama por ti: la extensión git de Spec Kit no está instalada.

### 2. Recorrer el ciclo de Spec Kit sin saltarse pasos

| Paso | Comando | Antes de seguir |
|---|---|---|
| 1 | `/speckit-specify SPECIFY_FEATURE_DIRECTORY=specs/NNN-nombre <descripción>` | `spec.md` describe el qué y el por qué, sin tecnología. El prompt de cada spec está en `plan.md` §4. |
| 2 | `/speckit-clarify` | No queda ninguna marca `[NEEDS CLARIFICATION]`. |
| 3 | `/speckit-plan` | Usa el prompt base de `plan.md` §5 más las decisiones de tu spec. Respeta la constitución. |
| 4 | `/speckit-checklist` (opcional, recomendado en 004-010) | Revisas y marcas tú las casillas; el agente no lo hace. |
| 5 | `/speckit-tasks` | Los tests van antes de la implementación. |
| 6 | `/speckit-analyze` | Sin inconsistencias críticas. |
| 7 | `/speckit-implement` | Tests y código. |
| 8 | `/speckit-converge` | Si añade tareas, vuelves al paso 7. |

Indica **siempre** `SPECIFY_FEATURE_DIRECTORY` en el paso 1. Si no lo haces, Spec Kit toma el siguiente número libre en `specs/` y, como las specs 004-011 se crean en paralelo, varias ramas acabarían con el mismo número.

Haz commits pequeños durante todo el ciclo, con el formato de `AGENTS.md` (`docs(spec-NNN): …` para los artefactos de Spec Kit, `feat(spec-NNN): …`, `test(spec-NNN): …`, etc.).

### 3. Adelantar trabajo antes de que la 003 esté en `main`

Mientras Manuel hace las specs 001, 002 y 003, Valentina y Davide pueden adelantar los pasos 1 y 2 de sus specs (`/speckit-specify` y `/speckit-clarify`), que no dependen de la tecnología:

1. Crea la rama desde `main` como en el paso 1 y haz commit de `spec.md`.
2. **No** ejecutes `/speckit-plan` hasta que la 003 esté integrada: el plan depende de los contratos del dominio.
3. Cuando la 003 esté en `main`:

   ```bash
   git fetch origin
   git rebase origin/main
   ```

4. Sigue con `/speckit-plan`.

### 4. Mantener la rama al día

Haz `git fetch origin && git rebase origin/main` al empezar cada sesión de trabajo. Con ocho ramas abiertas a la vez, los conflictos pequeños y frecuentes son mucho más fáciles que uno grande al final. Nunca uses `git push --force` sobre una rama que otra persona está revisando sin avisar antes; si necesitas reescribir tu rama, usa `git push --force-with-lease` tú mismo (los agentes tienen prohibido hacerlo).

## Definición de Terminado (DoD)

Una spec está terminada cuando cumple **todo** lo siguiente:

- [ ] Los criterios de aceptación de `spec.md` están cubiertos por tests.
- [ ] La cobertura es ≥ 80 % en la lógica nueva (Services y Policies).
- [ ] El Quality Gate de SonarQube está en verde.
- [ ] **0 issues nuevos de SonarQube** en el PR, de cualquier severidad o tipo (el paso "Issues nuevos de SonarQube" del CI falla con uno solo y los lista en el comentario del PR).
- [ ] El comentario automático del pipeline está publicado en el PR.
- [ ] No hay regresiones de accesibilidad: las pantallas nuevas o cambiadas pasan axe DevTools y se recorren con el teclado en escritorio y tableta, en modo claro y oscuro y con movimiento reducido ([guía](docs/sistema-de-diseno.md#cómo-verificar-la-accesibilidad)).
- [ ] Las vistas usan solo los componentes y tokens del [sistema de diseño](docs/sistema-de-diseno.md), sin estilos ni colores propios ni cambios visuales, porque el diseño está congelado (`composer estilos` en verde).
- [ ] `CLAUDE.md`, `AGENTS.md` o el README están actualizados si cambió algo relevante.
- [ ] **Se hizo la verificación manual** (se usó la funcionalidad en la aplicación levantada en local) y **está evidenciada** en el PR con capturas, un vídeo corto o los pasos y su resultado.
- [ ] No queda ninguna marca `[NO VERIFICADO]` en el diff, en `tasks.md` ni en la descripción del PR.
- [ ] `/speckit-converge` no añade tareas nuevas.
- [ ] `docs/trazabilidad.md` está actualizada: los requisitos de la spec pasan a `en curso` o a `cumplido` (este último solo con evidencia).

### Matriz de trazabilidad

**Cada PR actualiza [`docs/trazabilidad.md`](docs/trazabilidad.md)**, que relaciona los requisitos de `prompt.md` con su spec. Cada PR toca solo las filas de los requisitos de su spec: las pasa a `en curso` al empezar la spec y a `cumplido` en el PR que los integra, siempre con un enlace a la evidencia (un test, el PR o un documento). Un requisito repartido entre varias specs no está `cumplido` hasta que lo cumplen todas.

## Cómo pedir revisión

1. Ejecuta antes el subagente de revisión en Claude Code (opcional, pero recomendado): pídele a Claude que use `revisor-spec` sobre la rama actual y corrige lo que señale como faltante.
2. Haz push de la rama y abre el PR contra `main`. La descripción usa la plantilla de `.github/pull_request_template.md`: rellena todas las secciones, incluida la declaración del uso de IA.
3. Asigna como revisor a **otra persona del equipo**. Nadie aprueba su propio PR.
4. Avisa por el canal del equipo de que el PR está listo.

## Revisión

- **Plazo:** la persona revisora responde en un máximo de **24 horas** desde que se le asigna el PR: aprueba, pide cambios o comenta. Si no puede, avisa para reasignarlo.
- **Qué revisar:** que el PR cumple la spec y la DoD, que los tests prueban lo que dicen probar, que no se tocan archivos de otras specs sin acuerdo (tabla "Propiedad de archivos" de `AGENTS.md`) y que no se cambian los contratos del dominio fuera de un PR propio.
- **Correcciones:** el **autor** corrige las observaciones de su propio PR. La persona revisora no hace commits en la rama de otra persona.
- El PR se fusiona cuando tiene la aprobación y el pipeline en verde. Después se borra la rama.

## Uso de agentes de IA

- Puedes usar cualquier agente de IA, siempre siguiendo `AGENTS.md`.
- **Cada persona debe poder explicar su código sin el agente.** En la revisión se puede pedir que expliques cualquier parte del PR; si no puedes, el PR no se aprueba hasta que puedas.
- Lo que el agente no haya ejecutado o comprobado se marca con `[NO VERIFICADO]`, y nada con esa marca se integra.
