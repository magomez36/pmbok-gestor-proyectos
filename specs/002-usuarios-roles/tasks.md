---
description: "Tareas de la spec 002: usuarios, roles, aislamiento y auditoría"
---

# Tareas: Usuarios, roles, aislamiento y auditoría

**Entrada**: documentos de diseño de `specs/002-usuarios-roles/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV). En cada historia, los tests se escriben primero y **deben fallar** antes de implementar. Los tests que tocan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)` (research D-24; `DatabaseTruncation` no funciona con `laravel-mongodb`).

**Organización**: las tareas se agrupan por historia de usuario para implementarlas y probarlas por separado.

**Ejecución**: todo dentro de Docker. Ejemplo: `docker compose exec app vendor/bin/pest --filter=Acceso`. Antes de cada commit: `docker compose exec app composer calidad`.

**Commits**: uno por tarea o grupo pequeño, con el formato `tipo(spec-002): …` (`AGENTS.md`).

**Vistas**: antes de escribir los formularios se consulta la skill `modern-web-guidance` (research D-23).

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[US1]…[US6]**: historia de [spec.md](spec.md) a la que pertenece.

---

## Fase 1: Setup (infraestructura compartida)

**Propósito**: MongoDB con transacciones (réplica de un nodo), correo local con Mailpit, migraciones en el arranque y configuración de tests.

- [X] T001 Convertir el servicio `mongodb` en réplica de un nodo (`--replSet rs0`, `healthcheck` que inicia la réplica y espera a `isWritablePrimary`) y añadir el servicio `mailpit` (`axllent/mailpit`, interfaz en `127.0.0.1:${MAILPIT_PORT:-8025}:8025`, SMTP 1025 solo en la red interna, `restart: unless-stopped`) y las variables `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025` en `environment` del servicio `app` en compose.yaml (research D-11)
- [X] T002 [P] Actualizar .env.example: bloque de correo para Mailpit (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`, `MAILPIT_PORT=8025`) y comentario sobre las credenciales de prueba (research D-11, D-26)
- [X] T003 [P] Añadir `force="true"` a `MAIL_MAILER=array` en phpunit.xml para que las variables del contenedor no envíen correos reales en los tests (research D-11)
- [X] T004 [P] Añadir `php artisan migrate --force --no-interaction` al arranque en docker/app/entrypoint.sh, después de `key:generate` y antes del `exec` (research D-25)
- [X] T005 [P] Sustituir el servicio `mongodb` del job por un paso que arranca `mongo:8 --replSet rs0` con `docker run` y espera al primario (miembro `127.0.0.1:27017`) en .github/workflows/ci.yml (research D-14)
- [X] T005b Punto de control: réplica `PRIMARY` (`rs.status()`), una transacción de prueba hace rollback de dos colecciones; `docker compose up -d` → `app`, `mongodb` y `mailpit` en marcha; <http://localhost:8025> responde; `composer calidad` sigue en verde con los 85 tests de la 001

**Commit sugerido**: `chore(spec-002): Mailpit en Docker Compose y migraciones en el arranque`

---

## Fase 2: Fundacional (prerrequisitos que bloquean)

**Propósito**: usuario con rol y estado, bitácora escribible, índices, traducciones, componentes de formulario, grupo `interno` y registro de denegaciones. **Ninguna historia empieza antes de que esta fase termine.**

### Tests fundacionales (primero; deben fallar)

- [X] T006 [P] Test unitario del enum en tests/Unit/Acceso/RolTest.php: valores `superadmin`/`administrador` y etiquetas "Superadmin"/"Gerente de proyecto" (data-model.md → `Rol`)
- [X] T007 [P] Test del modelo en tests/Feature/Acceso/UserModelTest.php: correo normalizado a minúsculas y sin espacios (data-model.md → `users.email`), `password` hasheada y oculta al serializar (data-model.md → `users.password`), `rol` casteado a `Rol` (data-model.md → `users.rol`), `activo` booleano (data-model.md → `users.activo`), `esSuperadmin()`/`esGerente()` solo si está activo, y comprobación de que `DatabaseTruncation` funciona con `laravel-mongodb` (si no, cambiar a `DatabaseMigrations` y anotarlo en research D-24)
- [X] T008 [P] Tests unitarios de los objetos de valor en tests/Unit/Acceso/Auditoria/CambiosTest.php: `Cambio`, `Cambios::entre()` (solo campos que cambian, enums → `value`, fechas → ISO 8601 UTC, `[]` sin diferencias) y `Cambios::delModelo()` (sin `updated_at`), y `ElementoAuditado::deUsuario()` (contracts/auditoria.md)
- [X] T009 [P] Tests del servicio en tests/Feature/Acceso/Auditoria/AuditoriaTest.php: registra todos los campos de data-model.md → `auditoria` (`ocurrido_en`, `accion`, `descripcion_accion`, `actor_*`, `elemento_*`, `proyecto_id`, `cambios`, `datos`, `ip`, `navegador` recortado a 255); actor = usuario autenticado, "Visitante" con `correoIntentado` normalizado, o "Sistema" en consola; claves sensibles (`password`, `contrasena`, `token`, `secret`, sin distinguir mayúsculas) en `cambios` y `datos` → `"(valor protegido)"` (FR-027); propaga la excepción si no puede escribir y, llamado dentro de una transacción, su fallo deshace también el cambio de quien lo llama (FR-030, research D-14)
- [X] T010 [P] Tests de inmutabilidad en tests/Feature/Acceso/Auditoria/RegistroAuditoriaInmutableTest.php: `save()` de una entrada existente y `delete()` lanzan `LogicException` y la entrada no cambia (FR-026, research D-13)
- [X] T011 [P] Test de la migración en tests/Feature/Acceso/IndicesTest.php: existen los índices de data-model.md (`users_email_unique` único, `users_rol_activo`, los seis `auditoria_*` (incluido `auditoria_tipo`, añadido en la historia 5), `password_reset_tokens_email` y, si aplica, el TTL) y el índice único rechaza un correo duplicado
- [X] T012 [P] Test del middleware en tests/Feature/Acceso/AsegurarCuentaActivaTest.php con una ruta de prueba en el grupo `interno`: visitante → `/iniciar-sesion` guardando la URL pedida; usuario activo → `200`; usuario desactivado con sesión → sesión cerrada, redirección a `/iniciar-sesion` con el aviso de cuenta desactivada y entrada `acceso.sesion.cerrada` con `datos.motivo = cuenta_desactivada` (FR-004, FR-006)
- [X] T013 [P] Test del registro de denegaciones en tests/Feature/Acceso/RegistroDenegacionesTest.php con rutas de prueba: una `AuthorizationException` (403) y un `denyAsNotFound` (404) crean `acceso.denegado` con `datos.habilidad`, `datos.ruta`, `datos.metodo` y `datos.codigo`; un `@can` falso en una vista **no** crea entrada; las páginas 403/404/419 están en español (FR-021, FR-022, research D-16, D-17)
- [X] T014 [P] Tests de los componentes en tests/Feature/Acceso/ComponentesFormularioTest.php renderizando una vista de prueba: `<label for>` asociado al `id`, `aria-invalid="true"` y `aria-describedby` hacia el error en línea cuando hay error, `autocomplete` propagado, resumen de errores con `role="alert"` y enlaces `#campo` (FR-033, research D-23)

### Implementación fundacional

- [X] T015 [P] Crear el enum `Rol` con `etiqueta()` en app/Models/Rol.php (data-model.md → `Rol`)
- [X] T016 Reescribir app/Models/User.php: extender `MongoDB\Laravel\Auth\User`, colección `users`, `fillable` y `hidden` según data-model.md → `users` (`name`, `email`, `password`, `rol`, `activo`, `desactivado_en`, `ultimo_acceso_en`), casts (`password` hashed, `rol` → `Rol`, `activo` bool, fechas `immutable_datetime`), mutador de `email` (data-model.md → `users.email`), `esSuperadmin()`, `esGerente()` y docblocks `@property` para Larastan (research D-05)
- [X] T017 [P] Actualizar database/factories/UserFactory.php: `rol` administrador y `activo` true por defecto; estados `superadmin()`, `gerente()`, `desactivado()` y `sinContrasena()` (data-model.md → `users.password` nullable)
- [X] T018 [P] Crear el modelo inmutable app/Models/RegistroAuditoria.php (colección `auditoria`, casts de `ocurrido_en` y `cambios`/`datos` como array, eventos `updating`/`deleting` que lanzan `LogicException`; data-model.md → `auditoria`) y su factory database/factories/RegistroAuditoriaFactory.php
- [X] T019 [P] Crear los objetos de valor app/Services/Acceso/Auditoria/ElementoAuditado.php, app/Services/Acceso/Auditoria/Cambio.php y app/Services/Acceso/Auditoria/Cambios.php (contracts/auditoria.md)
- [X] T020 Implementar el servicio app/Services/Acceso/Auditoria/Auditoria.php con `registrar()` según contracts/auditoria.md (resolución del actor, IP, navegador, protección de campos sensibles; data-model.md → `auditoria.ocurrido_en`, `auditoria.actor_correo`, `auditoria.navegador`, `auditoria.cambios`, `auditoria.datos`)
- [X] T021 Crear la migración database/migrations/2026_12_05_000001_crear_indices_de_acceso.php con los índices de data-model.md (`users`, `auditoria`, `password_reset_tokens`; el TTL solo si `created_at` se guarda como fecha, comprobándolo en el test T011)
- [X] T022 [P] Crear las traducciones lang/es/auth.php, lang/es/passwords.php, lang/es/pagination.php y lang/es/validation.php (reglas usadas y atributos `name` → "nombre", `email` → "correo", `password` → "contraseña", `rol` → "rol", `desde`, `hasta`…) (FR-034, research D-22)
- [X] T023 [P] Crear los componentes accesibles resources/views/components/formulario/campo.blade.php, resources/views/components/formulario/resumen-errores.blade.php y resources/views/components/formulario/boton.blade.php, con foco visible de 2 px y contraste ≥ 3:1 (FR-033, research D-23; consultar `modern-web-guidance`)
- [X] T024 [P] Crear las páginas de error en español resources/views/errors/403.blade.php, resources/views/errors/404.blade.php y resources/views/errors/419.blade.php (contracts/rutas-http.md → "Páginas de error", research D-17)
- [X] T025 Crear app/Http/Middleware/Acceso/AsegurarCuentaActiva.php (cierra la sesión, invalida y regenera el token, registra `acceso.sesion.cerrada` con motivo `cuenta_desactivada` y redirige con aviso) (FR-006, research D-09)
- [X] T026 Actualizar app/Providers/AppServiceProvider.php: grupo de middleware `interno` (`auth`, `auth.session`, `AsegurarCuentaActiva`), `Gate::policy` de las Policies del área `Acceso` (se irán añadiendo) y callback `renderable` para `AuthorizationException` que registra `acceso.denegado` y devuelve `null` (research D-09, D-16)
- [X] T027 Actualizar resources/views/layouts/app.blade.php: zona de avisos (`session('status')`) con `role="status"`, cabecera con nombre y rol del usuario y botón "Cerrar sesión" si hay sesión, y `<nav aria-label="Principal">` con los enlaces según `@can` (se completa en cada historia) (FR-032)
- [X] T028 Crear routes/web/acceso.php (vacío con el comentario de la spec) y ejecutar los tests T006-T014: deben pasar todos

**Punto de control**: base lista; las historias pueden empezar.

**Commits sugeridos**: `test(spec-002): tests fundacionales…`, `feat(spec-002): usuario con rol y estado sobre MongoDB`, `feat(spec-002): servicio de auditoría inmutable`, `feat(spec-002): grupo interno, componentes de formulario y páginas de error`

---

## Fase 3: Historia 1 - Iniciar y cerrar sesión (P1) 🎯 MVP

**Objetivo**: entrar con correo y contraseña, salir, y que las cuentas desactivadas no entren.

**Prueba independiente**: quickstart §2.

### Tests de la historia 1 (primero; deben fallar)

- [X] T029 [P] [US1] Tests unitarios/feature del servicio en tests/Feature/Acceso/AutenticacionServiceTest.php: credenciales correctas → sesión iniciada, `ultimo_acceso_en` actualizado (data-model.md → `users.ultimo_acceso_en`) y entrada `acceso.sesion.iniciada`; correo en mayúsculas → entra; contraseña errónea, correo inexistente y cuenta desactivada → mismo error genérico y `acceso.sesion.fallida` con `datos.motivo` `credenciales`/`cuenta_desactivada` y `actor_correo` = correo intentado; 5 fallos → bloqueo de 60 s con motivo `bloqueo`; si la auditoría falla, **no** se inicia sesión y `ultimo_acceso_en` no cambia (rollback) (FR-001 a FR-003, FR-030, research D-08, D-14)
- [X] T030 [P] [US1] Tests HTTP en tests/Feature/Acceso/SesionTest.php: `GET /iniciar-sesion` (200, `lang="es"`, un `h1`, etiquetas, `autocomplete="username"`/`current-password`, enlace a recuperar); `POST` correcto → redirige a la URL pedida o a `/`; error → vuelve con el correo conservado y el error en línea; usuario con sesión en `/iniciar-sesion` → `/`; `POST /cerrar-sesion` → sesión invalidada, aviso y `acceso.sesion.cerrada`; si la auditoría del cierre falla, la sesión se cierra igual y el error va al log; `config('session.lifetime')` es 120 (FR-004, FR-005, FR-030; contracts/rutas-http.md → "Sesión")
- [X] T031 [P] [US1] Test de sesiones tras cambiar la contraseña en tests/Feature/Acceso/SesionesInvalidadasTest.php: con `auth.session`, una sesión abierta deja de valer cuando cambia el hash de la contraseña (FR-010, research D-09)

### Implementación de la historia 1

- [X] T032 [US1] Implementar app/Services/Acceso/AutenticacionService.php (`iniciarSesion(correo, contraseña, ip)`: limitador `correo|ip`, `Auth::validate`, comprobación de `activo` (data-model.md → `users.activo`), transacción con la actualización de `ultimo_acceso_en` (data-model.md → `users.ultimo_acceso_en`) y la entrada de auditoría, `Auth::login` después del commit, regeneración de sesión; `cerrarSesion()`: auditoría tolerante a fallos y `Auth::logout`) (research D-08, D-09, D-14)
- [X] T033 [P] [US1] Crear app/Http/Requests/Acceso/IniciarSesionRequest.php (correo obligatorio con formato, contraseña obligatoria; mensajes en español)
- [X] T034 [US1] Crear app/Http/Controllers/Acceso/SesionController.php (`create`, `store`, `destroy`) delegando en el servicio
- [X] T035 [US1] Crear la vista resources/views/acceso/sesion/iniciar.blade.php con los componentes de formulario (contracts/rutas-http.md → "Sesión")
- [X] T036 [US1] Registrar en routes/web/acceso.php las rutas `login`, `login.store` (`guest`) y `logout` (`interno`) y ejecutar T029-T031: deben pasar

**Punto de control**: con un usuario creado por factory se puede entrar y salir.

---

## Fase 4: Historia 2 - Aislamiento por proyecto (P1)

**Objetivo**: regla única de acceso por proyecto lista para la 003, probada con un doble.

**Prueba independiente**: los tests de esta fase (no hay pantallas: los proyectos llegan con la 003).

### Tests de la historia 2 (primero; deben fallar)

- [X] T037 [P] [US2] Crear el doble tests/Feature/Acceso/Dobles/ProyectoDePrueba.php (modelo de MongoDB, colección `proyectos_prueba`, campos `nombre` y `gerente_id`, implementa `AsignadoAGerente`; data-model.md → "Doble de prueba")
- [X] T038 [P] [US2] Tests de la regla en tests/Feature/Acceso/Proyectos/AccesoProyectosTest.php: matriz completa de contracts/autorizacion-proyectos.md con un dataset (Superadmin, gerente asignado, gerente ajeno, proyecto sin gerente, Superadmin desactivado, gerente desactivado) × (`ver`, `gestionar`, `administrar`), comprobando `allowed()`, el código 403/404 y el mensaje en español (FR-019, FR-023, SC-004)
- [X] T039 [P] [US2] Tests de listados en tests/Feature/Acceso/Proyectos/LimitarConsultaTest.php: el Superadmin recibe todos, un gerente solo los suyos, un usuario desactivado ninguno; con `campoGerente` personalizado (FR-020)
- [X] T040 [P] [US2] Tests de Gates, Policy base y HTTP en tests/Feature/Acceso/Proyectos/PoliticaDeProyectoTest.php: una Policy de prueba que extiende `PoliticaDeProyecto` y los Gates `proyecto.ver`/`proyecto.gestionar`/`proyecto.administrar` dan los mismos resultados que el servicio; rutas de prueba en el grupo `interno` devuelven 200/403/404 según la matriz y crean `acceso.denegado`; un visitante es redirigido al inicio de sesión (FR-021, FR-023)

### Implementación de la historia 2

- [X] T041 [P] [US2] Crear la interfaz app/Services/Acceso/Proyectos/AsignadoAGerente.php (contracts/autorizacion-proyectos.md)
- [X] T042 [US2] Implementar app/Services/Acceso/Proyectos/AccesoProyectos.php (`ver`, `gestionar`, `administrar` con `Response` y mensajes de contracts/autorizacion-proyectos.md; `limitarConsulta`) (research D-01, D-15)
- [X] T043 [US2] Crear la Policy base app/Policies/Acceso/PoliticaDeProyecto.php (`view`, `update`, `delete`, `administrar`)
- [X] T044 [US2] Registrar los Gates `proyecto.ver`, `proyecto.gestionar` y `proyecto.administrar` en app/Providers/AppServiceProvider.php y ejecutar T038-T040: deben pasar

**Punto de control**: la 003 puede aplicar la regla a `Proyecto` siguiendo contracts/autorizacion-proyectos.md.

---

## Fase 5: Historia 3 - Gestión de usuarios por el Superadmin (P2)

**Objetivo**: el Superadmin crea, edita, cambia el rol, desactiva, reactiva y reenvía el enlace, con auditoría.

**Prueba independiente**: quickstart §3.

### Tests de la historia 3 (primero; deben fallar)

- [X] T045 [P] [US3] Tests de la Policy en tests/Feature/Acceso/UsuarioPolicyTest.php: `viewAny`, `create`, `update`, `cambiarRol`, `desactivar`, `reactivar`, `reenviarEnlace` permitidos al Superadmin activo y denegados al gerente y al Superadmin desactivado; `desactivar` sobre sí mismo denegado (FR-013, FR-016, FR-022, FR-023)
- [X] T046 [P] [US3] Tests del servicio en tests/Feature/Acceso/GestionUsuariosServiceTest.php: crear (correo normalizado, `activo` true, sin contraseña, `EstablecerContrasena` enviada con `Notification::fake()`, `acceso.usuario.creado` con cambios); editar nombre/correo (`acceso.usuario.editado` con anterior y nuevo); cambiar rol (`acceso.usuario.rol_cambiado`; editar ambos → dos entradas); desactivar (`desactivado_en` fijado, `acceso.usuario.desactivado`) y reactivar (`desactivado_en` a null); el último Superadmin activo no se puede desactivar ni cambiar de rol; un Superadmin no se desactiva a sí mismo; reenviar enlace solo a activos (invalida el anterior; `acceso.usuario.enlace_reenviado`); si la auditoría falla, la transacción deshace cada acción (el alta no queda guardada; la edición no se aplica) y no se envía ningún correo (FR-013 a FR-018, FR-030; data-model.md → `users.activo`, `users.desactivado_en`, `users.rol`)
- [X] T047 [P] [US3] Tests de validación en tests/Feature/Acceso/UsuarioRequestsTest.php: nombre obligatorio ≤ 120 (data-model.md → `users.name`), correo obligatorio con formato ≤ 254 y único sin distinguir mayúsculas (data-model.md → `users.email`), rol dentro del enum (data-model.md → `users.rol`); en la edición el correo propio no cuenta como duplicado; mensajes en español
- [X] T048 [P] [US3] Tests HTTP en tests/Feature/Acceso/UsuariosHttpTest.php: listado con búsqueda (nombre o correo), filtros de rol y estado, paginación de 25 y estado vacío; crear/editar/desactivar (con página de confirmación sin JS)/reactivar/reenviar con sus avisos; errores en línea con datos conservados; gerente → 403 en todas las rutas; usuario inexistente → 404; tras cambiar el rol o desactivar a un usuario con la sesión abierta, su **siguiente petición** ya usa los permisos nuevos o lo saca del sistema (FR-018); estructura accesible de los formularios (FR-033; contracts/rutas-http.md → "Usuarios")

### Implementación de la historia 3

- [X] T049 [P] [US3] Crear la notificación app/Notifications/Acceso/EstablecerContrasena.php en español (contracts/rutas-http.md → "Correos"; FR-011)
- [X] T050 [P] [US3] Crear app/Policies/Acceso/UsuarioPolicy.php y registrarla con `Gate::policy` en app/Providers/AppServiceProvider.php
- [X] T051 [US3] Implementar app/Services/Acceso/GestionUsuariosService.php (`crear`, `actualizar`, `desactivar`, `reactivar`, `reenviarEnlace`, `listar` con búsqueda escapada y filtros, `contarActivosPorRol`; transiciones de data-model.md → `users.activo` y `users.desactivado_en` y cambios de data-model.md → `users.rol`; cada cambio y su entrada en una transacción y los correos después del commit) (research D-14, D-18)
- [X] T052 [P] [US3] Crear app/Http/Requests/Acceso/CrearUsuarioRequest.php, app/Http/Requests/Acceso/ActualizarUsuarioRequest.php y app/Http/Requests/Acceso/FiltrarUsuariosRequest.php (reglas de data-model.md → `users.name`, `users.email`, `users.rol`)
- [X] T053 [US3] Crear app/Http/Controllers/Acceso/UsuarioController.php, app/Http/Controllers/Acceso/EstadoUsuarioController.php y app/Http/Controllers/Acceso/EnlaceUsuarioController.php (delgados, `authorize` en cada acción; errores de negocio del servicio → errores de validación en el campo correspondiente)
- [X] T054 [US3] Crear las vistas resources/views/acceso/usuarios/index.blade.php (tabla con `caption`, `th scope`, filtros, estado vacío), resources/views/acceso/usuarios/crear.blade.php, resources/views/acceso/usuarios/editar.blade.php (la confirmación es una página propia, research D-18) y resources/views/acceso/usuarios/confirmar-desactivacion.blade.php (consultar `modern-web-guidance`)
- [X] T055 [US3] Registrar las rutas `usuarios.*` en routes/web/acceso.php (grupo `interno`), añadir "Usuarios" al menú del layout con `@can('viewAny', User::class)` en resources/views/layouts/app.blade.php y ejecutar T045-T048: deben pasar

**Punto de control**: el Superadmin gestiona usuarios de punta a punta.

---

## Fase 6: Historia 4 - Recuperar la contraseña (P2)

**Objetivo**: pedir un enlace, recibirlo en Mailpit y establecer una contraseña nueva (también la primera).

**Prueba independiente**: quickstart §4.

### Tests de la historia 4 (primero; deben fallar)

- [X] T056 [P] [US4] Tests del servicio en tests/Feature/Acceso/RecuperacionContrasenaServiceTest.php: cuenta activa → `RestablecerContrasena` enviada (con `Notification::fake()`); cuenta inexistente o desactivada → nada enviado y misma respuesta; segunda petición antes de 60 s → aviso de espera para cualquier correo (exista o no); entrada `acceso.contrasena.enlace_solicitado` con `datos.enviado`; restablecer con token válido → contraseña cambiada, token borrado, `remember_token` nuevo, `acceso.contrasena.restablecida` con `password` protegido; token caducado (> 60 min), usado o manipulado → error; un segundo enlace invalida el primero (FR-007 a FR-010, FR-027, research D-10)
- [X] T057 [P] [US4] Tests HTTP en tests/Feature/Acceso/RecuperacionHttpTest.php: formularios con estructura accesible y `autocomplete` (`username`, `new-password`); política visible; contraseña < 8, sin confirmar o igual al correo → errores en línea; éxito → sesión iniciada y aviso; token inválido → mensaje y enlace a pedir otro; con sesión → redirige a `/` (contracts/rutas-http.md → "Recuperación y primera contraseña")
- [X] T058 [P] [US4] Test del contenido del correo en tests/Feature/Acceso/CorreosTest.php: asunto, saludo, enlace a `password.reset` con el correo, caducidad de 60 minutos y texto "si no lo pediste" en español, para `RestablecerContrasena` y `EstablecerContrasena` (FR-011)

### Implementación de la historia 4

- [X] T059 [P] [US4] Crear la notificación app/Notifications/Acceso/RestablecerContrasena.php (contracts/rutas-http.md → "Correos")
- [X] T060 [US4] Implementar app/Services/Acceso/RecuperacionContrasenaService.php (`solicitarEnlace` con limitador por correo antes de buscar la cuenta; `restablecer` con el broker, contraseña y entrada de auditoría en una transacción, evento `PasswordReset` e inicio de sesión después del commit) (research D-10, D-14)
- [X] T061 [P] [US4] Crear app/Http/Requests/Acceso/SolicitarEnlaceRequest.php y app/Http/Requests/Acceso/RestablecerContrasenaRequest.php (`Password::min(8)`, `confirmed`, `different:email`; FR-009)
- [X] T062 [US4] Crear app/Http/Controllers/Acceso/RecuperacionController.php y app/Http/Controllers/Acceso/RestablecimientoController.php
- [X] T063 [US4] Crear las vistas resources/views/acceso/recuperacion/solicitar.blade.php y resources/views/acceso/recuperacion/restablecer.blade.php
- [X] T064 [US4] Registrar las rutas `password.request`, `password.email`, `password.reset` y `password.store` (`guest`) en routes/web/acceso.php y ejecutar T056-T058: deben pasar

**Punto de control**: la recuperación funciona con `Notification::fake()`; la prueba con Mailpit es de la fase B (T082).

---

## Fase 7: Historia 5 - Consultar la bitácora de auditoría (P2)

**Objetivo**: el Superadmin consulta, filtra y ve el detalle de la bitácora; nadie la modifica.

**Prueba independiente**: quickstart §5.

### Tests de la historia 5 (primero; deben fallar)

- [X] T065 [P] [US5] Tests de la Policy en tests/Feature/Acceso/RegistroAuditoriaPolicyTest.php: `viewAny`/`view` solo Superadmin activo; `update`/`delete` denegados a todos, incluido el Superadmin (FR-026, FR-028)
- [X] T066 [P] [US5] Tests de la consulta en tests/Feature/Acceso/Auditoria/ConsultaAuditoriaTest.php: orden por `ocurrido_en` descendente, 25 por página, filtros por persona (incluido `visitante`), acción, tipo y fechas en `America/Guayaquil` inclusive (data-model.md → `auditoria.ocurrido_en`, `auditoria.actor_id`, `auditoria.accion`, `auditoria.elemento_tipo`), combinados; opciones de filtro con `distinct` (incluye acciones registradas por otras specs)
- [X] T067 [P] [US5] Test de uso de índices en tests/Feature/Acceso/Auditoria/RendimientoAuditoriaTest.php: con 10 000 entradas insertadas en bloque, `explain` (`executionStats`) de la consulta sin filtros, con cada filtro y con una combinación muestra `IXSCAN` (sin `COLLSCAN` ni `SORT` en memoria) y `totalDocsExamined` acotado a la página; **sin medir tiempo** (SC-005, research D-29)
- [X] T068 [P] [US5] Tests HTTP en tests/Feature/Acceso/AuditoriaHttpTest.php: lista con fecha en hora de Guayaquil, persona, acción, elemento e IP; filtros conservados al paginar (`withQueryString`); `hasta` < `desde` → error en línea; estado vacío con "Quitar filtros"; detalle con la tabla Campo/Anterior/Nuevo y "(valor protegido)"; no hay formularios ni rutas de edición o borrado; gerente → 403; ninguna respuesta contiene contraseñas ni tokens (FR-026 a FR-028, SC-006)

### Implementación de la historia 5

- [X] T069 [P] [US5] Crear app/Policies/Acceso/RegistroAuditoriaPolicy.php y registrarla en app/Providers/AppServiceProvider.php
- [X] T070 [US5] Implementar app/Services/Acceso/Auditoria/FiltrosAuditoria.php, app/Services/Acceso/Auditoria/OpcionesFiltroAuditoria.php y app/Services/Acceso/Auditoria/ConsultaAuditoria.php, con un método que devuelve la consulta construida para poder explicarla (contracts/auditoria.md → "ConsultaAuditoria"; research D-19, D-29)
- [X] T071 [P] [US5] Crear app/Http/Requests/Acceso/FiltrarAuditoriaRequest.php (`desde`/`hasta` `date_format:Y-m-d`, `hasta` `after_or_equal:desde`)
- [X] T072 [US5] Crear app/Http/Controllers/Acceso/AuditoriaController.php (`index`, `show`)
- [X] T073 [US5] Crear las vistas resources/views/acceso/auditoria/index.blade.php y resources/views/acceso/auditoria/detalle.blade.php
- [X] T074 [US5] Registrar las rutas `auditoria.index` y `auditoria.show` en routes/web/acceso.php, añadir "Bitácora" al menú con `@can('viewAny', RegistroAuditoria::class)` y ejecutar T065-T068: deben pasar

**Punto de control**: la bitácora es consultable y filtrable; todas las acciones de las historias 1, 3 y 4 aparecen en ella.

---

## Fase 8: Historia 6 - Pantalla de inicio según el rol (P3)

**Objetivo**: `/` lleva a cada persona a su sitio.

**Prueba independiente**: quickstart §6.

### Tests de la historia 6 (primero; deben fallar)

- [X] T075 [P] [US6] Tests HTTP en tests/Feature/Acceso/InicioTest.php: visitante → `/iniciar-sesion`; Superadmin → panel con enlaces a Usuarios, Bitácora y Estado y el número de usuarios activos por rol; gerente → "Mis proyectos" con el estado vacío explicativo y sin enlaces de Superadmin en el menú (FR-031, FR-032)
- [X] T076 [US6] Quitar el test "redirige la raíz a la página de estado" de tests/Feature/Estado/EstadoPaginaTest.php (research D-20)

### Implementación de la historia 6

- [X] T077 [US6] Quitar `Route::redirect('/', '/estado')` de routes/web/estado.php (research D-20)
- [X] T078 [US6] Crear app/Http/Controllers/Acceso/InicioController.php y las vistas resources/views/acceso/panel/superadmin.blade.php y resources/views/acceso/panel/gerente.blade.php
- [X] T079 [US6] Registrar la ruta `inicio` (`/`, grupo `interno`) en routes/web/acceso.php y ejecutar T075: debe pasar

---

## Fase 9: Pulido y aspectos transversales

- [X] T080 Crear database/seeders/Acceso/UsuariosDePruebaSeeder.php (idempotente con `firstOrCreate`, **solo en `local` y `testing`**, usuarios y contraseña de research D-26), llamarlo desde database/seeders/DatabaseSeeder.php y cubrirlo con tests/Feature/Acceso/UsuariosDePruebaSeederTest.php (1 Superadmin y 3 gerentes activos; ejecutarlo dos veces no duplica ni cambia contraseñas; en `production` y en cualquier otro entorno no crea nada) (FR-035)
- [X] T081 Test de catálogo en tests/Feature/Acceso/Auditoria/CatalogoAccionesTest.php: ejecuta cada acción de data-model.md → "Acciones que registra la 002" y comprueba que todas generan su entrada y que ninguna entrada contiene la contraseña ni el token usados (FR-024, SC-006)
- [X] T082 Verificación manual en Docker siguiendo quickstart.md §1-§7 (inicio de sesión con cada rol, recuperación con el correo en Mailpit, gestión de usuarios, bitácora, teclado y axe); medir el tiempo de la primera página de la bitácora con 10 000 entradas (SC-005, D-29); anotar el resultado de cada paso para el PR y marcar como no verificado lo que no se pueda comprobar, con el motivo. *Hecho el 2026-12-05 con curl contra el entorno Docker (resultados en el PR); la revisión con teclado y axe DevTools necesita un navegador y queda para la verificación manual de Manuel, indicada en el PR*
- [X] T083 [P] Actualizar README.md: servicio Mailpit (<http://localhost:8025>), `MAILPIT_PORT`, migraciones en el arranque, `php artisan db:seed` y tabla de credenciales de prueba **solo para local y demostración**, y cómo conectar Compass a la réplica (`directConnection=true`) (FR-035, research D-14)
- [X] T084 [P] Actualizar AGENTS.md (fila de la 002 y archivos nuevos de research D-28) y CLAUDE.md (estado del proyecto: spec 002)
- [X] T085 [P] Actualizar docs/trazabilidad.md: R-2.2 y R-2.8 a `cumplido` con enlace a sus tests; R-2.7, R-2.6 y R-8.1 a `en curso` indicando que la regla y sus tests base están en la 002 y el test sobre proyectos reales en la 003; R-6.1 con la evidencia de Policies y Form Requests
- [X] T086 Ejecutar en local los comandos del CI (`composer calidad` y `php artisan calidad:verificar-marcas --base=origin/main`) y comprobar la cobertura ≥ 80 % de app/Services/Acceso y app/Policies/Acceso en el informe (SC-008). *Hecho el 2026-12-05: Pint (135 archivos), Larastan sin errores, 317 tests, cobertura total 99,5 % (Services y Policies de Acceso ≥ 95,2 %) y sin marcas*
- [X] T087 Ejecutar `/speckit-converge` y, si añade tareas, volver a `/speckit-implement`. *Primera pasada: añadió T090-T093; segunda pasada, tras completarlas: sin tareas nuevas*
- [X] T088 Revisar la rama con el subagente `revisor-spec` y corregir lo que encuentre. *Hecho el 2026-12-05: sin bloqueantes; los 2 hallazgos importantes (tiempo de respuesta del inicio de sesión y fallos del correo) y los menores se corrigieron con su test (research D-30)*
- [X] T089 Push de la rama y PR contra `main` con la plantilla (sin marcas de no verificado sin resolver; uso de IA declarado; archivos compartidos de research D-28 avisados). *PR #6 abierto el 2026-12-05; el CI pasa (calidad y Quality Gate de SonarQube Cloud)*

---

## Dependencias y orden de ejecución

### Entre fases

- **Setup (fase 1)**: sin dependencias.
- **Fundacional (fase 2)**: depende de la fase 1. Bloquea todas las historias.
- **US1 (fase 3)**: depende de la fase 2.
- **US2 (fase 4)**: depende de la fase 2 (no de US1: los tests crean la sesión con `actingAs`).
- **US3 (fase 5)**: depende de la fase 2. Para la verificación manual, de US1 (iniciar sesión).
- **US4 (fase 6)**: depende de la fase 2. Comparte el broker con el reenvío de US3, pero se prueba por separado.
- **US5 (fase 7)**: depende de la fase 2; su verificación manual es más rica con US1, US3 y US4 hechas.
- **US6 (fase 8)**: depende de la fase 2; los enlaces del panel apuntan a US3 y US5 (si no existen, se prueban por ruta con nombre cuando estén).
- **Pulido (fase 9)**: depende de todas las historias.

### Dentro de cada historia

Tests → (fallan) → modelos y objetos de valor → servicios → Form Requests y Policies → controladores → vistas → rutas → (pasan).

### Oportunidades de paralelismo

- Fase 1: T002, T003, T004 y T005 a la vez.
- Fase 2: todos los tests T006-T014 a la vez; después T015, T017, T018, T019, T022, T023 y T024 a la vez.
- Con la fase 2 terminada, US1, US2, US3, US4 y US5 se pueden repartir (en este proyecto lo hace una sola persona, en orden de prioridad).

### Ejemplo en paralelo: historia 3

```text
T045 UsuarioPolicyTest · T046 GestionUsuariosServiceTest · T047 UsuarioRequestsTest · T048 UsuariosHttpTest
→ T049 EstablecerContrasena · T050 UsuarioPolicy · T052 Form Requests
→ T051 GestionUsuariosService → T053 controladores → T054 vistas → T055 rutas y menú
```

### Ejemplo en paralelo: historia 5

```text
T065 · T066 · T067 · T068 (tests)
→ T069 Policy · T071 Form Request
→ T070 consulta → T072 controlador → T073 vistas → T074 rutas y menú
```

## Estrategia de implementación

### MVP (historias P1)

1. Fases 1 y 2.
2. Fase 3 (US1): se puede entrar y salir. **Validar** con quickstart §2.
3. Fase 4 (US2): regla de proyectos lista para la 003. **Validar** con sus tests.

### Entrega incremental

4. US3 → gestión de usuarios (quickstart §3).
5. US4 → recuperación con Mailpit (quickstart §4).
6. US5 → bitácora (quickstart §5).
7. US6 → inicio por rol (quickstart §6).
8. Pulido, verificación manual, converge, revisor-spec y PR.

## Phase 10: Convergence

- [X] T090 Hacer que la petición del enlace de recuperación de una cuenta activa se complete siempre (token y correo) y que el fallo de su auditoría vaya al log, con test de regresión en tests/Feature/Acceso/RecuperacionContrasenaServiceTest.php, per FR-030 (contradicts)
- [X] T091 Crear la página de error resources/views/errors/500.blade.php en español (no se guardó nada y se puede reintentar) y su test en tests/Feature/Acceso/RegistroDenegacionesTest.php, per spec: caso límite "La bitácora no puede escribirse" (missing)
- [X] T092 Añadir a tests/Feature/Acceso/UsuariosHttpTest.php el test de que un usuario reactivado vuelve a iniciar sesión con su contraseña, per US3/AC7 (partial)
- [X] T093 Añadir a tests/Feature/Acceso/RecuperacionHttpTest.php el test de que restablecer la contraseña cierra las otras sesiones abiertas de la cuenta, per US4/AC3 (partial)
