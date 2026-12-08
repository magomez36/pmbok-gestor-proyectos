# Modelo de datos: Observabilidad en CI/CD y en producción (spec 011)

Esta spec **no crea colecciones de MongoDB ni índices**, y no cambia los contratos del dominio de la 003. Sus datos son series temporales de Prometheus, archivos del pipeline y configuración. La única escritura en MongoDB es la de los usuarios y proyectos de demostración del entorno desplegado. Usa los modelos existentes (`User`, `Proyecto`…) y la bitácora de la 002 (`registros_auditoria`) a través de sus servicios públicos.

## 1. Series de Prometheus (las publica la aplicación en `/metrics`)

| Serie | Tipo | Etiquetas | Valores de las etiquetas | Origen |
|---|---|---|---|---|
| `pmbok_http_peticiones_total` | contador | `ruta`, `metodo`, `clase` | `ruta`: nombre de la ruta de Laravel, su patrón si no tiene nombre o `sin_ruta`; `metodo`: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD` u `OTROS`; `clase`: `2xx`, `3xx`, `4xx`, `5xx` | *middleware* `MedirPeticiones` (D-10) |
| `pmbok_http_duracion_segundos` | histograma (`_bucket`, `_sum`, `_count`) | `area` (primer segmento del nombre o del patrón de la ruta; `sin_ruta`) | Igual. *Buckets*: 0,025 · 0,05 · 0,1 · 0,25 · 0,5 · 1 · 2,5 · 5 · 10 s y `+Inf` | *middleware* `MedirPeticiones` |
| `pmbok_memoria_residente_bytes` | gauge | — | `VmRSS` del proceso o, si no está, `memory_get_usage(true)` | se lee al servir `/metrics` (D-11) |
| `pmbok_memoria_limite_bytes` | gauge | — | `APP_MEMORIA_LIMITE_MB` × 1 048 576; no se publica si es 0 | configuración |
| `pmbok_info` | gauge (siempre 1) | `version`, `commit`, `entorno` | `config('app.version')`, `config('app.commit')` o `desconocido`, `app()->environment()` | configuración |

**Reglas:**

- No se mide: `observabilidad.metricas` (`/metrics`) ni la salud `/up` (FR-005).
- El método se normaliza: cualquier método fuera de la lista se guarda como `OTROS`, para que un cliente con métodos inventados no cree series nuevas.
- Cardinalidad estimada (D-08): menos de 2 000 series con todas las rutas de las specs 004-012 (FR-007, SC-005); el histograma crece por área, no por ruta. Un test lo comprueba con las rutas reales más un margen de 150 rutas en 10 áreas nuevas, cada una con las cuatro clases de resultado (peor caso del contador). Con la spec 006: 152 rutas reales, 802 series; con el margen, 1 522. Un test comprueba que una petición a 100 direcciones inexistentes distintas deja una sola ruta, `sin_ruta`.
- Almacén: APCu (`APCng`) en los servidores y en memoria (`InMemory`) en la consola y los tests (D-07). Las series viven en la memoria del proceso: un reinicio las pone a cero, y Prometheus lo trata como un reinicio de contador.

## 2. Métricas del PR (`build/monitoreo/metricas.json`)

Lo escribe `observabilidad:metricas-pr` (contrato en [contracts/comandos.md](contracts/comandos.md)) y lo leen `calidad:resumen-pr` y quien descarga el artefacto.

```json
{
  "version": 1,
  "estado": "correcto",
  "motivo": null,
  "ventana": {"desde": "2026-12-07T15:00:00Z", "hasta": "2026-12-07T15:01:10Z", "segundos": 70},
  "peticiones": 812,
  "metricas": {
    "latencia_p95_ms":        {"valor": 184.2, "umbral": 1000, "comparacion": "<=", "resultado": "dentro"},
    "tasa_errores_pct":       {"valor": 0.0,   "umbral": 1,    "comparacion": "<=", "resultado": "dentro"},
    "peticiones_por_segundo": {"valor": 11.6,  "umbral": null, "comparacion": null, "resultado": "informativa"},
    "memoria_max_mb":         {"valor": 143.5, "umbral": 512,  "comparacion": "<=", "resultado": "dentro"}
  }
}
```

| Campo | Valores |
|---|---|
| `estado` | `correcto` (todas dentro), `fuera_de_umbral` (alguna fuera), `sin_datos` (falta alguna métrica o Prometheus no respondió) |
| `motivo` | texto en español cuando `estado` no es `correcto`, por ejemplo "Prometheus no respondió" o "La latencia p95 supera el umbral" |
| `metricas.*.valor` | número redondeado a 1 decimal, o `null` si no se obtuvo |
| `metricas.*.resultado` | `dentro`, `fuera`, `informativa` o `no_disponible` |

Si el entorno temporal no arranca, el pipeline no llama al comando y el comentario muestra "no ejecutado" o "falló" con el motivo del paso (contrato del pipeline).

## 3. Configuración

`config/observabilidad.php`:

| Clave | Variable de entorno | Valor por defecto | Uso |
|---|---|---|---|
| `metricas.token` | `METRICAS_TOKEN` | `null` | D-09 |
| `metricas.almacen` | `METRICAS_ALMACEN` | `auto` (APCu si está activo; si no, memoria) | D-07 |
| `metricas.prefijo_apcu` | — | `pmbok` | espacio de nombres de APCu |
| `memoria_limite_mb` | `APP_MEMORIA_LIMITE_MB` | `0` (en la imagen de producción, `512`) | D-11 |
| `umbrales_pr.latencia_p95_ms` | — | `1000` | D-01 |
| `umbrales_pr.tasa_errores_pct` | — | `1` | D-01 |
| `umbrales_pr.memoria_max_mb` | — | `512` | D-01 |

`config/despliegue.php`:

| Clave | Variable de entorno | Valor por defecto | Uso |
|---|---|---|---|
| `demostracion.habilitada` | `DEMO_HABILITADA` | `false` | D-25 |
| `demostracion.contrasena` | `DEMO_CONTRASENA` | `null` | D-25, mínimo 12 caracteres |
| `demostracion.longitud_minima` | — | `12` | FR-031 |

`config/app.php` añade `commit` → `APP_COMMIT` (`null` si no existe) (D-22). `config/database.php` añade `dsn` → `DB_URI` a la conexión `mongodb` (D-24).

## 4. Datos de demostración en el entorno desplegado (MongoDB)

No hay colecciones nuevas. El comando `despliegue:demostracion` escribe en las colecciones existentes:

| Entidad | Colección (dueña) | Regla |
|---|---|---|
| Usuario de demostración | `users` (002) | Los 4 de `UsuariosDePruebaSeeder::USUARIOS`, identificados por `email`. Si falta, se crea con `DEMO_CONTRASENA`. Si existe y está inactivo, se reactiva. Si su contraseña no coincide con `DEMO_CONTRASENA`, se restablece. |
| Proyecto de demostración | `proyectos` y relacionadas (003) | Los 5 de `ProyectosDemostracionSeeder::proyectos()`, identificados por `codigo`. Si falta, se crea entero en una transacción con `ConstructorDemostracion`. Si existe, no se toca (D-05). |

**Acciones auditadas** (bitácora de la 002, en la misma transacción que el cambio):

| Acción | Cuándo | Cambios registrados | `datos` |
|---|---|---|---|
| `acceso.usuario.creado` | se crea un usuario de demostración | `name`, `email`, `rol`, `activo` (de nada al valor) | `origen: "demostración desplegada"` |
| `acceso.usuario.reactivado` | un usuario de demostración estaba inactivo | `activo`: `false` → `true` | `origen: "demostración desplegada"` |
| `despliegue.demostracion.contrasena_restablecida` | la contraseña no coincidía | ninguno (la bitácora protege los campos de contraseña) | `origen: "demostración desplegada"` |

Los proyectos creados registran las acciones de auditoría que ya registra `ConstructorDemostracion` (spec 003).

## 5. Reglas de alerta (`docker/prometheus/alertas.yml`)

| Regla | Expresión (resumen) | `for` | Etiquetas | Anotaciones |
|---|---|---|---|---|
| `PmbokTasaErroresAlta` | `5xx/total` en 10 min `> 0.05` **y** total en 10 min `>= 50` | `2m` | `severidad: critica`, `servicio: pmbok` | `resumen` y `descripcion` en español, con el valor |
| `PmbokLatenciaP95Alta` | p95 en 10 min `> 3` s **y** total en 10 min `>= 50` | `2m` | `severidad: aviso`, `servicio: pmbok` | igual |

Las expresiones completas y sus casos de prueba están en [contracts/panel-y-alertas.md](contracts/panel-y-alertas.md).

## 6. Imagen de producción

| Atributo | Valor |
|---|---|
| Nombre | `ghcr.io/magomez36/pmbok-gestor-proyectos` |
| Etiquetas | `<sha completo del commit>` siempre; `latest` solo desde `main` |
| Etiquetas OCI | `org.opencontainers.image.source` (repositorio), `revision` (sha), `version` (archivo `VERSION`) |
| Variables fijas (no secretas) | D-19 |
| Usuario | `app` (UID 10001), no root |
| Puerto | `${PORT:-8000}` |
