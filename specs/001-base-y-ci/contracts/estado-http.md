# Contrato HTTP: estado del sistema

Ambas rutas son públicas (sin autenticación), solo admiten `GET`, viven en `routes/web/estado.php` y usan la misma comprobación (`EstadoSistemaService`).

## GET /estado

Página HTML para personas.

| Situación | Código | Contenido |
|---|---|---|
| Todo operativo | `200` | Página de estado |
| Base de datos no disponible | `503` | Misma página con estado "Degradado" |

**Requisitos del HTML**:

- `<html lang="es">` y `<title>` = `Estado del sistema · {aplicación}`.
- Un único `<h1>`: "Estado del sistema".
- Landmarks `<header>` y `<main>`.
- Datos visibles: aplicación, versión, entorno, fecha y hora de la comprobación (`dd/mm/aaaa HH:MM:SS`, zona `America/Guayaquil`) y estado global en texto ("Operativo" / "Degradado").
- Tabla o lista de dependencias con la etiqueta y el estado en texto ("Operativa" / "No disponible"). El color solo refuerza el texto (WCAG 1.4.1); el contraste es ≥ 4.5:1.
- No contiene mensajes de excepción, cadenas de conexión ni credenciales.

## GET /estado.json

JSON para herramientas (`Content-Type: application/json`). Los códigos son los mismos que en `/estado`.

```json
{
  "aplicacion": "Gestor de proyectos PMBOK",
  "version": "0.1.0",
  "entorno": "local",
  "comprobado_en": "2026-12-05T15:04:05Z",
  "estado": "operativo",
  "dependencias": [
    {
      "nombre": "base_datos",
      "estado": "operativa",
      "latencia_ms": 3
    }
  ]
}
```

| Campo | Valores |
|---|---|
| `estado` | `operativo` \| `degradado` |
| `dependencias[].estado` | `operativa` \| `no_disponible` |
| `dependencias[].latencia_ms` | entero ≥ 0, o `null` si no responde |
| `comprobado_en` | ISO 8601 en UTC |

## GET /up

Ruta de comprobación de vida incluida en Laravel. No consulta la base de datos. Se mantiene sin cambios.

## Uso desde Docker

El `healthcheck` del servicio `app` en `compose.yaml` consulta `GET /up`, para saber si el proceso está vivo, independientemente de la base de datos. La disponibilidad completa se consulta en `/estado.json`.
