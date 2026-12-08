---
description: "Tareas de la spec 011: observabilidad en CI/CD y en producción"
---

# Tareas: Observabilidad en CI/CD y en producción

**Entrada**: documentos de diseño de `specs/011-observabilidad/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV). En cada historia los tests se escriben primero y **deben fallar** antes de implementar. Los tests que tocan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)`. Prometheus se simula con `Http::fake` y respuestas de `tests/Fixtures/Observabilidad/`. Las reglas de alerta se prueban con `promtool test rules`, y sus casos se escriben antes que las reglas.

**Organización**: por historia de usuario. El orden de las fases sigue las **dependencias**, no solo la prioridad:

- La historia 2 (medidas) va primero, porque sin ella no hay métricas.
- La historia 5 (demostración) va antes que la 1, porque el entorno temporal del PR siembra los datos con el comando de la 5.

**Ejecución**: el código PHP se ejecuta dentro de Docker (`docker compose exec app …`); los comandos de Compose, en la máquina. Antes de cada commit: `docker compose exec app composer calidad`.

**Commits**: uno por tarea o grupo pequeño, con el formato `tipo(spec-011): …` (`AGENTS.md`).

**Tareas manuales de Manuel**: llevan la marca **(Manuel)**. Solo las puede hacer él, porque necesitan sus cuentas o sus secretos. El agente las prepara y verifica el resultado, pero nunca pide secretos en el chat.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[US1]…[US6]**: historia de [spec.md](spec.md) a la que pertenece.

---

## Fase 1: Setup

**Propósito**: un punto de partida en verde y las versiones exactas de las piezas externas.

- [X] T001 Punto de control: `docker compose exec app composer calidad` en verde en la rama recién creada, como línea base de tests y cobertura antes de la 011
- [X] T002 Elegir y registrar en research.md (D-31) las **etiquetas exactas** de `prom/prometheus` (v3), `grafana/grafana`, `grafana/grafana-image-renderer` y `grafana/k6`, comprobadas con `docker manifest inspect`. Registrar también los SHA de `docker/setup-buildx-action`, `docker/login-action` y `docker/build-push-action`, y la versión de `actions/upload-artifact` que se usará
- [X] T003 [P] Crear routes/web/observabilidad.php con el comentario de cabecera de la spec, sin rutas todavía (contracts/metricas-http.md)

---

## Fase 2: Fundacional (prerrequisitos que bloquean)

**Propósito**: dependencia de métricas, extensión APCu, configuración, `commit` en el estado, conexión con Atlas y proxy de confianza. **Ninguna historia empieza antes de que esta fase termine.**

### Tests fundacionales (primero; deben fallar)

- [X] T004 [P] Tests del campo `commit` en tests/Feature/Estado/EstadoCommitTest.php. `/estado.json` incluye `commit` con el valor de `APP_COMMIT` y `null` si no existe, sin cambiar los demás campos ni el código HTTP. `/estado` muestra los 7 primeros caracteres en un `<code>` o "No disponible" (contracts/metricas-http.md → "Campo commit"; FR-020)
- [X] T005 [P] Tests de configuración de producción en tests/Feature/Despliegue/ConfiguracionProduccionTest.php:
  - Con `DB_URI`, la conexión `mongodb` tiene `dsn` (data-model.md §3 → `config/database.php`; research D-24).
  - Con `X-Forwarded-Proto: https`, `url('/')` y las redirecciones usan `https` (research D-27).
  - `config('observabilidad')` y `config('despliegue')` tienen las claves y valores por defecto de data-model.md §3.

### Implementación fundacional

- [X] T006 Añadir `promphp/prometheus_client_php` ^2 con `docker compose exec app composer require promphp/prometheus_client_php` (composer.json y composer.lock; research D-07, D-31)
- [X] T007 [P] Añadir la extensión `apcu` a docker/app/Dockerfile (`install-php-extensions … apcu`) y reconstruir la imagen de desarrollo (`docker compose build app && docker compose up -d`) (research D-28)
- [X] T008 [P] Crear config/observabilidad.php y config/despliegue.php con las claves de data-model.md §3: `metricas.token`, `metricas.almacen`, `metricas.prefijo_apcu`, `memoria_limite_mb`, `umbrales_pr.*` y `demostracion.*`
- [X] T009 Añadir `commit` a config/app.php (`APP_COMMIT`), a app/Services/Estado/EstadoSistema.php (constructor y `toArray()`) y a app/Services/Estado/EstadoSistemaService.php. Añadir la fila "Commit" a resources/views/estado/index.blade.php solo con los componentes existentes (`docs/sistema-de-diseno.md`) (research D-22)
- [X] T010 [P] Añadir `'dsn' => env('DB_URI')` a la conexión `mongodb` de config/database.php (research D-24)
- [X] T011 Añadir `$middleware->trustProxies(at: '*')` en bootstrap/app.php (research D-27)
- [X] T012 Punto de control: T004 y T005 en verde; `composer calidad` en verde

---

## Fase 3: Historia 2 - La aplicación informa de su comportamiento en ejecución (Prioridad: P1) 🎯

**Objetivo**: `/metrics` en formato Prometheus, con latencia por ruta, peticiones por clase y memoria, cardinalidad acotada y protección en producción.

**Prueba independiente**: hacer peticiones a varias rutas y a direcciones inexistentes, leer `/metrics` con y sin token y comprobar que un fallo del almacén no afecta a las pantallas.

### Tests (primero; deben fallar)

- [X] T013 [P] [US2] Tests unitarios en tests/Unit/Observabilidad/RegistroMetricasTest.php. Con el almacén en memoria:
  - `registrarPeticion()` crea las series de data-model.md §1 → `pmbok_http_peticiones_total` (etiquetas `ruta`, `metodo`, `clase`) y `pmbok_http_duracion_segundos` (etiquetas `ruta`, `metodo`; *buckets* de data-model.md §1).
  - Normaliza métodos desconocidos a `OTROS`.
  - `exponer()` produce texto de Prometheus con `pmbok_memoria_residente_bytes`, `pmbok_memoria_limite_bytes` (omitida si el límite es 0) y `pmbok_info{version, commit, entorno}`.
  - La constante `SERIES` lista las cinco series.
  - El almacén `auto` elige memoria en la consola (research D-07).
- [X] T014 [P] [US2] Tests unitarios en tests/Unit/Observabilidad/LectorMemoriaTest.php: lee `VmRSS` (kB → bytes) de un contenido de `/proc/self/status` de prueba en tests/Fixtures/Observabilidad/proc-status.txt; si falta el campo o el archivo, usa `memory_get_usage(true)` (research D-11)
- [X] T015 [P] [US2] Tests unitarios en tests/Unit/Observabilidad/AccesoMetricasTest.php: la tabla completa de "Autorización" de contracts/metricas-http.md (token correcto, incorrecto, sin cabecera, otro esquema; producción sin token → oculto; local sin token → abierto) (FR-004, research D-09)
- [X] T016 [P] [US2] Tests de integración en tests/Feature/Observabilidad/MedirPeticionesTest.php:
  - Una ruta con nombre cuenta con su nombre; una ruta sin nombre, con su patrón.
  - 100 direcciones inexistentes distintas dejan una única serie `ruta="sin_ruta"`, `clase="4xx"` (FR-007).
  - **Cardinalidad**: registrar una petición por cada ruta de `Route::getRoutes()` con cada clase de resultado (2xx-5xx) deja menos de 2 000 líneas de series en `exponer()` (SC-005, research D-08).
  - Una ruta de prueba que lanza una excepción cuenta como `5xx`.
  - `/metrics` y `/up` no se cuentan (FR-005).
  - Si el registro lanza una excepción, la respuesta es la misma y se escribe un `warning` en el log (FR-006).

  (FR-001; contracts/metricas-http.md → "Medición de las peticiones")
- [X] T017 [P] [US2] Tests HTTP en tests/Feature/Observabilidad/MetricasHttpTest.php, según contracts/metricas-http.md:
  - En local sin token: 200, `Content-Type: text/plain; version=0.0.4` y `Cache-Control: no-store`.
  - Con token configurado: 401 con `WWW-Authenticate: Bearer realm="metricas"` sin datos; 200 con el *bearer* correcto.
  - En `production` sin token: 404.
  - Nunca devuelve `Set-Cookie`.
  - 503 si el almacén falla al leer.
  - Tras dos peticiones a `/estado.json`, el contador de `estado.json` vale 2.

  (FR-002, FR-003, FR-004)

### Implementación

- [X] T018 [US2] Crear app/Services/Observabilidad/RegistroMetricas.php. Elige el adaptador `APCng` o `InMemory` según `config('observabilidad.metricas.almacen')` (research D-07) y define la constante `SERIES`, nombres, etiquetas y *buckets* de data-model.md §1. Expone `registrarPeticion(string $ruta, string $metodo, int $estado, float $segundos)` y `exponer(): string`. Registrarlo como *singleton*: con el atributo de contenedor de Laravel 13, si existe; si no, en app/Providers/AppServiceProvider.php, declarándolo en el PR
- [X] T019 [P] [US2] Crear app/Services/Observabilidad/LectorMemoria.php (research D-11)
- [X] T020 [P] [US2] Crear app/Services/Observabilidad/AccesoMetricas.php con `hash_equals` (research D-09)
- [X] T021 [US2] Crear app/Http/Middleware/Observabilidad/MedirPeticiones.php y añadirlo a la pila global en bootstrap/app.php (`$middleware->append(...)`), con las reglas de contracts/metricas-http.md → "Medición de las peticiones" (research D-10)
- [X] T022 [US2] Crear app/Http/Controllers/Observabilidad/MetricasController.php (invocable y delgado) y la ruta `GET /metrics` (`observabilidad.metricas`) en routes/web/observabilidad.php, sin los *middleware* de sesión, CSRF ni cookies (contracts/metricas-http.md)
- [X] T023 [US2] Verificación en Docker (research D-07): con la imagen de desarrollo (APCu activo), lanzar 50 peticiones concurrentes (`xargs -P 10 curl …`) a `/estado.json`. Comprobar que `/metrics` muestra exactamente las peticiones hechas por la suma de los hilos de FrankenPHP. Anotar aquí el resultado; si falla, aplicar el plan B de D-07 y registrarlo. **Hecho con la imagen de producción**: la de desarrollo se cae con concurrencia por un motivo ajeno a la spec (research D-33)
- [X] T024 [US2] Punto de control: T013-T017 en verde; `composer calidad` en verde; cobertura ≥ 80 % en app/Services/Observabilidad/

---

## Fase 4: Historia 5 - Usuarios de demostración en el entorno desplegado (Prioridad: P2; va antes de la historia 1 porque el entorno temporal la usa)

**Objetivo**: `despliegue:demostracion` crea y repara los usuarios y proyectos de demostración con una contraseña secreta, de forma idempotente y auditada.

**Prueba independiente**: ejecutar el comando con `APP_ENV=production` y la demostración activada; entrar con cada usuario y con la contraseña pública.

### Tests (primero; deben fallar)

- [X] T025 [P] [US5] Tests en tests/Feature/Despliegue/DemostracionDesplegadaTest.php, según data-model.md §4 y research D-05 y D-25:
  - Desactivada, no crea nada.
  - Contraseña ausente, de 11 caracteres o igual a `UsuariosDePruebaSeeder::CONTRASENA`, no crea nada (FR-031).
  - Activada, crea los 4 usuarios de `UsuariosDePruebaSeeder::USUARIOS` (data-model.md §4 → "Usuario de demostración") con `Hash::check(DEMO_CONTRASENA)` y los 5 proyectos de `ProyectosDemostracionSeeder::CODIGOS` (data-model.md §4 → "Proyecto de demostración") (FR-030).
  - Dos ejecuciones no duplican nada.
  - Un usuario inactivo se reactiva y uno con otra contraseña la recupera, con las acciones de auditoría `acceso.usuario.reactivado` y `despliegue.demostracion.contrasena_restablecida` y `origen` "demostración desplegada" (data-model.md §4 → "Acciones auditadas"; FR-032).
  - Un proyecto de demostración modificado no se toca.
  - Con `APP_ENV=production`, `UsuariosDePruebaSeeder` y `ProyectosDemostracionSeeder` siguen sin crear nada (FR-033).
- [X] T026 [P] [US5] Tests en tests/Feature/Despliegue/DemostracionCommandTest.php: códigos de salida y mensajes de la tabla de `despliegue:demostracion` en contracts/comandos.md, incluido el error de base de datos (simulado) con código 1

### Implementación

- [X] T027 [US5] Crear app/Services/Despliegue/DemostracionDesplegada.php y app/Services/Despliegue/ResultadoDemostracion.php. Reutilizan sin modificarlos `UsuariosDePruebaSeeder::USUARIOS`, `ProyectosDemostracionSeeder::proyectos()` y `ConstructorDemostracion`. Cada cambio va en una transacción con su auditoría (`App\Services\Acceso\Auditoria\Auditoria`) (research D-25)
- [X] T028 [US5] Crear app/Console/Commands/Despliegue/DemostracionCommand.php (`despliegue:demostracion`, delgado) (contracts/comandos.md)
- [X] T029 [US5] Punto de control: T025 y T026 en verde; `composer calidad` en verde; cobertura ≥ 80 % en app/Services/Despliegue/

---

## Fase 5: Historia 1 - Métricas de cada PR bajo carga (Prioridad: P1) 🎯 MVP

**Objetivo**: en cada PR se construye la imagen de producción, se levanta el entorno temporal, se ejecuta k6, se consultan las métricas a Prometheus, se captura el panel y el comentario muestra todo.

**Prueba independiente**: ejecutar en local el entorno temporal (quickstart §3) y, después, abrir el PR y comprobar el comentario y el artefacto.

### Tests (primero; deben fallar)

- [X] T030 [P] [US1] Respuestas de Prometheus de prueba en tests/Fixtures/Observabilidad/ (`prometheus-vector.json`, `prometheus-vacio.json`, `prometheus-nan.json` y `prometheus-error.json`) y tests unitarios en tests/Unit/Observabilidad/ConsultaMetricasPrTest.php con `Http::fake`. Cubren:
  - Las cinco consultas de contracts/comandos.md con la ventana `V = hasta − desde + 10`.
  - Conversión a ms, % y MB con redondeo a 1 decimal.
  - Sin series 5xx → 0 % gracias a `or vector(0)`.
  - Cada métrica con umbral, por encima → `fuera_de_umbral`.
  - p95 `NaN`, consulta vacía o Prometheus caído → `sin_datos` con el `motivo` en español.
  - 0 peticiones → `sin_datos`.

  Todo según data-model.md §2 (`estado`, `motivo`, `metricas.*.valor`, `metricas.*.resultado`) y research D-01 y D-14.
- [X] T031 [P] [US1] Tests en tests/Feature/Observabilidad/MetricasPrCommandTest.php: escribe el JSON de data-model.md §2 (`version`, `estado`, `ventana`, `peticiones`, `metricas`); sale con 0, 1 o 2 según contracts/comandos.md; faltan opciones → 2
- [X] T032 [P] [US1] Tests unitarios en tests/Unit/Calidad/LectorMonitoreoTest.php: lee el JSON de data-model.md §2; un archivo ausente o mal formado devuelve `null`
- [X] T033 [P] [US1] Ampliar tests/Unit/Calidad/ResumenPrTest.php con el formato de contracts/comandos.md → "calidad:resumen-pr":
  - Fila "Monitoreo (Prometheus y Grafana)" con sus cuatro estados.
  - Sección "Monitoreo del entorno temporal" con la tabla, el formato numérico, "ℹ️ Informativa", "❌ Fuera" y "⚪ No disponible".
  - Línea con el número de peticiones, la duración y los enlaces; "Captura del panel no disponible" sin enlace.
  - Mensaje sin JSON y línea de `motivo`.
  - Los textos existentes no cambian.
- [X] T034 [P] [US1] Ampliar tests/Feature/Calidad/ResumenPrCommandTest.php: las opciones `--monitoreo`, `--paso-monitoreo`, `--enlace-captura` y `--enlace-ejecucion` llegan al comentario
- [X] T035 [P] [US1] Tests de coherencia del panel en tests/Feature/Observabilidad/PanelYAlertasTest.php: docker/grafana/paneles/pmbok-aplicacion.json es JSON válido; `uid = pmbok-aplicacion`; existe la variable `datasource`; ningún `datasource.uid` es distinto de `${datasource}`; cada `pmbok_…` del panel existe en `RegistroMetricas::SERIES` o es una de sus derivadas `_bucket`, `_sum` o `_count` (contracts/panel-y-alertas.md; FR-024)

### Implementación

- [X] T036 [US1] Crear app/Services/Observabilidad/ConsultaPrometheus.php (cliente HTTP de Laravel con tiempo máximo de 10 s), app/Services/Observabilidad/ConsultaMetricasPr.php y los objetos de valor app/Services/Observabilidad/MetricasPr.php y app/Services/Observabilidad/MetricaPr.php (data-model.md §2; research D-14)
- [X] T037 [US1] Crear app/Console/Commands/Observabilidad/MetricasPrCommand.php (`observabilidad:metricas-pr`, delgado) (contracts/comandos.md)
- [X] T038 [US1] Crear app/Services/Calidad/LectorMonitoreo.php y ampliar app/Services/Calidad/ResultadoPipeline.php, app/Services/Calidad/ResumenPr.php (paso `monitoreo` y sección nueva) y app/Console/Commands/Calidad/ResumenPrCommand.php con las opciones nuevas (research D-16)
- [X] T039 [US1] Crear la imagen de producción (research D-19 y D-20):
  - docker/produccion/Dockerfile: etapas `base`, `dependencias`, `assets` y `final`; carpetas explícitas; usuario `app` (UID 10001); `ARG APP_COMMIT`; `ENV` no secretas de D-19.
  - docker/produccion/Caddyfile: `num_threads {$FRANKENPHP_HILOS}` y HTTP en `{$SERVER_NAME}`.
  - docker/produccion/php.ini: `php.ini-production` con OPcache y `validate_timestamps=0`.
  - docker/produccion/entrypoint.sh: comprobaciones, `SERVER_NAME` desde `PORT`, cachés, `migrate --force`, `despliegue:demostracion` sin bloquear y `exec frankenphp run`.

  Revisar .dockerignore para que el contexto no incluya `tests/`, `specs/` ni `.env`.
- [X] T040 [US1] Verificar la imagen de producción en local:
  - `docker build -f docker/produccion/Dockerfile …` termina.
  - `id -u` ≠ 0; `composer`, `node` y `pcov` no existen; `php -m` incluye `apcu`, `mongodb` y `Zend OPcache`.
  - Con la MongoDB de compose y `APP_ENV=production`, arranca, migra, ejecuta `route:cache` sin errores, `/up` responde 200 y `/estado.json` muestra el commit.
  - Anotar el resultado aquí (D-33). Si `route:cache` falla, registrar la causa y la solución en research.md
- [X] T041 [P] [US1] Crear docker/prometheus/prometheus.yml: *job* `pmbok-app`, `app:8000/metrics` cada 5 s, `authorization.credentials_file: /etc/prometheus/secretos/metricas-token`, sin `rule_files` todavía (contracts/pipeline.md)
- [X] T042 [P] [US1] Crear docker/grafana/provisioning/datasources/prometheus.yaml (uid `prometheus`, `http://prometheus:9090`, por defecto), docker/grafana/provisioning/dashboards/pmbok.yaml (carpeta "PMBOK") y docker/grafana/paneles/pmbok-aplicacion.json con los 9 paneles y la variable `datasource` de contracts/panel-y-alertas.md (research D-17)
- [X] T043 [P] [US1] Crear docker/k6/carga.js con los escenarios `publico`, `pmo` y `gerente`, el inicio de sesión con `_token`, el detalle tomado del listado, las comprobaciones y el umbral `checks: rate>0.95` (contracts/pipeline.md → "Prueba de carga"; research D-13). El guion **se niega a ejecutarse** (aborta en `setup()` con un mensaje claro) si `BASE_URL` apunta a un host que no sea `app`, `localhost` o `127.0.0.1`, y en particular a `*.onrender.com` (FR-029)
- [X] T044 [US1] Crear docker/efimero/compose.yaml con `mongodb`, `app` (512 MB), `prometheus`, `grafana`, `renderer` y `k6` (perfil `carga`), con las variables y puertos de contracts/pipeline.md → "Entorno temporal" (research D-12)
- [X] T045 [US1] Verificar el entorno temporal en local siguiendo quickstart.md §3:
  - `up --wait` termina.
  - Las comprobaciones de k6 superan el 95 %.
  - `metricas.json` tiene `estado: correcto`.
  - `/metrics` sin token → 401.
  - El PNG del *renderer* muestra datos de la prueba.
  - Medir el tiempo de cada fase. Anotar aquí los valores y ajustar quickstart.md §3 si un comando necesita cambios
- [X] T046 [US1] Ampliar .github/workflows/ci.yml con los pasos 8a-8j de contracts/pipeline.md: concurrencia `cancel-in-progress` solo en PR, `timeout-minutes: 25`, las opciones nuevas de `calidad:resumen-pr` y `Monitoreo` en "Resultado final". Las acciones de terceros van fijadas por SHA (T002)
- [X] T047 [US1] Verificación de la sobrecarga (SC-009): en el entorno temporal, 1 000 peticiones a `/estado.json` con y sin `MedirPeticiones` (una imagen construida sin el *middleware* solo para la medida, que no se integra). La diferencia media debe ser menor de 5 ms. Anotar aquí los valores
- [X] T048 [US1] Punto de control: T030-T035 en verde; `composer calidad` en verde; cobertura ≥ 80 % en app/Services/Observabilidad/ y en el código nuevo de app/Services/Calidad/

---

## Fase 6: Historia 3 - Despliegue automático en cada merge a `main` (Prioridad: P1)

**Objetivo**: imagen en GHCR, despliegue en Render con la imagen del commit y prueba de humo con el commit en `/estado.json`.

**Prueba independiente**: una ejecución del disparador temporal de la rama termina con los jobs `imagen` y `desplegar` en verde y con producción en el commit.

- [X] T049 [US3] Añadir a .github/workflows/ci.yml los jobs `imagen` y `desplegar`, según contracts/pipeline.md → "Jobs de despliegue":
  - Permisos mínimos; entorno `produccion`; concurrencia `despliegue-produccion` sin cancelación (FR-021).
  - `imgURL` codificado (FR-018).
  - Prueba de humo de 60 intentos sobre `estado` y `commit` (FR-019).
  - Mensajes claros si faltan `RENDER_DEPLOY_HOOK` o `PRODUCCION_URL`.

  Añadir el **disparador temporal** `push` a la rama `feature/spec-011-observabilidad`, con un comentario que lo marque para retirarlo (research D-23)
- [ ] T050 [US3] **(Manuel)** Preparar MongoDB Atlas, el entorno `produccion` de GitHub y los secretos según `docs/despliegue.md` (pasos 1 a 3 del punto de control 1)
- [X] T051 [US3] Hacer *push* de la rama para que el job `imagen` publique `ghcr.io/magomez36/pmbok-gestor-proyectos:<sha>`. Comprobar el paquete en GitHub y su etiqueta `org.opencontainers.image.source`
- [ ] T052 [US3] **(Manuel)** Hacer público el paquete de GHCR, crear el servicio de Render (Existing Image, Free) con la imagen de T051 y sus variables, y guardar el *deploy hook* como secreto (pasos 4 a 6 del punto de control 1)
- [X] T053 [US3] Volver a ejecutar el *workflow* de la rama y verificar, según quickstart.md §5:
  - `desplegar` en verde.
  - `/estado.json` de producción con `estado: operativo`, `entorno: production` y el commit.
  - `/metrics` sin token → 401.
  - Tiempo desde el *push* hasta la versión en producción < 15 min (SC-003).
  - Anotar aquí los valores.
- [ ] T054 [US3] Verificar la demostración desplegada (historia 5 en producción, SC-006), según quickstart.md §7:
  - Los 4 usuarios entran con `DEMO_CONTRASENA`, que Manuel teclea en el navegador, nunca en el chat.
  - La contraseña pública falla.
  - La reparación de un gerente desactivado funciona tras reiniciar el servicio.
  - Anotar aquí el resultado.

---

## Fase 7: Historia 4 - Panel y alertas de producción (Prioridad: P2)

**Objetivo**: reglas de alerta probadas con `promtool`, cargadas en Prometheus (local y PR) y subidas a Grafana Cloud junto con el panel en cada despliegue.

**Prueba independiente**: `promtool test rules` en verde; el job `grafana-cloud` en verde; el panel de Cloud con datos; una alerta de prueba que llega por correo.

### Tests (primero; deben fallar)

- [X] T055 [P] [US4] Crear docker/prometheus/alertas.test.yml con los seis casos de contracts/panel-y-alertas.md → "Casos de prueba". Ejecutarlo con `promtool` y comprobar que **falla** porque aún no existen las reglas (FR-026, SC-004)
- [X] T056 [P] [US4] Ampliar tests/Feature/Observabilidad/PanelYAlertasTest.php: cada `pmbok_…` de docker/prometheus/alertas.yml existe en `RegistroMetricas::SERIES` o en sus derivadas, y las reglas `PmbokTasaErroresAlta` y `PmbokLatenciaP95Alta` están definidas

### Implementación

- [X] T057 [US4] Crear docker/prometheus/alertas.yml con el grupo `pmbok-produccion` de contracts/panel-y-alertas.md (data-model.md §5; research D-02 y D-18) y añadir `rule_files` a docker/prometheus/prometheus.yml. T055 pasa a verde
- [X] T058 [US4] Añadir a .github/workflows/ci.yml el paso 6b "Reglas de alerta (promtool)" (`id: reglas`). Llevar `--paso-reglas` a `calidad:resumen-pr` (fila "Reglas de alerta (promtool)" en app/Services/Calidad/ResumenPr.php, con su test en tests/Unit/Calidad/ResumenPrTest.php escrito antes) y añadir `Reglas` a "Resultado final"
- [X] T059 [US4] Crear docker/grafana/sincronizar-cloud.sh (pasos 1-5 de contracts/panel-y-alertas.md → "Sincronización con Grafana Cloud"; nunca imprime el token) y el job `grafana-cloud` en .github/workflows/ci.yml (contracts/pipeline.md)
- [ ] T060 [US4] **(Manuel)** En Grafana Cloud: crear la cuenta de servicio y su token, configurar el punto de contacto de correo y crear el *scrape job* Metrics Endpoint `pmbok-render` (pasos 7 a 9 del punto de control 1)
- [ ] T061 [US4] Verificar Grafana Cloud según quickstart.md §6:
  - El job `grafana-cloud` en verde y su repetición sin cambios (idempotencia).
  - Panel "PMBOK · Aplicación" con datos recientes.
  - Reglas visibles, con el estado de "sin datos" que no notifica (research D-18).
  - Alerta de prueba (copia de la regla con umbral 0, borrada después) que llega por correo.
  - Anotar aquí el resultado. Si la API de conversión falla, aplicar el plan B de plan.md → "Riesgos" y registrarlo en research.md

---

## Fase 8: Historia 6 - Monitoreo también en local (Prioridad: P3)

**Objetivo**: Prometheus y Grafana en el perfil `monitoreo` de `compose.yaml`, con el mismo panel y las mismas reglas.

**Prueba independiente**: quickstart.md §2.

- [X] T062 [US6] Añadir `prometheus` y `grafana` al perfil `monitoreo` de compose.yaml, con los mismos archivos de docker/prometheus/ y docker/grafana/, un archivo de token local no secreto, Grafana con acceso anónimo de lectura y puertos en 127.0.0.1 (research D-28)
- [X] T063 [US6] Verificar quickstart.md §2:
  - Las peticiones aparecen en el panel local en menos de un minuto (SC-008).
  - Las direcciones inexistentes quedan agrupadas en `sin_ruta`.
  - `docker compose up -d` sin el perfil no arranca Prometheus ni Grafana.
  - El comando de `promtool` de quickstart.md §1 funciona.
  - Anotar aquí el resultado.

---

## Fase 9: Pulido y documentación

- [X] T064 [P] Crear docs/despliegue.md (FR-035): arquitectura de despliegue (diagrama Mermaid), variables y secretos sin valores (research D-26), pasos manuales de Render, Atlas, Grafana Cloud y GitHub, cómo consultar el panel y las alertas, prueba de disparo de una alerta, qué hacer si falla un despliegue y límites del plan gratuito (750 h, 512 MB, Atlas, 10 000 series, correo en el log)
- [X] T065 [P] Actualizar README.md (FR-036): dirección pública, usuarios de demostración del entorno desplegado (correos y roles, con la contraseña entregada por Manuel), `docker compose --profile monitoreo up -d` y el enlace a docs/despliegue.md. Actualizar también .env.example con `METRICAS_TOKEN`, `METRICAS_ALMACEN`, `APP_MEMORIA_LIMITE_MB`, `APP_COMMIT`, `DB_URI`, `DEMO_HABILITADA` y `DEMO_CONTRASENA`, sin valores secretos
- [X] T066 [P] Actualizar AGENTS.md (fila de la 011 con las carpetas de research D-30) y CLAUDE.md (estado del proyecto y comandos de monitoreo)
- [ ] T067 [P] Actualizar docs/trazabilidad.md (FR-037): R-6.6, R-7.4, R-7.6, R-7.7, R-8.5 y R-9.4 con su evidencia (tests, PR, artefacto y despliegue)
- [X] T068 Revisión de accesibilidad de `/estado` con la fila "Commit": axe sin problemas y recorrido con teclado a 1440 y 768 px, en modo claro y oscuro (principio VI)
- [X] T069 Retirar el disparador temporal de la rama en .github/workflows/ci.yml (research D-23) y comprobar que el *workflow* solo despliega desde `main`
- [ ] T070 Validación final: `composer calidad` y `php artisan calidad:verificar-marcas --base=origin/main` en verde en local; **búsqueda de secretos** en los commits de la rama con `gitleaks` (imagen oficial con etiqueta fijada, rango `origin/main..HEAD`) sin hallazgos, repetida antes de cada push (FR-023, SC-007); la revisión de quickstart.md completa
- [X] T071 Verificación del PR (historia 1, SC-001 y SC-002): el comentario muestra las métricas, las filas nuevas y los enlaces; el artefacto contiene la captura con datos; la ejecución dura menos de 15 minutos. Anotar aquí la duración y el enlace

---

## Fase 10: Revisión (subagente `revisor-spec`)

- [X] T072 Corregir lo que encontró la revisión (research.md D-33 → "Revisión con `revisor-spec`"): reparto de gerentes y escalonado del primer inicio de sesión en docker/k6/carga.js; motivo del fallo del monitoreo en el comentario (`--motivo-monitoreo` en app/Console/Commands/Calidad/ResumenPrCommand.php, app/Services/Calidad/ResumenPr.php y el paso 8i de .github/workflows/ci.yml, con tests en tests/Unit/Calidad/ResumenPrTest.php y tests/Feature/Calidad/ResumenPrCommandTest.php); registro resuelto dentro del `try` en app/Http/Middleware/Observabilidad/MedirPeticiones.php (test en tests/Feature/Observabilidad/MedirPeticionesTest.php); `trustProxies` limitado a `X-Forwarded-For` y `X-Forwarded-Proto` en bootstrap/app.php (tests en tests/Feature/Despliegue/ConfiguracionProduccionTest.php); límite real de la prueba de humo, `overwrite` del artefacto, `--max-time` en docker/grafana/sincronizar-cloud.sh y etiqueta OCI `version`; spec.md, contratos, quickstart.md, README.md y docs/despliegue.md alineados con el código
- [X] T073 Tras T053, escribir la dirección pública de Render en README.md → "Entorno desplegado y monitoreo" (no es un secreto; FR-036, escenario 5.5) y en la fila R-7.7 de docs/trazabilidad.md
- [ ] T074 **(Manuel)** Tras T069, quitar `feature/spec-011-observabilidad` de las *Deployment branches* del entorno `produccion` para que solo `main` pueda desplegar (docs/despliegue.md §5, paso 4)
- [X] T075 Repetir el entorno temporal en local (quickstart.md §3) con el código ya fusionado con `main` y el k6 corregido: 0 % de errores en el inicio de sesión y métricas dentro de umbral

## Dependencias y orden de ejecución

### Entre fases

- **Setup (fase 1)** → **Fundacional (fase 2)** → bloquea todo lo demás.
- **Historia 2 (fase 3)** → necesaria para la 1, la 4 y la 6 (sin medidas no hay métricas).
- **Historia 5 (fase 4)** → necesaria para la 1 (el entorno temporal siembra la demostración con el comando) y para la verificación de la 3 en producción.
- **Historia 1 (fase 5)** → necesita la 2 y la 5. Su imagen de producción (T039) la reutiliza la 3.
- **Historia 3 (fase 6)** → necesita T039 y los pasos de Manuel (T050, T052).
- **Historia 4 (fase 7)** → T055-T058 solo necesitan la 2; T059-T061 necesitan la 3 desplegada y T060.
- **Historia 6 (fase 8)** → necesita la 2 y los archivos de T041, T042 y T057.
- **Pulido (fase 9)** → al final. T069 va justo antes de pedir revisión.

### Dentro de cada historia

- Los tests van antes de la implementación y deben fallar primero.
- Los Services van antes que los comandos y controladores; los archivos de infraestructura, antes de su verificación en Docker.

### Oportunidades de paralelismo

- Fundacional: T004 ∥ T005; T007 ∥ T008 ∥ T010.
- Historia 2: T013 ∥ T014 ∥ T015 ∥ T016 ∥ T017 (tests); T019 ∥ T020.
- Historia 1: T030 ∥ T031 ∥ T032 ∥ T033 ∥ T034 ∥ T035 (tests); T041 ∥ T042 ∥ T043 (infraestructura).
- Historia 4: T055 ∥ T056.
- Pulido: T064 ∥ T065 ∥ T066 ∥ T067.

## Ejemplo de paralelismo (historia 1)

```text
# Tests a la vez (archivos distintos):
T030 tests/Unit/Observabilidad/ConsultaMetricasPrTest.php
T031 tests/Feature/Observabilidad/MetricasPrCommandTest.php
T032 tests/Unit/Calidad/LectorMonitoreoTest.php
T035 tests/Feature/Observabilidad/PanelYAlertasTest.php

# Infraestructura a la vez:
T041 docker/prometheus/prometheus.yml
T042 docker/grafana/…
T043 docker/k6/carga.js
```

## Estrategia de implementación

1. **MVP (historias 2, 5 y 1)**: métricas en la aplicación y en cada PR. Con esto se cumplen R-7.4 y R-7.6. Se valida con el entorno temporal en local (T045) antes de tocar el CI.
2. **Producción (historia 3)**: imagen, despliegue y prueba de humo con el disparador temporal; el profesor ya puede entrar.
3. **Panel y alertas (historia 4)**: reglas probadas y sincronización con Grafana Cloud.
4. **Local (historia 6)** y **documentación**.

Cada bloque se cierra con `composer calidad` en verde y commits pequeños. Lo que no se pueda ejecutar se marca como no verificado, con el motivo, en la tarea correspondiente.
