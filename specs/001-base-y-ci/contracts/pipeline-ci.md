# Contrato: pipeline de CI

Archivo: `.github/workflows/ci.yml`. Workflow `CI`, job `calidad`; el check obligatorio en el ruleset de `main` es `calidad`.

## Disparadores

- `pull_request` hacia `main` (`opened`, `synchronize`, `reopened`, `ready_for_review`).
- `push` a `main` (D-24): solo pasos 1-7, para mantener el análisis de referencia en SonarQube Cloud. Los pasos 8-10 tienen la condición `github.event_name == 'pull_request'`.
- `concurrency`: un grupo por PR con `cancel-in-progress: true`, para no acumular ejecuciones de commits ya superados.

## Permisos y secretos

| Elemento | Valor |
|---|---|
| `permissions` | `contents: read`, `pull-requests: write` (comentario) |
| Secreto | `SONAR_TOKEN` (ya existe en el repositorio) |
| Variables | `GITHUB_TOKEN` (automático) |

PR desde un fork: GitHub no expone `SONAR_TOKEN` ni da permiso de escritura en el PR, así que fallan el paso de SonarQube y el del comentario, y el PR queda bloqueado. Es el comportamiento elegido (ver los casos límite de `spec.md` y D-26).

## Servicios

- `mongodb`: imagen `mongo:8`, puerto 27017, `healthcheck` con `mongosh`. Los tests usan `DB_HOST=127.0.0.1`.

## Pasos (en orden)

| # | `id` | Paso | Condición | Si falla |
|---|---|---|---|---|
| 1 | — | Checkout (`fetch-depth: 0`) | siempre | job en rojo |
| 2 | — | Setup PHP 8.4 (`mongodb`, `pcov`, `intl`), Composer con caché y Node con caché de npm | siempre | job en rojo |
| 3 | — | `composer install`, `npm ci`, `npm run build`, `.env` de CI y `php artisan key:generate` | siempre | job en rojo |
| 4 | `pint` | `vendor/bin/pint --test` | siempre | job en rojo |
| 5 | `larastan` | `vendor/bin/phpstan analyse --no-progress --error-format=github` | si el paso 3 pasó (aunque falle Pint, para dar toda la información en una sola ejecución) | job en rojo |
| 6 | `tests` | `vendor/bin/pest --coverage --min=80 --coverage-clover build/coverage/clover.xml --log-junit build/logs/junit.xml` | si el paso 3 pasó | job en rojo |
| 7 | `sonar` | `SonarSource/sonarqube-scan-action` con `-Dsonar.qualitygate.wait=true` y `-Dsonar.pullrequest.*` | si el paso 6 se ejecutó (aunque fallara, para analizar igualmente) | job en rojo |
| 7b | — | Leer el estado del Quality Gate y las medidas por API → `build/sonar/resumen.json` | `always()` | no bloquea (lo leen los pasos siguientes) |
| 8 | `marcas` | `php artisan calidad:verificar-marcas --base=origin/${{ github.base_ref }} --json=build/marcas.json` | `always()` (si el paso 3 pasó) | job en rojo |
| 9 | — | `php artisan calidad:resumen-pr …` con `steps.<id>.outcome` | `always()` (si el paso 3 pasó) | — |
| 10 | — | `marocchino/sticky-pull-request-comment` con `header: pmbok-ci-resumen`; si no existe el Markdown del paso 9 (falló la instalación), publica un mensaje de respaldo: "❌ El pipeline falló antes de los análisis; revisa el log del job" | `always()` | — |
| 11 | — | Fallo final si algún paso 4-8 falló (`exit 1`) | `always()` | job en rojo |

Nota: los pasos con `continue-on-error: true` (4 a 8) permiten que el resto corra y se publique el comentario. Sin el paso 11, el job quedaría en verde aunque algo hubiera fallado; por eso existe.

## SonarQube Cloud

| Parámetro | Valor |
|---|---|
| Organización | `magomez36` |
| Proyecto | `magomez36_pmbok-gestor-proyectos` |
| Configuración | `sonar-project.properties` (fuentes, tests y rutas de los informes) |
| Análisis automático | desactivado en SonarQube Cloud (requisito para el análisis por CI) |
| Quality Gate | "Sonar way" sobre el código nuevo (D-01); el código nuevo se define respecto a la rama `main` |

## Bloqueo del merge

Solo es efectivo si el ruleset de `main` exige el check `calidad`. Lo configura Manuel en GitHub (ver el resumen del punto de control 1 y `quickstart.md`).
