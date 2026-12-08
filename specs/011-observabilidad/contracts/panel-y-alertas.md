# Contrato del panel y de las alertas (spec 011)

## Panel `pmbok-aplicacion` (`docker/grafana/paneles/pmbok-aplicacion.json`)

- `uid: pmbok-aplicacion`, título "PMBOK · Aplicación", carpeta "PMBOK", zona horaria `browser`, intervalo por defecto `now-15m`.
- La variable `datasource` es de tipo `datasource` con `query: prometheus`. **Todas** las consultas usan `${datasource}`, nunca un UID fijo, para que el mismo JSON funcione en local, en el PR y en Grafana Cloud (D-17).
- Textos en español.

| # | Panel | Tipo | Consulta (PromQL) | Unidad y umbrales visuales |
|---|---|---|---|---|
| 1 | Latencia p95 | stat | `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_duracion_segundos_bucket[$__rate_interval])))` | s; verde < 1, amarillo < 3, rojo ≥ 3 |
| 2 | Tasa de errores (5xx) | stat | `(sum(rate(pmbok_http_peticiones_total{clase="5xx"}[$__rate_interval])) or vector(0)) / sum(rate(pmbok_http_peticiones_total[$__rate_interval]))` | percentunit; verde < 1 %, amarillo < 5 %, rojo ≥ 5 % |
| 3 | Peticiones por segundo | stat | `sum(rate(pmbok_http_peticiones_total[$__rate_interval]))` | reqps |
| 4 | Memoria | gauge | `max(pmbok_memoria_residente_bytes)`; máximo: `max(pmbok_memoria_limite_bytes)` | bytes; amarillo 80 %, rojo 95 % del límite |
| 5 | Latencia p95 en el tiempo | timeseries | panel 1 (global) + `topk(10, histogram_quantile(0.95, sum by (le, area) (rate(pmbok_http_duracion_segundos_bucket[$__rate_interval]))))` con la leyenda `{{area}}` | s |
| 6 | Peticiones por clase | timeseries | `sum by (clase) (rate(pmbok_http_peticiones_total[$__rate_interval]))` | reqps |
| 7 | Tasa de errores en el tiempo | timeseries | consulta del panel 2 | percentunit; línea de umbral en 5 % |
| 8 | Memoria frente al límite | timeseries | `max(pmbok_memoria_residente_bytes)` y `max(pmbok_memoria_limite_bytes)` | bytes |
| 9 | Versión | stat (texto) | `pmbok_info` con la leyenda `{{version}} · {{commit}} · {{entorno}}` | — |

**Test de coherencia (Pest):** el JSON es válido; el `uid` es `pmbok-aplicacion`; ningún `datasource.uid` es distinto de `${datasource}`; cada nombre `pmbok_…` que aparece en el panel y en `alertas.yml` existe en `RegistroMetricas::SERIES`, o es una de sus derivadas `_bucket`, `_sum` o `_count`.

## Reglas de alerta (`docker/prometheus/alertas.yml`)

```yaml
groups:
  - name: pmbok-produccion
    interval: 1m
    rules:
      - alert: PmbokTasaErroresAlta
        expr: |
          (
            (sum(increase(pmbok_http_peticiones_total{clase="5xx"}[10m])) or vector(0))
            / sum(increase(pmbok_http_peticiones_total[10m]))
          ) > 0.05
          and on()
          sum(increase(pmbok_http_peticiones_total[10m])) >= 50
        for: 2m
        labels: {severidad: critica, servicio: pmbok}
        annotations:
          resumen: "Tasa de errores alta en la aplicación PMBOK"
          descripcion: "El {{ $value | humanizePercentage }} de las peticiones de los últimos 10 minutos terminaron en error 5xx (umbral: 5 %)."
      - alert: PmbokLatenciaP95Alta
        expr: |
          histogram_quantile(0.95, sum by (le) (increase(pmbok_http_duracion_segundos_bucket[10m]))) > 3
          and on()
          sum(increase(pmbok_http_peticiones_total[10m])) >= 50
        for: 2m
        labels: {severidad: aviso, servicio: pmbok}
        annotations:
          resumen: "Latencia p95 alta en la aplicación PMBOK"
          descripcion: "La latencia p95 de los últimos 10 minutos es {{ $value | humanizeDuration }} (umbral: 3 s)."
```

### Casos de prueba (`docker/prometheus/alertas.test.yml`, `promtool test rules`)

| Caso | Series de entrada (cada 1 min) | Se espera |
|---|---|---|
| Errores por encima | 20 peticiones 2xx/min y 2 peticiones 5xx/min (≈ 9 %) durante 20 min | `PmbokTasaErroresAlta` disparada a los 15 min |
| Errores por debajo | 50 2xx/min y 1 5xx/min (≈ 2 %) | ninguna alerta |
| Sin tráfico | contadores constantes | ninguna alerta |
| Poco tráfico | 2 2xx/min y 2 5xx/min (40 peticiones en 10 min, 50 %) | ninguna alerta (mínimo de 50) |
| Latencia por encima | 10 peticiones/min, todas en el *bucket* de 5 s | `PmbokLatenciaP95Alta` disparada |
| Latencia por debajo | 10 peticiones/min, todas en el *bucket* de 0,25 s | ninguna alerta |

## Sincronización con Grafana Cloud (`docker/grafana/sincronizar-cloud.sh`)

Variables de entrada: `GRAFANA_CLOUD_URL` (por ejemplo, `https://<stack>.grafana.net`), `GRAFANA_CLOUD_TOKEN` (cuenta de servicio con rol Editor) y `GRAFANA_CLOUD_DATASOURCE_UID` (opcional). Necesita `curl`, `jq` y `yq`, preinstalados en los runners de GitHub. Es idempotente:

1. **Origen de datos**: `GRAFANA_CLOUD_DATASOURCE_UID` o, si no está, el primero de `GET /api/datasources` con `type == "prometheus"` y nombre que termina en `-prom` (el Prometheus del *stack*). Si no lo encuentra, falla con un mensaje claro.
2. **Carpeta**: `POST /api/folders` `{uid: "pmbok", title: "PMBOK"}`. Un 409 o 412 (ya existe) cuenta como correcto.
3. **Panel**: `POST /api/dashboards/db` `{dashboard: <JSON con id=null>, folderUid: "pmbok", overwrite: true, message: "Despliegue <sha>"}`.
4. **Reglas**: `yq '.groups[0]' docker/prometheus/alertas.yml` → `POST /api/convert/prometheus/config/v1/rules/Alertas`, con `Content-Type: application/yaml`, `X-Grafana-Alerting-Datasource-UID: <uid>` y `X-Grafana-Alerting-Folder-UID: pmbok`. La cabecera es la carpeta padre y el espacio de nombres de la ruta, una subcarpeta: las reglas quedan en "PMBOK / Alertas" (comprobado con Grafana 13.3 en local). Reemplaza el grupo `pmbok-produccion` si ya existe. Las reglas importadas quedan con "sin datos" y "error" en estado OK: no notifican sin tráfico.
5. Cualquier respuesta distinta de 2xx, salvo la del paso 2, hace fallar el job y muestra el cuerpo de la respuesta, nunca el token.

**Notificación:** las reglas importadas usan la política de notificación por defecto de Grafana Cloud. Su punto de contacto de correo lo configura Manuel una vez (D-04, paso manual en `docs/despliegue.md`).

## Lectura desde Grafana Cloud (integración Metrics Endpoint, configuración manual)

| Campo | Valor |
|---|---|
| Scrape job name | `pmbok-render` |
| Scrape job URL | `https://<servicio>.onrender.com/metrics` |
| Type of authentication credentials | Bearer |
| Bearer token | el valor de `METRICAS_TOKEN` de Render (sin el prefijo "Bearer") |
| Scrape interval | 1 minuto |
