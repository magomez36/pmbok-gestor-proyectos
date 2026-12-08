# Contrato: rutas HTTP de Seguimiento y control (spec 008)

Archivo: `routes/web/control.php`. Prefijo `/proyectos/{proyecto}/control` (así no choca con las rutas de riesgos de la 006 ni con las de lecciones de la 009), nombre `control.` y middleware `interno`.

| Método | URI | Nombre | Permiso |
|---|---|---|---|
| GET | `/valor-ganado?corte=AAAA-MM-DD` | `valor-ganado.show` | ver |
| POST | `/valor-ganado` | `valor-ganado.store` | gestionar |
| GET | `/cambios` | `cambios.index` | ver |
| GET, POST | `/cambios/crear`, `/cambios` | `cambios.create`, `cambios.store` | gestionar |
| GET | `/cambios/{cambio}` | `cambios.show` | ver |
| GET, PUT | `/cambios/{cambio}/editar`, `/cambios/{cambio}` | `cambios.edit`, `cambios.update` | gestionar |
| GET, PUT | `/cambios/{cambio}/analisis` | `cambios.analisis.edit`, `cambios.analisis.update` | gestionar |
| GET, POST | `/cambios/{cambio}/aprobar` | `cambios.aprobar.create`, `cambios.aprobar.store` | gestionar |
| GET, POST | `/cambios/{cambio}/rechazar` | `cambios.rechazar.create`, `cambios.rechazar.store` | gestionar |
| GET | `/lineas-base`, `/lineas-base/{linea}` | `lineas-base.index`, `lineas-base.show` | ver |
| GET | `/riesgos` | `riesgos.index` | ver |
| GET, POST | `/riesgos/{riesgo}/seguimiento` | `riesgos.seguimiento.create`, `riesgos.seguimiento.store` | gestionar |
| GET | `/lecciones` | `lecciones.index` | ver |
| GET, POST | `/lecciones/crear`, `/lecciones` | `lecciones.create`, `lecciones.store` | gestionar |
| GET, PUT | `/lecciones/{leccion}/editar`, `/lecciones/{leccion}` | `lecciones.edit`, `lecciones.update` | gestionar |

| Caso | Respuesta |
|---|---|
| Sin sesión | Redirección al inicio de sesión |
| Gerente ajeno, o registro de otro proyecto | 404 |
| Superadmin en una ruta de "gestionar" | 403 |
| Proyecto cerrado, solicitud decidida o lección consolidada | Vuelta a la pantalla de consulta con el motivo |
| Datos no válidos | Vuelta al formulario con los errores en línea |
