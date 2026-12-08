# Contrato del pipeline: monitoreo en el PR y despliegue (spec 011)

Amplía `specs/001-base-y-ci/contracts/pipeline-ci.md`. Todo vive en `.github/workflows/ci.yml` (D-23).

## Disparadores y concurrencia

```yaml
on:
  pull_request: {branches: [main], types: [opened, synchronize, reopened, ready_for_review]}
  push: {branches: [main]}          # durante la verificación de la fase B, también la rama de la spec (D-23)

concurrency:
  group: ci-${{ github.event.pull_request.number || github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}   # en main se encola, no se cancela
```

## Job `calidad` (PR y push): orden de los pasos

Los pasos marcados ★ son nuevos. El orden respeta `prompt.md` §7: build y análisis estático → tests → SonarQube → monitoreo → comentario.

| # | Paso | Condición | Notas |
|---|---|---|---|
| 1-5b | Checkout, MongoDB, PHP, Node, instalación, Pint, Larastan, colores | (sin cambios) | |
| 6 | Tests con cobertura (Pest) | (sin cambios) | |
| 6b ★ | **Reglas de alerta (promtool)** (`id: reglas`) | `!cancelled()` | `docker run --rm --entrypoint promtool -v $PWD/docker/prometheus:/reglas:ro prom/prometheus:<versión> test rules /reglas/alertas.test.yml`; `continue-on-error: true` |
| 7-7c | SonarQube, lectura del Quality Gate e issues nuevos | (sin cambios) | |
| 8 | Marca de no verificado | (sin cambios) | Se queda antes del monitoreo: no depende de él y así su resultado sale en el comentario aunque el entorno temporal tarde |
| 8a ★ | Construir la imagen de producción | PR, instalación y tests correctos | `docker/build-push-action` con `load: true`, `tags: pmbok-app:produccion`, `build-args: APP_COMMIT=${{ github.sha }}`, `cache-from/to: type=gha,scope=produccion`; `timeout-minutes: 8` (la primera construcción sin caché tarda unos 6 min) |
| 8b ★ | Preparar el entorno temporal | igual | Genera `APP_KEY` (`base64:` + 32 bytes), `METRICAS_TOKEN`, `DEMO_CONTRASENA` y `RENDERER_TOKEN` con `openssl rand`, los oculta con `::add-mask::` y los escribe en `build/efimero/.env` y `build/efimero/metricas-token` (fuera del repositorio); `chmod 777 build/monitoreo` para el resumen de k6 |
| 8c ★ | Levantar el entorno temporal | igual | `docker compose -f docker/efimero/compose.yaml --env-file build/efimero/.env up -d --wait --wait-timeout 240`; `timeout-minutes: 5` |
| 8d ★ | Prueba de carga (k6) | igual | Guarda `DESDE` y `HASTA` (epoch) en `GITHUB_ENV`; `docker compose … run --rm k6`; resumen en `build/monitoreo/k6-resumen.json`; `timeout-minutes: 3` |
| 8e ★ | Métricas de Prometheus | igual | `sleep 10` (última lectura) y `php artisan observabilidad:metricas-pr --prometheus=http://127.0.0.1:9090 --desde=$DESDE --hasta=$HASTA --salida=build/monitoreo/metricas.json` |
| 8f ★ | Captura del panel de Grafana | `always()` dentro del PR si 8c fue correcto | `curl -fsS "http://127.0.0.1:3000/render/d/pmbok-aplicacion?orgId=1&from=<(DESDE−30)·1000>&to=<HASTA·1000>&width=1600&height=1200&kiosk=1&tz=America%2FGuayaquil" -o build/monitoreo/panel-grafana.png`; `continue-on-error: true` (no hace fallar el monitoreo) |
| 8g ★ | Registros del entorno | si falló 8c, 8d u 8e | `docker compose … logs --no-color > build/monitoreo/registros.txt` |
| 8h ★ | Subir el artefacto (`id: artefacto`) | si existe `build/monitoreo/` | `actions/upload-artifact`, nombre `monitoreo-pr-<n>`, `retention-days: 14`, `overwrite: true` (relanzar el job no choca con el intento anterior); `continue-on-error: true`; da `artifact-url` |
| 8i ★ | Resultado del monitoreo (`id: monitoreo`) | PR | Falla si 8a, 8b, 8c, 8d u 8e fallaron; `skipped` si no se ejecutaron; `continue-on-error: true`. Deja en la salida `motivo` el primer paso que falló (imagen, preparación, arranque, k6, o métricas sin `metricas.json`), que el comentario muestra (escenario 1.6 y caso límite "arranque lento") |
| 8j ★ | Apagar el entorno temporal | `always()` | `docker compose … down -v --remove-orphans` |
| 10 | Generar el resumen del PR | (sin cambios) | Opciones nuevas: `--monitoreo`, `--paso-reglas`, `--paso-monitoreo`, `--enlace-captura=${{ steps.artefacto.outputs.artifact-url }}`, `--enlace-ejecucion=${{ github.server_url }}/${{ github.repository }}/actions/runs/${{ github.run_id }}` y `--motivo-monitoreo="$MOTIVO_MONITOREO"` (salida `motivo` de 8i, por variable de entorno) |
| 11 | Publicar el comentario | (sin cambios) | |
| 12 | Resultado final | (sin cambios) | Añade `Reglas:${{ steps.reglas.outcome }}` y `Monitoreo:${{ steps.monitoreo.outcome }}` |

`timeout-minutes` del job: 25, como red de seguridad. El objetivo es menos de 15 (SC-002, D-29).

## Entorno temporal (`docker/efimero/compose.yaml`)

| Servicio | Imagen | Configuración clave |
|---|---|---|
| `mongodb` | `mongo:8` | `--replSet rs0 --bind_ip_all`; *healthcheck* que inicia la réplica con `host: mongodb:27017` |
| `app` | `pmbok-app:produccion` | `APP_KEY`, `APP_URL=http://app:8000`, `DB_HOST=mongodb`, `METRICAS_TOKEN`, `DEMO_HABILITADA=true`, `DEMO_CONTRASENA`, `PORT=8000`; `mem_limit: 512m`; *healthcheck* en `/up`; `127.0.0.1:8080:8000` |
| `prometheus` | `prom/prometheus:<versión>` | Monta `docker/prometheus/` en `/etc/prometheus/config` (configuración y reglas; `--config.file` apunta allí) y el token en `/etc/prometheus/secretos/metricas-token`; `--web.enable-lifecycle` no; `127.0.0.1:9090:9090` |
| `grafana` | `grafana/grafana:<versión>` | *Provisioning* de `docker/grafana/provisioning/` y panel de `docker/grafana/paneles/`; `GF_AUTH_ANONYMOUS_ENABLED=true` (rol Viewer); `GF_RENDERING_SERVER_URL=http://renderer:8081/render`; `GF_RENDERING_CALLBACK_URL=http://grafana:3000/`; `GF_RENDERING_RENDERER_TOKEN=${RENDERER_TOKEN}`; `127.0.0.1:3000:3000` |
| `renderer` | `grafana/grafana-image-renderer:<versión>` | Solo en la red interna; `AUTH_TOKEN=${RENDERER_TOKEN}` (Grafana 13 no acepta el token por defecto) |
| `k6` | `grafana/k6:<versión>` (perfil `carga`) | Monta `docker/k6/`; `BASE_URL=http://app:8000`; `DEMO_CONTRASENA`; `--summary-export=/resultados/k6-resumen.json` |

Ningún servicio usa secretos del repositorio ni de producción. Los PR desde un fork funcionan igual.

## Prueba de carga (`docker/k6/carga.js`)

| Escenario | Usuarios virtuales | Duración | Recorrido por iteración |
|---|---|---|---|
| `publico` | 2 | 60 s | `GET /estado.json`, `GET /iniciar-sesion` |
| `pmo` | 4 | 60 s | (1.ª iteración: inicio de sesión como `pmo@pmbok.local`) `GET /`, `GET /proyectos`, `GET /proyectos/{id}` (primer enlace del listado) |
| `gerente` | 4 | 60 s | igual, como `gerente1@pmbok.local` |

Pausa de 0,5-1 s entre peticiones. Comprobaciones: cada respuesta con sesión es 200, no es la pantalla de inicio de sesión y contiene el nombre de la persona. Umbral de k6: `checks: rate>0.95`. Si no se cumple, k6 sale con un código distinto de 0 y el paso 8d falla.

## Jobs de despliegue (solo en `push` a `main`)

```text
calidad ──► imagen ──► desplegar ──► grafana-cloud
```

| Job | `needs` | Permisos y entorno | Pasos |
|---|---|---|---|
| `imagen` | `calidad` | `contents: read`, `packages: write` | `docker/login-action` en `ghcr.io` con `GITHUB_TOKEN`; `docker/build-push-action` con `push: true`, `tags: ghcr.io/magomez36/pmbok-gestor-proyectos:${{ github.sha }}` (+ `:latest` en `main`), etiquetas OCI y caché `gha` |
| `desplegar` | `imagen` | `contents: read`; `environment: produccion` (URL = `vars.PRODUCCION_URL`); `concurrency: {group: despliegue-produccion, cancel-in-progress: false}` | 1) Falla con un mensaje claro si falta `RENDER_DEPLOY_HOOK` o `PRODUCCION_URL`. 2) `curl -fsS -X POST "$RENDER_DEPLOY_HOOK&imgURL=<url codificada de la imagen con el sha>"`. 3) **Prueba de humo**: hasta 60 intentos cada 10 s contra `$PRODUCCION_URL/estado.json`, hasta tener un 200 con `.estado == "operativo"` y `.commit == github.sha`. Si se agota el tiempo, falla con la última respuesta. `timeout-minutes: 12` |
| `grafana-cloud` | `desplegar` | `contents: read`; `environment: produccion` | Si faltan `GRAFANA_CLOUD_URL` o `GRAFANA_CLOUD_TOKEN`: aviso (`::warning::`) y termina sin fallar. Si existen: `docker/grafana/sincronizar-cloud.sh` (ver [panel-y-alertas.md](panel-y-alertas.md)) |

## Secretos y variables

| Nombre | Tipo | Dónde | Lo usa |
|---|---|---|---|
| `SONAR_TOKEN` | secreto del repositorio | GitHub | `calidad` (sin cambios) |
| `RENDER_DEPLOY_HOOK` | secreto del entorno `produccion` | GitHub | `desplegar` |
| `GRAFANA_CLOUD_URL` | secreto del entorno `produccion` | GitHub | `grafana-cloud` |
| `GRAFANA_CLOUD_TOKEN` | secreto del entorno `produccion` | GitHub | `grafana-cloud` |
| `PRODUCCION_URL` | variable del repositorio | GitHub | `desplegar` |
| `GRAFANA_CLOUD_DATASOURCE_UID` | variable del repositorio (opcional) | GitHub | `grafana-cloud` |
| `APP_KEY`, `APP_URL`, `DB_URI`, `METRICAS_TOKEN`, `DEMO_HABILITADA`, `DEMO_CONTRASENA`, `SESSION_SECURE_COOKIE` | variables del servicio | Render | la aplicación en producción |
| `METRICAS_TOKEN` (el mismo valor) | *bearer token* del *scrape job* | Grafana Cloud | integración Metrics Endpoint |

Ningún paso imprime un secreto. Los valores generados en la ejecución se ocultan con `::add-mask::`.
