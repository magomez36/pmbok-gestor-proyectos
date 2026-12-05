# Gestor de proyectos PMBOK

Aplicación web para gestionar proyectos de software según el **PMBOK 7.ª edición**: portafolio, fases con aprobación (Inicio, Planificación, Ejecución, Seguimiento y control, Cierre) y cuadros de mando integrales. Es un proyecto académico (UTPL) desarrollado con **Spec-Driven Development** y GitHub Spec Kit.

| Documento | Para qué |
|---|---|
| [`prompt.md`](prompt.md) | Requisitos del producto |
| [`plan.md`](plan.md) | Roadmap: specs, ramas, responsables y Definición de Terminado |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Cómo trabajar en una spec, pedir revisión e integrar |
| [`AGENTS.md`](AGENTS.md) | Reglas comunes y propiedad de archivos |
| [`docs/trazabilidad.md`](docs/trazabilidad.md) | Requisitos de `prompt.md` → spec → estado |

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

El primer arranque tarda unos minutos: crea el `.env` a partir de `.env.example`, genera `APP_KEY`, instala las dependencias de Composer y npm y compila los assets. Cuando `docker compose ps` muestre `app` y `mongodb` en estado `healthy`, abre:

- **Página de estado:** <http://localhost:8080/estado>
- **Estado en JSON:** <http://localhost:8080/estado.json> (responde `200` si todo está operativo y `503` si MongoDB no responde)

Si cambias vistas Blade o CSS con el entorno en marcha, recompila los assets con `docker compose exec app npm run build` (al arrancar se compilan siempre).

Para pararlo: `docker compose down` (añade `-v` para borrar también los datos de MongoDB).

### Variables de entorno

El archivo `.env` se crea solo a partir de [`.env.example`](.env.example), que no contiene secretos. Las variables que más se cambian:

| Variable | Por defecto | Para qué |
|---|---|---|
| `APP_PORT` | `8080` | Puerto local de la aplicación. Cámbialo si el 8080 está ocupado y vuelve a ejecutar `docker compose up -d` |
| `MONGO_PORT` | `27017` | Puerto local de MongoDB, para conectarse con herramientas como Compass. Cámbialo si ya tienes un MongoDB en el 27017 |
| `UID` y `GID` | `1000` | Usuario con el que corre el contenedor, para que los archivos generados sean tuyos. Si tu usuario no es el 1000 (en macOS suele ser el 501), añade `UID=…` y `GID=…` al `.env` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE` | `mongodb`, `27017`, `pmbok` | Conexión a MongoDB |
| `DB_TIMEOUT_MS` | `2000` | Tiempo máximo de la comprobación de la base de datos |
| `APP_DISPLAY_TIMEZONE` | `America/Guayaquil` | Zona horaria con la que se muestran las fechas (se guardan en UTC) |

## Calidad

Antes de cada push ejecuta lo mismo que el CI:

```bash
docker compose exec app composer calidad    # Pint --test + Larastan + Pest con cobertura ≥ 80 %
docker compose exec app php artisan calidad:verificar-marcas --base=origin/main
```

Por separado: `composer lint`, `composer analyse` y `composer test`. Para corregir el formato: `docker compose exec app vendor/bin/pint`.

SonarQube local (opcional, perfil `calidad`):

```bash
docker compose --profile calidad up -d sonarqube   # http://localhost:9000 (admin/admin la primera vez)
```

## Integración continua

Cada PR contra `main` ejecuta el workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) (check `calidad`), en este orden: Pint → Larastan → tests con cobertura → SonarQube Cloud con Quality Gate bloqueante → rechazo de la marca de no verificado en las líneas añadidas → comentario automático en el PR con los tests, las coberturas y el estado del Quality Gate. Los push a `main` actualizan el análisis de referencia en SonarQube Cloud.

## Estructura

El código se organiza por **área funcional**, con el mismo nombre en cada capa (`app/Http/Controllers/Area`, `app/Services/Area`, `resources/views/area`, `routes/web/area.php`, `tests/Feature/Area`…). El reparto de áreas por spec está en [`AGENTS.md`](AGENTS.md#propiedad-de-archivos).
