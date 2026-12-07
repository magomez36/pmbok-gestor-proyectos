# Contrato: rutas HTTP de la fase de Inicio (spec 004)

Archivo de rutas: `routes/web/inicio.php` (lo carga `routes/web.php` de la 001). Todas en el grupo de middleware `interno` de la 002 (`auth`, `auth.session`, cuenta activa). Controladores en `app/Http/Controllers/Inicio/`, vistas en `resources/views/inicio/`.

## Respuestas comunes

| Caso | Respuesta |
|---|---|
| Sin sesión | Redirección al inicio de sesión (002) |
| Gerente con un proyecto ajeno (cualquier ruta) | **404**; el intento queda en la bitácora (`acceso.denegado`, 002) |
| Interesado que no es del proyecto de la ruta | **404** (enlace con ámbito) |
| Superadmin en una ruta de gestión (marcada **G**) | **403** con "Como Superadmin tienes acceso de solo lectura al contenido de los proyectos."; queda en la bitácora |
| Superadmin o gerente asignado en una ruta de consulta (marcada **V**) | 200 |
| Gerente asignado con un impedimento del ciclo de vida (D-07) en un formulario **G** | Redirección a la pantalla de consulta correspondiente con el error en `acta` o `interesado` |
| Validación fallida | Redirección atrás con los errores en línea, el resumen y lo escrito (`old()`) |
| Éxito de una acción | Redirección con el aviso de sesión `status` (lo anuncia el layout) |

## Acta de constitución

| Método | URI | Nombre | Acceso | Respuesta |
|---|---|---|---|---|
| GET | `/proyectos/{proyecto}/acta` | `inicio.acta.show` | V | Ficha del acta (datos, estado, aprobación) o estado vacío "Todavía no hay acta de constitución" con "Redactar el acta" si el gerente puede crearla. Fuera de Inicio o cerrado: alerta informativa con el motivo y sin acciones. |
| GET | `/proyectos/{proyecto}/acta/crear` | `inicio.acta.create` | G | Formulario vacío; si ya hay acta, redirección a `inicio.acta.edit` (o a `show` si está aprobada). |
| POST | `/proyectos/{proyecto}/acta` | `inicio.acta.store` | G | Crea en borrador → `inicio.acta.show` con "Acta de constitución guardada como borrador.". Si ya existía (dos pestañas): → `inicio.acta.edit` con el aviso "Este proyecto ya tiene un acta: estás editándola.". |
| GET | `/proyectos/{proyecto}/acta/editar` | `inicio.acta.edit` | G | Formulario con los datos. Acta aprobada: redirección a `show` con el error "El acta está aprobada: retira antes la aprobación para corregirla.". Sin acta: → `create`. |
| PUT | `/proyectos/{proyecto}/acta` | `inicio.acta.update` | G | Guarda → `show` con "Acta de constitución actualizada.". |
| GET | `/proyectos/{proyecto}/acta/aprobar` | `inicio.acta.aprobacion.create` | G | Formulario: sponsor (nombre y cargo, solo lectura), fecha de la aprobación y comentario. Acta no en borrador: → `show` con el error. |
| POST | `/proyectos/{proyecto}/acta/aprobar` | `inicio.acta.aprobacion.store` | G | Aprueba → `show` con "Aprobación del sponsor registrada. El entregable del acta está completo.". Si ya estaba aprobada: → `show` con el error "El acta ya está aprobada.". |
| GET | `/proyectos/{proyecto}/acta/retirar-aprobacion` | `inicio.acta.aprobacion.confirmar-retirada` | G | `x-ui.confirmacion` (modo página) con las consecuencias. Acta no aprobada: → `show` con el error. |
| POST | `/proyectos/{proyecto}/acta/retirar-aprobacion` | `inicio.acta.aprobacion.retirar` | G | Retira → `inicio.acta.edit` con "Aprobación retirada: el acta vuelve a borrador.". |

### Campos del formulario del acta

| Campo | Componente | Regla |
|---|---|---|
| `objetivo` | `x-formulario.area-texto` | requerido, ≤ 2000 |
| `justificacion` | `x-formulario.area-texto` | requerido, ≤ 2000 |
| `alcance_alto_nivel` | `x-formulario.area-texto` | requerido, ≤ 4000 |
| `presupuesto` | `x-formulario.campo` `inputmode="decimal"` | requerido, formato `^\d{1,3}(\.\d{3})*(,\d{1,2})?$` o `^\d+(,\d{1,2})?$`, > 0, ≤ 1.000.000.000,00 (D-10) |
| `fecha_inicio_preliminar` | `x-formulario.fecha` | requerido, `Y-m-d` |
| `fecha_fin_preliminar` | `x-formulario.fecha` | requerido, `Y-m-d`, posterior a la de inicio |
| `patrocinador_nombre` | `x-formulario.campo` | requerido, ≤ 150 |
| `patrocinador_cargo` | `x-formulario.campo` | requerido, ≤ 150 |
| `patrocinador_correo` | `x-formulario.campo` `type="email"` | opcional, email, ≤ 254 |
| `supuestos` | `x-formulario.area-texto` | requerido; uno por línea; de 1 a 20 líneas no vacías de ≤ 500 (D-12) |
| `restricciones` | `x-formulario.area-texto` | igual que `supuestos` |

### Campos de la aprobación

| Campo | Componente | Regla |
|---|---|---|
| `fecha_aprobacion` | `x-formulario.fecha` con `max` = hoy en `Fechas::zona()` | requerido, `Y-m-d`, no posterior a hoy en `Fechas::zona()` |
| `comentario` | `x-formulario.area-texto` | requerido, ≤ 1000 |

## Interesados

| Método | URI | Nombre | Acceso | Respuesta |
|---|---|---|---|---|
| GET | `/proyectos/{proyecto}/interesados` | `inicio.interesados.index` | V | Matriz de poder e interés (D-13) y registro paginado (20, por nombre; `x-ui.tabla` + `x-ui.paginacion`). Estado vacío si no hay ninguno. Aviso informativo si ningún interesado es el sponsor. "Registrar interesado" si no hay impedimento. |
| GET | `/proyectos/{proyecto}/interesados/crear` | `inicio.interesados.create` | G | Formulario con la ayuda de los cuadrantes (D-14). |
| POST | `/proyectos/{proyecto}/interesados` | `inicio.interesados.store` | G | Crea → `index` con "Interesado registrado." |
| GET | `/proyectos/{proyecto}/interesados/{interesado}` | `inicio.interesados.show` | V | Ficha: todos los datos, cuadrante y su estrategia recomendada; "Editar" y "Eliminar…" si no hay impedimento. |
| GET | `/proyectos/{proyecto}/interesados/{interesado}/editar` | `inicio.interesados.edit` | G | Formulario con los datos. |
| PUT | `/proyectos/{proyecto}/interesados/{interesado}` | `inicio.interesados.update` | G | Guarda → `show` con "Interesado actualizado." |
| GET | `/proyectos/{proyecto}/interesados/{interesado}/eliminar` | `inicio.interesados.confirmar-eliminacion` | G | `x-ui.confirmacion` (modo página). Si es audiencia de una comunicación: → `show` con el error "No se puede eliminar: forma parte de la audiencia de N comunicaciones del plan. Quítalo antes de esas comunicaciones." |
| DELETE | `/proyectos/{proyecto}/interesados/{interesado}` | `inicio.interesados.destroy` | G | Elimina → `index` con "Interesado eliminado." (y, si era el último, "El registro de interesados vuelve a estar pendiente."). |

### Campos del formulario del interesado

| Campo | Componente | Regla |
|---|---|---|
| `nombre` | `x-formulario.campo` | requerido, ≤ 150 |
| `cargo` | `x-formulario.campo` (etiqueta "Rol o cargo") | requerido, ≤ 150 |
| `organizacion` | `x-formulario.campo` | requerido, ≤ 150 |
| `correo` | `x-formulario.campo` `type="email"` | opcional, email, ≤ 254 |
| `es_interno` | `x-formulario.opciones` (Interno / Externo) | requerido, `1` o `0` |
| `poder` | `x-formulario.opciones` (1 Muy bajo … 5 Muy alto) | requerido, entero 1-5 |
| `interes` | `x-formulario.opciones` (1 Muy bajo … 5 Muy alto) | requerido, entero 1-5 |
| `estrategia` | `x-formulario.area-texto` | requerido, ≤ 1000 |
| `es_patrocinador` | `x-formulario.opciones` (Sí / No) | requerido, `1` o `0` |

## Elementos comunes de las pantallas

- `@section('progreso-ciclo')` con `@include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])` (FR-018).
- `x-ui.encabezado-pagina` con migas `[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], [<pantalla>]]`.
- `x-formulario.resumen-errores` en todas las pantallas (también muestra los errores de impedimento en `acta`/`interesado` con `x-formulario.error`).
- La ficha del acta enlaza con el registro de interesados y al revés.
- Ninguna vista escribe colores ni estilos propios ni hace nada especial para el modo oscuro; fechas con `x-ui.fecha`; dinero con `Dinero::formatear()`.
