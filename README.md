# Gestor de proyectos PMBOK

Aplicación web para gestionar proyectos de software según el **PMBOK 7.ª edición**: portafolio, fases con aprobación (Inicio, Planificación, Ejecución, Seguimiento y control, Cierre) y cuadros de mando integrales. Es un proyecto académico (UTPL) desarrollado con **Spec-Driven Development** y GitHub Spec Kit.

| Documento | Para qué |
|---|---|
| [`prompt.md`](prompt.md) | Requisitos del producto |
| [`plan.md`](plan.md) | Roadmap: specs, ramas, responsables y Definición de Terminado |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Cómo trabajar en una spec, pedir revisión e integrar |
| [`AGENTS.md`](AGENTS.md) | Reglas comunes y propiedad de archivos |
| [`docs/trazabilidad.md`](docs/trazabilidad.md) | Requisitos de `prompt.md` → spec → estado |
| [`docs/despliegue.md`](docs/despliegue.md) | Entorno desplegado, monitoreo con Prometheus y Grafana, alertas y secretos |

## Tecnología

Laravel 13 (PHP 8.4) con MongoDB (`mongodb/laravel-mongodb`), Blade y Tailwind CSS 4. Tests con Pest, análisis estático con Larastan y formato con Pint. El entorno local usa Docker Compose (FrankenPHP y MongoDB 8) y la integración continua, GitHub Actions con SonarQube Cloud.

## Requisitos

- **Docker** con Compose v2 (en Windows, Docker Desktop con la integración de WSL activada). Comprueba que responde con `docker info`.
- **Git**.

No hace falta instalar PHP, Composer ni Node: todo se ejecuta dentro del contenedor `app`.

## Puesta en marcha

```bash
git clone https://github.com/magomez36/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos
docker compose up -d
```

El primer arranque tarda unos minutos: crea el `.env` a partir de `.env.example`, genera `APP_KEY`, instala las dependencias de Composer y npm, aplica las migraciones (índices de MongoDB) y compila los assets. Cuando `docker compose ps` muestre `app`, `mongodb` y `mailpit` en estado `healthy`, abre:

- **Aplicación:** <http://localhost:8080> (te lleva al inicio de sesión)
- **Correo de desarrollo (Mailpit):** <http://localhost:8025>. Aquí llegan los correos de recuperación de contraseña y de alta de usuarios; no se envía nada fuera de tu máquina.
- **Página de estado:** <http://localhost:8080/estado>
- **Estado en JSON:** <http://localhost:8080/estado.json> (responde `200` si todo está operativo y `503` si MongoDB no responde)

> **Si ya tenías el entorno de la spec 001**, reconstruye la imagen una vez para que el arranque aplique las migraciones: `docker compose up -d --build`.

### Usuarios de prueba (solo local y demostración)

Crea los usuarios de prueba con:

```bash
docker compose exec app php artisan db:seed
```

El seeder solo actúa en los entornos `local` y `testing`; en cualquier otro (por ejemplo `production`) no crea nada. Es idempotente: si lo repites no duplica usuarios ni cambia contraseñas.

| Rol | Nombre | Correo | Contraseña |
|---|---|---|---|
| Superadmin (PMO) | Laura Méndez | `pmo@pmbok.local` | `Pmbok2026!` |
| Gerente de proyecto | Carlos Ruiz | `gerente1@pmbok.local` | `Pmbok2026!` |
| Gerente de proyecto | Ana Torres | `gerente2@pmbok.local` | `Pmbok2026!` |
| Gerente de proyecto | Diego Paredes | `gerente3@pmbok.local` | `Pmbok2026!` |

Estas credenciales son públicas: **nunca** las uses en un entorno real. Para empezar de cero: `docker compose exec app php artisan migrate:fresh --seed`.

### Datos de demostración

El mismo `db:seed` carga el catálogo inicial (22 entregables por fase, 14 indicadores y 4 catálogos de valores; las migraciones también lo cargan en cualquier entorno) y, solo en `local` y `testing`, cinco proyectos de demostración con los datos de las fases que ya recorrieron. Es idempotente: si el código de un proyecto ya existe, no lo vuelve a crear.

| Código | Proyecto | Gerente | Fase | Estado | Para demostrar |
|---|---|---|---|---|---|
| `PRY-001` | Portal de admisiones en línea | Carlos Ruiz | Inicio | En curso | Falta el acta aprobada: no puede avanzar |
| `PRY-002` | App móvil de bienestar estudiantil | Ana Torres | Planificación | En curso | Lista para pasar a Ejecución |
| `PRY-003` | Sistema de gestión de laboratorios | Diego Paredes | Ejecución | En curso | Sobrecosto (CPI 0,82; SPI 0,93) |
| `PRY-004` | Migración del ERP académico | Carlos Ruiz | Seguimiento y control | En pausa | Retraso y un cambio pendiente (CPI 0,97; SPI 0,89) |
| `PRY-005` | Plataforma de biblioteca digital | Ana Torres | Cierre | Cerrado | Ciclo completo (CPI 1,01; SPI 1,00) |

Qué ofrece la spec 003 a las demás (modelos, factories, motor de fases, indicadores): [`docs/contratos.md`](docs/contratos.md).

Si cambias vistas Blade o CSS con el entorno en marcha, recompila los assets con `docker compose exec app npm run build` (al arrancar se compilan siempre).

Para pararlo: `docker compose down` (añade `-v` para borrar también los datos de MongoDB).

### Variables de entorno

El archivo `.env` se crea solo a partir de [`.env.example`](.env.example), que no contiene secretos. Las variables que más se cambian:

| Variable | Por defecto | Para qué |
|---|---|---|
| `APP_PORT` | `8080` | Puerto local de la aplicación. Cámbialo si el 8080 está ocupado y vuelve a ejecutar `docker compose up -d` |
| `MONGO_PORT` | `27017` | Puerto local de MongoDB, para conectarse con herramientas como Compass. Cámbialo si ya tienes un MongoDB en el 27017 |
| `MAILPIT_PORT` | `8025` | Puerto local de la bandeja de Mailpit. Cámbialo si el 8025 está ocupado |
| `UID` y `GID` | `1000` | Usuario con el que corre el contenedor, para que los archivos generados sean tuyos. Si tu usuario no es el 1000 (en macOS suele ser el 501), añade `UID=…` y `GID=…` al `.env` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE` | `mongodb`, `27017`, `pmbok` | Conexión a MongoDB |
| `DB_TIMEOUT_MS` | `2000` | Tiempo máximo de la comprobación de la base de datos |
| `APP_DISPLAY_TIMEZONE` | `America/Guayaquil` | Zona horaria con la que se muestran las fechas (se guardan en UTC) |
| `PROMETHEUS_PORT` y `GRAFANA_PORT` | `9090` y `3000` | Puertos locales del perfil `monitoreo` |

Las variables del entorno desplegado (`DB_URI`, `METRICAS_TOKEN`, `DEMO_HABILITADA`, `DEMO_CONTRASENA`…) están en `.env.example` sin valor; cuáles son secretas y dónde se configuran se explica en [`docs/despliegue.md`](docs/despliegue.md#4-secretos-y-variables).

### MongoDB como réplica de un nodo

MongoDB arranca como réplica de un solo nodo (`rs0`) para poder usar transacciones: cada cambio y su entrada en la bitácora de auditoría se guardan juntos o no se guarda ninguno. El contenedor inicia la réplica solo. Desde tu máquina, `mongodb://localhost:27017/pmbok` funciona con `mongosh`. Si una herramienta intenta descubrir la réplica y no conecta (el nodo se anuncia como `mongodb:27017`, un nombre que solo existe dentro de Docker), añade `directConnection=true`:

```text
mongodb://localhost:27017/pmbok?directConnection=true
```

## Entorno desplegado y monitoreo

La aplicación se despliega sola en **Render** (con MongoDB Atlas) en cada merge a `main`, con la imagen de producción del commit y una prueba de humo contra `/estado.json`.

- **Dirección pública:** <https://https-pmbok-gestor-proyectos-onrender-com.onrender.com> (estado en <https://https-pmbok-gestor-proyectos-onrender-com.onrender.com/estado>). Es también el enlace del entorno `produccion` de GitHub. La lectura de métricas de Grafana Cloud cada minuto mantiene despierto el plan gratuito; si aun así se durmió, la primera visita tarda unos segundos.
- **Usuarios de demostración** del entorno desplegado: los mismos correos y roles de la tabla de arriba (`pmo@pmbok.local` como Superadmin y `gerente1@`, `gerente2@` y `gerente3@pmbok.local` como gerentes), con los mismos 5 proyectos.
  - La contraseña **no es la del entorno local**: es la de `DEMO_CONTRASENA`, que Manuel entrega por un canal privado.
  - Si alguien desactiva un usuario o cambia su contraseña, el siguiente arranque lo repara.
- **Panel y alertas:** en Grafana Cloud. Latencia p95, errores, peticiones por segundo y memoria, con alertas por correo si los errores superan el 5 % o la p95 los 3 s.
- **En local**, el mismo panel con Prometheus y Grafana:

  ```bash
  docker compose --profile monitoreo up -d   # Prometheus en http://localhost:9090 y Grafana en http://localhost:3000
  ```

  Las métricas de la aplicación están en <http://localhost:8080/metrics>, en formato Prometheus. La imagen de desarrollo necesita APCu desde la spec 011: si tu contenedor es anterior, reconstrúyelo una vez con `docker compose up -d --build` (sin APCu el panel sale vacío).

Arquitectura, pasos de configuración, secretos, límites del plan gratuito y qué hacer si falla un despliegue: [`docs/despliegue.md`](docs/despliegue.md).

## Calidad

Antes de cada push ejecuta lo mismo que el CI:

```bash
docker compose exec app composer calidad    # Pint --test + Larastan + colores del sistema de diseño + Pest con cobertura ≥ 80 %
docker compose exec app php artisan calidad:verificar-marcas --base=origin/main
```

Por separado: `composer lint`, `composer analyse`, `composer estilos` y `composer test`. Para corregir el formato: `docker compose exec app vendor/bin/pint`.

SonarQube local (opcional, perfil `calidad`):

```bash
docker compose --profile calidad up -d sonarqube   # http://localhost:9000 (admin/admin la primera vez)
```

## Integración continua

Cada PR contra `main` ejecuta el workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) (check `calidad`), en este orden: Pint → Larastan → colores del sistema de diseño (`calidad:verificar-estilos`) → tests con cobertura → SonarQube Cloud con Quality Gate bloqueante → 0 issues nuevos de SonarQube (`calidad:verificar-issues-sonar`, falla con uno solo) → rechazo de la marca de no verificado en las líneas añadidas → comentario automático en el PR con los tests, las coberturas, el estado del Quality Gate y la lista de issues nuevos. Los push a `main` actualizan el análisis de referencia en SonarQube Cloud.

Además (spec 011), cada PR:

- Prueba las reglas de alerta con `promtool`.
- Levanta un entorno temporal con la imagen de producción, MongoDB, Prometheus y Grafana.
- Ejecuta una prueba de carga corta con k6 y añade al comentario la latencia p95, la tasa de errores, las peticiones por segundo, la memoria y la captura del panel. El PR falla si la p95 supera 1 s, los errores el 1 % o la memoria 512 MB.

Cada push a `main` publica la imagen en GHCR, la despliega en Render, comprueba `/estado.json` y sincroniza el panel y las alertas con Grafana Cloud ([`docs/despliegue.md`](docs/despliegue.md)).

## Sistema de diseño

Las pantallas se construyen con los tokens y componentes Blade descritos en [`docs/sistema-de-diseno.md`](docs/sistema-de-diseno.md) (WCAG 2.2 AA, escritorio y tableta). Hay modo claro y oscuro: por defecto sigue al sistema operativo y se puede cambiar con el botón del sol y la luna del encabezado. Con la aplicación levantada y sesión iniciada, el catálogo vivo, con cada componente en los dos modos, está en <http://localhost:8080/sistema-de-diseno>. **El diseño visual está congelado** hasta la entrega: las specs usan los componentes tal como están.

## Estructura

El código se organiza por **área funcional**, con el mismo nombre en cada capa (`app/Http/Controllers/Area`, `app/Services/Area`, `resources/views/area`, `routes/web/area.php`, `tests/Feature/Area`…). El reparto de áreas por spec está en [`AGENTS.md`](AGENTS.md#propiedad-de-archivos).
