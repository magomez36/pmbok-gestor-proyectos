# Quickstart: validar la spec 011 de punta a punta

Guía de validación. Los detalles están en [contracts/](contracts/) y en [data-model.md](data-model.md); los pasos manuales de los servicios externos, en `docs/despliegue.md`.

## Requisitos

- Docker con Compose v2.24 o superior (no hace falta PHP ni Node en la máquina).
- Para la parte de producción: las cuentas de Render, MongoDB Atlas y Grafana Cloud configuradas según `docs/despliegue.md`.

## 1. Tests y reglas de alerta (local)

```bash
docker compose up -d
docker compose exec app composer calidad                                  # incluye los tests de Observabilidad, Despliegue, Estado y Calidad
docker compose exec app vendor/bin/pest tests/Feature/Observabilidad tests/Unit/Observabilidad tests/Feature/Despliegue
docker compose --profile monitoreo run --rm --entrypoint promtool prometheus test rules /etc/prometheus/alertas.test.yml
```

Se espera: todo en verde y `promtool` con `SUCCESS` en los seis casos de [contracts/panel-y-alertas.md](contracts/panel-y-alertas.md).

## 2. Métricas y panel en local (historia 6)

```bash
docker compose --profile monitoreo up -d
curl -s http://localhost:8080/metrics | grep pmbok_          # abierta en local (sin METRICAS_TOKEN)
```

1. Navega por la aplicación (`http://localhost:8080`) con un usuario de prueba del README.
2. Abre `http://localhost:3000/d/pmbok-aplicacion`: en menos de un minuto aparecen tus peticiones (SC-008).
3. Abre `http://localhost:8080/no-existe-1`, `/no-existe-2`… y comprueba en `/metrics` que solo hay `ruta="sin_ruta"`.
4. `docker compose up -d` sin el perfil arranca como siempre, sin Prometheus ni Grafana.

## 3. Entorno temporal y prueba de carga en local (lo mismo que el CI)

```bash
docker build -f docker/produccion/Dockerfile --build-arg APP_COMMIT=$(git rev-parse HEAD) -t pmbok-app:produccion .
mkdir -p build/efimero build/monitoreo
# Genera APP_KEY, METRICAS_TOKEN y DEMO_CONTRASENA como en contracts/pipeline.md (paso 8b) en build/efimero/.env
docker compose -f docker/efimero/compose.yaml --env-file build/efimero/.env up -d --wait
DESDE=$(date +%s); docker compose -f docker/efimero/compose.yaml --env-file build/efimero/.env run --rm k6; HASTA=$(date +%s)
sleep 10
docker compose exec app php artisan observabilidad:metricas-pr --prometheus=http://host.docker.internal:9090 --desde=$DESDE --hasta=$HASTA --salida=build/monitoreo/metricas.json
docker compose -f docker/efimero/compose.yaml --env-file build/efimero/.env down -v
```

Se espera:

- Las comprobaciones de k6 superan el 95 %.
- `metricas.json` tiene `estado: correcto`, con p95 < 1 000 ms, errores < 1 % y memoria < 512 MB.
- `curl http://127.0.0.1:8080/metrics` sin token devuelve 401; con `-H "Authorization: Bearer <token>"`, 200.
- La imagen no tiene `composer`, `node` ni `pcov`, y corre como no root: `docker run --rm --entrypoint sh pmbok-app:produccion -c 'id -u; which composer node; php -m | grep -i pcov'`.

## 4. Pipeline del PR (historia 1)

Abre o actualiza el PR y comprueba:

- El comentario tiene las filas "Reglas de alerta (promtool)" y "Monitoreo (Prometheus y Grafana)", y la sección "Monitoreo del entorno temporal" con las cuatro métricas, sus umbrales y los enlaces.
- El artefacto `monitoreo-pr-<n>` contiene `panel-grafana.png` (con datos de la prueba), `metricas.json` y `k6-resumen.json`.
- La ejecución completa dura menos de 15 minutos (SC-002).
- Prueba negativa (en una rama desechable, no en el PR): con el umbral de p95 bajado a 1 ms en `config/observabilidad.php`, el paso de monitoreo falla y el comentario muestra "❌ Fuera".

## 5. Despliegue (historia 3)

Con el disparador temporal de la rama (D-23) o tras el merge:

- El job `imagen` publica `ghcr.io/magomez36/pmbok-gestor-proyectos:<sha>`.
- El job `desplegar` termina en verde. `curl https://<servicio>.onrender.com/estado.json` devuelve `estado: operativo`, `entorno: production` y `commit: <sha>`.
- `curl -i https://<servicio>.onrender.com/metrics` sin token devuelve 401.

## 6. Panel y alertas en Grafana Cloud (historia 4)

- El job `grafana-cloud` termina en verde. En Grafana Cloud existe la carpeta "PMBOK" con el panel "PMBOK · Aplicación" y las reglas `PmbokTasaErroresAlta` y `PmbokLatenciaP95Alta`.
- Connections → Metrics Endpoint → `pmbok-render`: estado correcto. El panel muestra datos de los últimos minutos.
- Prueba de disparo (manual, documentada en `docs/despliegue.md`): duplica la regla de errores en Cloud con un umbral de 0 y un mínimo de 1 petición, genera tráfico y comprueba que llega el correo. Después borra la copia.
- Sin tráfico de personas no llega ninguna alerta.

## 7. Demostración desplegada (historia 5)

- Entra en `https://<servicio>.onrender.com/iniciar-sesion` con `pmo@pmbok.local` y la contraseña de `DEMO_CONTRASENA`: ves los 5 proyectos. Repite con `gerente1`, `gerente2` y `gerente3`.
- La contraseña pública del README (`Pmbok2026!`) no funciona.
- Desactiva `gerente3` desde la PMO y redespliega (o reinicia el servicio en Render): `gerente3` vuelve a estar activo y la bitácora muestra `acceso.usuario.reactivado` con origen "demostración desplegada".
