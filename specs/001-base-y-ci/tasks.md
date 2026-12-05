---
description: "Tareas de la spec 001: base técnica y pipeline de calidad"
---

# Tareas: Base técnica y pipeline de calidad

**Entrada**: documentos de diseño de `specs/001-base-y-ci/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV). En cada historia, los tests se escriben primero y **deben fallar** antes de implementar.

**Organización**: las tareas se agrupan por historia de usuario para implementarlas y probarlas por separado.

**Ejecución**: todo el tooling de PHP y Node se ejecuta dentro de Docker (D-07). Ejemplo: `docker compose exec app vendor/bin/pest`. Durante la fase de Setup, antes de que exista `compose.yaml`, se usa `docker run --rm -v "$PWD":/app -w /app composer:2 …`.

**Commits**: uno por tarea o grupo pequeño, con el formato `tipo(spec-001): …` (`AGENTS.md`).

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[US1]…[US4]**: historia de [spec.md](spec.md) a la que pertenece.

---

## Fase 1: Setup (infraestructura compartida)

**Propósito**: esqueleto Laravel 13 con las herramientas de calidad configuradas.

- [X] T001 Crear el skeleton de Laravel 13 (`composer create-project laravel/laravel` en un directorio temporal con `docker run … composer:2`) y moverlo a la raíz sin sobrescribir los archivos existentes (`README.md` no existe; fusionar `.gitignore` y conservar las entradas de `.claude/`) en ./
- [X] T002 Añadir las dependencias `mongodb/laravel-mongodb:^5.12` (prod), `pestphp/pest:^5.3`, `pestphp/pest-plugin-laravel` y `larastan/larastan:^3.16` (dev) en composer.json y actualizar composer.lock; quitar PHPUnit puro si lo trae el skeleton (D-05)
- [X] T003 [P] Configurar Pint con el preset `laravel` en pint.json (D-18)
- [X] T004 [P] Configurar Larastan en el nivel 6 sobre `app/` en phpstan.neon (D-18)
- [X] T005 [P] Crear VERSION con `0.1.0` y leerlo en `config/app.php` como `app.version`; fijar `locale`/`fallback_locale` a `es` y `timezone` de visualización `America/Guayaquil` en config/app.php (D-11, D-12)
- [X] T006 Configurar la conexión `mongodb` en config/database.php y eliminar las migraciones SQL por defecto de database/migrations/ (D-09)
- [X] T007 Reescribir .env.example: `APP_NAME="Gestor de proyectos PMBOK"`, `APP_PORT=8080`, `DB_CONNECTION=mongodb`, `DB_HOST=mongodb`, `DB_PORT=27017`, `DB_DATABASE=pmbok`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `APP_LOCALE=es`, sin secretos (FR-002, D-09)
- [X] T008 Añadir los scripts de Composer `lint` (pint --test), `analyse` (phpstan), `test` (pest con cobertura y `--min=80`) y `calidad` (los tres en orden) en composer.json (FR-015)

**Commit sugerido**: `chore(spec-001): esqueleto Laravel 13 con MongoDB, Pest, Larastan y Pint`

---

## Fase 2: Fundacional (prerrequisitos que bloquean)

**Propósito**: entorno Docker funcionando y estructura base compartida. **Ninguna historia empieza antes de que esta fase termine.**

- [X] T009 Crear docker/app/Dockerfile con base `dunglas/frankenphp` PHP 8.4, `install-php-extensions mongodb pcov intl zip`, Composer 2 y Node LTS copiados de sus imágenes oficiales (D-06, D-07)
- [X] T010 Crear docker/app/entrypoint.sh: copiar `.env.example` → `.env` si falta, `key:generate` si `APP_KEY` está vacío, `composer install` si falta `vendor/`, `npm ci && npm run build` si falta `public/build/`, y después `exec` del servidor (D-07)
- [X] T011 Crear compose.yaml con los servicios `app` (build docker/app, bind mount del código, puerto `127.0.0.1:${APP_PORT:-8080}`, `depends_on` mongodb `service_healthy`, volúmenes de caché de Composer y npm, `healthcheck` en `/up`), `mongodb` (`mongo:8`, volumen persistente, `healthcheck` `mongosh` ping, puerto `127.0.0.1:27017`) y `sonarqube` (perfil `calidad`, `sonarqube:community`, `127.0.0.1:9000`, `SONAR_ES_BOOTSTRAP_CHECKS_DISABLE=true`) (FR-001, FR-007, D-08, D-19)
- [X] T012 Cambiar routes/web.php para que solo cargue, en orden alfabético, los archivos de `routes/web/*.php`, y crear la carpeta routes/web/ (D-20)
- [X] T013 [P] Crear el layout base accesible resources/views/layouts/app.blade.php (`<html lang="es">`, `@vite`, `header`/`main`, `@yield('titulo')`) y ajustar resources/css/app.css (Tailwind 4) (D-12)
- [X] T014 Configurar Pest: tests/Pest.php, phpunit.xml con `DB_DATABASE=pmbok_testing`, `pcov` y las carpetas `tests/Unit`, `tests/Feature`, `tests/Fixtures`; eliminar los tests de ejemplo del skeleton y añadir `.gitignore` para `build/`
- [X] T015 Punto de control: `docker compose up -d` con el código del skeleton → `app` y `mongodb` en `healthy`; `composer lint`, `composer analyse` y `vendor/bin/pest` (todavía **sin** `--min`, porque aún no hay tests) terminan con 0. `composer calidad` completo, con `--min=80`, se exige a partir de la fase 3

**Commit sugerido**: `chore(spec-001): entorno Docker Compose con FrankenPHP y MongoDB`

---

## Fase 3: Historia 1 - Levantar el sistema en local con un solo comando (P1) 🎯 MVP

**Objetivo**: `docker compose up -d` y página de estado en `/estado` y `/estado.json`.

**Prueba independiente**: los pasos 1 y 2 de [quickstart.md](quickstart.md).

### Tests (primero; deben fallar)

- [X] T016 [P] [US1] Test unitario del objeto de valor: estado global derivado de las dependencias y código HTTP derivado (`data-model.md` `EstadoSistema.estado`, `EstadoDependencia.estado`, `EstadoDependencia.latenciaMs`) en tests/Unit/Estado/EstadoSistemaTest.php
- [X] T017 [P] [US1] Test unitario de `EstadoSistemaService` con un `VerificadorBaseDatos` falso (operativa, no disponible, latencia) y lectura de `EstadoSistema.aplicacion`, `EstadoSistema.version` y `EstadoSistema.entorno` de la configuración (`data-model.md`) en tests/Unit/Estado/EstadoSistemaServiceTest.php
- [X] T018 [P] [US1] Test de feature del contrato JSON: 200/503, campos y valores de [contracts/estado-http.md](contracts/estado-http.md) (`comprobado_en` ISO 8601 UTC según `data-model.md` `EstadoSistema.comprobadoEn`) en tests/Feature/Estado/EstadoJsonTest.php
- [X] T019 [P] [US1] Test de feature de la página HTML: `lang="es"`, `<title>`, un solo `<h1>`, `header`/`main`, textos "Operativo"/"Degradado" y "Operativa"/"No disponible", fecha en `America/Guayaquil` y ausencia de mensajes de excepción o cadenas de conexión (FR-005, FR-006) en tests/Feature/Estado/EstadoPaginaTest.php
- [X] T020 [P] [US1] Test de integración de `VerificadorMongoDb` contra MongoDB real (operativa, con latencia ≥ 0) y contra un host inaccesible (no disponible en menos de 3 s, sin excepción) en tests/Feature/Estado/VerificadorMongoDbTest.php

### Implementación

- [X] T021 [P] [US1] Crear los objetos de valor inmutables `EstadoDependencia` y `EstadoSistema` con sus enums (`data-model.md` `EstadoSistema.aplicacion`, `EstadoSistema.version`, `EstadoSistema.entorno`, `EstadoSistema.comprobadoEn`, `EstadoSistema.estado`, `EstadoSistema.dependencias`, `EstadoDependencia.nombre`, `EstadoDependencia.etiqueta`, `EstadoDependencia.estado`, `EstadoDependencia.latenciaMs`) en app/Services/Estado/EstadoDependencia.php y app/Services/Estado/EstadoSistema.php
- [X] T022 [P] [US1] Crear la interfaz `VerificadorBaseDatos` y la implementación `VerificadorMongoDb` (`ping` sobre `admin` con un límite de 2 s; las excepciones se registran en el log y nunca se exponen, FR-005) en app/Services/Estado/VerificadorBaseDatos.php y app/Services/Estado/VerificadorMongoDb.php
- [X] T023 [US1] Implementar `EstadoSistemaService::comprobar(): EstadoSistema` (rellena `data-model.md` `EstadoSistema.comprobadoEn` en UTC y `EstadoSistema.version` desde `app.version`) en app/Services/Estado/EstadoSistemaService.php
- [X] T024 [US1] Registrar el binding `VerificadorBaseDatos` → `VerificadorMongoDb` en app/Providers/AppServiceProvider.php
- [X] T025 [US1] Crear el controlador delgado `EstadoController` (`index` → vista, `json` → JSON; código desde `EstadoSistema`) en app/Http/Controllers/Estado/EstadoController.php y las rutas `GET /estado`, `GET /estado.json` y `GET /` → redirección a `/estado` en routes/web/estado.php
- [X] T026 [US1] Crear la vista accesible y responsive (estado con texto + color de contraste AA) en resources/views/estado/index.blade.php
- [X] T027 [US1] Verificación local: desde un clon limpio, `docker compose up -d`, `/estado` y `/estado.json` con 200, `docker compose stop mongodb` → 503 y "Degradado", `start` → 200; guardar la salida como evidencia para el PR (quickstart §1-2)

**Commits sugeridos**: `test(spec-001): …` (T016-T020), `feat(spec-001): página de estado …` (T021-T026)

---

## Fase 4: Historia 2 - Retroalimentación automática de calidad en cada PR (P1)

**Objetivo**: workflow de CI con Pint → Larastan → Pest con cobertura → SonarQube Cloud con Quality Gate → comentario automático.

**Prueba independiente**: el paso 6 de [quickstart.md](quickstart.md), puntos 1, 2, 3 y 5.

### Tests (primero; deben fallar)

- [X] T028 [P] [US2] Crear las fixtures `junit-ok.xml`, `junit-fallos.xml`, `clover.xml`, `sonar-ok.json`, `sonar-error.json` y `sonar-sin-datos.json` en tests/Fixtures/Calidad/
- [X] T029 [P] [US2] Test unitario de `LectorJunit` (totales, superados, fallidos y omitidos; archivo ausente → null; `data-model.md` `ResultadoPipeline.tests`) en tests/Unit/Calidad/LectorJunitTest.php
- [X] T030 [P] [US2] Test unitario de `LectorClover` (porcentaje con 1 decimal; ausente → null; `data-model.md` `ResultadoPipeline.coberturaGlobal`) en tests/Unit/Calidad/LectorCloverTest.php
- [X] T031 [P] [US2] Test unitario de `LectorSonar` (`OK`/`ERROR`/`NONE`, `new_coverage` o null; `data-model.md` `ResultadoPipeline.qualityGate`, `ResultadoPipeline.coberturaCodigoNuevo`) en tests/Unit/Calidad/LectorSonarTest.php
- [X] T032 [P] [US2] Test unitario de `ResumenPr`: el Markdown coincide con el formato de [contracts/comandos-calidad.md](contracts/comandos-calidad.md) (marcador, tabla de pasos, iconos, coma decimal, "no disponible", enlace `data-model.md` `ResultadoPipeline.enlaceSonar`, sección de marcas) en tests/Unit/Calidad/ResumenPrTest.php
- [X] T033 [US2] Test de feature del comando `calidad:resumen-pr` (escribe la salida, entradas ausentes, códigos de salida 0 y 2) en tests/Feature/Calidad/ResumenPrCommandTest.php

### Implementación

- [X] T034 [P] [US2] Implementar `LectorJunit` (`data-model.md` `ResultadoPipeline.tests`) en app/Services/Calidad/LectorJunit.php
- [X] T035 [P] [US2] Implementar `LectorClover` (`data-model.md` `ResultadoPipeline.coberturaGlobal`) en app/Services/Calidad/LectorClover.php
- [X] T036 [P] [US2] Implementar `LectorSonar` (`data-model.md` `ResultadoPipeline.qualityGate`, `ResultadoPipeline.coberturaCodigoNuevo`) en app/Services/Calidad/LectorSonar.php
- [X] T037 [US2] Implementar `ResumenPr` (compone `ResultadoPipeline` y genera el Markdown; `data-model.md` `ResultadoPipeline.pasos`, `ResultadoPipeline.enlaceSonar`, `ResultadoPipeline.marcas`) en app/Services/Calidad/ResumenPr.php
- [X] T038 [US2] Implementar el comando `calidad:resumen-pr` en app/Console/Commands/Calidad/ResumenPrCommand.php
- [X] T039 [P] [US2] Crear sonar-project.properties (organización, clave, fuentes `app`, tests `tests`, rutas de Clover y JUnit, exclusiones de cobertura para `app/Providers`) (D-15)
- [X] T040 [US2] Crear .github/workflows/ci.yml (disparadores `pull_request` y `push` a `main`, D-24) con los pasos 1-7b y 9-11 de [contracts/pipeline-ci.md](contracts/pipeline-ci.md) (`continue-on-error` en 4-7, servicio `mongo:8`, `concurrency`, `permissions`, acción sticky con `header: pmbok-ci-resumen`)
- [X] T041 [US2] Validar la sintaxis del workflow (`actionlint` en contenedor) y comprobar que los comandos de los pasos 4-6 coinciden con los scripts `composer lint`, `analyse` y `test` (FR-015)

**Commits sugeridos**: `test(spec-001): lectores y resumen del PR`, `feat(spec-001): comando calidad:resumen-pr`, `ci(spec-001): workflow de calidad con SonarQube Cloud`

---

## Fase 5: Historia 3 - Rechazo de cambios marcados como no verificados (P2)

**Objetivo**: verificación automática de la marca en las líneas añadidas, con exclusiones.

**Prueba independiente**: el paso 4 de quickstart y el punto 4 del paso 6.

### Tests (primero; deben fallar)

- [X] T042 [P] [US3] Crear un helper que construye **en memoria** los diffs unificados de prueba (añade la marca en `app/`, en `docs/` y en `specs/001-base-y-ci/`, elimina una línea con la marca, renombra un archivo, variantes de mayúsculas y espacios). La marca se forma por concatenación (`'[NO' . ' VERIFICADO]'`), para que ningún archivo del repositorio la contenga de forma literal fuera de las exclusiones (D-17), en tests/Support/DiffsDePrueba.php
- [X] T043 [P] [US3] Test unitario de `ParserDiff` (solo líneas `+`, ignora las cabeceras `+++`, número de línea correcto en el archivo nuevo, varios hunks y archivos; `data-model.md` `AparicionMarca.archivo`, `AparicionMarca.linea`) en tests/Unit/Calidad/ParserDiffTest.php
- [X] T044 [P] [US3] Test unitario de `VerificadorMarcas` (sin distinguir mayúsculas y minúsculas, espacios flexibles, exclusiones, ignora las líneas eliminadas, el patrón no coincide consigo mismo, texto recortado a 200; `data-model.md` `AparicionMarca.texto`) en tests/Unit/Calidad/VerificadorMarcasTest.php
- [X] T045 [US3] Test de feature de `calidad:verificar-marcas` con `--diff`: códigos de salida 0/1/2, salida `ruta:línea`, JSON en `--json` y anotaciones `::error` si `GITHUB_ACTIONS=true` en tests/Feature/Calidad/VerificarMarcasCommandTest.php

### Implementación

- [X] T046 [P] [US3] Implementar `ParserDiff` (`data-model.md` `AparicionMarca.archivo`, `AparicionMarca.linea`) en app/Services/Calidad/ParserDiff.php
- [X] T047 [US3] Implementar `VerificadorMarcas` (constante pública `EXCLUSIONES`, patrón escapado; `data-model.md` `AparicionMarca.texto`) en app/Services/Calidad/VerificadorMarcas.php
- [X] T048 [US3] Implementar el comando `calidad:verificar-marcas` (`--diff` o `git diff --unified=0 <base>...HEAD` mediante `Process`) en app/Console/Commands/Calidad/VerificarMarcasCommand.php
- [X] T049 [US3] Añadir el paso 8 (`id: marcas`) en .github/workflows/ci.yml y pasar `--marcas` y `--paso-marcas` al paso 9
- [X] T050 [US3] Añadir la exclusión `specs/001-base-y-ci/` a la regla en AGENTS.md y en plan.md §4 001 (D-17)

**Commits sugeridos**: `test(spec-001): verificación de la marca`, `feat(spec-001): comando calidad:verificar-marcas`, `ci(spec-001): paso de verificación de la marca`, `docs(spec-001): exclusión de la spec 001`

---

## Fase 6: Historia 4 - Trazabilidad de requisitos y propiedad de archivos (P3)

**Objetivo**: gobierno del trabajo en paralelo.

**Prueba independiente**: revisión de que la matriz cubre `prompt.md` §2-§9 y de que la tabla de propiedad cubre las carpetas reales.

- [X] T051 [P] [US4] Completar la tabla "Propiedad de archivos" con la estructura real y la convención por áreas (D-21) en AGENTS.md
- [X] T052 [P] [US4] Crear la matriz con todos los requisitos de `prompt.md` §2-§9, incluidos los 7 criterios de §8 (`data-model.md` `RequisitoTrazable.id`, `.seccion`, `.spec`, `.estado`, `.evidencia`); los de la 001 en estado `en curso` en docs/trazabilidad.md
- [X] T053 [US4] Añadir a CONTRIBUTING.md la regla "cada PR actualiza `docs/trazabilidad.md`" y un elemento en la Definición de Terminado
- [X] T054 [US4] Añadir la casilla de trazabilidad a la Definición de Terminado de .github/pull_request_template.md
- [X] T055 [US4] Actualizar "Estado del proyecto" en CLAUDE.md (ya hay código; constitución v1.0.1)

**Commit sugerido**: `docs(spec-001): propiedad de archivos y matriz de trazabilidad`

---

## Fase 7: Pulido, verificación y entrega

- [X] T056 Crear README.md: requisitos (Docker), arranque con un comando, URL de estado, cambio de puerto, comandos de calidad, perfil `calidad` y enlaces a CONTRIBUTING, AGENTS y `plan.md`
- [X] T057 Ejecutar en local los mismos comandos del CI (`docker compose exec app composer calidad`: Pint, Larastan, Pest con cobertura ≥ 80 %) y `calidad:verificar-marcas --base=origin/main`; corregir hasta que todo pase. Obligatorio antes de **cada** push
- [X] T058 Revisión de accesibilidad de `/estado` con axe (0 problemas críticos o graves, SC-006); guardar la evidencia para el PR
- [X] T059 Medir el tiempo desde un clon limpio hasta la página de estado (`docker compose down -v`, borrar `vendor`, `node_modules` y `public/build`, y medir `docker compose up -d` hasta 200) para SC-001
- [X] T060 Ejecutar `/speckit-converge` y completar las tareas que añada
- [X] T061 Ejecutar el subagente `revisor-spec` sobre la rama, corregir lo faltante y guardar su informe como evidencia (verifica también el subagente, pendiente desde la PR #1)
- [X] T062 Actualizar en docs/trazabilidad.md el estado de los requisitos de la 001 (`cumplido` solo con evidencia)
- [X] T063 Push de la rama y PR contra `main` con la plantilla (evidencias de T027, T057-T061 y declaración del uso de IA)
- [X] T064 Verificar en el PR real: el check `calidad` se ejecuta, aparece el comentario con tests, coberturas, Quality Gate y enlace, y el comentario se **actualiza** (no se duplica) con un segundo push; anotar la duración del job (SC-004: menos de 15 min)
- [X] T065 Verificar los casos negativos en un PR borrador desechable (`chore/prueba-ci-001`: un error de Pint y la marca en `app/`): check en rojo, comentario con ❌ y anotación en el diff; el merge queda bloqueado si el check es obligatorio en el ruleset. Cerrar el PR y borrar la rama. Si no es posible, marcar el criterio con el motivo en el PR

---

## Dependencias y orden de ejecución

### Dependencias entre fases

- **Setup (fase 1)**: sin dependencias.
- **Fundacional (fase 2)**: depende de la fase 1 y **bloquea** todas las historias.
- **US1 (fase 3)**: depende de la fase 2.
- **US2 (fase 4)**: depende de la fase 2. Es independiente de US1 (los lectores y el resumen no usan la página de estado); el workflow necesita tests que ejecutar, así que se completa después de US1 en la práctica.
- **US3 (fase 5)**: depende de la fase 2 para los servicios; T049 depende de T040 (el workflow existe).
- **US4 (fase 6)**: depende de la fase 2 (la estructura de carpetas real, para T051). Es independiente del resto.
- **Pulido (fase 7)**: depende de todas las historias.

### Dentro de cada historia

- Tests → objetos de valor y servicios → comandos o controladores → integración (workflow, rutas) → verificación.
- Los tests deben **fallar** antes de su implementación (TDD).

### Oportunidades de paralelismo

- Fase 1: T003, T004 y T005 en paralelo.
- US1: T016-T020 (tests) en paralelo; T021 y T022 en paralelo.
- US2: T028-T032 en paralelo; T034-T036 y T039 en paralelo.
- US3: T042-T044 en paralelo.
- US4: T051 y T052 en paralelo, y toda la fase en paralelo con US2 y US3.

## Ejemplo en paralelo: historia 2

```text
# Tests a la vez:
T029 tests/Unit/Calidad/LectorJunitTest.php
T030 tests/Unit/Calidad/LectorCloverTest.php
T031 tests/Unit/Calidad/LectorSonarTest.php
# Implementación a la vez:
T034 app/Services/Calidad/LectorJunit.php
T035 app/Services/Calidad/LectorClover.php
T036 app/Services/Calidad/LectorSonar.php
```

## Estrategia de implementación

1. **MVP**: fases 1-3 → el entorno se levanta con un comando y responde la página de estado. Validar con T027.
2. **Incremento 2**: US2 → feedback automático en los PR.
3. **Incremento 3**: US3 → regla de verificación automatizada.
4. **Incremento 4**: US4 → gobierno del trabajo en paralelo.
5. **Entrega**: fase 7 completa antes del push; nada se marca `[x]` sin haberlo ejecutado. Lo que no se pueda verificar se marca con la marca de no verificado y su motivo (principio X).

---

## Fase 8: Convergence

- [X] T066 Dejar vacío database/seeders/DatabaseSeeder.php (sin el usuario de prueba del skeleton, que usa el modelo SQL) per plan: estructura `seeders/DatabaseSeeder.php` y D-09 (partial)
- [X] T067 Limitar `sonar.sources` a `app` en sonar-project.properties per plan: D-15 y T039 (contradicts)
- [X] T068 Exigir `"php": "^8.4"` en composer.json y actualizar el hash de composer.lock per plan: contexto técnico (PHP 8.4) (partial)
