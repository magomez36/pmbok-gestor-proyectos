# Research: Base técnica y pipeline de calidad (spec 001)

Registro de decisiones de la spec 001. Formato de cada una: **Decisión**, **Justificación** y **Alternativas descartadas**. Las decisiones D-01 a D-04 vienen de `/speckit-clarify`; el resto, de `/speckit-plan`. Manuel autorizó el modo autónomo: en cada caso se adoptó la opción recomendada salvo que contradijera `prompt.md` o la constitución.

Versiones consultadas en Packagist el 2026-12-05.

## Decisiones de /speckit-clarify

### D-01. Umbral de calidad (quality gate)
- **Decisión:** el umbral estándar de SonarQube Cloud ("Sonar way") sobre el **código nuevo**: cobertura ≥ 80 %, líneas duplicadas ≤ 3 %, calificaciones A en fiabilidad, seguridad y mantenibilidad, y 100 % de hotspots de seguridad revisados.
- **Justificación:** coincide con el principio IV (cobertura ≥ 80 %) y no exige configurar un umbral a mano.
- **Alternativas descartadas:** umbral personalizado más estricto (frenaría las primeras specs sin aportar más); solo bugs y vulnerabilidades (no cumple el principio IV).

### D-02. Detección de la marca de no verificado
- **Decisión:** la marca se detecta sin distinguir mayúsculas y minúsculas y con espacios internos flexibles, solo en las **líneas añadidas** del diff del PR.
- **Justificación:** evita que `[No verificado]` se salte la regla por un despiste.
- **Alternativas descartadas:** coincidencia exacta (fácil de esquivar sin querer); revisar el archivo completo (bloquearía por marcas antiguas que no introduce el PR).

### D-03. Estado para personas y para herramientas
- **Decisión:** `GET /estado` (HTML, para personas) y `GET /estado.json` (JSON, para herramientas). Las dos usan la misma comprobación y el mismo código HTTP: 200 si todo funciona, 503 si la base de datos no responde. Se mantiene además la ruta `/up` de Laravel como comprobación de vida.
- **Justificación:** el JSON es fácil de leer para el `healthcheck` de Docker y para el monitoreo de la spec 011.
- **Alternativas descartadas:** solo la página HTML, que obliga a interpretar HTML para saber el estado.

### D-04. Cobertura en el comentario del PR
- **Decisión:** el comentario muestra la cobertura **global** (del informe Clover de Pest) y la del **código nuevo** (de la API de SonarQube Cloud, o "no disponible").
- **Justificación:** la global siempre está disponible y la del código nuevo es la que evalúa el umbral.
- **Alternativas descartadas:** mostrar solo una de las dos.

## Decisiones de /speckit-plan

### D-05. Framework y versiones
- **Decisión:** Laravel **13** (skeleton `laravel/laravel` 13.x, framework 13.45), **PHP 8.4**, `mongodb/laravel-mongodb` **5.12** (requiere `ext-mongodb` ^1.21 o ^2), Pest **5.3**, Larastan **3.16** y Pint **1.32**. Las versiones exactas quedan fijadas en `composer.lock`.
- **Justificación:** Laravel 13 es la última estable y `laravel-mongodb` 5.12 la admite. PHP 8.4 porque Pest 5 lo exige; es la versión mínima que cumple todo.
- **Alternativas descartadas:** PHP 8.5 (sin beneficio para el proyecto y con más riesgo de extensiones aún no compatibles); PHPUnit sin Pest (`plan.md` permite cualquiera de los dos y Pest es más legible).

### D-06. Servidor de aplicación en el contenedor
- **Decisión:** imagen `dunglas/frankenphp` con PHP 8.4 (modo clásico, sin Octane) y las extensiones `mongodb`, `pcov`, `intl` y `zip` instaladas con `install-php-extensions`.
- **Justificación:** un solo contenedor sirve la aplicación (sin nginx + php-fpm separados) y aguanta carga real, cosa que la prueba de carga de la spec 011 necesitará. `pcov` genera la cobertura más rápido que Xdebug.
- **Alternativas descartadas:** `php artisan serve` (monohilo, no apto para la prueba de carga de la 011); nginx + php-fpm (dos contenedores y más configuración para el mismo resultado).

### D-07. Un solo comando y tooling dentro de Docker
- **Decisión:** `docker compose up -d` levanta `app` y `mongodb`. La primera vez, el entrypoint de `app` copia `.env.example` a `.env` si falta, genera `APP_KEY`, ejecuta `composer install` y `npm ci && npm run build` si faltan `vendor/` o `public/build/`, y arranca. Pint, Larastan y Pest se ejecutan con `docker compose exec app …`, y hay atajos en `composer.json` (`composer calidad`).
- **Justificación:** las máquinas del equipo (por ejemplo, la WSL de Manuel) no tienen PHP ni Composer. Así todos usan las mismas versiones que el CI.
- **Alternativas descartadas:** exigir PHP 8.4, Composer y Node en cada máquina (un entorno distinto por persona); Laravel Sail (añade otra capa y no trae MongoDB de serie).

### D-08. MongoDB local
- **Decisión:** imagen oficial `mongo:8` con volumen persistente, `healthcheck` con `mongosh --eval "db.adminCommand('ping')"` y sin autenticación en local (solo escucha en la red interna de compose y en `127.0.0.1`). La aplicación usa `DB_CONNECTION=mongodb`.
- **Justificación:** la versión estable actual, en un entorno de desarrollo sin datos reales. Publicar el puerto solo en `127.0.0.1` evita exponerlo a la red.
- **Alternativas descartadas:** MongoDB Atlas (requiere cuenta y red); autenticación en local (añade secretos sin aportar seguridad real en desarrollo).

### D-09. Sesiones, caché y migraciones por defecto
- **Decisión:** `SESSION_DRIVER=file`, `CACHE_STORE=file` y `QUEUE_CONNECTION=sync` en la 001. Se **eliminan** las migraciones SQL por defecto del skeleton (`users`, `cache`, `jobs`) y no se modifica el modelo `User` del skeleton. La spec 002 decide el modelo de usuarios sobre MongoDB.
- **Justificación:** las migraciones del skeleton están pensadas para SQL. Los usuarios pertenecen a la spec 002 (tabla "Propiedad de archivos").
- **Alternativas descartadas:** dejar SQLite para sesiones y caché (dos bases de datos sin necesidad); adaptar ya los usuarios a MongoDB (invade la spec 002).

### D-10. Comprobación de la base de datos
- **Decisión:** `App\Services\Estado\EstadoSistemaService` construye un `EstadoSistema` (objeto de valor inmutable) a partir de un `VerificadorBaseDatos` (interfaz). La implementación `VerificadorMongoDb` ejecuta el comando `ping` con un tiempo límite de 2 s. El controlador `EstadoController` solo delega en el servicio y elige la vista o el JSON.
- **Justificación:** cumple el principio VII (Controllers delgados, lógica en Services) y la interfaz permite probar el caso "base de datos no disponible" sin detener MongoDB.
- **Alternativas descartadas:** comprobar la conexión en el controlador (no se puede probar de forma aislada y viola el principio VII).

### D-11. Versión de la aplicación
- **Decisión:** archivo `VERSION` en la raíz (`0.1.0` en la 001), leído en `config/app.php` como `app.version`.
- **Justificación:** es una fuente versionada, legible en la página de estado y fácil de actualizar en cada entrega.
- **Alternativas descartadas:** el campo `version` de `composer.json` (Composer desaconseja fijarlo); etiquetas de git (no existen dentro de la imagen).

### D-12. Idioma, zona horaria y accesibilidad de la página de estado
- **Decisión:** `APP_LOCALE=es`, `APP_FALLBACK_LOCALE=es` y zona horaria `America/Guayaquil` para mostrar fechas (se guardan en UTC). Vista Blade con Tailwind CSS 4 (incluido en el skeleton, a través de Vite), `<html lang="es">`, un solo `<h1>`, landmarks `header`/`main`, el estado indicado con texto y no solo con color, y contraste AA verificado.
- **Justificación:** se cumplen `prompt.md` §5 y el principio VI. La zona horaria es la del equipo (UTPL, Ecuador).
- **Alternativas descartadas:** mostrar la hora en UTC (confuso para el equipo).

### D-13. Accesibilidad automatizada
- **Decisión:** en la 001, tests de Pest que comprueban la estructura accesible de la página (idioma, título, encabezado único, landmarks, estado en texto) y una revisión manual con axe documentada en el PR. La revisión automática de accesibilidad en CI se deja para la spec 012.
- **Justificación:** el orden del CI de la 001 lo fijó Manuel y no incluye accesibilidad. Los tests estructurales cubren la página de estado, que es la única vista.
- **Alternativas descartadas:** añadir ya pa11y o axe al CI (cambia el orden acordado y necesita un navegador headless).

### D-14. Pipeline de CI
- **Decisión:** el workflow `.github/workflows/ci.yml` se ejecuta en `pull_request` contra `main` con **un único job `calidad`** cuyos pasos van en este orden:
  1. Checkout con historial completo (`fetch-depth: 0`, para el diff y SonarQube).
  2. PHP 8.4 con `shivammathur/setup-php` (extensiones `mongodb`, `pcov`, `intl`), Composer y Node.
  3. `composer install`, `npm ci` y `npm run build`.
  4. **Pint** (`vendor/bin/pint --test`).
  5. **Larastan** (`vendor/bin/phpstan analyse`).
  6. **Pest** con cobertura (`--coverage-clover`, `--log-junit` y `--min=80`), con un contenedor de servicio `mongo:8`.
  7. **SonarQube Cloud** con `SonarSource/sonarqube-scan-action` y `sonar.qualitygate.wait=true`.
  8. **Verificación de la marca** (`php artisan calidad:verificar-marcas`), con `if: always()`.
  9. **Comentario** (`php artisan calidad:resumen-pr` + `marocchino/sticky-pull-request-comment`), con `if: always()`.

  Los pasos 4 a 7 tienen un `id` y el comentario lee su resultado (`steps.<id>.outcome`). El job falla si falla cualquiera de los pasos 4 a 8.
- **Justificación:** se respeta el orden pedido. Al ser un solo job, el ruleset de `main` solo necesita un check obligatorio (`calidad`). `if: always()` garantiza la verificación de la marca y el comentario aunque falle un paso anterior (FR-012).
- **Alternativas descartadas:** un job por paso (más tiempo, por la instalación repetida, y varios checks obligatorios que mantener); `github-script` en lugar de la acción sticky (más código propio que mantener).

### D-15. SonarQube Cloud
- **Decisión:** `sonar-project.properties` en la raíz con `sonar.organization=magomez36`, `sonar.projectKey=magomez36_pmbok-gestor-proyectos`, `sonar.sources=app`, `sonar.tests=tests`, `sonar.php.coverage.reportPaths=build/coverage/clover.xml` y `sonar.php.tests.reportPath=build/logs/junit.xml`. El token sale del secreto `SONAR_TOKEN`. El análisis automático está desactivado en SonarQube Cloud (lo confirmó Manuel). La cobertura del código nuevo y el estado del umbral se leen después con `api/measures/component` y `api/qualitygates/project_status` (parámetro `pullRequest`).
- **Justificación:** el análisis por CI es el que admite informes de cobertura; con el análisis automático activado chocarían.
- **Alternativas descartadas:** SonarQube autoalojado en CI (no hay infraestructura); omitir la cobertura (no cumple FR-010).

### D-16. Lógica de la verificación de la marca y del comentario: en PHP dentro de la aplicación
- **Decisión:** dos comandos Artisan (`calidad:verificar-marcas` y `calidad:resumen-pr`) que delegan en servicios del espacio de nombres `App\Services\Calidad` (`VerificadorMarcas`, `ResumenPr` y sus lectores de JUnit, Clover y la respuesta de SonarQube), probados con Pest.
- **Justificación:** es lógica de negocio del flujo de trabajo del equipo, así que se prueba con TDD, cuenta para la cobertura y la analiza SonarQube como el resto del código (principios IV y V). Usa el mismo lenguaje que el proyecto.
- **Alternativas descartadas:** scripts de bash o JavaScript en `.github/scripts/` (sin tests en el mismo marco, fuera de la cobertura y en otro lenguaje).
- **Nota sobre el principio VII:** `App\Services\Calidad` no es una capa nueva, sino Services del patrón MVC acordado; no hace falta justificación adicional.

### D-17. Exclusiones de la verificación de la marca
- **Decisión:** las exclusiones son `AGENTS.md`, `CONTRIBUTING.md`, `plan.md`, `.github/`, `docs/` **y `specs/001-base-y-ci/`**. El patrón de búsqueda está escrito en el código con escapes (`\[\s*NO\s+VERIFICADO\s*\]`), que no coincide consigo mismo, y los tests construyen la marca por concatenación.
- **Justificación:** la spec 001 necesita nombrar la marca para describir la regla. Sin esa exclusión el check fallaría con su propia especificación. Es la extensión mínima de la lista acordada.
- **Alternativas descartadas:** excluir todo `specs/` (permitiría esconder trabajo no verificado en el `tasks.md` de cualquier spec, justo donde más importa la regla); escribir la marca de forma alterada en la spec (ilegible).

### D-18. Larastan y Pint
- **Decisión:** Larastan en el **nivel 6** sobre `app/`, sin baseline. Pint con el preset `laravel`.
- **Justificación:** el nivel 6 detecta errores de tipos reales sin exigir genéricos completos desde el principio, y se puede subir más adelante. Un proyecto nuevo no necesita baseline.
- **Alternativas descartadas:** nivel máximo (fricción alta con el código de Laravel); nivel 5 o inferior (deja pasar tipos incorrectos).

### D-19. SonarQube local opcional
- **Decisión:** el servicio `sonarqube` (imagen `sonarqube:community`, base de datos H2 integrada y `SONAR_ES_BOOTSTRAP_CHECKS_DISABLE=true`) va en el perfil de compose `calidad`. No arranca con `docker compose up` y se levanta con `docker compose --profile calidad up -d`. Puerto `127.0.0.1:9000`.
- **Justificación:** `prompt.md` §6 pide SonarQube en el entorno local sin que encarezca el arranque diario. H2 basta para un análisis local de evaluación.
- **Alternativas descartadas:** arrancarlo siempre (más de 2 GB de RAM en cada arranque); añadir PostgreSQL para SonarQube (no hace falta para uso local).

### D-20. Rutas por spec para trabajar en paralelo
- **Decisión:** `routes/web.php` (propiedad de la 001) solo carga, en orden alfabético, los archivos de `routes/web/*.php`. Cada spec tiene su propio archivo (por ejemplo, `routes/web/estado.php` para la 001 y `routes/web/inicio.php` para la 004).
- **Justificación:** evita que ocho ramas en paralelo editen el mismo `routes/web.php` (ADR 0001, principio IX).
- **Alternativas descartadas:** un único `routes/web.php` compartido (conflictos constantes).

### D-21. Propiedad de archivos
- **Decisión:** estructura por **área funcional**, con el mismo nombre de carpeta en controladores, servicios, vistas, rutas y tests. Áreas: `Estado`/`Calidad` (001), `Acceso` (002), `Portafolio` (003), `Inicio` (004), `Cmi` (005, 010), `Planificacion` (006), `Ejecucion` (007), `Control` (008), `Cierre` (009), `Observabilidad` (011) y `Demo` (012). Los modelos (`app/Models`), factories y seeders de contratos pertenecen a la 003, salvo `User` y el modelo de auditoría, que son de la 002. El detalle está en `AGENTS.md`.
- **Justificación:** una spec, una carpeta, en cada capa; quien revisa ve enseguida si un PR toca archivos ajenos.
- **Alternativas descartadas:** estructura por tipo sin subcarpetas (todo mezclado en `app/Http/Controllers`).

### D-22. Matriz de trazabilidad
- **Decisión:** `docs/trazabilidad.md` con un identificador por requisito (`R-<sección>.<n>`, por ejemplo `R-2.1`), su texto resumido, la sección de `prompt.md`, la spec responsable, el estado (`pendiente`, `en curso` o `cumplido`) y la evidencia (enlace a un test, PR o documento). `CONTRIBUTING.md` y la plantilla de PR exigen actualizarla en cada PR.
- **Justificación:** un solo documento que relaciona `prompt.md` con las specs, revisable en cada PR.
- **Alternativas descartadas:** seguimiento en GitHub Issues o Projects (fuera del repositorio y no versionado con el código).

### D-23. Desviación conocida respecto a la constitución v1.0.0
- **Decisión:** la rama `feature/spec-001-base-y-ci` sigue la convención vigente de `plan.md` §3.4, aunque la sección "Flujo de desarrollo" de la constitución todavía dice `NNN-nombre`. Se registra en la sección "Complexity Tracking" del plan y queda pendiente una enmienda PATCH (1.0.1) en un PR propio, que no forma parte de esta spec.
- **Justificación:** la convención se decidió en la PR #2, aprobada por el equipo. La enmienda de la constitución requiere su propio PR según la gobernanza.
- **Alternativas descartadas:** enmendar la constitución dentro de esta spec (viola el procedimiento de enmienda).
- **Resolución (2026-12-05):** la PR #3 integró la constitución v1.0.1 con la convención `feature/spec-NNN-nombre` y el régimen transitorio de aprobación; la rama se rebasó sobre `main`. La desviación ya no existe.

### D-24. Análisis de `main` en SonarQube Cloud
- **Decisión:** el workflow `CI` se ejecuta también en `push` a `main`, con los pasos 1-7. Los pasos de la marca y del comentario solo corren en `pull_request`.
- **Justificación:** SonarQube Cloud compara cada PR con el último análisis de la rama `main`. Sin ese análisis de referencia, el código nuevo y el Quality Gate de los PR se calculan mal. No contradice el "en cada PR" de la spec: lo complementa.
- **Alternativas descartadas:** activar el análisis automático (incompatible con la cobertura enviada desde CI y desactivado a propósito); no analizar `main` (sin referencia).

### D-25. Exclusiones ampliadas tras la revisión de `revisor-spec`
- **Decisión:** se añaden a las exclusiones de la marca `CLAUDE.md`, `.claude/` y `.specify/memory/`. Además, `calidad:verificar-marcas` ejecuta `git -c core.quotePath=false diff` y `ParserDiff` decodifica las rutas entrecomilladas por git.
- **Justificación:** la constitución, el subagente `revisor-spec` y `CLAUDE.md` explican la regla y ya contienen la marca de forma literal: cualquier enmienda futura que reescriba esas líneas fallaría el check sin motivo. Con nombres de archivo en español (tildes, eñes) git entrecomilla y escapa la ruta, y la exclusión no se aplicaría.
- **Alternativas descartadas:** escribir la marca de otra forma en esos documentos (oscurece las instrucciones); dejar la limitación documentada (fallos falsos garantizados en la primera enmienda).

### D-26. Detalles aceptados tras la revisión
- **Entorno en la página de estado:** se muestra el identificador técnico de Laravel (`local`, `testing`, `production`), igual que en el JSON, porque es el valor que el equipo configura en `APP_ENV`; no es texto de interfaz.
- **Ruta `/`:** la 001 la redirige a `/estado` de forma provisional. La spec 002 se queda con `/` (inicio de sesión o panel) y elimina la redirección de `routes/web/estado.php` (anotado en `AGENTS.md`).
- **Dependencias del skeleton:** se mantienen las que trae `laravel/laravel` 13 (`laravel/tinker`, `laravel/pail`, `laravel/pao`, `concurrently`, `@laravel/multiplex`): son herramientas de desarrollo del propio framework, no añaden lógica a la aplicación y quitarlas obligaría a mantener un skeleton modificado.
- **Paso del comentario en un PR desde un fork:** GitHub no da permiso de escritura, el paso falla y el job queda en rojo. Es coherente con el caso límite de `spec.md` (se prefiere bloquear a aprobar sin análisis).

### D-27. Issues de SonarQube Cloud en el PR #4
- **Decisión:** se corrigen los 4 issues; ninguno es un falso positivo.
  - `php:S1142` (dos en `VerificarMarcasCommand`): los errores de lectura del diff se lanzan como `InvalidArgumentException` y se tratan en un solo punto (código 2); el informe se separa en `informarSinMarcas` e `informarMarcas`.
  - `php:S3776` (`ParserDiff::lineasAnadidas`, complejidad 22): el bucle delega en `procesar`, `abrirHunk` y `procesarLineaDeHunk`, con el estado del recorrido en propiedades que se reinician en cada llamada.
  - `php:S125` (`app/Models/User.php`): se quita el `use` comentado del skeleton. El archivo pertenece a la spec 002 y D-09 dice que no se modifica su modelo; esto es solo una línea de comentario sin efecto, así que no contradice D-09.
- **Justificación:** son reglas del Quality Gate "Sonar way" que conviene tener limpias desde la base; los 85 tests existentes cubren el comportamiento y no cambian.
- **Alternativas descartadas:** marcar los issues como aceptados en SonarQube Cloud (no hay motivo técnico para aceptarlos).
