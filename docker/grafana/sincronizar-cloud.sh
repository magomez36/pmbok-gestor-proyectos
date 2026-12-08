#!/usr/bin/env bash
# Sube el panel y las reglas de alerta a Grafana Cloud (spec 011, contracts/panel-y-alertas.md →
# "Sincronización con Grafana Cloud"). Idempotente: se ejecuta en cada despliegue (job grafana-cloud).
#
# Variables: GRAFANA_CLOUD_URL (https://<stack>.grafana.net), GRAFANA_CLOUD_TOKEN (cuenta de servicio con
# rol Editor) y, opcional, GRAFANA_CLOUD_DATASOURCE_UID. Necesita curl, jq y yq. Nunca imprime el token.
set -euo pipefail

raiz="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
panel="$raiz/docker/grafana/paneles/pmbok-aplicacion.json"
reglas="$raiz/docker/prometheus/alertas.yml"
url="${GRAFANA_CLOUD_URL:?Falta GRAFANA_CLOUD_URL}"
url="${url%/}"
: "${GRAFANA_CLOUD_TOKEN:?Falta GRAFANA_CLOUD_TOKEN}"
carpeta_uid="pmbok"
carpeta_titulo="PMBOK"
# Las reglas van en la subcarpeta "Alertas" de "PMBOK": la API de conversión usa la cabecera como carpeta
# padre y el espacio de nombres de la ruta como subcarpeta.
espacio_reglas="Alertas"
respuesta="$(mktemp)"
trap 'rm -f "$respuesta"' EXIT

# llamar MÉTODO RUTA [argumentos de curl…] → deja el cuerpo en $respuesta y escribe el código HTTP.
llamar() {
    local metodo="$1" ruta="$2"
    shift 2
    curl -sS --max-time 60 -o "$respuesta" -w '%{http_code}' -X "$metodo" \
        -H "Authorization: Bearer ${GRAFANA_CLOUD_TOKEN}" \
        -H "Accept: application/json" \
        "$@" "${url}${ruta}"
}

fallar() {
    echo "::error::$1 (HTTP $2): $(head -c 2000 "$respuesta")" >&2
    exit 1
}

# 1. Origen de datos Prometheus del stack.
datasource="${GRAFANA_CLOUD_DATASOURCE_UID:-}"
if [ -z "$datasource" ]; then
    codigo="$(llamar GET /api/datasources)"
    [ "$codigo" = "200" ] || fallar "No se pudo listar los orígenes de datos" "$codigo"
    datasource="$(jq -r '[.[] | select(.type == "prometheus" and (.name | endswith("-prom")))][0].uid // empty' "$respuesta")"
    if [ -z "$datasource" ]; then
        echo "::error::No se encontró el Prometheus del stack (tipo prometheus, nombre terminado en -prom). Define la variable GRAFANA_CLOUD_DATASOURCE_UID." >&2
        exit 1
    fi
fi
echo "Origen de datos: $datasource"

# 2. Carpeta "PMBOK" (409 o 412 = ya existe).
codigo="$(llamar POST /api/folders -H 'Content-Type: application/json' \
    --data "$(jq -n --arg uid "$carpeta_uid" --arg titulo "$carpeta_titulo" '{uid: $uid, title: $titulo}')")"
case "$codigo" in
    200 | 409 | 412) echo "Carpeta $carpeta_titulo lista" ;;
    *) fallar "No se pudo crear la carpeta $carpeta_titulo" "$codigo" ;;
esac

# 3. Panel, siempre sobrescrito con la versión del repositorio.
cuerpo="$(jq --arg carpeta "$carpeta_uid" --arg mensaje "Despliegue ${GITHUB_SHA:-manual}" \
    '{dashboard: (. + {id: null}), folderUid: $carpeta, overwrite: true, message: $mensaje}' "$panel")"
codigo="$(llamar POST /api/dashboards/db -H 'Content-Type: application/json' --data "$cuerpo")"
[ "$codigo" = "200" ] || fallar "No se pudo subir el panel" "$codigo"
echo "Panel subido: $(jq -r '.url // .uid' "$respuesta")"

# 4. Reglas: el grupo pmbok-produccion en formato Prometheus, convertido por Grafana (reemplaza el existente).
codigo="$(yq '.groups[0]' "$reglas" | llamar POST "/api/convert/prometheus/config/v1/rules/${espacio_reglas}" \
    -H 'Content-Type: application/yaml' \
    -H "X-Grafana-Alerting-Datasource-UID: ${datasource}" \
    -H "X-Grafana-Alerting-Folder-UID: ${carpeta_uid}" \
    --data-binary @-)"
case "$codigo" in
    200 | 202) echo "Reglas de alerta sincronizadas" ;;
    *) fallar "No se pudieron subir las reglas de alerta" "$codigo" ;;
esac
