# Despliegue y observabilidad (spec 011)

Guía del entorno desplegado y del monitoreo: cómo se mide la aplicación en cada PR, cómo llega a producción, qué hay que configurar a mano y qué límites tiene el plan gratuito. El detalle técnico está en [`specs/011-observabilidad/`](../specs/011-observabilidad/) (decisiones en `research.md`, contratos en `contracts/`).

> **Ningún secreto vive en el repositorio.** La cadena de conexión de Atlas, la `APP_KEY`, el token de las métricas, la contraseña de demostración, el *deploy hook* de Render y el token de Grafana Cloud están en Render o en los secretos de GitHub. Esta guía dice qué va en cada sitio, nunca el valor.

## 1. Arquitectura

```mermaid
flowchart LR
    subgraph GitHub
        PR[Pull request] --> CI[Job calidad]
        CI --> E[Entorno temporal:<br/>app + MongoDB + Prometheus + Grafana]
        E --> K6[k6, 60 s] --> M[Métricas y captura del panel]
        M --> C[Comentario del PR y artefacto]
        MAIN[Push a main] --> CI2[Job calidad] --> IMG[Job imagen] --> GHCR[(GHCR)]
        IMG --> DEP[Job desplegar] --> GC[Job grafana-cloud]
    end
    DEP -- deploy hook + imgURL --> R[Render Free<br/>imagen del commit]
    GHCR -- imagen --> R
    R -- prueba de humo /estado.json --> DEP
    R <--> A[(MongoDB Atlas Free)]
    G[Grafana Cloud Free] -- lee /metrics cada 60 s<br/>con bearer token --> R
    GC -- panel y reglas --> G
    G -- alertas por correo --> P[Equipo]
```

| Pieza | Dónde | Qué hace |
|---|---|---|
| Imagen de producción | `docker/produccion/` | FrankenPHP con PHP 8.4, sin Composer, Node, pcov ni git, usuario no root. La misma imagen se mide en el PR y se despliega. |
| Entorno temporal del PR | `docker/efimero/compose.yaml` | App con 512 MB (como Render), MongoDB réplica, Prometheus, Grafana y renderer. Se crea y se destruye en cada ejecución. |
| Prueba de carga | `docker/k6/carga.js` | 60 s con 10 usuarios virtuales: anónimos, PMO y gerente con sesión. **Se niega a ejecutarse contra producción.** |
| Métricas | `GET /metrics` | Formato Prometheus: peticiones por ruta, método y clase; histograma de duración por área; memoria; versión. Protegido con *bearer token*. |
| Panel y alertas | `docker/grafana/paneles/`, `docker/prometheus/alertas.yml` | Como código: el mismo panel en local, en el PR y en Grafana Cloud. |

## 2. Qué pasa en cada PR

Después de los tests y de SonarQube, el job `calidad`:

1. Construye la imagen de producción (con caché de GitHub Actions).
2. Levanta el entorno temporal con secretos generados para esa ejecución, nunca los de producción.
3. Ejecuta k6 durante 60 s.
4. Consulta a Prometheus la latencia p95, la tasa de errores, las peticiones por segundo y la memoria máxima (`php artisan observabilidad:metricas-pr`).
5. Captura el panel de Grafana en PNG.
6. Sube el artefacto `monitoreo-pr-<n>` (14 días) y amplía el comentario del PR con la tabla de métricas y los enlaces.

**Umbrales que bloquean el PR:** p95 ≤ 1 000 ms, errores ≤ 1 % y memoria máxima ≤ 512 MB. Las peticiones por segundo son informativas. Las reglas de alerta se prueban con `promtool test rules` en el paso «Reglas de alerta (promtool)».

## 3. Qué pasa en cada merge a `main`

1. **`imagen`**: publica `ghcr.io/magomez36/pmbok-gestor-proyectos:<sha>` y `:latest`.
2. **`desplegar`** (entorno `produccion`, nunca dos a la vez):
   - Llama al *deploy hook* de Render con `imgURL` apuntando a la imagen del commit.
   - Espera, como mucho 10 minutos, a que `/estado.json` responda `estado: operativo` con ese `commit`.
3. **`grafana-cloud`**: sube el panel y las reglas a Grafana Cloud (`docker/grafana/sincronizar-cloud.sh`). Si faltan sus secretos, avisa y no falla.

Al arrancar, el contenedor genera las cachés, aplica las migraciones (índices idempotentes) y prepara los datos de demostración (`php artisan despliegue:demostracion`), sin impedir el arranque si este último falla.

## 4. Secretos y variables

| Nombre | Dónde | Valor (descripción, nunca el valor real) |
|---|---|---|
| `APP_KEY` | Render | Generada en local con `docker compose exec app php artisan key:generate --show` |
| `APP_URL` | Render | La dirección pública de Render, por ejemplo `https://<servicio>.onrender.com` |
| `DB_URI` | Render | Cadena `mongodb+srv://…` del usuario `pmbok-app` de Atlas, con la base `pmbok` |
| `METRICAS_TOKEN` | Render **y** Grafana Cloud | Cadena aleatoria (`openssl rand -hex 32`); el mismo valor en los dos sitios |
| `DEMO_HABILITADA` | Render | `true` |
| `DEMO_CONTRASENA` | Render | Contraseña de los usuarios de demostración: 12 caracteres o más y distinta de la pública del entorno local |
| `SESSION_SECURE_COOKIE` | Render | `true` (la cookie de sesión solo viaja por HTTPS) |
| `RENDER_DEPLOY_HOOK` | GitHub, secreto del entorno `produccion` | *Deploy hook* del servicio de Render |
| `GRAFANA_CLOUD_URL` | GitHub, secreto del entorno `produccion` | `https://<stack>.grafana.net` |
| `GRAFANA_CLOUD_TOKEN` | GitHub, secreto del entorno `produccion` | Token de la cuenta de servicio `pmbok-despliegue` (rol Editor) |
| `PRODUCCION_URL` | GitHub, variable del repositorio | La misma dirección pública de Render |
| `GRAFANA_CLOUD_DATASOURCE_UID` | GitHub, variable del repositorio (opcional) | Solo si el script no encuentra el Prometheus del *stack* |

La imagen ya fija los valores no secretos de producción: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, `MAIL_MAILER=log`, `APP_MEMORIA_LIMITE_MB=512`, `FRANKENPHP_HILOS=4`, etc.

## 5. Configuración manual (una sola vez)

Los pasos se hacen en este orden. Ninguno pide pegar un secreto en un chat ni en un archivo del repositorio.

1. **MongoDB Atlas (Free, M0).**
   - Crea el *cluster* en la región más cercana a la de Render.
   - En *Database Access*, crea el usuario `pmbok-app` con el rol `readWrite` sobre la base `pmbok`.
   - En *Network Access*, permite `0.0.0.0/0`: Render Free no tiene IP fija; el acceso se protege con el usuario y la contraseña.
   - Copia la cadena `mongodb+srv://`, añade `/pmbok` antes de `?` y guárdala para `DB_URI`.
2. **Secretos de la aplicación.** Genera `APP_KEY`, `METRICAS_TOKEN` y `DEMO_CONTRASENA` en tu máquina (ver la tabla del §4).
3. **Grafana Cloud (Free).**
   - Crea el *stack* y anota su URL (`GRAFANA_CLOUD_URL`).
   - En *Administration → Service accounts*, crea `pmbok-despliegue` con rol Editor y genera un token (`GRAFANA_CLOUD_TOKEN`).
   - En *Alerting → Contact points*, pon tu correo en el punto de contacto por defecto.
4. **GitHub.**
   - En *Settings → Environments*, crea `produccion`; en *Deployment branches and tags*, elige *Selected branches and tags* y permite `main`. **Mientras se verifica la spec 011**, permite también `feature/spec-011-observabilidad` (el disparador temporal de la rama despliega desde ella) y quítala al retirar ese disparador. Restringir el entorno a `main` es lo que impide que un PR que edite el workflow lea sus secretos.
   - Añade como secretos del entorno `GRAFANA_CLOUD_URL` y `GRAFANA_CLOUD_TOKEN`.
5. **GHCR.** Tras el primer push a `main`, en *Packages → pmbok-gestor-proyectos → Package settings*, cambia la visibilidad a **Public** para que Render la descargue sin credenciales.
6. **Render (Free).**
   - *New → Web Service → Existing Image*, con `ghcr.io/magomez36/pmbok-gestor-proyectos:<sha>` (el último publicado), la misma región que Atlas y el plan Free.
   - Añade las variables de Render del §4.
   - En *Settings*, pon como *Health Check Path* `/up`.
   - Copia el *Deploy Hook* al secreto `RENDER_DEPLOY_HOOK` del entorno `produccion`, y la URL pública a la variable `PRODUCCION_URL` del repositorio.
7. **Lectura de métricas desde Grafana Cloud.** En *Connections → Add new connection → Metrics Endpoint*, crea el *scrape job* `pmbok-render`:

   | Campo | Valor |
   |---|---|
   | URL | `<PRODUCCION_URL>/metrics` |
   | Intervalo | 1 minuto |
   | Autenticación | *Bearer token* con el valor de `METRICAS_TOKEN` |

   La lectura cada minuto mantiene despierto el servicio de Render (ver §8).

## 6. Usar el panel y las alertas

- **Panel:** en Grafana Cloud, *Dashboards → PMBOK → PMBOK · Aplicación*. Muestra la latencia p95, la tasa de errores, las peticiones por segundo, la memoria frente a 512 MB y la versión en ejecución (con el commit).
- **Alertas** (*Alerting → Alert rules → PMBOK / Alertas*): solo cuentan con al menos 50 peticiones en 10 minutos y avisan por correo.

  | Alerta | Se dispara si… | Durante |
  |---|---|---|
  | `PmbokTasaErroresAlta` | más del 5 % de las peticiones de los últimos 10 minutos terminan en 5xx | 2 min |
  | `PmbokLatenciaP95Alta` | la latencia p95 de los últimos 10 minutos supera 3 s | 2 min |

  Sin tráfico no hay datos y no se notifica.
- **En local:** `docker compose --profile monitoreo up -d`.
  - Prometheus en http://localhost:9090.
  - Grafana en http://localhost:3000, en modo lectura sin iniciar sesión.

**Probar que una alerta llega:**

1. En Grafana Cloud, duplica `PmbokTasaErroresAlta` y cambia el umbral de `0.05` a `0`, y el mínimo de peticiones de `50` a `1`.
2. Navega por la aplicación desplegada durante unos minutos.
3. Espera el correo, que llega en 2-3 minutos.
4. Borra la copia.

Las reglas originales vuelven a su estado en el siguiente despliegue.

## 7. Si algo falla

| Síntoma | Qué mirar |
|---|---|
| `desplegar` falla con «Falta el secreto RENDER_DEPLOY_HOOK» o «Falta la variable PRODUCCION_URL» | Paso 6 del §5. |
| La prueba de humo agota los 10 minutos | El log del servicio en Render. Las causas habituales: falta una variable (el arranque lo dice: «Faltan variables de entorno obligatorias»), Atlas rechaza la conexión (usuario, contraseña o *Network Access*) o el paquete de GHCR no es público. |
| `/estado.json` responde `degradado` | La base de datos: el estado de Atlas y `DB_URI`. |
| `grafana-cloud` falla | El cuerpo de la respuesta en el log del job. Si no encuentra el Prometheus del *stack*, define `GRAFANA_CLOUD_DATASOURCE_UID`. |
| El monitoreo del PR falla | El artefacto `monitoreo-pr-<n>`: `metricas.json` dice qué métrica superó su umbral, y `registros.txt` guarda los logs del entorno temporal si no arrancó. |
| Un despliegue de `main` aparece como cancelado | Es normal con varios merges seguidos: los despliegues se ejecutan de uno en uno y GitHub solo deja uno en espera, así que el intermedio se cancela y se despliega el último (que lleva todos los cambios). |
| `Reglas` o `Monitoreo` fallan al descargar una imagen (`toomanyrequests`) | Límite de descargas anónimas de Docker Hub en los ejecutores de GitHub. Relanza el job; si se repite, añade `docker/login-action` con un token de solo lectura de Docker Hub. |
| Volver a la versión anterior | En Render, *Manual Deploy → Deploy an existing image* con el `sha` anterior, o revertir el commit en `main`. |

## 8. Límites del plan gratuito y limitaciones conocidas

- **Render Free:**
  - 512 MB de memoria y 0,1 CPU.
  - Se duerme tras 15 minutos sin tráfico y tarda en despertar.
  - 750 horas al mes por cuenta. La lectura de Grafana Cloud cada minuto lo mantiene despierto (unas 744 h al mes), así que **debe ser el único servicio Free de la cuenta**.
- **MongoDB Atlas Free (M0):** 512 MB de almacenamiento y operaciones limitadas. Por eso **la prueba de carga nunca se ejecuta contra producción**: k6 aborta si `BASE_URL` no es el entorno temporal o la máquina local.
- **Grafana Cloud Free:** 10 000 series activas y 14 días de retención. La aplicación publica menos de 2 000 series porque las etiquetas tienen valores acotados: nombre de la ruta, no la dirección real.
- **Correo:** producción usa `MAIL_MAILER=log`. **La recuperación de contraseña no envía correos en el entorno desplegado:** el enlace queda en el log de Render. Es una limitación conocida y aceptada para esta entrega. Los usuarios de demostración no la necesitan: si alguno se desactiva o cambia su contraseña, el siguiente arranque lo repara.
- **Datos de demostración:** con `DEMO_HABILITADA=true`, cada arranque crea los 4 usuarios y los 5 proyectos que falten. Los usuarios se crean con `DEMO_CONTRASENA`, nunca con la contraseña pública del entorno local. Los proyectos que ya existen no se tocan, aunque se hayan modificado.
