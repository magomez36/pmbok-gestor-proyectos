# Research: Observabilidad en CI/CD y en producción (spec 011)

Registro de decisiones de la spec 011. Formato de cada una: **Decisión**, **Justificación** y **Alternativas descartadas**. Las decisiones D-01 a D-05 vienen de `/speckit-clarify`; el resto, de `/speckit-plan`. Manuel autorizó el modo autónomo: en cada caso se adoptó la opción recomendada salvo que contradijera `prompt.md` o la constitución.

**Punto de control 1 (2026-12-07).** Manuel aprobó el diseño. Pidió aplicar las tres mejoras de `/speckit-analyze`, añadidas a T016, T043 y T070:

- k6 se niega a ejecutarse contra producción.
- Un test de cardinalidad con todas las rutas.
- Búsqueda de secretos antes de cada push.

También aceptó D-32 como limitación conocida.

Base técnica heredada de las specs 001 a 003 sin cambios de versión: Laravel 13.45, PHP 8.4, `mongodb/laravel-mongodb` 5.12.2, Pest 5, Larastan 3 (nivel 6), Pint, FrankenPHP 1 (Caddy) y MongoDB 8 como réplica de un nodo. Las dependencias nuevas se justifican en D-07 y D-31.

Fuentes consultadas el 2026-12-07 (documentación oficial): Render ([Deploy a prebuilt Docker image](https://render.com/docs/deploying-an-image), [Deploy hooks](https://render.com/docs/deploy-hooks), [Deploy for free](https://render.com/docs/free)); Grafana Cloud ([Metrics Endpoint integration](https://grafana.com/docs/grafana-cloud/monitor-infrastructure/integrations/integration-reference/integration-metrics-endpoint/), [Usage limits](https://grafana.com/docs/grafana-cloud/cost-management-and-billing/understand-your-invoice/usage-limits/), [Pricing](https://grafana.com/pricing/), [Alerting migration API](https://grafana.com/docs/grafana-cloud/alerting-and-irm/alerting/alerting-rules/alerting-migration/migration-api/)); `promphp/prometheus_client_php` (README, adaptador `APCng`).

## Decisiones de /speckit-clarify

### D-01. Umbrales de la prueba de carga del PR
- **Decisión:** bloquean la integración la tasa de errores > 1 % (respuestas 5xx sobre el total), la latencia p95 > 1 000 ms y la memoria máxima > 512 MB. Las peticiones por segundo se muestran como informativas, sin umbral.
- **Justificación:** con unas 10 sesiones simultáneas, una página de Laravel en el runner responde en decenas de milisegundos: 1 000 ms solo se supera con una regresión grave (una consulta sin índice, un bucle N+1), no con el ruido de un runner compartido. El 1 % de errores aguanta un fallo aislado de arranque. La memoria se compara con el límite real de Render (512 MB), para saber en el PR si la versión cabe en producción. Las peticiones por segundo dependen del número de usuarios virtuales y del tiempo de espera de la prueba, no de la calidad del código.
- **Alternativas descartadas:** umbrales solo informativos (`prompt.md` pide recoger métricas, pero sin umbral una regresión pasaría sin que nadie la mire); p95 de 300 ms (falsos positivos por la variabilidad de los runners); umbral de peticiones por segundo (mide la prueba, no la aplicación).

### D-02. Umbrales y ventanas de las alertas de producción
- **Decisión:** alerta de errores si la tasa de 5xx de los últimos 10 minutos supera el 5 %; alerta de latencia si la p95 de los últimos 10 minutos supera los 3 s. Las dos exigen al menos 50 peticiones en esos 10 minutos y tienen que mantenerse durante 2 evaluaciones seguidas (`for: 2m`) antes de notificarse.
- **Justificación:** Render Free tiene 0,1 CPU. Un inicio de sesión (bcrypt con 12 rondas) tarda del orden de 2 s ahí, así que con 1 s habría alertas cada vez que alguien entra. El mínimo de 50 peticiones evita que dos errores de un único visitante disparen una alerta del 100 %. La ventana de 10 minutos es la "sostenida" de la spec. `for: 2m` absorbe una evaluación aislada sin retrasar el aviso 10 minutos más.
- **Alternativas descartadas:** los mismos umbrales que en el PR (alertas falsas por la CPU de Render); sin mínimo de tráfico (con un solo visitante, un error es el 50 %); `for: 10m` encima de la ventana de 10 minutos (aviso a los 20 minutos).

### D-03. La captura del panel en el comentario: enlace, no imagen
- **Decisión:** el comentario enlaza la captura del panel, subida como **artefacto** de la ejecución (la URL la devuelve la acción de subida), y enlaza la ejecución. No se incrusta la imagen.
- **Justificación:** GitHub no muestra en un comentario una imagen de un artefacto, porque necesita sesión y redirige. Incrustarla exigiría publicarla en un servicio externo, que la haría pública e indexable, o escribirla en una rama del repositorio desde el pipeline, que necesita permisos de escritura y no funciona en los PR desde un fork. `prompt.md` §7.5 admite "el enlace o captura".
- **Alternativas descartadas:** subirla a una rama `ci-capturas` (ensucia el repositorio y falla en los forks); publicar un *snapshot* de Grafana en snapshots.raintank.io (saca datos del proyecto a un servicio público).

### D-04. Canal de las alertas
- **Decisión:** correo electrónico, al punto de contacto por defecto de Grafana Cloud, que Manuel configura una vez con la dirección del equipo. La dirección no se guarda en el repositorio.
- **Justificación:** es el canal incluido en el plan gratuito y no necesita integraciones adicionales. La dirección es un dato personal y no aporta nada versionada.
- **Alternativas descartadas:** Slack o Discord (el equipo no los usa como canal del proyecto); provisionar el punto de contacto por API desde el pipeline (habría que guardar la dirección como secreto y sustituir el árbol de notificaciones entero).

### D-05. Ciclo de vida de los datos de demostración desplegados
- **Decisión:** en cada arranque con la demostración activada se crean los usuarios y proyectos de demostración que falten y se **reparan** los cuatro usuarios: quedan activos y con la contraseña de demostración. Lo hecho en los proyectos no se borra ni se deshace. Manuel entrega la contraseña al profesor por el canal de entrega del taller.
- **Justificación:** el profesor puede crear, avanzar o editar durante la evaluación sin perder su trabajo en el siguiente arranque. Pero si alguien cambia la contraseña de la PMO o desactiva un gerente (las pantallas de la 002 lo permiten), la demostración vuelve a quedar accesible sin tocar la base de datos.
- **Alternativas descartadas:** restablecer todo en cada arranque (Render Free se apaga cada 15 minutos sin tráfico y borraría el trabajo del profesor); no reparar nada (un cambio de contraseña dejaría la demostración inaccesible hasta que alguien entre en Atlas).

## Decisiones de /speckit-plan

### D-06. Cómo llegan las métricas de Render a Grafana Cloud (plan gratuito)
- **Decisión:** la integración **Metrics Endpoint** de Grafana Cloud lee directamente `https://<servicio>.onrender.com/metrics` cada **60 s**, con un *bearer token* (`METRICAS_TOKEN`) que la aplicación exige en producción (D-09). No hay ningún agente en Render.
- **Justificación:**
  - Es la única opción que no añade procesos al contenedor de Render (512 MB y 0,1 CPU) ni servicios de pago. La integración está incluida en Grafana Cloud Free, exige HTTPS público con autenticación (Render da HTTPS) y su intervalo por defecto es 1 minuto.
  - A 60 s, cada serie produce 1 punto por minuto: el uso facturable es igual al número de series activas, que se mantiene muy por debajo del límite de 10 000 (D-08).
  - **Efecto secundario aceptado:** la lectura de cada minuto es tráfico entrante y mantiene despierto el servicio de Render. El servicio no se apaga y el profesor no sufre arranques en frío de hasta un minuto. A cambio, el servicio consume unas 744 horas al mes, dentro de las **750 horas gratuitas por cuenta**, siempre que sea el **único servicio Free** de la cuenta de Render (riesgo en el plan).
- **Alternativas descartadas:**
  - Grafana Alloy dentro del contenedor (otro proceso de 100 MB o más en 512 MB, y supervisar dos procesos sin *sidecars*).
  - Un Prometheus en modo agente como servicio aparte de Render (otro servicio Free, que se dormiría y agotaría las 750 horas).
  - `remote_write` u OTLP desde PHP en cada petición (latencia añadida y librerías extra; el modelo petición-respuesta de PHP no tiene un hilo de fondo).
  - Pushgateway (sin servicio gratuito).
  - Dejar que el servicio se duerma (sin métricas ni alertas la mayor parte del tiempo).

### D-07. Registro de métricas en la aplicación: `promphp/prometheus_client_php` con APCu
- **Decisión:** se usa `promphp/prometheus_client_php` (MIT, el cliente de Prometheus de referencia en PHP) con el adaptador `APCng`, sobre la extensión `apcu`, en la imagen de producción, en la de desarrollo y en el entorno temporal. En la consola y en los tests (`apc.enable_cli` desactivado) se usa automáticamente el adaptador `InMemory`, y se puede forzar con `METRICAS_ALMACEN=memoria|apcu`. Toda la aplicación pasa por un servicio propio (`RegistroMetricas`) que define los nombres, las etiquetas y los *buckets*: nada más del código conoce la librería.
- **Justificación:**
  - FrankenPHP atiende todas las peticiones en **un único proceso** con varios hilos. APCu guarda los contadores en memoria compartida de ese proceso, así que el `/metrics` de cualquier hilo ve la suma de todos, sin Redis ni base de datos.
  - Escribir los contadores en MongoDB Atlas agotaría su límite de operaciones (`prompt.md` y Manuel lo prohíben para la carga) y Render Free no tiene un Redis incluido.
  - La librería ya resuelve el formato de texto, el escape de etiquetas y los histogramas.
  - Que el adaptador `APCng` funcione con los hilos de FrankenPHP **se comprueba en la fase B**: varias peticiones concurrentes deben verse sumadas en `/metrics` (tarea de verificación). Si fallara, el plan B es el adaptador `InMemory` con un único hilo de PHP (`FRANKENPHP_HILOS=1`), que a 0,1 CPU no pierde rendimiento.
- **Alternativas descartadas:**
  - Registro propio sobre `apcu_inc` (unas 150 líneas que reimplementan el formato de exposición, sin ventaja).
  - Las métricas de Caddy (`caddy_http_request_duration_seconds`): no conocen la ruta de Laravel, solo el *handler* `php`, y la spec pide latencia por ruta.
  - Redis en Render (servicio extra; Key Value Free tiene 25 MB y se duerme).

### D-08. Nombres, etiquetas y cardinalidad
- **Decisión:** prefijo `pmbok_`:
  - `pmbok_http_peticiones_total{ruta, metodo, clase}`: contador.
  - `pmbok_http_duracion_segundos{area}`: histograma con *buckets* 0,025 · 0,05 · 0,1 · 0,25 · 0,5 · 1 · 2,5 · 5 · 10 s.
  - `pmbok_memoria_residente_bytes`: gauge.
  - `pmbok_memoria_limite_bytes`: gauge.
  - `pmbok_info{version, commit, entorno}`: gauge que vale 1.

  `ruta` es el **nombre de la ruta** de Laravel (`proyectos.show`); si no lo tiene, su **patrón** (`proyectos/{proyecto}`); si no coincide ninguna, `sin_ruta`. `clase` es `2xx`, `3xx`, `4xx` o `5xx`. El histograma no lleva `clase` ni `metodo`, y en lugar de la ruta lleva el **área**: el primer segmento del nombre de la ruta (`planificacion.equipo.index` → `planificacion`) o de su patrón; `sin_ruta` si no coincide ninguna.
- **Justificación:** cada serie del histograma cuesta 12 (9 *buckets* + `+Inf` + `_sum` + `_count`). Con la ruta como etiqueta, el histograma crecía 12 series por pantalla nueva: con la spec 006 la aplicación ya tenía unas 150 rutas (la cifra prevista para el final de la 012) y el test de cardinalidad daba 2 434 series. **Actualización (fix de cardinalidad, autorizado por Manuel):** el histograma se etiqueta por **área**. Hay una por archivo de rutas (unas 20), así que queda en unas 20 × 12 = 240 series aunque sigan llegando pantallas. El contador conserva `ruta`, `metodo` y `clase` (4 series por ruta como máximo, y solo las observadas). Medido con la spec 006 (152 rutas, 16 áreas) y en el peor caso del contador (cuatro clases por ruta): **802 series** hoy (608 del contador, 192 del histograma y 2 *gauges*); con un margen de 150 rutas en 10 áreas nuevas, **1 522**, **por debajo de 2 000**. Por eso no hace falta agrupar también el contador ni subir el límite (FR-007), el 20 % del plan gratuito de 10 000, sin subir el límite. Las alertas y el p95 global usan `sum by (le)` y no cambian; el panel de las 10 más lentas pasa de rutas a áreas. Usar la dirección real (`/proyectos/65f…`) crearía una serie por proyecto y otra por cada intento de un escáner. El *bucket* de 10 s cubre el inicio de sesión en 0,1 CPU (D-02).
- **Alternativas descartadas:** subir el límite (no escala con las specs que faltan); quitar *buckets* (12 → 8 series por ruta seguiría creciendo con cada pantalla y perdería el tramo 1-2,5 s); etiqueta `uri` con la dirección real (cardinalidad sin límite); `clase` en el histograma (multiplica por 4 las series del histograma sin aportar nada a la p95 global); *buckets* por defecto de la librería (de 5 ms a 10 s, sin el tramo 1-2,5 s que importa en Render).

### D-09. Dirección `/metrics` y su protección
- **Decisión:** `GET /metrics`, ruta `observabilidad.metricas`, sin sesión ni cookies (se excluyen los *middleware* de sesión, CSRF y cookies del grupo `web`).
  - Si hay `METRICAS_TOKEN` configurado, exige `Authorization: Bearer <token>` (comparación en tiempo constante); sin el token o con uno incorrecto responde 401 con `WWW-Authenticate: Bearer` y sin datos.
  - Sin token configurado, responde 404 en `production` y está abierta en `local` y `testing`.
  - Respuesta: `text/plain; version=0.0.4`.
- **Justificación:** Grafana Cloud exige que la URL tenga autenticación Basic o Bearer, y el *bearer token* es el más simple. Fallar cerrado en producción evita publicar las medidas por un olvido de configuración. Sin sesión no se crea un archivo de sesión por cada lectura (una por minuto en producción y cada 5 s en el entorno temporal). En local, abrirla sin token permite verla en el navegador.
- **Alternativas descartadas:** Basic auth (dos secretos en lugar de uno); restringir por IP (Grafana Cloud no publica rangos fijos para esta integración); exponer las métricas en otro puerto (Render solo enruta un puerto por servicio).

### D-10. Medición de las peticiones: *middleware* global
- **Decisión:** el *middleware* `MedirPeticiones` (`app/Http/Middleware/Observabilidad/`) se añade a la pila **global** en `bootstrap/app.php`, así que también mide los 404 sin ruta. Mide con `hrtime()` alrededor de `$next($request)` y registra la ruta, el método, la clase y la duración. No mide `observabilidad.metricas` ni la salud `/up`. Cualquier excepción del registro se captura y se escribe en el log (nivel `warning`) sin tocar la respuesta (FR-006).
- **Justificación:** las excepciones de los controladores ya llegan convertidas en respuesta 500 al *middleware* global, porque el *pipeline* del router las renderiza, así que la clase 5xx se cuenta sin tratarlas aparte. Medir en el *middleware* global incluye la sesión y la autorización, que también son tiempo que percibe la persona.
- **Alternativas descartadas:** el evento `RequestHandled` (no mide los 404 de rutas inexistentes con la misma precisión y obliga a guardar el inicio aparte); `terminate()` (en FrankenPHP se ejecuta después de enviar la respuesta y mediría también el trabajo posterior).

### D-11. Memoria: memoria residente del proceso
- **Decisión:** `pmbok_memoria_residente_bytes` se lee en cada lectura de `/metrics` del campo `VmRSS` de `/proc/self/status`; si no está disponible (fuera de Linux), se usa `memory_get_usage(true)`. `pmbok_memoria_limite_bytes` sale de `APP_MEMORIA_LIMITE_MB`: 512 en Render y en el entorno temporal; si es 0, la serie no se publica. En el PR se informa el máximo durante la prueba (`max_over_time`).
- **Justificación:** con FrankenPHP, el proceso es el servidor entero, así que su memoria residente es la del contenedor, que es lo que Render limita a 512 MB. `memory_get_usage()` solo mide el *heap* de la petición en curso.
- **Alternativas descartadas:** cAdvisor en el entorno temporal (no existe en Render, así que el panel no sería el mismo); `memory_get_peak_usage()` por petición (no ve la memoria compartida ni la de los demás hilos).

### D-12. Entorno temporal del PR
- **Decisión:** un archivo de Compose propio, `docker/efimero/compose.yaml`, con:
  - `mongodb`: `mongo:8`, réplica `rs0` y el mismo *healthcheck* que en local.
  - `app`: la **imagen de producción** construida a partir del PR, con `APP_ENV=production`, `mem_limit: 512m`, una `APP_KEY`, un `METRICAS_TOKEN` y una `DEMO_CONTRASENA` generados en la ejecución.
  - `prometheus`, que lee cada 5 s y carga las reglas de alerta.
  - `grafana`, provisionada con el panel y con acceso anónimo de solo lectura.
  - `renderer`: `grafana-image-renderer`.
  - `k6` en el perfil `carga`.

  Todo corre dentro del job `calidad`, después de SonarQube y antes del comentario: el orden de `prompt.md` §7. Solo se ejecuta en los PR, cuando la instalación y los tests pasaron. Al hacer *push* a `main` no se mide, porque ya se midió en el PR y así el despliegue no se retrasa.
- **Justificación:**
  - Medir la imagen de producción, con su `php.ini` de producción, OPcache, cachés de configuración y límite de 512 MB, es medir lo que se va a desplegar.
  - Un archivo aparte no toca el `compose.yaml` de desarrollo, que monta el código y usa la imagen con las herramientas.
  - Mantenerlo en el mismo job evita pasar resultados entre jobs y mantiene un único comentario.
  - No necesita ningún secreto, así que también funciona en los PR desde un fork (caso límite de la spec).
  - No se limita la CPU (Render tiene 0,1): en el runner haría la prueba diez veces más lenta y ruidosa. La latencia de producción la vigilan las alertas (D-02).
- **Alternativas descartadas:**
  - Un job `monitoreo` con `needs: calidad` (habría que pasar los resultados de los pasos y regenerar el comentario en otro job).
  - Extender el `compose.yaml` de desarrollo con un *override* (habría que anular el volumen del código con `!reset`, que es frágil).
  - Desplegar un entorno temporal en Render por PR (las *preview environments* son de pago).

### D-13. Prueba de carga con k6
- **Decisión:** `docker/k6/carga.js`, con la imagen `grafana/k6` fijada. Tiene **60 s** de carga constante con 10 usuarios virtuales en tres escenarios, todos con 0,5-1 s de pausa entre peticiones:
  - `publico` (2): `GET /estado.json` y `GET /iniciar-sesion`.
  - `pmo` (4): inicia sesión una vez por usuario virtual como `pmo@pmbok.local` y recorre `/`, `/proyectos` y el detalle de un proyecto tomado del listado.
  - `gerente` (4): lo mismo con `gerente1@pmbok.local`.

  El inicio de sesión toma el `_token` del formulario. k6 solo verifica que el guion funciona: comprobaciones (`checks`) de que cada pantalla con sesión no redirige al inicio de sesión y contiene el nombre de la persona, con el umbral `checks > 0.95`. Si no se cumple, la prueba "no pudo ejecutarse correctamente". Las métricas de la spec salen de Prometheus (D-14), no de k6.
- **Justificación:** cubre las rutas que pide FR-010 con sesión real de los dos roles. 10 usuarios virtuales con pausas dan unas 10-15 peticiones por segundo, suficientes para una p95 estable sin saturar el runner. Las comprobaciones evitan un falso verde: si el inicio de sesión se rompiera, todas las peticiones devolverían la pantalla de inicio de sesión con un 200.
- **Alternativas descartadas:** JMeter o Locust (más pesados; k6 es el de Grafana y se integra con el resto); medir con las cifras de k6 (`prompt.md` pide las métricas de Prometheus); una prueba de 5 minutos (se come el presupuesto de 15).

### D-14. Consulta de las métricas del PR: comando `observabilidad:metricas-pr`
- **Decisión:** un comando de Artisan del área `Observabilidad` pide a la API de Prometheus (`/api/v1/query`, consultas instantáneas al final de la prueba con una ventana igual a su duración más 10 s) estas métricas:
  - p95: `histogram_quantile(0.95, sum by (le) (increase(pmbok_http_duracion_segundos_bucket[V])))`.
  - Errores: `5xx / total` con `increase`, con `or vector(0)` en el numerador.
  - Peticiones por segundo: `total / V`.
  - Memoria: `max_over_time(pmbok_memoria_residente_bytes[V])`.
  - Total de peticiones.

  Compara con los umbrales de `config/observabilidad.php` y escribe `build/monitoreo/metricas.json` (contrato en [contracts/comandos.md](contracts/comandos.md)). Sale con 1 si falta alguna métrica o se supera algún umbral, con 2 si no puede escribir la salida y con 0 si todo está bien. Prometheus se consulta con el cliente HTTP de Laravel, que en los tests se sustituye con `Http::fake`.
- **Justificación:** las consultas y la evaluación de umbrales son lógica, así que van en un Service probado con Pest, cuentan para la cobertura y SonarQube las analiza. Un *script* de shell con `curl` y `jq` no tendría tests. El comando corre en el runner, que ya tiene PHP en el job `calidad`.
- **Alternativas descartadas:** `promtool query` (sin evaluación de umbrales ni JSON de salida); hacerlo dentro de k6 (no consulta Prometheus).

### D-15. Captura del panel: `grafana-image-renderer`
- **Decisión:** el *plugin* de renderizado oficial, como servicio `renderer` del entorno temporal. El pipeline pide `GET /render/d/pmbok-aplicacion?from=…&to=…&width=1600&height=1200&kiosk=1&tz=America/Guayaquil` y guarda el PNG. La captura, `metricas.json`, el resumen de k6 y, si algo falla, los registros de los contenedores se suben como el artefacto `monitoreo-pr-<n>`, con 14 días de retención. Si la captura falla, las métricas se publican igual y el comentario dice "captura no disponible" (caso límite).
- **Justificación:** es el mecanismo de exportación de imágenes de Grafana. Espera a que los paneles terminen sus consultas, algo que una captura con un navegador sin interfaz no garantiza.
- **Alternativas descartadas:** Chrome sin interfaz del runner con `--virtual-time-budget` (capturas en blanco si Grafana tarda); exportar solo el JSON del panel (no es una captura).

### D-16. Comentario del PR ampliado
- **Decisión:** `calidad:resumen-pr` recibe nuevas opciones: `--monitoreo=build/monitoreo/metricas.json`, `--paso-reglas`, `--paso-monitoreo`, `--enlace-captura` y `--enlace-ejecucion`. La tabla de pasos gana dos filas: "Reglas de alerta (promtool)" y "Monitoreo (Prometheus y Grafana)". Debajo se añade la sección "Monitoreo del entorno temporal", con una tabla de Métrica, Valor, Umbral y Resultado y los enlaces. El paso `issues` y el resto quedan igual. Lee el JSON un `LectorMonitoreo` nuevo en `app/Services/Calidad/`.
- **Justificación:** es el comentario único que ya existe (marcador `<!-- pmbok-ci-resumen -->`). Extender el mismo comando mantiene el formato y los tests de la 001.
- **Alternativas descartadas:** un segundo comentario solo para el monitoreo (dos comentarios que leer; `prompt.md` §7.5 habla de "el comentario").

### D-17. Panel como código
- **Decisión:** un único panel, `docker/grafana/paneles/pmbok-aplicacion.json` (uid `pmbok-aplicacion`), con la variable de origen de datos `${datasource}` de tipo Prometheus, para que el mismo JSON funcione en local, en el PR y en Grafana Cloud.
  - Fila 1, indicadores: p95, tasa de errores, peticiones por segundo y memoria frente al límite.
  - Fila 2, series en el tiempo: p95 global y por área (las 10 áreas más lentas), errores por clase, peticiones por segundo por clase y memoria con su límite.

  En local y en el PR se carga por *provisioning* (`docker/grafana/provisioning/`). En Grafana Cloud lo sube el despliegue con la API de *dashboards* (D-18), y también se puede importar a mano desde la interfaz.
- **Justificación:** FR-024 pide el mismo panel en los tres sitios. Con la variable de origen de datos no hay UID escritos a mano. Un test de Pest comprueba que el JSON es válido, que todas las métricas que usa existen en `RegistroMetricas` y que no hay UID de origen de datos fijos.
- **Alternativas descartadas:** Terraform o Grafonnet (otra herramienta y otro lenguaje para un solo panel); un panel distinto para producción (las métricas divergirían).

### D-18. Alertas como código
- **Decisión:** las reglas viven en **formato Prometheus** en `docker/prometheus/alertas.yml`, en el grupo `pmbok-produccion`, con `PmbokTasaErroresAlta` y `PmbokLatenciaP95Alta` (D-02).
  - **Tests:** `docker/prometheus/alertas.test.yml` se ejecuta con `promtool test rules`, en un paso nuevo del job `calidad` y en local con un comando documentado. Los casos son: por encima del umbral (se dispara), por debajo (no), sin tráfico (no) y con poco tráfico (no). Cubre FR-026 y SC-004.
  - **Local y PR:** las evalúa Prometheus (`rule_files`) y Grafana las muestra como reglas del origen de datos.
  - **Grafana Cloud:** el despliegue sube el mismo grupo con la API de conversión de Grafana (`POST /api/convert/prometheus/config/v1/rules/PMBOK`, cuerpo YAML, cabecera `X-Grafana-Alerting-Datasource-UID`). Las convierte en reglas gestionadas por Grafana, que se notifican por la política por defecto (D-04).
- **Justificación:** una sola fuente, probada automáticamente, en el formato estándar. La API de conversión está documentada para Grafana Cloud. Las reglas gestionadas por Grafana usan el mismo token de cuenta de servicio que el panel, así que bastan dos secretos (`GRAFANA_CLOUD_URL` y `GRAFANA_CLOUD_TOKEN`). Las reglas convertidas conservan la semántica de Prometheus: sin datos no hay alerta. **Se verifica en la fase B** que el estado "sin datos" de las reglas importadas no notifica (tarea de verificación).
- **Alternativas descartadas:**
  - Reglas gestionadas por Grafana escritas a mano en su formato (no se pueden probar con `promtool`).
  - Reglas en el *ruler* de Mimir de Grafana Cloud (`mimirtool`): son otros tres secretos (URL, usuario y token con `rules:write`) y otro Alertmanager que configurar.
  - Crear las alertas a mano en la interfaz (no es "como código").

### D-19. Imagen de producción
- **Decisión:** `docker/produccion/Dockerfile`, en varias etapas:
  1. `base`: `dunglas/frankenphp:1-php8.4` con `mongodb`, `intl`, `zip`, `pcntl`, `apcu` y `opcache`.
  2. `dependencias`: Composer `install --no-dev --optimize-autoloader --classmap-authoritative`.
  3. `assets`: `node:26-slim` con `npm ci` y `npm run build`.
  4. `final`: desde `base`, copia **carpetas explícitas** (`app`, `bootstrap`, `config`, `database`, `lang`, `public`, `resources`, `routes`, `artisan`, `composer.json`, `VERSION`), `vendor/` y `public/build/`. Usa `php.ini-production` con OPcache (`validate_timestamps=0`), sin Composer, Node, pcov, git ni herramientas de desarrollo, con usuario **no root** (`app`, UID 10001) y `ARG APP_COMMIT` → `ENV APP_COMMIT`.

  También fija en `ENV` los valores no secretos de producción: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `MAIL_MAILER=log`, `DB_TIMEOUT_MS=10000`, `APP_MEMORIA_LIMITE_MB=512` y `FRANKENPHP_HILOS=4`. Se construye con `docker/build-push-action` y caché `type=gha`.
- **Justificación:** FR-016 pide la imagen "sin herramientas de desarrollo". Copiar carpetas explícitas en lugar de `COPY . .` evita meter `tests/`, `specs/` o un `.env` por descuido. El usuario no root reduce el impacto de una vulnerabilidad. Fijar los valores no secretos en la imagen reduce lo que hay que configurar a mano en Render a los secretos y la URL (D-26). La caché de GitHub Actions mantiene el tiempo del pipeline (D-29).
- **Alternativas descartadas:** reutilizar `docker/app/Dockerfile` con `--target` (es la imagen de desarrollo con Composer, Node y pcov, y montaría el código); que Render construya la imagen desde el repositorio (con 0,1 CPU tardaría mucho; no sería la imagen medida en el PR ni quedaría en el registro).

### D-20. Arranque en producción
- **Decisión:** `docker/produccion/entrypoint.sh`:
  1. Comprueba que existen `APP_KEY` y `DB_URI` o `DB_HOST`; si falta alguno, sale con un mensaje claro.
  2. Fija `SERVER_NAME=":${PORT:-8000}"`, porque Render da `PORT`.
  3. Ejecuta `config:cache`, `route:cache`, `view:cache` y `event:cache`.
  4. Ejecuta `migrate --force`; un fallo detiene el arranque.
  5. Ejecuta `despliegue:demostracion`, que no hace nada si la demostración no está activada y nunca impide el arranque.
  6. Arranca `frankenphp run`.

  El `Caddyfile` de producción fija `num_threads {$FRANKENPHP_HILOS}` y sirve HTTP. El TLS lo pone Render. La comprobación de salud de Render apunta a `/up`.
- **Justificación:** Render Free no ofrece *pre-deploy command* ni *shell*, así que las migraciones (que en este proyecto solo crean índices y siembran el catálogo, de forma idempotente) tienen que ejecutarse al arrancar (FR-022). Las cachés se generan al arrancar porque dependen de las variables de entorno de Render. Fijar los hilos evita que FrankenPHP cree 2 por cada núcleo del host y se pase de 512 MB.
- **Alternativas descartadas:** migrar desde GitHub Actions contra Atlas (habría que abrir Atlas al runner y guardar la cadena de conexión también en GitHub); generar `config:cache` en el *build* (se quedaría con las variables del *build*).

### D-21. Registro y despliegue: GHCR y Render con imagen
- **Decisión:**
  - La imagen se publica en `ghcr.io/magomez36/pmbok-gestor-proyectos`, con las etiquetas `<sha>` y, solo desde `main`, `latest`. Lleva las etiquetas OCI `org.opencontainers.image.source`, `revision` y `version`.
  - El paquete se hace **público** una vez, a mano: el repositorio ya es público y la imagen no tiene secretos. Así Render la descarga sin credenciales.
  - El servicio de Render es de tipo **Existing Image**, plan Free.
  - El despliegue llama a su *deploy hook* (secreto `RENDER_DEPLOY_HOOK`) con `imgURL=ghcr.io/…:<sha>` codificado, para que Render ejecute exactamente esa imagen (FR-018).
- **Justificación:** según la documentación de Render, los servicios de imagen no se redespliegan solos cuando la etiqueta se mueve. El *deploy hook* con `imgURL` despliega un *digest* o etiqueta concretos, siempre que el resto de la URL coincida con la del servicio. Un único secreto, sin la API de Render ni su clave.
- **Alternativas descartadas:** API de Render con `RENDER_API_KEY` (da acceso a toda la cuenta); paquete privado con credencial de registro en Render (un token personal de GitHub que caduca); Docker Hub (otra cuenta).

### D-22. Prueba de humo y commit en la página de estado
- **Decisión:**
  - `/estado.json` y `/estado` incluyen el campo `commit`: `config('app.commit')`, que viene de `APP_COMMIT` y es `null` si no se conoce. La página lo muestra abreviado a 7 caracteres.
  - La prueba de humo consulta `${PRODUCCION_URL}/estado.json` cada 10 s durante 10 minutos como máximo (FR-019). Pasa con un 200, `estado = "operativo"` y `commit = ${{ github.sha }}`.
  - Tolera el arranque de Render: respuestas 502 o 503 y el commit anterior mientras cambia la versión.
- **Justificación:** comprobar el commit distingue "la versión nueva responde" de "la anterior sigue respondiendo". El estado ya informa de la base de datos (spec 001), así que la prueba cubre también la conexión con Atlas. Es un cambio aditivo al contrato de la 001, de Manuel.
- **Alternativas descartadas:** consultar el estado del despliegue con la API de Render (D-21); `/up` (no comprueba la base de datos ni la versión).

### D-23. Dónde vive el despliegue: jobs de `ci.yml`
- **Decisión:**
  - Tres jobs nuevos en `.github/workflows/ci.yml`, solo en `push` a `main`:
    - `imagen` (`needs: calidad`, `packages: write`): construye y publica la imagen.
    - `desplegar` (`needs: imagen`, entorno de GitHub `produccion`): llama al *deploy hook* y ejecuta la prueba de humo.
    - `grafana-cloud` (`needs: desplegar`): sube el panel y las reglas (D-17, D-18) si existen los secretos.
  - La concurrencia del *workflow* pasa a `cancel-in-progress: ${{ github.event_name == 'pull_request' }}`: en `main`, una ejecución nueva espera a la anterior en lugar de cancelarla a medio despliegue. Los jobs de despliegue tienen además el grupo `despliegue-produccion` sin cancelación (FR-021).
  - **Verificación antes del merge:** durante la fase B se añade de forma temporal la rama `feature/spec-011-observabilidad` al disparador `push`. Con eso se publica la imagen, se crea el servicio de Render y se ejecutan el despliegue, la prueba de humo y la sincronización con Grafana Cloud. El disparador se retira antes de pedir revisión, así que el PR integra un despliegue ya probado.
- **Justificación:** `needs: calidad` garantiza que solo se despliega lo que pasó el pipeline de calidad en la misma ejecución (FR-016). Un *workflow* aparte con `workflow_run` solo se activa desde la rama por defecto, así que no se podría probar antes del merge. Eso dejaría marcas de no verificado en el PR, que la constitución (principio X) no deja integrar.
- **Alternativas descartadas:** `workflow_run` (no se puede verificar antes del merge); desplegar en cada PR (Render Free no tiene entornos por PR y la base de datos de producción es una sola).

### D-24. MongoDB Atlas
- **Decisión:**
  - `config/database.php` admite `DB_URI`: el campo `dsn` de `laravel-mongodb`, que, si existe, tiene prioridad sobre `host` y `port`. Con ella se usa la cadena `mongodb+srv://` de Atlas. La base es `pmbok` (`DB_DATABASE`).
  - En Atlas, un usuario de base de datos propio con el rol `readWrite` solo sobre `pmbok` y una contraseña generada de 24 caracteres o más.
  - Acceso de red `0.0.0.0/0`, porque Render Free no tiene IP de salida fija.
  - El clúster va en la misma región de AWS que el servicio de Render (por ejemplo, Oregón y `us-west-2`, o Virginia y `us-east-1`).
- **Justificación:** el clúster gratuito admite transacciones, que las specs 002 y 003 necesitan (es una réplica de tres nodos). Sin IP fija, la protección es la credencial y TLS, que Atlas exige siempre. Con el mínimo privilegio, una filtración no da acceso al resto del proyecto de Atlas. La misma región reduce la latencia de cada consulta (Render ↔ Atlas).
- **Alternativas descartadas:** el usuario administrador del proyecto de Atlas (privilegio excesivo); IP de salida fija (es de pago en Render).

### D-25. Datos de demostración en el entorno desplegado
- **Decisión:**
  - Un comando nuevo, `despliegue:demostracion` (área nueva `Despliegue`), con su servicio `DemostracionDesplegada`.
  - Solo actúa si `DEMO_HABILITADA=true` y `DEMO_CONTRASENA` tiene 12 caracteres o más y no es la contraseña pública de local (`Pmbok2026!`). Si no se cumple, escribe en el log por qué y termina con 0 sin crear nada (FR-031).
  - Reutiliza **sin modificarlos** los contratos públicos: `UsuariosDePruebaSeeder::USUARIOS` (correos, nombres y roles), `ProyectosDemostracionSeeder::proyectos()` y `ConstructorDemostracion`.
  - Crea los usuarios y proyectos que falten, cada proyecto en su transacción. Repara los usuarios desactivados o con otra contraseña (D-05) con las acciones de auditoría `acceso.usuario.creado`, `acceso.usuario.reactivado` y la nueva `despliegue.demostracion.contrasena_restablecida`, con `origen = "demostración desplegada"`.
  - Lo ejecuta el *entrypoint* de producción, y también el entorno temporal del PR con una contraseña aleatoria.
  - Los *seeders* de la 002 y la 003 siguen negándose a ejecutarse en `production` (FR-033).
- **Justificación:**
  - La contraseña de producción es un secreto de Render que Manuel entrega al profesor, así que la contraseña pública del README no abre la aplicación desplegada (SC-006).
  - Reutilizar los contratos da los mismos datos que en local sin tocar `database/seeders/` (contrato de la 003: su cambio exigiría un PR propio, ADR 0001).
  - Render Free no tiene *shell* ni *jobs* puntuales, así que la siembra tiene que ir en el arranque y ser idempotente.
  - El entorno temporal ejecuta el mismo camino que producción.
- **Alternativas descartadas:**
  - `APP_ENV=local` o `staging` en Render (activaría la contraseña pública o depuración).
  - Ampliar `ENTORNOS_PERMITIDOS` de los *seeders* (cambio de contrato y contraseña pública en producción).
  - Sembrar desde GitHub Actions contra Atlas (D-20).
  - Que el profesor cree sus usuarios (necesita un Superadmin inicial de todas formas).

### D-26. Secretos y variables: dónde vive cada uno
- **Decisión:** ningún secreto en el repositorio (FR-023).
  - **Render**, variables del servicio: `APP_KEY` (generada en local con `php artisan key:generate --show`), `APP_URL`, `DB_URI`, `METRICAS_TOKEN`, `DEMO_HABILITADA=true`, `DEMO_CONTRASENA` y `SESSION_SECURE_COOKIE=true`.
  - **GitHub**:
    - Secretos del entorno `produccion`: `RENDER_DEPLOY_HOOK`, `GRAFANA_CLOUD_URL` y `GRAFANA_CLOUD_TOKEN`.
    - Variable del repositorio: `PRODUCCION_URL`.
    - Variable opcional: `GRAFANA_CLOUD_DATASOURCE_UID`, si la detección automática del origen de datos Prometheus del *stack* no lo encuentra.
  - **Grafana Cloud** (integración Metrics Endpoint): `METRICAS_TOKEN` como *bearer token*.
  - **En la ejecución**: el entorno temporal genera sus propios `APP_KEY`, `METRICAS_TOKEN` y `DEMO_CONTRASENA` con `openssl rand` y los oculta del log con `::add-mask::`.
- **Justificación:** el entorno `produccion` de GitHub limita los secretos de despliegue a los jobs que lo declaran, y solo se ejecutan desde `main`, o desde la rama durante la verificación de D-23. Los PR desde un fork no reciben secretos y no los necesitan (D-12). `GRAFANA_CLOUD_TOKEN` es de una cuenta de servicio con rol Editor, no de una persona. `.env.example` documenta las variables nuevas sin valores.
- **Alternativas descartadas:** secretos a nivel de repositorio (los ve cualquier job); un archivo `render.yaml` con los valores (los versionaría).

### D-27. HTTPS detrás del proxy de Render
- **Decisión:** en `bootstrap/app.php`, `trustProxies(at: '*')` solo con `X-Forwarded-For` y `X-Forwarded-Proto`. El host sale de la cabecera `Host` que pone Render, así que un `X-Forwarded-Host` o `X-Forwarded-Port` enviado por el cliente no cambia los enlaces absolutos (corrección de la revisión: evita envenenar el enlace de recuperación de contraseña el día que haya correo). En Render, `SESSION_SECURE_COOKIE=true`.
- **Justificación:** Render termina TLS y reenvía por HTTP. Sin confiar en el proxy, Laravel generaría enlaces `http://` y redirecciones incorrectas. Confiar en cualquier origen es seguro porque el contenedor solo es accesible a través del proxy de Render. Las cookies seguras no se activan en la imagen, porque el entorno temporal sirve HTTP y la prueba de carga perdería la sesión.
- **Alternativas descartadas:** listar las IP del proxy de Render (no son públicas ni fijas).

### D-28. Monitoreo en local
- **Decisión:**
  - `compose.yaml` añade `prometheus` y `grafana` en el perfil **`monitoreo`**, con los mismos archivos de configuración, panel y reglas que el entorno temporal. Se levanta con `docker compose --profile monitoreo up -d`; Grafana queda en `http://localhost:3000`, con acceso anónimo de lectura y usuario `admin` solo en local.
  - La imagen de desarrollo (`docker/app/Dockerfile`) añade la extensión `apcu`.
  - Prometheus lee el `/metrics` de desarrollo, que está abierto en local (D-09).
- **Justificación:** cubre `prompt.md` §6 y R-6.6 sin cargar el arranque diario: sin el perfil, todo arranca como hasta ahora (escenario 3 de la historia 6). Es el mismo patrón que SonarQube en el perfil `calidad`.
- **Alternativas descartadas:** servicios siempre activos (más memoria para todos); un archivo de Compose aparte (dos comandos distintos para el mismo entorno).

### D-29. Tiempo del pipeline (< 15 min)
- **Decisión:** se presupuesta así, sobre los 4-5 minutos actuales del job `calidad`:
  - Construir la imagen con caché `gha`: 1-3 min.
  - Descargar las imágenes de Mongo, Prometheus, Grafana, el *renderer* y k6: unos 40 s.
  - Arrancar, migrar y sembrar: unos 40 s.
  - Prueba de carga: 60 s.
  - Última lectura de Prometheus, consultas, captura y artefacto: unos 30 s.
  - *promtool*: unos 10 s.

  En total, unos **9-11 minutos**. Cada paso de monitoreo tiene `timeout-minutes` y el job pasa de 20 a 25 minutos como red de seguridad. Se mide en el PR (SC-002).
- **Justificación:** queda margen frente a 15 minutos sin paralelizar, que exigiría pasar resultados entre jobs (D-12).
- **Alternativas descartadas:** construir la imagen en un job paralelo y pasarla como artefacto (`docker save` de unos 250 MB: subirla y bajarla cuesta lo que se ahorra).

### D-30. Propiedad de archivos
- **Decisión:**
  - La fila de la 011 en `AGENTS.md` se amplía con:
    - El área `Despliegue` (`app/Console/Commands/Despliegue/`, `app/Services/Despliegue/`, `tests/Feature/Despliegue/` y `tests/Unit/Despliegue/`).
    - `app/Http/Middleware/Observabilidad/` y `app/Console/Commands/Observabilidad/`.
    - `config/observabilidad.php` y `config/despliegue.php`.
    - `docker/produccion/`, `docker/efimero/` y `docker/k6/`.
    - `tests/Fixtures/Observabilidad/` y `docs/despliegue.md`.
  - Archivos compartidos que se tocan, todos de Manuel:
    - De la 001: `.github/workflows/ci.yml`, `docker/app/Dockerfile` (APCu), `.dockerignore`, `config/database.php` (`dsn`), `config/app.php` (`commit`), `composer.json` y `composer.lock`, `.env.example`, `README.md` y `CLAUDE.md`.
    - El área `Estado` (`commit`) y el área `Calidad` (comentario del PR).
    - `routes/web/observabilidad.php` (lo carga `routes/web.php` sin editarlo).
    - `compose.yaml` y `bootstrap/app.php`, que ya estaban en su columna.
- **Justificación:** la regla de `AGENTS.md` es que, si una spec necesita un área o un archivo que no encaja en la tabla, se añade en su PR. Todos los archivos ajenos son del mismo responsable y se declaran en el PR.
- **Alternativas descartadas:** meter el despliegue en el área `Observabilidad` (mezcla responsabilidades; la siembra de demostración no es observabilidad).

### D-31. Dependencias y versiones nuevas
- **Decisión:**
  - Composer (producción): `promphp/prometheus_client_php` ^2 (D-07).
  - Extensión PHP: `apcu`.
  - Imágenes de contenedor con **etiqueta exacta** (no `latest`), elegidas en la implementación entre las estables publicadas en ese momento: `prom/prometheus` (v3), `grafana/grafana` (12 o 13, la estable), `grafana/grafana-image-renderer` y `grafana/k6`.
  - Acciones de GitHub nuevas: `docker/setup-buildx-action`, `docker/login-action`, `docker/build-push-action`, `docker/metadata-action` (si hace falta) y `actions/upload-artifact`. Las de terceros se fijan por SHA con la versión en comentario, igual que en la 001.
  - Sin dependencias de npm.
  - **Versiones fijadas en la implementación (T002, 2026-12-07)**, comprobadas en Docker Hub y en la API de GitHub:
    - Imágenes: `prom/prometheus:v3.16.0`, `grafana/grafana:13.3.2`, `grafana/grafana-image-renderer:v5.12.12`, `grafana/k6:2.4.0` y `zricethezav/gitleaks:v8.30.1` (búsqueda de secretos en local, T070).
    - Acciones de terceros:
      - `docker/setup-buildx-action` v4.4.1 (`f87e5991a6d7451dcb8d9637bfbc97413f497069`)
      - `docker/login-action` v4.8.0 (`8aa5831fb8d48d8f76594c7ddde61ae58019f550`)
      - `docker/build-push-action` v7.4.0 (`c3c9e263c25d99ce0380d002d59b67737d91b0dc`)
    - `actions/upload-artifact@v7` va por etiqueta, como las demás acciones oficiales del *workflow*.
    - No hace falta `docker/metadata-action`: las etiquetas se escriben directamente.
- **Justificación:** el principio VII exige justificar cada dependencia; las versiones exactas hacen reproducible el entorno temporal; fijar por SHA protege un job con permisos de escritura en el PR y en el registro.
- **Alternativas descartadas:** etiquetas flotantes (`latest`), porque un cambio de Grafana podría romper el panel o la captura sin cambiar el código.

### D-32. Correo en producción
- **Decisión:** `MAIL_MAILER=log` en la imagen de producción. La recuperación de contraseña escribe el enlace en el log de Render y no envía correos.
- **Justificación:** no hay un servicio de correo gratuito en el alcance de la spec. La demostración no lo necesita, porque los usuarios se reparan al arrancar (D-05). Se documenta como limitación en `docs/despliegue.md`. **Manuel la aceptó** como limitación conocida de esta entrega en el punto de control 1.
- **Alternativas descartadas:** un SMTP gratuito (otra cuenta y otro secreto para una función que el profesor no necesita evaluar).

### D-33. Qué se verifica y cómo
- **Decisión:**
  - **Pest:** registro de métricas, *middleware* (incluidos los 404 y el fallo del almacén), controlador de `/metrics` (los tres casos de token), consulta de Prometheus con `Http::fake` (umbrales, métricas que faltan, Prometheus caído), comentario del PR, comando de demostración (activación, contraseña corta o pública, idempotencia, reparación y auditoría), `commit` en el estado y coherencia del panel y las reglas con las métricas.
  - **promtool:** las reglas de alerta.
  - **El propio PR:** el entorno temporal, la prueba de carga, la captura y el tiempo del pipeline.
  - **Fase B, a mano:** APCu con varios hilos (D-07), sobrecarga de menos de 5 ms (SC-009, con 1 000 peticiones medidas con y sin el *middleware* en el entorno temporal), despliegue en Render con la prueba de humo, lectura desde Grafana Cloud, el panel en Cloud, las reglas importadas sin notificar en "sin datos", una alerta disparada de verdad (umbral temporal bajado en una copia de la regla en Cloud y restaurado después) y el acceso con los usuarios de demostración.
- **Resultados de la fase B:**
  - **Imagen de producción (T040, 2026-12-07):** 1,07 GB.
    - Usuario `app` (UID 10001); sin Composer, Node, npm, git ni pcov; con `apcu`, `mongodb` y OPcache; sin `tests/` ni `.env`.
    - Con la MongoDB de compose y `APP_ENV=production` arranca, migra y genera las cachés `config`, `route`, `view` y `event` sin errores.
    - `/up` responde 200, `/estado.json` muestra el commit y `/metrics` sin token responde 401.
    - Sin el comando de demostración, el arranque solo deja un aviso y sigue (D-20).
  - **APCu con varios hilos (T023, 2026-12-07):** en la imagen de producción (4 hilos, límite de 512 MB):
    - 1 500 peticiones a `/estado.json` con 25 simultáneas y 500 a `/up` con 50 simultáneas, sin reinicios.
    - `/metrics` contó exactamente 1 501 (1 500 de la carga y 1 anterior) y no contó `/up`.
    - Memoria del contenedor: 64 MiB.
    - El plan B (un hilo) no hace falta.
  - **Entorno temporal en local (T045, 2026-12-07):**
    - Arranque con `up --wait`: 37 s (imagen ya construida; construirla sin caché tarda 1 min 48 s).
    - k6: 64 s, 787 peticiones, 99,2 % de comprobaciones.
    - `metricas.json` en estado `correcto`: p95 de 58,3 ms, 0,4 % de errores, 11,2 peticiones por segundo y 137,8 MB de memoria máxima.
    - Captura PNG de 1600 × 1200 en 9 s, con datos.
    - `/metrics` responde 401 sin token y 200 con él; el objetivo de Prometheus está `up`.
    - Cambios necesarios respecto al plan:
      - Prometheus monta la configuración en `/etc/prometheus/config`, porque Docker no puede montar el token dentro de un directorio de solo lectura ya montado.
      - Grafana 13 exige un `RENDERER_TOKEN` propio, generado como los demás secretos de un solo uso.
      - k6 necesita `noCookiesReset: true` para conservar la sesión entre iteraciones.
      - La captura usa `kiosk=1` y termina en `hasta` para que los indicadores muestren la carga.
      - Los puertos del host se pueden cambiar (`EFIMERO_PUERTO_*`) para convivir con el entorno de desarrollo.
  - **Sobrecarga del *middleware* (T047, SC-009):**
    - Imagen de producción frente a una variante sin `MedirPeticiones` (no integrada), con 1 000 peticiones secuenciales a `/estado.json` tras 100 de calentamiento, en dos rondas.
    - Media con medición: 10,68 y 10,74 ms. Sin medición: 10,40 y 10,55 ms. Diferencia: 0,2-0,3 ms, menos de 5 ms.
  - **Reglas y sincronización (T055-T059, 2026-12-07):**
    - `promtool test rules` (Prometheus v3.16.0) supera los seis casos.
    - `sincronizar-cloud.sh`, ejecutado dos veces contra un Grafana 13.3.2 local con una cuenta de servicio Editor, crea la carpeta, el panel y las dos reglas, y la segunda ejecución no duplica nada.
    - La API de conversión usa `X-Grafana-Alerting-Folder-UID` como carpeta **padre** y el espacio de nombres de la ruta como subcarpeta, así que las reglas van a "PMBOK / Alertas".
    - Las reglas importadas quedan con "sin datos" y "error" en OK, así que no notifican sin tráfico.
    - Falta comprobarlo en Grafana Cloud (T061).
  - **Monitoreo local (T063, 2026-12-07):** con `docker compose --profile monitoreo up -d`:
    - Las peticiones aparecen en Prometheus a los 3 s; las 5 direcciones inexistentes cuentan en una sola serie `sin_ruta`.
    - Las dos reglas están cargadas y el panel `pmbok-aplicacion` existe en el Grafana local.
    - Sin el perfil, `docker compose up -d` solo levanta `app`, `mongodb` y `mailpit`.
  - **Primera ejecución en la rama (T051, 2026-12-07, run 47732693996):**
    - `calidad` en verde, con `promtool` en verde y SonarQube omitido fuera de PR y de `main`.
    - `imagen` publicó `ghcr.io/magomez36/pmbok-gestor-proyectos:285d730f7bcad5438972920f50ba52f30f0fd86e` con `org.opencontainers.image.source`.
    - `desplegar` se detuvo en la comprobación de configuración ("Falta el secreto RENDER_DEPLOY_HOOK"), como se esperaba antes de los pasos manuales 5 a 7, y `grafana-cloud` no se ejecutó.
  - **Accesibilidad de `/estado` con la fila "Commit" (T068, 2026-12-07):**
    - Herramientas: axe-core 4 (el motor de axe DevTools, reglas WCAG 2.0/2.1/2.2 A y AA y *best-practice*) y Playwright 1.58 (Chromium).
    - Combinaciones: 1440 y 768 px, modo claro y oscuro, con y sin movimiento reducido (8 en total).
    - Resultado: 0 infracciones en las 8 y la fila "Commit" presente.
    - Recorrido con Tab: "Saltar al contenido", el botón de tema ("Activar modo oscuro" o "claro") y la tabla con desplazamiento. Los 3 tienen el foco visible.
  - **Revisión con `revisor-spec` (2026-12-07):** sin bloqueantes nuevos; corregido lo siguiente (T072):
    - k6 reparte el escenario `gerente` entre los tres gerentes y escalona 1,5 s el primer inicio de sesión de cada usuario virtual, para no provocar el `WriteConflict` de la 002 en todos los PR de la Ola 2.
    - El comentario del PR dice qué paso del monitoreo falló (opción `--motivo-monitoreo`).
    - `MedirPeticiones` resuelve el registro dentro del `try`: un almacén que no se puede crear ya no rompe las peticiones (FR-006).
    - `trustProxies` solo con `X-Forwarded-For` y `X-Forwarded-Proto` (D-27).
    - Prueba de humo con un límite real de 600 s; artefacto con `overwrite` y `continue-on-error`; `curl --max-time` en la sincronización; etiqueta OCI `version`.
    - Spec, contratos, quickstart, README y guía alineados con el código (FR-001 con D-08, FR-025 con D-02, captura de 1200 px, orden de la marca de no verificado, entorno `produccion` con la rama durante la verificación).
  - **Entorno temporal tras el merge con `main` (T075, 2026-12-08):** tres vueltas en local con la imagen de producción del código fusionado.
    - Arranque en 28 s y unos 110 s en total.
    - p95 de 41 ms, **0 % de errores 5xx** (antes, 0,4 %), unos 800 peticiones, 11 por segundo y 135 MB de memoria máxima.
    - Captura de unos 228 KB y `/metrics` sin token → 401.
    - Comprobaciones de k6 al 100 % en una vuelta y al 99,7 % en las otras dos: en cada una falla 1 de 9 inicios de sesión por un `WriteConflict` que la aplicación ya no convierte en 5xx, aunque las cuentas no coincidan en el tiempo (la transacción de la 002 hace un solo intento).
    - El umbral de k6 (95 %) y el de errores (1 %) quedan lejos, así que no bloquea los PR; la corrección de fondo es el `fix/spec-002-…` de los reintentos.
  - **Primer PR (T071, 2026-12-08, PR #16, run 47991960638):**
    - Duración: 13 min 13 s (< 15 min, SC-002). Todos los pasos en verde, Quality Gate aprobado y 0 issues nuevos.
    - Monitoreo: 759 peticiones en 77 s, p95 46,8 ms, 0 % de errores, 9,9 peticiones/s y 136,1 MB.
    - El artefacto `monitoreo-pr-16` contiene `metricas.json` (`correcto`), `k6-resumen.json` y la captura (232 KB) con datos en todos los paneles.
    - El eje de "Tasa de errores en el tiempo" se estiraba hasta 10 000 % sin errores; se acota con `min` 0, `max` 1 y `axisSoftMax` 0,1.
  - **Producción (T053, 2026-12-08):**
    - Servicio de Render en `https://https-pmbok-gestor-proyectos-onrender-com.onrender.com`.
    - Relanzado `desplegar` del push 8d10e27 (run 47989535063): *deploy hook* con `imgURL` y prueba de humo correcta al quinto intento; el job dura 46 s.
    - `/estado.json` → `operativo`, `production`, commit `8d10e272cbab7a58c669a0296e4740164b3015d2`; base de datos operativa (Atlas, 4 ms).
    - `/metrics` sin token → 401.
    - Duración de los jobs de ese push: `calidad` 8 min 0 s, `imagen` 58 s y `desplegar` 46 s (unos 9 min 44 s en total, SC-003).
  - **Demostración desplegada (T054, en parte):** Manuel entra con los usuarios de demostración y `DEMO_CONTRASENA`; con la contraseña pública (`pmo@pmbok.local`), producción rechaza el inicio de sesión y `/` vuelve a `/iniciar-sesion`. Las redirecciones salen en `https://`.
  - **Grafana Cloud (T061, en parte):**
    - El job `grafana-cloud` detecta el origen de datos `grafanacloud-prom`, crea la carpeta y sube el panel.
    - La API de conversión de reglas responde **403 Access denied** con la cuenta de servicio de rol Editor.
    - Según la documentación de la API de migración de Grafana, hacen falta también "Alerting: Set provisioning status" y "Datasources: Reader". El rol Editor de Grafana Cloud no los incluye; el Grafana local, sin RBAC, sí lo permitía.
  - **Grafana Cloud tras ajustar el permiso (T061, 2026-12-08):**
    - Manuel ajustó el permiso de la cuenta de servicio `pmbok-despliegue`.
    - `grafana-cloud` relanzado dos veces (run 47989535063): las dos dan "Panel subido" y "Reglas de alerta sincronizadas", sin errores. La API reemplaza el grupo `pmbok-produccion` por nombre (idempotente).
    - Manuel lo comprobó en la interfaz (ver "Verificaciones manuales de Manuel").
  - **Disparador temporal retirado (T069, 2026-12-08):** `push` solo en `main`, y el job `imagen` solo en push a `main`, siempre con `:sha` y `:latest`. Manuel quita la rama de las *Deployment branches* del entorno `produccion` (T074).
  - **Verificaciones manuales de Manuel (2026-12-08):**
    - T054: desactivó a `gerente3@pmbok.local`, reinició el servicio en Render y después entró como gerente3 con `DEMO_CONTRASENA`, así que la reparación al arrancar funciona. El PMO ve los 5 proyectos (SC-006).
    - T061: el panel "PMBOK · Aplicación" de Grafana Cloud muestra datos de producción y en "PMBOK / Alertas" hay solo 2 reglas. La alerta de prueba (copia de `PmbokTasaErroresAlta` con umbral 0) llegó por correo, y la copia está borrada.
    - T074: el entorno `produccion` solo admite `main`.
  - **Hallazgo de la spec 002:** al iniciar sesión a la vez con la **misma cuenta** (4 usuarios virtuales como `pmo@pmbok.local`), la transacción de `AutenticacionService::iniciarSesion` que actualiza `ultimo_acceso_en` choca con un `WriteConflict` de MongoDB. No se reintenta (`transaction()` con `attempts = 1`) y responde 500 (2-3 de 10 inicios de sesión en la prueba).
    - No bloquea el PR: 0,4 % de errores, por debajo del 1 %, y k6 reintenta el inicio de sesión en la iteración siguiente.
    - Se propone corregirlo en `fix/spec-002-…` (reintentos de la transacción ante `TransientTransactionError`), fuera de esta spec.
  - **Hallazgo fuera de la spec:** la imagen de **desarrollo** (`docker/app/Dockerfile`, con pcov) se cae por violación de segmento (código 139) con 20-25 peticiones simultáneas, también en `/up` y sin el *middleware* de métricas. Por lo tanto, no lo causa esta spec. No afecta a producción ni al entorno temporal, que usan la imagen de producción sin pcov. Se avisa en el PR para investigarlo aparte (`chore/`).
- **Justificación:** el principio X: lo que no se ejecute queda marcado como no verificado, con su motivo, y bloquea la integración.
- **Alternativas descartadas:** probar las alertas solo en Grafana Cloud (no sería repetible ni automático).
