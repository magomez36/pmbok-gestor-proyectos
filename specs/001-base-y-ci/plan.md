# Plan de implementación: Base técnica y pipeline de calidad

**Rama**: `feature/spec-001-base-y-ci` | **Fecha**: 2026-12-05 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/001-base-y-ci/spec.md`

## Resumen

Se crea el esqueleto Laravel 13 (PHP 8.4) con MongoDB. `docker compose up -d` lo levanta en local (aplicación FrankenPHP + `mongo:8`) y sirve una página de estado en español (`/estado`) y su versión JSON (`/estado.json`), que comprueban la conexión con la base de datos. Se añade el pipeline de GitHub Actions para cada PR (Pint → Larastan → Pest con cobertura → SonarQube Cloud con Quality Gate bloqueante → verificación de la marca de no verificado → comentario automático). La verificación de la marca y el comentario se implementan como comandos Artisan con servicios probados con Pest. Además se completa la tabla "Propiedad de archivos" de `AGENTS.md` y se crea la matriz `docs/trazabilidad.md`. Todas las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (D-05)

**Dependencias principales**: Laravel 13, `mongodb/laravel-mongodb` 5.12, Tailwind CSS 4 + Vite (del skeleton). Se mantienen las herramientas de desarrollo que trae el skeleton (`laravel/tinker`, `laravel/pail`, `laravel/pao`, `concurrently`, `@laravel/multiplex`; D-26). Desarrollo: Pest 5, Larastan 3, Pint 1.

**Almacenamiento**: MongoDB 8. En esta spec no hay colecciones propias; solo se comprueba la conexión (D-08, D-09).

**Tests**: Pest 5 (unitarios y de feature), cobertura con `pcov`, informes Clover y JUnit.

**Plataforma**: contenedores Linux (Docker Compose v2) en local; GitHub Actions `ubuntu-latest` en CI; SonarQube Cloud.

**Tipo de proyecto**: aplicación web monolítica MVC (Laravel).

**Objetivos de rendimiento**: página de estado en menos de 500 ms con la base de datos disponible y en menos de 3 s si no lo está (tiempo límite del `ping`: 2 s). Pipeline completo en menos de 15 min (SC-004).

**Restricciones**: un solo comando de arranque; sin secretos en el repositorio; sin PHP ni Composer en las máquinas del equipo (todo dentro de Docker, D-07); orden del pipeline fijado por Manuel.

**Alcance**: 3 rutas web (`/`, `/estado`, `/estado.json`), 3 servicios de estado, 2 comandos Artisan de calidad con 5 servicios de apoyo, 1 workflow de CI y documentación de gobierno.

## Constitution Check

*Puerta: se evalúa antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo se cumple en la 001 | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Sin funcionalidad de proyectos todavía; la matriz de trazabilidad relaciona los requisitos de PMBOK de `prompt.md` con sus specs. | ✅ No aplica / preparado |
| II. Aislamiento por proyecto | Sin proyectos ni usuarios (spec 002). La página de estado es pública porque no expone datos sensibles (FR-005). | ✅ No aplica |
| III. Trazabilidad | Sin acciones auditables todavía. `docs/trazabilidad.md` da trazabilidad de requisitos. | ✅ No aplica |
| IV. Test-first | Tests de Pest antes de cada servicio, comando y controlador (`tasks.md`); `--min=80` en CI; Quality Gate con cobertura del código nuevo ≥ 80 % (D-01). | ✅ |
| V. Calidad continua | Es el objetivo de la spec: pipeline completo con Quality Gate bloqueante y comentario automático (D-14, D-15). | ✅ |
| VI. Usabilidad y accesibilidad | Página de estado en español, responsive y con estructura accesible probada (D-12, D-13). | ✅ |
| VII. MVC simple | Controller delgado, lógica en `App\Services\Estado` y `App\Services\Calidad`; dependencias justificadas en research (D-05, D-06, D-16). | ✅ |
| VIII. Specs pequeñas | Valor demostrable: entorno con un comando + feedback automático en cada PR. Ciclo completo de Spec Kit. | ✅ |
| IX. Trabajo paralelo por contratos | Se completa la tabla "Propiedad de archivos"; rutas separadas por spec (D-20, D-21). | ✅ |
| X. Verificación obligatoria | Se implementa el check automático de la marca (FR-013, D-02, D-17); lo no verificable se marca en el PR. | ✅ |
| XI. Uso responsable de IA | El PR declara el uso de IA según la plantilla. | ✅ |
| Flujo: nombre de rama | La rama sigue `plan.md` §3.4 (`feature/spec-…`), igual que la constitución v1.0.1 (PR #3). | ✅ Resuelta (antes, desviación justificada; ver Complexity Tracking) |

**Resultado antes de la fase 0**: la puerta se supera con una desviación justificada.
**Resultado después de la fase 1**: se mantiene. El diseño no añade capas, repositorios ni servicios externos aparte de SonarQube Cloud, que exige `prompt.md` §7.

## Estructura del proyecto

### Documentación (de esta spec)

```text
specs/001-base-y-ci/
├── spec.md
├── plan.md              # este archivo
├── research.md          # decisiones D-01 a D-26
├── data-model.md        # entidades (no persistentes en la 001)
├── quickstart.md        # guía de validación de punta a punta
├── contracts/
│   ├── estado-http.md       # GET /estado y GET /estado.json
│   ├── comandos-calidad.md  # comandos Artisan calidad:*
│   └── pipeline-ci.md       # workflow, pasos, check obligatorio y comentario
├── checklists/
│   └── requirements.md
└── tasks.md             # lo genera /speckit-tasks
```

### Código fuente (raíz del repositorio)

Las carpetas marcadas con ★ las crea la 001; el resto se indican para fijar la convención de áreas (D-21) y las crean las specs correspondientes.

```text
.
├── app/
│   ├── Console/Commands/Calidad/          ★ VerificarMarcasCommand, ResumenPrCommand
│   ├── Http/Controllers/Estado/           ★ EstadoController
│   ├── Http/Controllers/<Area>/             (002-012)
│   ├── Models/                              (002: User, RegistroAuditoria; 003: resto)
│   ├── Policies/                            (002+)
│   ├── Providers/                         ★ AppServiceProvider (binding VerificadorBaseDatos)
│   └── Services/
│       ├── Estado/                        ★ EstadoSistemaService, EstadoSistema,
│       │                                    VerificadorBaseDatos, VerificadorMongoDb
│       ├── Calidad/                       ★ VerificadorMarcas, ParserDiff, ResumenPr,
│       │                                    LectorJunit, LectorClover, LectorSonar
│       └── <Area>/                          (002-012)
├── config/                                (app.php: version, locale, timezone; database.php: mongodb)
├── database/
│   ├── factories/                           (003)
│   └── seeders/DatabaseSeeder.php         ★ vacío; cada spec registra sus seeders
├── docker/
│   └── app/                               ★ Dockerfile, entrypoint.sh, Caddyfile
├── resources/
│   ├── css/app.css                        ★ Tailwind 4
│   ├── views/layouts/app.blade.php        ★ layout base compartido
│   └── views/estado/                      ★ index.blade.php
├── routes/
│   ├── web.php                            ★ solo carga routes/web/*.php
│   └── web/estado.php                     ★
├── tests/
│   ├── Feature/Estado/                    ★
│   ├── Feature/Calidad/                   ★
│   ├── Unit/Estado/                       ★
│   ├── Unit/Calidad/                      ★
│   └── Fixtures/Calidad/                  ★ diff, junit, clover y JSON de Sonar de ejemplo
├── docs/trazabilidad.md                   ★
├── .github/workflows/ci.yml               ★
├── compose.yaml                           ★ app, mongodb, sonarqube (perfil calidad)
├── sonar-project.properties               ★
├── phpstan.neon                           ★ Larastan nivel 6
├── pint.json                              ★
├── VERSION                                ★ 0.1.0
├── .env.example                           ★
└── README.md                              ★ instalación, un comando, comandos de calidad
```

**Decisión de estructura**: monolito Laravel en la raíz del repositorio (sin carpetas `backend/` ni `frontend/`), organizado por áreas funcionales en cada capa. Así cada spec tiene su carpeta en controladores, servicios, vistas, rutas y tests, y la tabla "Propiedad de archivos" de `AGENTS.md` se puede aplicar de forma mecánica.

## Fase 0: Research

Completado en [research.md](research.md). No queda nada por aclarar: las versiones se consultaron en Packagist y el resto de decisiones (D-01 a D-23) están justificadas.

## Fase 1: Diseño y contratos

- [data-model.md](data-model.md): `EstadoSistema`, `ResultadoPipeline`, `AparicionMarca` y `RequisitoTrazable`. Ninguna se persiste en la 001.
- [contracts/estado-http.md](contracts/estado-http.md): contrato HTTP de la página de estado y su JSON.
- [contracts/comandos-calidad.md](contracts/comandos-calidad.md): parámetros, salida y códigos de salida de los comandos `calidad:*`.
- [contracts/pipeline-ci.md](contracts/pipeline-ci.md): disparadores, pasos, check obligatorio, permisos, secretos y formato del comentario.
- [quickstart.md](quickstart.md): validación de punta a punta en local y en un PR.

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| El merge solo se bloquea si el check `calidad` es obligatorio en el ruleset | Un PR en rojo podría integrarse | Paso manual de Manuel, documentado en el resumen del punto de control y en `quickstart.md` |
| Configuración de SonarQube Cloud (Quality Gate y definición de código nuevo) | El umbral no evalúa lo esperado | Paso manual de Manuel: comprobar que el proyecto usa "Sonar way" y que el código nuevo es "rama de referencia: main" |
| Primer arranque lento (Composer, npm y build dentro del contenedor) | SC-001 (≤ 10 min) | Caché de Composer y npm en volúmenes; medirlo en la fase B |
| Docker Desktop en Windows/WSL | Sin daemon no hay arranque | Requisito documentado en el README; la fase B lo necesita en marcha |
| La exclusión `specs/001-base-y-ci/` amplía la lista acordada | Ligera desviación de lo definido en `AGENTS.md` | Registrada en D-17 y actualizada en `AGENTS.md` y `plan.md` |

## Complexity Tracking

| Desviación | Por qué hace falta | Alternativa más simple descartada porque |
|---|---|---|
| Rama `feature/spec-001-base-y-ci` en lugar de `001-base-y-ci` (constitución, "Flujo de desarrollo") | La convención vigente se aprobó en la PR #2 (`plan.md` §3.4) y es la que usa todo el equipo | **No se resuelve aquí**: `/speckit-analyze` lo marcó como CRÍTICO (D1). Se resuelve con la enmienda PATCH 1.0.1 en la rama `docs/constitucion-1.0.1` (PR propio), que **debe integrarse antes del PR de esta spec**. **Resuelto:** la PR #3 integró la constitución v1.0.1 en `main` y esta rama se rebasó sobre ella |
