# Contrato: revisión automática de accesibilidad

`tests/Accesibilidad/auditoria.mjs`, con `npm run accesibilidad`.

## Entrada (variables de entorno)

| Variable | Por defecto | Para qué |
|---|---|---|
| `URL_BASE` | `http://localhost:8080` | Aplicación que se revisa, con los usuarios de demostración |
| `CONTRASENA` | La pública del entorno local | En el CI, la `DEMO_CONTRASENA` del entorno temporal |
| `MUESTRAS` | `1` | Pantallas revisadas de cada tipo por usuario |
| `MODOS` | `claro:1440,claro:768,oscuro:1440,oscuro:768,claro:320` | Combinaciones de esquema de color y ancho |
| `TECLADO` | vacío | `1`: recorre además cada pantalla con Tab (claro, 1440 px) |
| `SALIDA` | `build/accesibilidad/resultado.json` | Archivo con el resultado |
| `CHROMIUM` | el de Playwright | Ruta a otro Chromium |

## Recorrido

1. Inicia sesión con `pmo@`, `gerente1@`, `gerente2@` y `gerente3@pmbok.local`, en paralelo y cada uno en su contexto.
2. Desde `/`, sigue en anchura todos los enlaces internos, salvo descargas (`/exportar/`, `.pdf`, `.xlsx`, `.json`), `/cerrar-sesion`, `/metrics` y `/sistema-de-diseno`. No envía formularios.
3. En cada pantalla HTML y combinación: inyecta axe-core y ejecuta `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa` y `best-practice`; mide el desplazamiento horizontal.

## Problemas que detecta

| Regla | Cuándo |
|---|---|
| Cualquier regla de axe-core | Un incumplimiento, de cualquier impacto |
| `reflujo` | `scrollWidth` del documento mayor que su ancho visible |
| `javascript` | Un error de JavaScript no capturado en la página |
| `http` | La pantalla responde 404 o 5xx |
| `teclado` | Con `TECLADO=1`: un control que no recibe el foco, sin contorno visible o fuera del orden del documento |

## Salida

- Consola: una línea por pantalla (✓ o ✗) y, al final, el resumen y el detalle de cada problema.
- `SALIDA`: `{ resumen: { url, modos, reglas, teclado, pantallas, tipos, analisis, conProblemas, segundos }, pantallas: [{ usuario, tipo, url, estado, problemas: [{ modo, ancho, regla, impacto, ayuda, nodos }] }] }`.
- Código de salida: 0 sin problemas; 1 con alguno.

## En el CI

Paso «Accesibilidad (axe-core)» del job `calidad`, después de la prueba de carga y la captura del panel, contra el entorno temporal (imagen de producción y demostración desplegada): `MODOS=claro:1440,oscuro:768,claro:320`, resultado en `build/monitoreo/accesibilidad.json` (artefacto `monitoreo-pr-N`). Si falla, falla el job.
