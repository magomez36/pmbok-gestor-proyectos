# Especificación: Observabilidad en CI/CD y en producción

**Rama**: `feature/spec-011-observabilidad`

**Carpeta**: `specs/011-observabilidad`

**Creada**: 2026-12-07

**Estado**: Implementada y verificada en producción, en revisión

**Entrada**: descripción de `plan.md` §4 (spec 011): "Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción. En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos."

Además, según las instrucciones de Manuel para esta spec, cubre el párrafo "Al hacer merge a `main`" de `prompt.md` §7: construir la imagen, desplegarla en producción y comprobar que funciona. También incluye el acceso del profesor a la aplicación desplegada con usuarios de demostración.

## Clarifications

### Session 2026-12-07

Modo autónomo autorizado por Manuel: en cada pregunta se adoptó la opción recomendada (registrada en `research.md`, D-01 a D-05).

- Q: ¿Qué umbrales debe cumplir la prueba de carga del PR y cuáles bloquean la integración? → A: Bloquean la tasa de errores ≤ 1 % y la latencia p95 ≤ 1 000 ms. La memoria máxima tiene como umbral el límite del alojamiento (512 MB) y también bloquea. Las peticiones por segundo son informativas (dependen del número de usuarios virtuales de la prueba), sin umbral.
- Q: ¿Con qué umbrales, ventana y tráfico mínimo se disparan las alertas de producción? → A: Tasa de errores > 5 % y latencia p95 > 3 s, ambas sostenidas durante 10 minutos y solo si hubo al menos 50 peticiones en esos 10 minutos. Los umbrales son más holgados que en el PR porque el alojamiento gratuito tiene 0,1 CPU (un inicio de sesión cuesta del orden de segundos).
- Q: ¿Cómo se muestra el panel de monitoreo en el comentario del PR: imagen incrustada o enlace? → A: Enlace a la captura (artefacto de la ejecución, descargable desde la página de la ejecución) y a la propia ejecución. No se incrusta la imagen porque exigiría publicarla fuera de GitHub o escribir en el repositorio desde el pipeline, algo que no pueden hacer los PR desde un fork.
- Q: ¿Por qué canal se notifican las alertas de producción? → A: Por correo electrónico, al punto de contacto que el equipo configura una vez en el servicio de monitoreo en la nube. La dirección de correo no se guarda en el repositorio.
- Q: ¿Los datos de demostración desplegados se restablecen a su estado inicial en cada arranque? → A: No. En cada arranque se crean los que falten y se reparan los usuarios de demostración (activos y con la contraseña de demostración), pero no se borra ni se deshace lo que el profesor o el equipo hayan hecho en los proyectos. La contraseña la entrega Manuel al profesor por el canal de entrega del taller.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son las **personas del equipo** (Manuel, Valentina y Davide), quien **revisa sus Pull Requests** y el **profesor** que evalúa la aplicación desplegada.

### Historia 1 - Ver en cada PR cómo se comporta la aplicación bajo carga (Prioridad: P1)

Cuando una persona abre o actualiza un Pull Request, el pipeline levanta un entorno temporal con la versión del PR, carga los datos de demostración, ejecuta una prueba de carga corta contra las pantallas más representativas (con y sin sesión iniciada) y recoge las métricas. El comentario automático del PR muestra la latencia p95, la tasa de errores, las peticiones por segundo y la memoria, cada una con su umbral, y enlaza la captura del panel de monitoreo.

**Por qué esta prioridad**: es el requisito central de `prompt.md` §7.4 y §7.5 y el principio V de la constitución ("monitoreo con Prometheus y Grafana, cuando exista (spec 011)").

**Prueba independiente**: abrir un PR de prueba y comprobar que el comentario incluye las cuatro métricas y el enlace a la captura, y que la captura muestra el panel con los datos de la prueba.

**Escenarios de aceptación**:

1. **Dado** un PR abierto contra `main`, **cuando** termina el análisis de calidad, **entonces** el pipeline levanta un entorno temporal con la versión del PR, sus datos de demostración y el servicio de monitoreo, sin usar ningún servicio ni secreto de producción.
2. **Dado** el entorno temporal en marcha, **cuando** se ejecuta la prueba de carga, **entonces** recorre durante un tiempo corto y fijo páginas públicas y páginas con sesión iniciada como Superadmin y como gerente.
3. **Dado** que la prueba de carga terminó, **cuando** se consulta el servicio de monitoreo, **entonces** se obtienen, para el periodo de la prueba, la latencia p95, la tasa de errores, las peticiones por segundo y la memoria máxima de la aplicación.
4. **Dado** que se obtuvieron las métricas, **cuando** se publica el comentario del PR, **entonces** incluye una sección de monitoreo con las cuatro métricas y, para las que tienen umbral (tasa de errores, latencia p95 y memoria), el umbral y el resultado (dentro o fuera); las peticiones por segundo se muestran como informativas. Incluye también el enlace a la captura del panel y a la ejecución del pipeline.
5. **Dado** el pipeline terminado, **cuando** una persona abre la ejecución, **entonces** puede descargar la captura del panel de monitoreo como imagen y los datos de las métricas.
6. **Dado** un PR cuya prueba de carga supera el umbral de tasa de errores (1 %), de latencia p95 (1 000 ms) o de memoria (512 MB), o cuyo entorno temporal no llega a arrancar, **cuando** termina el pipeline, **entonces** el paso de monitoreo falla, el comentario explica por qué y el PR no se puede integrar.

---

### Historia 2 - La aplicación informa de su comportamiento en ejecución (Prioridad: P1)

La aplicación mide cada petición que atiende: cuánto tarda, en qué ruta, con qué resultado (correcto, error del cliente o error del servidor) y cuánta memoria usa. Publica esas medidas en el formato estándar del servicio de monitoreo. En producción, solo el servicio de monitoreo autorizado puede leerlas.

**Por qué esta prioridad**: sin estas medidas no hay métricas en el PR ni en producción; es la base de las historias 1, 4 y 6.

**Prueba independiente**: hacer varias peticiones a la aplicación y leer las medidas publicadas; comprobar que en producción sin credencial no se pueden leer.

**Escenarios de aceptación**:

1. **Dado** que la aplicación atendió peticiones a varias rutas, **cuando** el servicio de monitoreo lee las medidas, **entonces** obtiene el número de peticiones por ruta y tipo de resultado, la distribución de su duración por área de la aplicación y la memoria que usa la aplicación.
2. **Dado** una petición a una dirección que no existe (por ejemplo, un escaneo con miles de direcciones distintas), **cuando** se mide, **entonces** se agrupa bajo una única ruta "sin ruta" y no se crea una serie nueva por cada dirección.
3. **Dado** la aplicación en producción, **cuando** alguien pide las medidas sin la credencial correcta, **entonces** no recibe ningún dato.
4. **Dado** que la lectura de las medidas o su almacenamiento fallan, **cuando** una persona usa la aplicación, **entonces** la petición de la persona se atiende igual: un fallo del monitoreo nunca rompe la aplicación.

---

### Historia 3 - Cada merge a `main` se despliega solo y se comprueba (Prioridad: P1)

Al integrar un PR en `main`, el pipeline construye la imagen de producción (sin herramientas de desarrollo), la publica en el registro de imágenes del repositorio, la despliega en el servicio de alojamiento y comprueba, con la página de estado, que la nueva versión responde y que su base de datos está operativa.

**Por qué esta prioridad**: es el párrafo "Al hacer merge a `main`" de `prompt.md` §7 y lo que permite que el profesor evalúe siempre la última versión integrada.

**Prueba independiente**: integrar un PR y comprobar que la imagen nueva aparece en el registro, que el despliegue se lanza y que la página de estado de producción muestra la versión del commit integrado.

**Escenarios de aceptación**:

1. **Dado** un merge a `main` con el pipeline de calidad en verde, **cuando** se ejecuta el despliegue, **entonces** se construye la imagen de producción y se publica en el registro con la referencia del commit y con la etiqueta de la última versión.
2. **Dado** la imagen publicada, **cuando** se lanza el despliegue, **entonces** el servicio de alojamiento ejecuta exactamente esa imagen (la del commit) y no otra.
3. **Dado** el despliegue lanzado, **cuando** se ejecuta la prueba de humo, **entonces** espera, con un tiempo máximo, a que la página de estado de producción responda como operativa e indique el commit desplegado. Si se agota el tiempo, el despliegue se marca como fallido.
4. **Dado** que el pipeline de calidad de `main` falló, **cuando** termina, **entonces** no se construye ni se despliega nada.
5. **Dado** que el despliegue o la prueba de humo fallan, **cuando** el equipo mira el pipeline, **entonces** ve qué paso falló, y la versión anterior sigue atendiendo si el alojamiento no llegó a sustituirla.

---

### Historia 4 - Panel y alertas de producción (Prioridad: P2)

El equipo tiene en el servicio de monitoreo en la nube un panel de producción siempre disponible, con las mismas métricas que en el PR, y recibe una alerta cuando la tasa de errores o la latencia p95 superan sus umbrales durante un tiempo sostenido. El panel y las reglas de alerta se guardan como código en el repositorio y se aplican al desplegar.

**Por qué esta prioridad**: completa `prompt.md` §7 ("paneles de Grafana para el monitoreo en producción, con alertas básicas"). Depende de que existan las medidas (historia 2) y el despliegue (historia 3).

**Prueba independiente**: abrir el panel de producción y ver datos recientes; comprobar con un test automático que la regla de alerta de errores se dispara cuando la tasa supera el umbral y no se dispara cuando no lo supera.

**Escenarios de aceptación**:

1. **Dado** la aplicación desplegada, **cuando** una persona del equipo abre el panel de producción, **entonces** ve la latencia p95, la tasa de errores, las peticiones por segundo y la memoria de los últimos minutos.
2. **Dado** que la tasa de errores supera el 5 % durante 10 minutos y hubo al menos 50 peticiones en ese tiempo, **cuando** se evalúa la regla, **entonces** se dispara la alerta de tasa de errores y se notifica por correo al contacto configurado.
3. **Dado** que la latencia p95 supera los 3 s durante 10 minutos y hubo al menos 50 peticiones en ese tiempo, **cuando** se evalúa la regla, **entonces** se dispara la alerta de latencia y se notifica por correo.
4. **Dado** que no hay tráfico de personas (solo la lectura periódica de las medidas), **cuando** se evalúan las reglas, **entonces** no se dispara ninguna alerta.
5. **Dado** un cambio del panel o de las reglas en el repositorio, **cuando** se integra en `main`, **entonces** el despliegue aplica la nueva versión al servicio de monitoreo en la nube sin pasos manuales.

---

### Historia 5 - El profesor entra a la aplicación desplegada con usuarios de demostración (Prioridad: P2)

El profesor abre la dirección pública de la aplicación y entra como Superadmin o como cualquiera de los tres gerentes de demostración, y encuentra los cinco proyectos de demostración en distintas fases y estados de salud. Las contraseñas de producción no son las públicas del entorno local.

**Por qué esta prioridad**: la evaluación del proyecto se hace sobre la aplicación desplegada; sin datos no se puede recorrer.

**Prueba independiente**: con la aplicación desplegada, entrar con cada usuario de demostración y la contraseña entregada al profesor, y comprobar que la contraseña pública del README no funciona.

**Escenarios de aceptación**:

1. **Dado** el entorno desplegado con la demostración activada, **cuando** arranca la aplicación, **entonces** existen el Superadmin, los tres gerentes y los cinco proyectos de demostración, sin duplicados aunque arranque muchas veces.
2. **Dado** el entorno desplegado, **cuando** alguien intenta entrar con la contraseña pública del entorno local, **entonces** no puede.
3. **Dado** que la demostración no está activada o que su contraseña no cumple la longitud mínima, **cuando** arranca la aplicación, **entonces** no se crea ningún usuario de demostración y el registro de la aplicación explica por qué.
4. **Dado** que alguien cambió la contraseña de un usuario de demostración o lo desactivó, **cuando** la aplicación vuelve a arrancar, **entonces** ese usuario recupera la contraseña de demostración y queda activo, y el cambio queda en la bitácora. Los cambios hechos en los proyectos de demostración no se deshacen.
5. **Dado** el README y la guía de despliegue, **cuando** el profesor los consulta, **entonces** encuentra la dirección pública, los correos y roles de los usuarios de demostración y dónde obtener la contraseña, sin que la contraseña de producción esté escrita en el repositorio.

---

### Historia 6 - Monitoreo también en local (Prioridad: P3)

Una persona del equipo levanta en su máquina, con un comando documentado, el servicio de monitoreo y el panel junto a la aplicación, y ve las mismas métricas y el mismo panel que en el PR y en producción.

**Por qué esta prioridad**: lo pide `prompt.md` §6 (Docker Compose con Prometheus y Grafana) y facilita depurar, pero no bloquea a las demás historias.

**Prueba independiente**: ejecutar el comando documentado, navegar por la aplicación y abrir el panel local.

**Escenarios de aceptación**:

1. **Dado** el entorno local, **cuando** la persona ejecuta el comando documentado, **entonces** arrancan el servicio de monitoreo y el panel junto a la aplicación, con el panel ya cargado y sin configurarlo a mano.
2. **Dado** que la persona usa la aplicación, **cuando** abre el panel local, **entonces** ve sus peticiones reflejadas en menos de un minuto.
3. **Dado** que la persona no pide el monitoreo, **cuando** levanta el entorno local con el comando habitual, **entonces** arranca como hasta ahora, sin el servicio de monitoreo.

---

### Casos límite

- **Arranque lento del entorno temporal**: la espera tiene un tiempo máximo. Si se agota, el paso de monitoreo falla, se guardan los registros del entorno para diagnosticar y el comentario indica "el entorno temporal no arrancó".
- **Sin datos del servicio de monitoreo** (por ejemplo, la consulta falla): el comentario muestra cada métrica como "no disponible" y el paso de monitoreo falla, en lugar de mostrar ceros.
- **Captura del panel fallida**: las métricas se publican igual; el comentario indica que la captura no está disponible.
- **PR desde un fork o sin secretos**: el entorno temporal no necesita ningún secreto, así que el monitoreo del PR funciona igual.
- **Pasos anteriores fallidos**: si fallan la instalación o los tests, el monitoreo no se ejecuta y el comentario lo muestra como "no ejecutado". Un fallo de SonarQube no impide medir.
- **Alojamiento dormido**: el alojamiento gratuito se apaga tras 15 minutos sin tráfico y tarda hasta un minuto en despertar. La prueba de humo tolera ese arranque dentro de su tiempo máximo.
- **Despliegues seguidos**: si se integran dos PR casi a la vez, el segundo despliegue no empieza hasta que termina el primero, y la prueba de humo comprueba el commit propio.
- **Cardinalidad**: las medidas usan solo etiquetas de valores acotados (nombre de ruta, método y clase de resultado en el contador; área en el histograma), para no superar el límite de series del servicio en la nube.
- **Lectura de las medidas**: las lecturas del propio servicio de monitoreo y las comprobaciones de salud no se cuentan como tráfico de personas, para no falsear las métricas ni las alertas.
- **Prueba de carga contra producción**: está prohibida. La prueba de carga solo se dirige al entorno temporal, porque la base de datos gratuita de producción limita las operaciones por segundo.
- **Reinicio de la aplicación**: los contadores vuelven a cero. El servicio de monitoreo lo detecta como reinicio y las tasas siguen siendo correctas.
- **Memoria limitada en producción (512 MB)**: la memoria se muestra junto al límite del alojamiento para ver lo cerca que está.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Medidas de la aplicación**

- **FR-001**: La aplicación MUST medir cada petición HTTP que atiende: número de peticiones, con las etiquetas ruta (el nombre de la ruta, o "sin_ruta" si no coincide ninguna), método y clase de resultado (2xx, 3xx, 4xx, 5xx); y distribución de la duración, con la etiqueta área (el primer segmento del nombre de la ruta), para que sus series no crezcan con cada pantalla nueva (research D-08).
- **FR-002**: La aplicación MUST publicar la memoria que usa (memoria residente del proceso) y su límite configurado, si existe.
- **FR-003**: La aplicación MUST publicar las medidas en el formato de texto estándar del servicio de monitoreo, en una dirección propia, sin sesión y sin pasar por las pantallas.
- **FR-004**: Si hay una credencial de lectura configurada, la dirección de las medidas MUST exigirla y rechazar sin datos a quien no la presente. En producción, si no hay credencial configurada, la dirección MUST responder como si no existiera.
- **FR-005**: Las peticiones a la dirección de las medidas y a las comprobaciones de salud MUST NOT contarse en las medidas.
- **FR-006**: Un fallo al registrar o leer las medidas MUST NOT alterar la respuesta a la persona; MUST quedar en el registro de la aplicación.
- **FR-007**: Las etiquetas de las medidas MUST tener valores acotados: el número total de series MUST mantenerse por debajo de 2 000 con todas las rutas actuales y futuras de las specs 004-012 (estimación en el plan).

**Monitoreo en cada PR**

- **FR-008**: En cada PR, después del análisis de calidad y antes del comentario (orden de `prompt.md` §7), el pipeline MUST levantar un entorno temporal con la imagen de producción construida a partir del PR, la base de datos como réplica (con transacciones), el servicio de monitoreo y el panel.
- **FR-009**: El entorno temporal MUST cargar los usuarios y los cinco proyectos de demostración con una contraseña generada para esa ejecución y MUST NOT usar servicios ni secretos de producción.
- **FR-010**: La prueba de carga MUST durar un tiempo fijo de entre 60 y 90 segundos y recorrer, como mínimo: la página de estado, la página de inicio de sesión, el inicio de sesión, la pantalla de inicio, el portafolio y el detalle de un proyecto, como Superadmin y como gerente.
- **FR-011**: Al terminar la prueba, el pipeline MUST obtener del servicio de monitoreo, para el periodo de la prueba: la latencia p95 (en milisegundos), la tasa de errores (porcentaje de respuestas 5xx sobre el total), las peticiones por segundo (media) y la memoria máxima de la aplicación (en MB).
- **FR-012**: El pipeline MUST guardar como artefacto de la ejecución la captura del panel (imagen) y las métricas en un formato de datos estructurados.
- **FR-013**: El comentario automático del PR MUST incluir una sección de monitoreo con las cuatro métricas; para la tasa de errores, la latencia p95 y la memoria, su umbral y su resultado (dentro o fuera); las peticiones por segundo, como informativas. MUST incluir el enlace a la captura del panel (artefacto de la ejecución) y a la ejecución; la imagen no se incrusta. Si una métrica no se pudo obtener, MUST mostrarse "no disponible".
- **FR-014**: El paso de monitoreo MUST fallar, y con él el pipeline, si el entorno temporal no arranca, si la prueba de carga no puede ejecutarse, si no se obtienen las métricas o si se supera alguno de los umbrales de PR: tasa de errores > 1 %, latencia p95 > 1 000 ms o memoria máxima > 512 MB.
- **FR-015**: El pipeline completo de un PR (calidad y monitoreo) MUST terminar en menos de 15 minutos.

**Despliegue al integrar en `main`**

- **FR-016**: Al hacer merge a `main`, y solo si el pipeline de calidad pasó, el pipeline MUST construir la imagen de producción sin herramientas de desarrollo (sin dependencias de desarrollo, sin herramientas de compilación de assets y sin extensiones de cobertura), con los assets ya compilados.
- **FR-017**: El pipeline MUST publicar la imagen en el registro de imágenes del repositorio con dos etiquetas: la del commit y la de la última versión de `main`.
- **FR-018**: El pipeline MUST desplegar en el alojamiento exactamente la imagen del commit.
- **FR-019**: Tras el despliegue, una prueba de humo MUST comprobar, con un tiempo máximo de 10 minutos, que la página de estado de producción responde como operativa (base de datos incluida) e indica el commit desplegado.
- **FR-020**: La página de estado MUST incluir el commit de la versión en ejecución cuando se conozca.
- **FR-021**: Los despliegues MUST ejecutarse de uno en uno; uno nuevo espera a que termine el anterior y no lo cancela.
- **FR-022**: Al arrancar en producción, la aplicación MUST aplicar las migraciones pendientes antes de atender peticiones.
- **FR-023**: Ningún secreto (conexión a la base de datos de producción, clave de la aplicación, credenciales del servicio de monitoreo, contraseña de demostración, enlaces de despliegue) MUST estar en el repositorio; viven en el alojamiento o en los secretos del repositorio.

**Monitoreo y alertas de producción**

- **FR-024**: El panel de monitoreo MUST estar versionado en el repositorio y ser el mismo en local, en el PR y en producción. Tiene paneles de latencia p95 (global y por área), tasa de errores, peticiones por segundo y memoria frente a su límite.
- **FR-025**: Las reglas de alerta MUST estar versionadas en el repositorio y cubrir: tasa de errores > 5 % y latencia p95 > 3 s, ambas calculadas sobre una ventana de 10 minutos, mantenidas durante 2 minutos antes de notificar y solo con al menos 50 peticiones en esos 10 minutos (research D-02). Las alertas MUST notificarse por correo al punto de contacto configurado en el servicio en la nube (la dirección no está en el repositorio).
- **FR-026**: Las reglas de alerta MUST tener tests automáticos que comprueben que se disparan por encima del umbral y no por debajo, y que no se disparan sin tráfico.
- **FR-027**: Al desplegar, el pipeline MUST aplicar el panel y las reglas de alerta al servicio de monitoreo en la nube de forma idempotente.
- **FR-028**: El servicio de monitoreo en la nube MUST leer las medidas de producción con la credencial de lectura, a un intervalo que respete el límite de series del plan gratuito.
- **FR-029**: La prueba de carga MUST NOT ejecutarse nunca contra producción.

**Datos de demostración en el entorno desplegado**

- **FR-030**: Si la demostración está activada en el entorno, al arrancar la aplicación MUST crear, si faltan, el Superadmin, los tres gerentes y los cinco proyectos de demostración, con las mismas identidades y los mismos datos que en local, de forma idempotente.
- **FR-031**: En el entorno desplegado, la contraseña de los usuarios de demostración MUST ser la configurada como secreto del alojamiento (mínimo 12 caracteres) y MUST NOT ser la contraseña pública del entorno local. Si falta o es más corta, MUST NOT crearse ningún usuario de demostración.
- **FR-032**: En cada arranque con la demostración activada, los usuarios de demostración que estén desactivados o con otra contraseña MUST volver a quedar activos con la contraseña de demostración, con su registro en la bitácora. Los proyectos de demostración existentes MUST NOT modificarse ni borrarse: solo se crean los que falten.
- **FR-033**: Los seeders de datos de prueba del entorno local (contraseña pública) MUST NOT ejecutarse en producción, como hasta ahora.

**Entorno local y documentación**

- **FR-034**: El entorno local MUST poder levantar, con un comando documentado y opcional, el servicio de monitoreo y el panel ya cargado junto a la aplicación.
- **FR-035**: La guía de despliegue MUST documentar la arquitectura de despliegue, las variables y secretos necesarios (sin sus valores), los pasos manuales de configuración de cada servicio externo, la forma de consultar el panel y las alertas, y cómo actuar si falla un despliegue.
- **FR-036**: El README MUST documentar la dirección pública, los usuarios de demostración del entorno desplegado y el comando para levantar el monitoreo en local.
- **FR-037**: La matriz de trazabilidad MUST actualizar las filas R-6.6, R-7.4, R-7.6, R-7.7, R-8.5 y R-9.4 con su evidencia.

### Entidades clave

- **Medida de petición**: número de peticiones por ruta, método y clase de resultado, y distribución de su duración por área. No guarda datos personales ni direcciones concretas.
- **Medida de memoria**: memoria residente de la aplicación y su límite configurado.
- **Métricas del PR**: latencia p95, tasa de errores, peticiones por segundo y memoria máxima de una prueba de carga, con sus umbrales y su resultado. Se guardan como artefacto de la ejecución y se muestran en el comentario.
- **Regla de alerta**: condición sobre las medidas, umbral, tiempo sostenido, tráfico mínimo y severidad.
- **Panel de monitoreo**: definición versionada de los paneles y sus consultas, independiente del origen de los datos.
- **Imagen de producción**: imagen identificada por el commit, publicada en el registro del repositorio.
- **Usuario de demostración**: uno de los cuatro usuarios de prueba de la spec 002, con contraseña de demostración propia del entorno desplegado.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El 100 % de los PR contra `main` con los pasos previos correctos muestran en su comentario la latencia p95, la tasa de errores, las peticiones por segundo, la memoria y el enlace a la captura del panel.
- **SC-002**: El pipeline completo de un PR termina en menos de 15 minutos.
- **SC-003**: Tras un merge a `main`, la versión nueva responde en producción, con la base de datos operativa, en menos de 15 minutos desde el merge.
- **SC-004**: Un test automático demuestra que la alerta de tasa de errores se dispara por encima del umbral y no por debajo ni sin tráfico; lo mismo para la latencia p95.
- **SC-005**: Las medidas de la aplicación nunca superan las 2 000 series, frente al límite de 10 000 del plan gratuito del servicio en la nube.
- **SC-006**: El profesor entra en la aplicación desplegada con cada uno de los cuatro usuarios de demostración y ve los cinco proyectos; la contraseña pública del entorno local no funciona en producción.
- **SC-007**: El repositorio no contiene ningún secreto de producción (lo comprueba la revisión y el análisis de SonarQube).
- **SC-008**: Una persona del equipo levanta el monitoreo local con un comando y ve sus peticiones en el panel en menos de un minuto.
- **SC-009**: Medir las peticiones añade menos de 5 ms de media a cada petición en el entorno temporal.

## Supuestos

- Las herramientas vienen fijadas por `prompt.md`: Prometheus para las métricas, Grafana para el panel y GitHub Actions para el pipeline. Manuel ya creó las cuentas de los servicios de producción gratuitos: Render (alojamiento), MongoDB Atlas (base de datos, clúster gratuito con transacciones) y Grafana Cloud (métricas, panel y alertas).
- Límites del plan gratuito que condicionan el diseño: el alojamiento tiene 512 MB y 0,1 CPU y se apaga tras 15 minutos sin tráfico; la base de datos limita las operaciones por segundo; el servicio de monitoreo en la nube limita las series activas (10 000) y guarda 14 días de datos.
- Los umbrales de producción (5 % y 3 s) son más holgados que los del PR (1 % y 1 000 ms) porque el alojamiento gratuito tiene 0,1 CPU.
- La contraseña de demostración del entorno desplegado la entrega Manuel al profesor por el canal de entrega del taller; el repositorio solo documenta los correos y los roles.
- Los usuarios y proyectos de demostración son los de las specs 002 y 003 (contratos). Esta spec no los cambia: los reutiliza en el entorno desplegado con otra contraseña.
- Los datos de producción son solo de demostración y de evaluación. No hay datos reales de personas ni copias de seguridad más allá de las que ofrece el plan gratuito de la base de datos.
- El dominio es el que asigna el alojamiento (`*.onrender.com`), con HTTPS incluido. No hay dominio propio.
- El repositorio es público, así que la imagen publicada en su registro también puede ser pública y el alojamiento la descarga sin credenciales. La imagen no contiene secretos.
- La auditoría de UX y accesibilidad final y el diagrama de arquitectura general son de la spec 012. Esta spec documenta solo la arquitectura de despliegue y observabilidad.
- Esta spec no tiene pantallas nuevas dentro de la aplicación: el panel vive en el servicio de monitoreo. La página de estado solo añade un dato (el commit) con los componentes existentes.
