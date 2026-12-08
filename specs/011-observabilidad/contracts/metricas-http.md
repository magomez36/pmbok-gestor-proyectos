# Contrato HTTP: `/metrics` y campo `commit` del estado (spec 011)

## `GET /metrics`

| Atributo | Valor |
|---|---|
| Ruta | `observabilidad.metricas` (`routes/web/observabilidad.php`) |
| Middleware | `web` **sin** `StartSession`, `ShareErrorsFromSession`, `ValidateCsrfToken`, `EncryptCookies` ni `AddQueuedCookiesToResponse`: la respuesta nunca lleva `Set-Cookie` |
| Controlador | `App\Http\Controllers\Observabilidad\MetricasController` (invocable, delgado) |
| Se mide a sí misma | No (FR-005) |

### Autorización (D-09)

| Entorno | `METRICAS_TOKEN` | Petición | Respuesta |
|---|---|---|---|
| cualquiera | configurado | `Authorization: Bearer <token correcto>` | **200** con las métricas |
| cualquiera | configurado | sin cabecera, otro esquema o token incorrecto | **401**, cuerpo vacío, `WWW-Authenticate: Bearer realm="metricas"` |
| `production` | sin configurar | cualquiera | **404** (como si la ruta no existiera) |
| `local`, `testing` u otro distinto de `production` | sin configurar | cualquiera | **200** con las métricas |

La comparación del token es en tiempo constante (`hash_equals`).

### Respuesta 200

- `Content-Type: text/plain; version=0.0.4; charset=utf-8`
- `Cache-Control: no-store`
- Cuerpo en formato de exposición de texto de Prometheus con las series de [data-model.md](../data-model.md) §1, por ejemplo:

```text
# HELP pmbok_http_peticiones_total Peticiones HTTP atendidas por ruta, método y clase de resultado.
# TYPE pmbok_http_peticiones_total counter
pmbok_http_peticiones_total{ruta="proyectos.index",metodo="GET",clase="2xx"} 42
# HELP pmbok_http_duracion_segundos Duración de las peticiones HTTP por ruta y método.
# TYPE pmbok_http_duracion_segundos histogram
pmbok_http_duracion_segundos_bucket{ruta="proyectos.index",metodo="GET",le="0.1"} 40
…
# HELP pmbok_memoria_residente_bytes Memoria residente del proceso de la aplicación.
# TYPE pmbok_memoria_residente_bytes gauge
pmbok_memoria_residente_bytes 150994944
```

### Fallo del almacén

Si el almacén de métricas falla al leer, la respuesta es **503**, con cuerpo vacío y un `warning` en el log. La lectura de Prometheus queda como fallida (`up = 0`), pero ninguna pantalla de la aplicación se ve afectada (FR-006).

## Medición de las peticiones (`MedirPeticiones`)

- Está en la pila **global** (`bootstrap/app.php` → `$middleware->append(...)`).
- La etiqueta `ruta` toma, por orden: `$request->route()?->getName()`; si no hay nombre, `$request->route()?->uri()`; si no hay ruta, `sin_ruta`.
- La etiqueta `clase` es `intdiv(status, 100) . 'xx'`.
- La duración se mide con `hrtime(true)` desde que entra en el *middleware* hasta que la respuesta vuelve de `$next`.
- Un `Throwable` al registrar se captura y se escribe en el log (`warning`, una vez por petición). La respuesta original se devuelve sin cambios.

## Campo `commit` del estado (cambio aditivo al contrato `estado-http.md` de la spec 001)

`GET /estado.json` añade un campo, sin cambiar los demás:

```json
{
  "aplicacion": "Gestor de proyectos PMBOK",
  "version": "0.3.0",
  "commit": "9f4ef54c0e…",
  "entorno": "production",
  "comprobado_en": "2026-12-07T15:00:00Z",
  "estado": "operativo",
  "dependencias": [{"nombre": "MongoDB", "estado": "operativa", "latencia_ms": 12}]
}
```

- `commit`: `config('app.commit')` (`APP_COMMIT`), o `null` si no se conoce (en local).
- `GET /estado` muestra la fila "Commit" con los 7 primeros caracteres dentro de un `<code>`, con los componentes existentes, o "No disponible".
