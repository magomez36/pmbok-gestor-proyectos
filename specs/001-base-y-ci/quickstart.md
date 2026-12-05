# Quickstart: validación de la spec 001

Guía para comprobar de punta a punta que la spec 001 funciona. Los contratos detallados están en [contracts/](contracts/) y las entidades en [data-model.md](data-model.md).

## Requisitos previos

- Docker con Compose v2 en marcha. En Windows: Docker Desktop con la integración de WSL activada, y el daemon tiene que responder (`docker info`).
- Git. No hace falta PHP, Composer ni Node en la máquina: todo se ejecuta dentro del contenedor `app`.

## 1. Arranque con un solo comando (historia 1, SC-001)

```bash
git clone https://github.com/magomez36/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos
docker compose up -d
```

**Resultado esperado**: `docker compose ps` muestra `app` y `mongodb` en estado `healthy`. El primer arranque instala las dependencias y compila los assets (objetivo: menos de 10 minutos en total desde el clon).

## 2. Página de estado (historia 1, FR-003 a FR-006)

| Comprobación | Comando o acción | Resultado esperado |
|---|---|---|
| Página para personas | Abrir `http://localhost:8080/estado` | Página en español con aplicación, versión `0.1.0`, entorno `local`, fecha y hora, "Operativo" y "Base de datos: Operativa" |
| JSON | `curl -i http://localhost:8080/estado.json` | `200` y `"estado":"operativo"` |
| Degradado | `docker compose stop mongodb` y `curl -i http://localhost:8080/estado.json` | `503`, `"estado":"degradado"` y `"estado":"no_disponible"` en `base_datos`; la página muestra "Degradado" sin trazas de error |
| Recuperación | `docker compose start mongodb` | Vuelve a `200` cuando MongoDB está `healthy` |
| Accesibilidad | axe DevTools sobre `/estado` | 0 problemas críticos o graves |

El puerto se cambia con `APP_PORT` en `.env` (por defecto, `8080`).

## 3. Comandos de calidad en local (FR-015)

```bash
docker compose exec app composer calidad      # Pint --test + Larastan + Pest con cobertura
# o por separado:
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pest --coverage --min=80
```

**Resultado esperado**: los tres terminan con código 0 y la cobertura es ≥ 80 %.

## 4. Verificación de la marca en local (historia 3)

```bash
docker compose exec app php artisan calidad:verificar-marcas --base=origin/main
```

**Resultado esperado**: código 0 si las líneas añadidas por la rama no contienen la marca (fuera de las exclusiones); código 1 con `archivo:línea` si la contienen.

## 5. SonarQube local opcional (FR-007)

```bash
docker compose --profile calidad up -d sonarqube   # http://localhost:9000 (admin/admin la primera vez)
```

## 6. Pipeline en un PR (historia 2 y 3)

1. Abrir un PR de prueba contra `main` → el check `calidad` se ejecuta y aparece el comentario "Resultado del pipeline de calidad".
2. Volver a hacer push → el **mismo** comentario se actualiza.
3. Rama de prueba con un error de formato → Pint ❌, check en rojo y el merge bloqueado (si el check es obligatorio en el ruleset).
4. Rama de prueba que añade la marca en `app/` → "Marca de no verificado" ❌ con `archivo:línea`; si se añade solo en `docs/`, pasa.
5. El enlace del comentario abre el análisis del PR en SonarQube Cloud.

## Configuración manual previa (Manuel, una sola vez)

- Ruleset de `main` en GitHub: añadir el check obligatorio `calidad` (Require status checks to pass).
- SonarQube Cloud: confirmar que el Quality Gate es "Sonar way" y que el código nuevo se define respecto a la rama de referencia `main`.
