# Modelo de datos: spec 001

La spec 001 **no crea colecciones** en MongoDB: solo comprueba la conexión. Las entidades de abajo son objetos de valor en memoria o artefactos de archivo. Se documentan porque fijan los contratos que usarán los tests y otras specs (por ejemplo, la 011 leerá `EstadoSistema`).

## MongoDB en la 001

| Aspecto | Decisión |
|---|---|
| Base de datos | `pmbok` (variable `DB_DATABASE`) |
| Colecciones | Ninguna en esta spec. Usuarios y auditoría llegan en la 002; contratos del dominio, en la 003. |
| Índices | Ninguno en esta spec. |
| Embebido / referenciado | No aplica todavía. Cada spec documenta sus decisiones en su `data-model.md`, y la 003 consolida el modelo completo. |
| Comprobación de salud | Comando `ping` sobre la base `admin`, con un tiempo límite de 2 s (D-10). |

## EstadoSistema (objeto de valor, no persistente)

Resultado de una comprobación de salud. Lo construye `EstadoSistemaService`.

| Campo | Tipo | Regla |
|---|---|---|
| `aplicacion` | string | `config('app.name')`; no vacío |
| `version` | string | contenido de `VERSION` sin espacios; formato `MAJOR.MINOR.PATCH` |
| `entorno` | string | `config('app.env')` (`local`, `testing`, `production`…) |
| `comprobadoEn` | fecha y hora | momento de la comprobación, en UTC; se muestra en `America/Guayaquil` |
| `estado` | enum `operativo` \| `degradado` | `operativo` si **todas** las dependencias están operativas; si no, `degradado` |
| `dependencias` | lista de `EstadoDependencia` | en la 001, una sola: `base_datos` |

**Código HTTP derivado**: `operativo` → 200; `degradado` → 503.

### EstadoDependencia (embebido en EstadoSistema)

| Campo | Tipo | Regla |
|---|---|---|
| `nombre` | string | identificador estable (`base_datos`) |
| `etiqueta` | string | texto en español para la página ("Base de datos") |
| `estado` | enum `operativa` \| `no_disponible` | resultado del verificador |
| `latenciaMs` | entero o null | duración del `ping`; null si no responde |

**Regla de seguridad (FR-005)**: ningún campo contiene mensajes de excepción, cadenas de conexión ni credenciales. Los errores se registran en el log, no en la respuesta.

## ResultadoPipeline (en memoria, solo en el comando `calidad:resumen-pr`)

| Campo | Tipo | Origen |
|---|---|---|
| `pasos` | mapa paso → `success` \| `failure` \| `skipped` \| `cancelled` | resultados de los pasos del workflow (`steps.<id>.outcome`) |
| `tests` | `{total, superados, fallidos, omitidos}` o null | `build/logs/junit.xml`; null si no existe |
| `coberturaGlobal` | decimal (0-100, 1 decimal) o null | `build/coverage/clover.xml` (`statements` cubiertas / totales); null si no existe → "no disponible" |
| `coberturaCodigoNuevo` | decimal o null | métrica `new_coverage` de SonarQube; null si no está disponible |
| `qualityGate` | `OK` \| `ERROR` \| `NONE` (no disponible) | `api/qualitygates/project_status` |
| `enlaceSonar` | URL | `https://sonarcloud.io/dashboard?id=<projectKey>&pullRequest=<n>` |
| `marcas` | lista de `AparicionMarca` | salida JSON de `calidad:verificar-marcas` |

## AparicionMarca

| Campo | Tipo | Regla |
|---|---|---|
| `archivo` | string | ruta relativa a la raíz del repositorio |
| `linea` | entero ≥ 1 | número de línea en la versión nueva del archivo |
| `texto` | string | contenido de la línea, recortado a 200 caracteres |

**Regla de detección (D-02, D-17, D-25)**: solo líneas añadidas (`+` en el diff unificado, sin contar las cabeceras `+++`). El patrón no distingue mayúsculas y minúsculas y admite espacios internos flexibles. Se excluyen las rutas `AGENTS.md`, `CONTRIBUTING.md`, `plan.md` y `CLAUDE.md` (en la raíz), `.github/`, `docs/`, `specs/001-base-y-ci/`, `.claude/` y `.specify/memory/`. Las rutas que git entrecomilla (caracteres no ASCII) se decodifican antes de comparar; el comando usa `core.quotePath=false`.

## RequisitoTrazable (fila de `docs/trazabilidad.md`)

| Campo | Regla |
|---|---|
| `id` | `R-<sección>.<n>`, único (por ejemplo, `R-8.1`) |
| `requisito` | resumen del requisito de `prompt.md` |
| `seccion` | `§2` a `§9` |
| `spec` | una o varias specs de la tabla de `plan.md` §3.4 |
| `estado` | `pendiente` → `en curso` → `cumplido` (solo con evidencia) |
| `evidencia` | enlace a un test, PR o documento; obligatorio si el estado es `cumplido` |

**Transiciones**: `pendiente` → `en curso` cuando se abre la rama de la spec; `en curso` → `cumplido` en el PR que lo integra, con evidencia. Un requisito repartido entre varias specs está `cumplido` solo cuando todas lo están.
