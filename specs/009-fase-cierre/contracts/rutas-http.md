# Contrato: rutas HTTP de la fase de Cierre (spec 009)

Todas en `routes/web/cierre.php`, grupo `interno`. Las del proyecto tienen el prefijo `/proyectos/{proyecto}/cierre` y el nombre `cierre.`.

## Respuestas comunes (rutas del proyecto)

| Situación | Respuesta |
|---|---|
| Invitado | 302 a `/iniciar-sesion` |
| Gerente de otro proyecto | 404 y `acceso.denegado` en la bitácora |
| Superadmin en una consulta | 200, sin acciones |
| Superadmin en una gestión (formularios GET y POST/PUT/DELETE) | 403 con el mensaje de solo lectura y bitácora |
| Gerente asignado con impedimento (cerrado, en pausa o fuera de Cierre; D-06) | 302 a la pantalla de consulta con el motivo (campo `cierre`) |
| Regla no cumplida (aceptación, consolidación, cierre) | 302 a la pantalla con el motivo (campo `cierre`) |

## Rutas

| Método | URI | Nombre | Permiso |
|---|---|---|---|
| GET | `/` | `cierre.resumen` | ver |
| GET | `/aceptacion` | `cierre.aceptacion.show` | ver |
| POST | `/aceptacion` | `cierre.aceptacion.store` | gestionar |
| GET | `/informe` | `cierre.informe.show` | ver |
| GET | `/informe/editar` | `cierre.informe.edit` | gestionar |
| PUT | `/informe` | `cierre.informe.update` | gestionar |
| POST | `/informe/aprobacion` | `cierre.informe.aprobar` | gestionar |
| DELETE | `/informe/aprobacion` | `cierre.informe.reabrir` | gestionar |
| GET | `/lecciones` | `cierre.lecciones.index` | ver |
| POST | `/lecciones/consolidacion` | `cierre.lecciones.consolidar` | gestionar |
| GET | `/aprobacion` | `cierre.aprobacion.show` | ver |
| POST | `/aprobacion` | `cierre.aprobacion.store` | gestionar |
| GET | `/lecciones-aprendidas` (sin prefijo) | `cierre.biblioteca` | sesión |

Total: 13 rutas.

## Formularios

| Formulario | Campos |
|---|---|
| Aceptación formal | `aceptado_por` (≤ 150), `rol` (≤ 150), `fecha` (AAAA-MM-DD, ≤ hoy), `comentario` (≤ 1000); todos obligatorios |
| Informe | `resumen` (≤ 2000), `conclusiones` (≤ 2000) obligatorios; `comentario_alcance`, `comentario_cronograma`, `comentario_costo`, `comentario_calidad` (≤ 1000) opcionales; `criterios_cumplidos[]` (índices de los criterios de calidad) |
| Aprobación del cierre | Los de `AvanzarFaseRequest` de la 003, sin `fase`: `fecha_aprobacion`, `aprobado_por`, `rol_aprobador`, `comentario` |
| Biblioteca (GET) | `q` (≤ 100), `categoria`, `tipo` (`funciono` \| `mejorar`), `fase`, `dominio`, `page` |
