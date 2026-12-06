# Contrato HTTP: rutas de la spec 002

Todas las rutas están en `routes/web/acceso.php`. Respuestas HTML (Blade) en español. Los formularios usan `POST` con token CSRF (los métodos `PUT`/`PATCH` se envían con `@method`).

**Middleware**

- `guest`: solo visitantes; un usuario con sesión es redirigido a `/`.
- `interno` (grupo, research D-09): `auth` (visitante → `/iniciar-sesion`, guardando la URL pedida), `auth.session` (invalida sesiones con contraseña antigua) y `AsegurarCuentaActiva` (cuenta desactivada → cierra sesión → `/iniciar-sesion` con aviso).
- `can:` / `authorize()`: denegación → `403` (o `404`, research D-01), con entrada `acceso.denegado` en la bitácora (D-16).

## Sesión

| Método | Ruta | Nombre | Middleware | Respuesta |
|---|---|---|---|---|
| GET | `/iniciar-sesion` | `login` | `guest` | Formulario: correo (`autocomplete="username"`), contraseña (`autocomplete="current-password"`), enlace "¿Olvidaste tu contraseña?". Muestra el aviso de sesión (`status`) si existe. |
| POST | `/iniciar-sesion` | `login.store` | `guest` | Éxito → `302` a la URL pedida o `/`, sesión regenerada. Error de credenciales o cuenta desactivada → `302` atrás con error en `email`: "El correo o la contraseña no son correctos." y el correo conservado. Bloqueo → error "Demasiados intentos. Vuelve a intentarlo en N segundos." |
| POST | `/cerrar-sesion` | `logout` | `interno` | `302` a `/iniciar-sesion` con aviso "Has cerrado la sesión."; sesión invalidada y token CSRF regenerado. |

## Recuperación y primera contraseña

| Método | Ruta | Nombre | Middleware | Respuesta |
|---|---|---|---|---|
| GET | `/recuperar-contrasena` | `password.request` | `guest` | Formulario con un campo de correo. |
| POST | `/recuperar-contrasena` | `password.email` | `guest` | Siempre `302` atrás con el aviso "Si el correo está registrado y activo, recibirás un enlace para restablecer la contraseña. Revisa también la carpeta de spam." Si se repite antes de 60 s: aviso "Ya enviamos una solicitud hace menos de un minuto. Espera un momento antes de pedir otra." (igual exista o no la cuenta). |
| GET | `/restablecer-contrasena/{token}?email=…` | `password.reset` | `guest` | Formulario: correo (precargado, `autocomplete="username"`), contraseña nueva y confirmación (`autocomplete="new-password"`), con la política visible ("Al menos 8 caracteres"). |
| POST | `/restablecer-contrasena` | `password.store` | `guest` | Éxito → contraseña cambiada, enlace invalidado, otras sesiones invalidadas, sesión iniciada → `302` a `/` con aviso "Tu contraseña se ha actualizado." Token caducado, usado o inválido → `302` atrás con error "El enlace no es válido o ha caducado. Pide uno nuevo." y enlace a `/recuperar-contrasena`. Validación → errores en línea. |

## Inicio

| Método | Ruta | Nombre | Middleware | Respuesta |
|---|---|---|---|---|
| GET | `/` | `inicio` | `interno` | Superadmin → panel de la PMO (accesos a Usuarios, Bitácora y Estado del sistema; usuarios activos por rol). Administrador → panel del gerente ("Mis proyectos" con estado vacío). Visitante → `302` a `/iniciar-sesion`. |

## Usuarios (solo Superadmin; Policy `UsuarioPolicy`)

| Método | Ruta | Nombre | Habilidad | Respuesta |
|---|---|---|---|---|
| GET | `/usuarios?buscar=&rol=&estado=&page=` | `usuarios.index` | `viewAny` | Tabla paginada (25): nombre, correo, rol, estado, fecha de alta, último acceso y acciones. Estado vacío con enlace a "Nuevo usuario" o a quitar filtros. |
| GET | `/usuarios/crear` | `usuarios.create` | `create` | Formulario: nombre, correo, rol (radio con descripción de cada rol). |
| POST | `/usuarios` | `usuarios.store` | `create` | `302` a `/usuarios` con aviso "Usuario creado. Le hemos enviado un correo para que establezca su contraseña." Errores → en línea, datos conservados. |
| GET | `/usuarios/{usuario}/editar` | `usuarios.edit` | `update` | Formulario: nombre, correo y rol; zona de estado (desactivar/reactivar) y "Reenviar enlace". |
| PUT | `/usuarios/{usuario}` | `usuarios.update` | `update` (+ `cambiarRol` si cambia el rol) | `302` a `/usuarios` con aviso. Último Superadmin → error en `rol`: "No puedes quitar el rol de Superadmin al último Superadmin activo." |
| POST | `/usuarios/{usuario}/desactivar` | `usuarios.desactivar` | `desactivar` | Requiere confirmación previa en la página `usuarios.desactivar.confirmar` (research D-18). `302` con aviso. Errores: "No puedes desactivar tu propia cuenta." / "No puedes desactivar al último Superadmin activo." |
| GET | `/usuarios/{usuario}/desactivar` | `usuarios.desactivar.confirmar` | `desactivar` | Página de confirmación: explica los efectos, enfoca "Cancelar" y funciona sin JavaScript. |
| POST | `/usuarios/{usuario}/reactivar` | `usuarios.reactivar` | `reactivar` | `302` con aviso "Usuario reactivado." |
| POST | `/usuarios/{usuario}/reenviar-enlace` | `usuarios.reenviar-enlace` | `reenviarEnlace` | Solo usuarios activos. `302` con aviso "Enlace enviado a …". |

Un `{usuario}` inexistente → `404`.

## Bitácora (solo Superadmin; Policy `RegistroAuditoriaPolicy`)

| Método | Ruta | Nombre | Habilidad | Respuesta |
|---|---|---|---|---|
| GET | `/auditoria?persona=&accion=&tipo=&desde=&hasta=&page=` | `auditoria.index` | `viewAny` | Tabla paginada (25), de la más reciente a la más antigua: fecha y hora, persona, acción, elemento, IP y enlace al detalle. Filtros combinables que se conservan al paginar. Estado vacío con "Quitar filtros". `desde`/`hasta` en formato `AAAA-MM-DD`; `hasta` ≥ `desde`. |
| GET | `/auditoria/{registro}` | `auditoria.show` | `view` | Detalle: todos los campos y la tabla "Campo / Valor anterior / Valor nuevo". |

No existen rutas para editar ni borrar entradas (FR-026).

## Páginas de error en español

| Código | Vista | Contenido |
|---|---|---|
| 403 | `errors/403` | "Acceso denegado" + mensaje de la Policy + enlace a `/` |
| 404 | `errors/404` | "Página no encontrada" + enlace a `/` |
| 419 | `errors/419` | "Tu sesión ha caducado" + enlace a `/iniciar-sesion` (D-17) |
| 500 | `errors/500` | "No hemos podido completar la acción" + qué hacer + enlace a `/`. Página autónoma, sin el menú, para pintarse con la base de datos caída (D-30) |

## Correos (Mailpit en local: <http://localhost:8025>)

| Notificación | Cuándo | Asunto | Contenido mínimo (FR-011) |
|---|---|---|---|
| `RestablecerContrasena` | Petición de recuperación de una cuenta activa | "Restablece tu contraseña · Gestor de proyectos PMBOK" | Saludo con el nombre, para qué sirve el enlace, botón "Restablecer contraseña", caducidad (60 minutos) y "Si no lo pediste, ignora este correo: tu contraseña no cambiará." |
| `EstablecerContrasena` | Alta de usuario y reenvío | "Te damos acceso al Gestor de proyectos PMBOK" | Saludo, rol asignado, botón "Establecer mi contraseña", caducidad (60 minutos) y cómo pedir otro enlace ("¿Olvidaste tu contraseña?" o el Superadmin). |
