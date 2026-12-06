# Modelo de datos: spec 002

La 002 crea las dos primeras colecciones propias del sistema (`users` y `auditoria`) y usa la colección de tokens de recuperación del framework. La spec 003 consolidará el modelo de documentos completo; aquí se fijan las convenciones que ella heredará.

## Convenciones (para la 003 y siguientes)

| Aspecto | Decisión |
|---|---|
| Identificadores | `_id` de tipo `ObjectId` generado por MongoDB; en PHP se expone como cadena (`$keyType = 'string'`). |
| Referencias entre documentos | Se guardan como **cadena** con el `ObjectId` (por ejemplo, `actor_id`, `gerente_id`), que es lo que compara `laravel-mongodb` en sus relaciones. |
| Fechas | `UTCDateTime` (UTC) en MongoDB, `CarbonImmutable` en PHP; se muestran en `config('app.display_timezone')` (`America/Guayaquil`). |
| Nombres de campo | En español, salvo los que exige Laravel para autenticar (`name`, `email`, `password`, `remember_token`, `created_at`, `updated_at`) (research D-05). |
| Embebido / referenciado | Se embebe lo que solo tiene sentido dentro del documento y se lee siempre con él (los cambios de una entrada de auditoría); se referencia lo que tiene vida propia (el usuario que actúa). Junto a cada referencia de auditoría se guarda una **instantánea** legible (nombre, descripción) para que la entrada siga siendo comprensible aunque el original cambie. |

## Colección `users` (modelo `App\Models\User`)

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | generado |
| `name` | string | obligatorio, 1-120 caracteres, sin espacios al inicio ni al final |
| `email` | string | obligatorio, formato de correo, ≤ 254 caracteres, **guardado en minúsculas y sin espacios** (mutador), único |
| `password` | string | hash bcrypt (`hashed` cast); **nullable** hasta que la persona establece su primera contraseña |
| `remember_token` | string \| null | lo rota el framework al restablecer la contraseña |
| `rol` | string (enum `Rol`) | `superadmin` \| `administrador`; obligatorio |
| `activo` | bool | `true` al crear |
| `desactivado_en` | fecha \| null | se fija al desactivar y se borra al reactivar |
| `ultimo_acceso_en` | fecha \| null | se actualiza en cada inicio de sesión correcto |
| `created_at`, `updated_at` | fecha | del framework; `created_at` es la "fecha de alta" |

**Ocultos al serializar**: `password`, `remember_token`.

**Índices**

| Nombre | Campos | Opciones | Para qué |
|---|---|---|---|
| `users_email_unique` | `email: 1` | `unique` | FR-014, inicio de sesión |
| `users_rol_activo` | `rol: 1, activo: 1` | — | filtros de la lista, recuento por rol en el panel, regla del último Superadmin |

### Rol (enum `App\Models\Rol`, no persistente como colección)

| Caso | Valor | Etiqueta en la interfaz |
|---|---|---|
| `Superadmin` | `superadmin` | Superadmin |
| `Administrador` | `administrador` | Gerente de proyecto |

### Estados y transiciones del usuario

```text
            alta (Superadmin)
                   │
                   ▼
   ┌──────────── activo ◄────────────┐
   │   (sin contraseña hasta que     │
   │    usa el enlace de alta)       │ reactivar (Superadmin)
   │                                 │
   └── desactivar (Superadmin) ──► desactivado
```

- `activo → desactivado`: no si es el propio Superadmin que actúa, ni si es el último Superadmin activo. Efecto: no puede iniciar sesión; su sesión abierta termina en la siguiente petición; no recibe enlaces.
- `desactivado → activo`: sin restricciones. Conserva su contraseña.
- Cambio de rol: en cualquier estado; no si deja el sistema sin Superadmin activo.
- No existe la transición "eliminar" (FR-017).

## Colección `auditoria` (modelo `App\Models\RegistroAuditoria`)

Documento **inmutable**: solo se inserta (research D-13).

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | generado |
| `ocurrido_en` | fecha | momento de la acción (UTC); lo fija el servicio |
| `accion` | string | código `<area>.<elemento>.<verbo>`, por ejemplo `acceso.sesion.iniciada` |
| `descripcion_accion` | string | texto legible en español, por ejemplo "Inicio de sesión" |
| `actor_id` | string \| null | `_id` del usuario que actúa; `null` si es un visitante o el sistema |
| `actor_nombre` | string | instantánea: nombre del usuario, "Visitante" o "Sistema" |
| `actor_correo` | string \| null | instantánea del correo del usuario, o el **correo intentado** por un visitante (normalizado) |
| `actor_rol` | string \| null | instantánea del rol del usuario en ese momento |
| `elemento_tipo` | string \| null | tipo legible del elemento afectado ("Usuario", "Proyecto"…) |
| `elemento_id` | string \| null | identificador del elemento afectado |
| `elemento_descripcion` | string \| null | instantánea legible (por ejemplo, "Ana Torres <gerente2@pmbok.local>") |
| `proyecto_id` | string \| null | proyecto al que pertenece la acción (lo usan las specs 003+) |
| `cambios` | array de `Cambio` (embebido) | vacío si la acción no cambia datos |
| `datos` | objeto (embebido) | contexto adicional sin secretos: motivo del fallo, ruta denegada, código HTTP… |
| `ip` | string \| null | dirección de red de origen |
| `navegador` | string \| null | `User-Agent`, recortado a 255 caracteres |

### Cambio (embebido en `cambios`)

| Campo | Tipo | Reglas |
|---|---|---|
| `campo` | string | nombre del campo (`rol`, `email`…) |
| `anterior` | mixto \| null | valor anterior; `"(valor protegido)"` si el campo es sensible |
| `nuevo` | mixto \| null | valor nuevo; `"(valor protegido)"` si el campo es sensible |

**Por qué se embebe**: los cambios solo existen dentro de su entrada, se leen siempre con ella y nunca se consultan por separado.

**Por qué se referencia el actor (con instantánea)**: el usuario tiene vida propia y puede cambiar de nombre o de rol; el filtro por persona usa `actor_id` y la lista muestra la instantánea, que refleja la situación en el momento de la acción.

**Campos sensibles (FR-027)**: cualquier clave de `cambios` o de `datos` cuyo nombre contenga `password`, `contrasena`, `token` o `secret` (sin distinguir mayúsculas) se guarda como `"(valor protegido)"`. Nunca se guardan los valores.

**Índices** (todos con `ocurrido_en: -1` al final para servir el orden de la lista; research D-19)

| Nombre | Campos | Para qué |
|---|---|---|
| `auditoria_ocurrido` | `ocurrido_en: -1` | lista sin filtros y rango de fechas |
| `auditoria_actor` | `actor_id: 1, ocurrido_en: -1` | filtro por persona |
| `auditoria_accion` | `accion: 1, ocurrido_en: -1` | filtro por acción y opciones del filtro (`distinct`) |
| `auditoria_tipo` | `elemento_tipo: 1, ocurrido_en: -1` | filtro por tipo de elemento (ordenado por fecha sin ordenar en memoria, research D-29) |
| `auditoria_elemento` | `elemento_tipo: 1, elemento_id: 1, ocurrido_en: -1` | historial de un elemento concreto |
| `auditoria_proyecto` | `proyecto_id: 1, ocurrido_en: -1` | auditoría de un proyecto (specs 003+) |

### Acciones que registra la 002

| Código (`accion`) | Descripción | Elemento | `cambios` / `datos` |
|---|---|---|---|
| `acceso.sesion.iniciada` | Inicio de sesión | Usuario | — |
| `acceso.sesion.fallida` | Inicio de sesión fallido | Usuario (si existe) | `datos.motivo`: `credenciales` \| `cuenta_desactivada` \| `bloqueo` |
| `acceso.sesion.cerrada` | Cierre de sesión | Usuario | `datos.motivo`: `usuario` \| `cuenta_desactivada` |
| `acceso.contrasena.enlace_solicitado` | Petición de enlace de recuperación | Usuario (si existe) | `datos.enviado`: bool (sin revelar nada en pantalla) |
| `acceso.contrasena.restablecida` | Cambio de contraseña | Usuario | `cambios`: `password` protegido |
| `acceso.usuario.creado` | Alta de usuario | Usuario | `cambios`: `name`, `email`, `rol`, `activo` (anterior `null`) |
| `acceso.usuario.editado` | Edición de datos de usuario | Usuario | `cambios`: `name` y/o `email` |
| `acceso.usuario.rol_cambiado` | Cambio de rol | Usuario | `cambios`: `rol` |
| `acceso.usuario.desactivado` | Desactivación de usuario | Usuario | `cambios`: `activo` true → false |
| `acceso.usuario.reactivado` | Reactivación de usuario | Usuario | `cambios`: `activo` false → true |
| `acceso.usuario.enlace_reenviado` | Reenvío del enlace para establecer la contraseña | Usuario | — |
| `acceso.denegado` | Acceso denegado | El recurso, si se conoce | `datos`: `habilidad`, `ruta`, `metodo`, `codigo` (403/404) |

## Colección `password_reset_tokens` (del framework)

Gestionada por el broker de contraseñas de Laravel (research D-10). Un documento por correo.

| Campo | Tipo | Reglas |
|---|---|---|
| `email` | string | correo normalizado |
| `token` | string | **hash** del token (nunca el token en claro) |
| `created_at` | fecha | caducidad lógica a los 60 min (la comprueba el broker) |

**Índices**

| Nombre | Campos | Opciones | Para qué |
|---|---|---|---|
| `password_reset_tokens_email` | `email: 1` | — | búsqueda del broker |
| `password_reset_tokens_ttl` | `created_at: 1` | `expireAfterSeconds: 3600` | limpieza automática de tokens caducados (solo si `created_at` se guarda como fecha; se comprueba en la implementación y, si no, se omite este índice sin afectar a la caducidad lógica) |

## Objetos de valor y contratos en memoria

- **`ElementoAuditado`** (`tipo`, `id`, `descripcion`) y **`Cambio`** (`campo`, `anterior`, `nuevo`): ver [contracts/auditoria.md](contracts/auditoria.md).
- **`AsignadoAGerente`** (interfaz): cualquier recurso que pertenece a un proyecto con un gerente asignado. Ver [contracts/autorizacion-proyectos.md](contracts/autorizacion-proyectos.md).

## Doble de prueba (solo en `tests/`)

- **`ProyectoDePrueba`**: modelo de MongoDB en la colección `proyectos_prueba`, con `nombre` y `gerente_id`, que implementa `AsignadoAGerente`. Solo existe para probar la regla de acceso en la 002; la 003 crea el modelo `Proyecto` real (research D-15).
