# Plan de implementación: Observabilidad en CI/CD y en producción

**Rama**: `feature/spec-011-observabilidad` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/011-observabilidad/spec.md`, prompt base de `plan.md` §5 y las decisiones técnicas de Manuel para la 011.

## Resumen

La aplicación mide cada petición y publica las medidas en formato Prometheus en `GET /metrics`:

- latencia por área en un histograma, peticiones por clase de resultado y memoria;
- etiquetas acotadas (menos de 2 000 series);
- `/metrics` protegida con un *bearer token* en producción.

Las medidas se registran en APCu con `promphp/prometheus_client_php`.

En cada PR, el job `calidad`, después de SonarQube y antes del comentario:

1. Construye la **imagen de producción**.
2. Levanta un **entorno temporal** con Docker Compose: la app con 512 MB, MongoDB como réplica, Prometheus, Grafana y el *renderer*.
3. Siembra la demostración con una contraseña aleatoria.
4. Ejecuta 60 s de **k6** con sesiones de la PMO y de un gerente.
5. Consulta a Prometheus la p95, los errores, las peticiones por segundo y la memoria con un comando de Artisan probado, y evalúa los umbrales (1 000 ms, 1 % y 512 MB).
6. Captura el panel de Grafana como artefacto.
7. Amplía el comentario del PR.

Las reglas de alerta, en formato Prometheus, se prueban con `promtool`.

Al hacer *push* a `main`:

1. La imagen se publica en GHCR.
2. Se despliega en **Render Free** con el *deploy hook* y `imgURL` del commit.
3. Una prueba de humo espera a que `/estado.json` muestre el commit y la base de datos de **MongoDB Atlas** operativa.
4. El panel y las reglas se suben a **Grafana Cloud**, que lee `/metrics` cada minuto con la integración Metrics Endpoint.

El profesor entra en la aplicación desplegada con los usuarios de demostración. El comando `despliegue:demostracion` los crea al arrancar con una contraseña que es un secreto de Render. Decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (spec 001); YAML (Compose, GitHub Actions, Prometheus); JavaScript ES2015+ para el guion de k6; shell POSIX en el *entrypoint* y en la sincronización con Grafana Cloud.

**Dependencias principales**: Laravel 13.45, `mongodb/laravel-mongodb` 5.12.2. **Nuevas**:

- `promphp/prometheus_client_php` ^2 (Composer, producción) y la extensión `apcu` (D-07).
- Imágenes de contenedor `prom/prometheus`, `grafana/grafana`, `grafana/grafana-image-renderer` y `grafana/k6`, con etiqueta exacta.
- Acciones `docker/*` y `actions/upload-artifact` (D-31).

Sin dependencias de npm.

**Almacenamiento**: sin colecciones ni índices nuevos. Las series viven en APCu (en memoria del proceso). El entorno desplegado usa MongoDB Atlas M0 (`DB_URI`). La demostración escribe en `users` y en las colecciones de proyectos con los servicios de las specs 002 y 003 ([data-model.md](data-model.md)).

**Tests**: Pest 5 con `TruncaMongo` (y `Http::fake` para Prometheus). Se prueban:

- registro de métricas, *middleware*, controlador de `/metrics`, comando `metricas-pr`, comentario del PR, comando de demostración, `commit` del estado y coherencia del panel y las reglas;
- las reglas de alerta, con `promtool test rules`;
- el entorno temporal, la carga y la captura, en el propio PR.

**Plataforma**:

- **Local**: Docker Compose, con el perfil `monitoreo` nuevo.
- **CI**: GitHub Actions `ubuntu-latest`, con Docker, Compose, `jq` y `yq` preinstalados.
- **Producción**: Render Free (512 MB, 0,1 CPU, imagen de GHCR), MongoDB Atlas M0 y Grafana Cloud Free (10 000 series, 14 días).

**Tipo de proyecto**: aplicación web monolítica MVC (Laravel) más infraestructura como código: Compose, *workflows*, panel y reglas.

**Objetivos de rendimiento**:

- Pipeline del PR en menos de 15 minutos (SC-002; presupuesto de 9-11 en D-29).
- Sobrecarga de la medición de menos de 5 ms por petición (SC-009).
- Versión desplegada en menos de 15 minutos desde el merge (SC-003).

**Restricciones**:

- Ningún secreto en el repositorio.
- La prueba de carga nunca contra producción.
- Diseño visual congelado: la única vista que se toca es la fila "Commit" de `/estado`, con los componentes existentes.
- Contratos del dominio de la 003 sin cambios: la demostración desplegada los reutiliza (D-25).
- Render Free sin *pre-deploy* ni *shell* (D-20); 750 horas gratuitas al mes por cuenta (D-06).

**Alcance**:

- 1 ruta, 1 controlador, 1 *middleware* y 2 comandos.
- Services: `RegistroMetricas`, `LectorMemoria`, `AccesoMetricas`, `ConsultaMetricasPr` (+ objetos de valor), `DemostracionDesplegada` y `LectorMonitoreo` (Calidad).
- 2 archivos de configuración.
- Imagen de producción (Dockerfile, Caddyfile, *entrypoint* y php.ini), entorno temporal, Prometheus (configuración, reglas y tests), Grafana (*provisioning*, panel y sincronización), guion de k6 y los cambios del *workflow*.
- Documentación: `docs/despliegue.md`, README, `.env.example`, `AGENTS.md`, `CLAUDE.md` y trazabilidad.

## Constitution Check

*Puerta: se evalúa antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo se cumple en la 011 | Estado |
|---|---|---|
| I. Marco PMBOK 7 | No cambia el ciclo de vida ni los entregables. El monitoreo es el dominio de **Medición** aplicado al propio producto: métricas con umbrales y alertas. | ✅ (no aplica directamente) |
| II. Aislamiento por proyecto | `/metrics` no expone datos de proyectos ni de personas, solo nombres de rutas. La demostración usa las Policies existentes, que no cambian. Los gerentes de demostración siguen viendo solo sus proyectos. | ✅ |
| III. Trazabilidad | La creación y reparación de usuarios de demostración quedan en la bitácora, en la misma transacción (data-model §4). Los proyectos de demostración, con la auditoría de la 003. | ✅ |
| IV. Test-first | `tasks.md` pone los tests antes de cada pieza: Pest para el código de `app/` (cobertura ≥ 80 % en los Services nuevos) y `promtool` para las reglas, antes de escribirlas. El cálculo de las métricas del PR se prueba con respuestas de Prometheus conocidas. | ✅ |
| V. Calidad continua | Es el principio que esta spec completa: "monitoreo con Prometheus y Grafana, cuando exista (spec 011)" y el comentario con sus resultados. El paso de monitoreo bloquea como los demás (FR-014). | ✅ |
| VI. Usabilidad y accesibilidad | Sin pantallas nuevas. La fila "Commit" del estado usa los componentes existentes y se comprueba con axe y teclado. El panel de Grafana queda fuera de la aplicación. | ✅ |
| VII. MVC simple | Controlador delgado, lógica en Services, sin Policies nuevas (`/metrics` no es un recurso de proyecto; su acceso es un token de máquina). Una dependencia de Composer y una extensión, justificadas (D-07, D-31). Sin capas nuevas. | ✅ con justificación (D-07) |
| VIII. Specs pequeñas | Valor demostrable: métricas en el PR, aplicación desplegada y panel. Es grande por la infraestructura; ver Complexity Tracking. | ✅ con justificación |
| IX. Trabajo paralelo por contratos | Los contratos de la 003 no cambian. Archivos compartidos y áreas nuevas declarados (D-30), todos de Manuel. La fila de la 011 en `AGENTS.md` se amplía en este PR. | ✅ |
| X. Verificación obligatoria | D-33 enumera qué verifica cada mecanismo. El despliegue se prueba **antes del merge** con el disparador temporal (D-23), para que no queden marcas de no verificado. | ✅ |
| XI. Uso responsable de IA | El PR declara el uso de IA. | ✅ |
| Restricción "Secretos" | D-26: Render, el entorno `produccion` de GitHub y la ejecución; `.env.example` sin valores. | ✅ |

**Resultado antes de la fase 0**: la puerta se supera; la dependencia y el tamaño se justifican.
**Resultado después de la fase 1**: se mantiene. El diseño no toca los contratos del dominio ni el diseño visual.

## Estructura del proyecto

### Documentación (de esta spec)

```text
specs/011-observabilidad/
├── spec.md
├── plan.md                 # este archivo
├── research.md             # decisiones D-01 a D-33
├── data-model.md           # series, JSON del PR, configuración, demostración, reglas, imagen
├── quickstart.md           # validación de punta a punta
├── contracts/
│   ├── metricas-http.md    # /metrics, medición de peticiones y campo commit del estado
│   ├── comandos.md         # observabilidad:metricas-pr, despliegue:demostracion, calidad:resumen-pr
│   ├── pipeline.md         # pasos del job calidad, entorno temporal, k6, despliegue, secretos
│   └── panel-y-alertas.md  # panel, reglas, casos de promtool, sincronización con Grafana Cloud
├── checklists/
│   └── requirements.md
└── tasks.md                # lo genera /speckit-tasks
```

### Código fuente (raíz del repositorio)

★ = nuevo en la 011; ✎ = archivo existente que se modifica.

```text
app/
├── Console/Commands/
│   ├── Observabilidad/MetricasPrCommand.php           ★ observabilidad:metricas-pr
│   ├── Despliegue/DemostracionCommand.php             ★ despliegue:demostracion
│   └── Calidad/ResumenPrCommand.php                   ✎ opciones de monitoreo (D-16)
├── Http/
│   ├── Controllers/Observabilidad/MetricasController.php  ★
│   └── Middleware/Observabilidad/MedirPeticiones.php      ★
├── Services/
│   ├── Observabilidad/                                ★ RegistroMetricas, LectorMemoria, AccesoMetricas,
│   │                                                    ConsultaMetricasPr, MetricasPr, MetricaPr, ConsultaPrometheus
│   ├── Despliegue/DemostracionDesplegada.php          ★ (+ ResultadoDemostracion)
│   ├── Calidad/                                       ★ LectorMonitoreo   ✎ ResultadoPipeline, ResumenPr
│   └── Estado/                                        ✎ EstadoSistema, EstadoSistemaService (commit)
bootstrap/app.php                                      ✎ middleware global + trustProxies (D-10, D-27)
config/
├── observabilidad.php, despliegue.php                 ★
├── app.php                                            ✎ commit (D-22)
└── database.php                                       ✎ dsn (D-24)
routes/web/observabilidad.php                          ★ GET /metrics
resources/views/estado/index.blade.php                 ✎ fila "Commit"
docker/
├── app/Dockerfile                                     ✎ extensión apcu (D-28)
├── produccion/{Dockerfile,Caddyfile,entrypoint.sh,php.ini}  ★ (D-19, D-20)
├── efimero/compose.yaml                               ★ entorno temporal (D-12)
├── k6/carga.js                                        ★ (D-13)
├── prometheus/{prometheus.yml,alertas.yml,alertas.test.yml}  ★ (D-18)
└── grafana/
    ├── provisioning/{datasources,dashboards}/…        ★
    ├── paneles/pmbok-aplicacion.json                  ★ (D-17)
    └── sincronizar-cloud.sh                           ★
compose.yaml                                           ✎ prometheus y grafana en el perfil monitoreo
.github/workflows/ci.yml                               ✎ promtool, monitoreo, imagen, desplegar, grafana-cloud
.dockerignore, .env.example, composer.json, composer.lock  ✎
tests/
├── Feature/Observabilidad/                            ★ MetricasHttpTest, MedirPeticionesTest, MetricasPrCommandTest,
│                                                        PanelYAlertasTest
├── Unit/Observabilidad/                               ★ RegistroMetricasTest, LectorMemoriaTest, AccesoMetricasTest,
│                                                        ConsultaMetricasPrTest
├── Feature/Despliegue/DemostracionDesplegadaTest.php  ★ (+ DemostracionCommandTest)
├── Fixtures/Observabilidad/                           ★ respuestas de Prometheus y metricas-*.json
├── Feature/Calidad/ResumenPrCommandTest.php           ✎
├── Unit/Calidad/{ResumenPrTest,LectorMonitoreoTest}.php  ✎ ★
└── Feature/Estado/…                                   ✎ campo commit
docs/despliegue.md                                     ★
docs/trazabilidad.md, AGENTS.md, CLAUDE.md, README.md  ✎
```

**Decisión de estructura**: la de las specs anteriores (monolito por áreas). La observabilidad de la aplicación cuelga del área `Observabilidad`; la siembra del entorno desplegado, del área nueva `Despliegue` (D-30). La infraestructura como código va en las carpetas de `docker/` de la 011.

## Fase 0: Research

Completado en [research.md](research.md). No queda nada por aclarar. Se consultó la documentación de Render (imágenes, *deploy hooks* con `imgURL` y plan gratuito), de Grafana Cloud (Metrics Endpoint, límites del plan gratuito y API de conversión de reglas) y de `promphp`. En `vendor/` se comprobó que `laravel-mongodb` 5.12.2 da prioridad a `dsn` sobre `host` (`Connection::getDsn`) y que `symfony/yaml` no está instalado. Por eso las reglas se manipulan con `yq` en el pipeline y la coherencia se comprueba con expresiones regulares.

Quedan para la fase B, como **verificaciones** (no como dudas de diseño), con un plan B en cada una:

- APCu con los hilos de FrankenPHP (D-07).
- El estado "sin datos" de las reglas importadas en Grafana Cloud (D-18).
- La caché de rutas con las rutas existentes (D-20).

## Fase 1: Diseño y contratos

- [data-model.md](data-model.md): series de Prometheus y su cardinalidad, JSON de métricas del PR, configuración, datos de demostración y acciones auditadas, reglas e imagen.
- [contracts/metricas-http.md](contracts/metricas-http.md): `/metrics`, `MedirPeticiones` y el campo `commit`.
- [contracts/comandos.md](contracts/comandos.md): `observabilidad:metricas-pr`, `despliegue:demostracion` y la ampliación de `calidad:resumen-pr`.
- [contracts/pipeline.md](contracts/pipeline.md): pasos del CI, entorno temporal, k6, jobs de despliegue, secretos y variables.
- [contracts/panel-y-alertas.md](contracts/panel-y-alertas.md): panel, reglas con sus casos de prueba y sincronización con Grafana Cloud.
- [quickstart.md](quickstart.md): validación de punta a punta.

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| La lectura cada minuto de Grafana Cloud mantiene despierto Render: unas 744 h/mes de las 750 gratuitas por cuenta | Si hay otro servicio Free en la cuenta, Render suspende todos hasta el mes siguiente | Documentado en `docs/despliegue.md`: este debe ser el único servicio Free de la cuenta. Plan B: subir el intervalo de lectura o pausar el *scrape job* fuera de la evaluación |
| APCu no comparte los contadores entre hilos de FrankenPHP | Métricas incompletas en `/metrics` | Verificación en la fase B con peticiones concurrentes (D-07); plan B: `FRANKENPHP_HILOS=1` con `InMemory` |
| Render Free tarda en arrancar o falla la descarga de la imagen (paquete de GHCR privado) | La prueba de humo agota el tiempo | 10 minutos de margen; paso manual "hacer público el paquete" antes del primer despliegue; mensaje del job con la última respuesta |
| 512 MB se quedan cortos (FrankenPHP con 4 hilos y OPcache) | Render reinicia el servicio por OOM | La memoria se mide en cada PR con `mem_limit: 512m` y bloquea por encima de 512 MB; `FRANKENPHP_HILOS` es configurable |
| Variabilidad del runner (p95, tiempo del pipeline) | Falsos rojos | Umbral de p95 holgado (D-01), caché de la imagen (D-29), `timeout-minutes` en cada paso |
| La API de conversión de reglas cambia o exige otra cabecera en Grafana Cloud | El job `grafana-cloud` falla tras un despliegue correcto | Es un job aparte que no afecta a la aplicación desplegada; el panel se puede importar a mano; plan B en `docs/despliegue.md`: importar `alertas.yml` desde la interfaz ("Import to Grafana-managed rules") |
| Atlas abierto a `0.0.0.0/0` | Exposición a fuerza bruta | Usuario con `readWrite` solo sobre `pmbok`, contraseña larga generada, TLS obligatorio; datos solo de demostración |
| El profesor u otra persona cambia datos de la demostración | Demostración distinta a la documentada | Reparación de usuarios en cada arranque (D-05); los proyectos se pueden volver a crear borrando la base en Atlas (documentado) |
| Spec grande en infraestructura | Revisión lenta | Commits pequeños por bloque: métricas, comentario, imagen, entorno temporal, despliegue y Grafana Cloud. Cada bloque se puede revisar y probar por separado |
| La spec 012 cambia los datos de demostración (`database/seeders/Demo/`) | La demostración desplegada no coincide con la local | `DemostracionDesplegada` usa los contratos públicos de los *seeders*; `docs/contratos.md` y el PR avisan a Davide de que, si cambia los *seeders*, revise el comando |

## Complexity Tracking

| Desviación | Por qué es necesaria | Alternativa más simple descartada porque |
|---|---|---|
| Spec grande (principio VIII) | `prompt.md` §7.4, §7.5 y "Al hacer merge a `main`" forman una única cadena: métricas → PR → despliegue → producción. Manuel pidió además la demostración desplegada | Partirla en "métricas en el PR" y "despliegue" dejaría R-7.7 y la evaluación del profesor para después de la 012 |
| Dependencia `promphp/prometheus_client_php` y extensión `apcu` (principio VII) | Formato de exposición e histogramas compartidos entre los hilos de FrankenPHP (D-07) | Un registro propio reimplementa el formato; MongoDB o Redis superan los límites gratuitos |
| Área nueva `Despliegue` y cambios en las áreas `Calidad` y `Estado` de la 001 | La siembra del entorno desplegado no es observabilidad; el comentario y el estado son los existentes (D-16, D-22, D-30) | Duplicar el comentario o el estado en el área `Observabilidad` daría dos fuentes de verdad |
