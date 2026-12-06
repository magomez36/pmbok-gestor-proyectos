# Research: Usuarios, roles, aislamiento y auditoría (spec 002)

Registro de decisiones de la spec 002. Formato de cada una: **Decisión**, **Justificación** y **Alternativas descartadas**. Las decisiones D-01 a D-04 vienen de `/speckit-clarify`; el resto, de `/speckit-plan`. Manuel autorizó el modo autónomo: en cada caso se adoptó la opción recomendada salvo que contradijera `prompt.md` o la constitución.

Base técnica heredada de la spec 001 (sin cambios de versión): Laravel 13.45, PHP 8.4, `mongodb/laravel-mongodb` 5.12.2, Pest 5, Larastan 3 (nivel 6), Pint, Tailwind CSS 4, MongoDB 8 (que la 002 pasa a réplica de un nodo, D-14). **Esta spec no añade paquetes de Composer ni de npm.**

## Decisiones de /speckit-clarify

### D-01. Alcance del Superadmin sobre los proyectos
- **Decisión:** el Superadmin ve cualquier proyecto y **administra** sus datos generales y la asignación del gerente (pantallas de la 003), pero **no gestiona el contenido** de las fases, que es solo del gerente asignado. Si se le deniega una acción sobre un proyecto que sí puede ver, recibe un 403 explícito; si a un gerente se le deniega un proyecto que no puede ver, recibe un 404.
- **Justificación:** `prompt.md` §2 da al Superadmin "crear proyectos y asignarles un gerente" y "ver todos los proyectos en modo lectura". Distinguir *administrar* (datos del portafolio) de *gestionar* (trabajo del gerente) respeta las dos frases. El 404 evita revelar la existencia de proyectos ajenos; al Superadmin no hace falta ocultárselo.
- **Alternativas descartadas:** Superadmin con escritura total (contradice "modo lectura"); Superadmin sin poder editar ningún dato del proyecto (contradice "crear proyectos y asignarles un gerente").

### D-02. Varios Superadmin
- **Decisión:** el Superadmin puede asignar el rol de Superadmin a otros usuarios. Siempre debe quedar al menos uno activo, y nadie puede desactivarse a sí mismo.
- **Justificación:** una PMO real puede tener más de una persona; la protección del último activo evita dejar el sistema sin administración.
- **Alternativas descartadas:** un único Superadmin fijo (frágil: si se pierde su acceso, no hay forma de administrar desde la aplicación).

### D-03. Enlace de la primera contraseña
- **Decisión:** el alta envía un enlace con el mismo mecanismo que la recuperación (60 minutos, un solo uso). El Superadmin puede reenviarlo ("Reenviar enlace"), lo que invalida el anterior y queda en la bitácora.
- **Justificación:** un solo mecanismo, ya probado por el framework, y sin que el Superadmin conozca contraseñas ajenas (FR-015).
- **Alternativas descartadas:** contraseña temporal fijada por el Superadmin (la conoce otra persona y viaja por canales informales); enlace de invitación con caducidad propia de días (segundo mecanismo de tokens que mantener).

### D-04. Cambio de la propia contraseña con la sesión iniciada
- **Decisión:** fuera de alcance. Para cambiarla se usa "¿Olvidaste tu contraseña?".
- **Justificación:** `prompt.md` solo pide recuperar la contraseña; mantiene la spec pequeña (principio VIII).
- **Alternativas descartadas:** página "Mi cuenta" (más pantallas, más tests, sin requisito que la pida).

## Decisiones de /speckit-plan

### D-05. Modelo de usuario autenticable sobre MongoDB
- **Decisión:** `App\Models\User` extiende `MongoDB\Laravel\Auth\User` (que combina el `User` autenticable de Laravel con `DocumentModel`). Colección `users`. Se mantienen los nombres de campo que espera Laravel (`name`, `email`, `password`, `remember_token`) y se añaden en español los del dominio (`rol`, `activo`, `ultimo_acceso_en`, `desactivado_en`). El correo se guarda normalizado (minúsculas y sin espacios) con un mutador del modelo.
- **Justificación:** es la clase que el paquete oficial proporciona para autenticación. Mantener `name`/`email`/`password` evita configurar a mano el guard, el broker de contraseñas y las reglas `unique`.
- **Alternativas descartadas:** renombrar todo al español (`nombre`, `correo`…), que obliga a sobrescribir el proveedor de usuarios y el broker; un modelo propio sin `Authenticatable` (reinventa el framework).

### D-06. Roles sin paquete de permisos
- **Decisión:** enum respaldado `App\Models\Rol` con dos casos: `Superadmin` (`superadmin`) y `Administrador` (`administrador`, etiqueta "Gerente de proyecto"). El usuario guarda un único `rol` y un booleano `activo`. Los permisos son fijos y se expresan en Policies y Gates.
- **Justificación:** dos roles fijos no justifican un paquete (`spatie/laravel-permission` necesita adaptadores para MongoDB y modela permisos configurables que `prompt.md` no pide). Principio VII: no añadir dependencias sin necesidad.
- **Alternativas descartadas:** `spatie/laravel-permission` (dependencia, colecciones extra, sin soporte oficial de MongoDB); colección `roles` (datos que nunca cambian).

### D-07. Autenticación propia con Blade (sin Breeze ni Fortify)
- **Decisión:** controladores, Form Requests y vistas propias en el área `Acceso`, siguiendo el flujo de Laravel Breeze pero en español y sin registro abierto: `SesionController` (formulario, inicio y cierre de sesión), `RecuperacionController` (pedir enlace) y `RestablecimientoController` (establecer la contraseña). La lógica vive en `App\Services\Acceso\AutenticacionService` y `RecuperacionContrasenaService`, que usan `Auth`, `Password` (broker) y `RateLimiter` del framework.
- **Justificación:** Breeze genera código con registro, verificación de correo y perfil que habría que borrar, y Fortify añade una dependencia y capas que esta spec no necesita. Son pocas pantallas y así cada línea tiene un test propio.
- **Alternativas descartadas:** Laravel Breeze (código en inglés y funciones fuera de alcance); Fortify (dependencia y acciones configurables innecesarias); una SPA (excluida por Manuel).

### D-08. Bloqueo por intentos fallidos
- **Decisión:** `RateLimiter` con la clave `correo|ip` (correo normalizado), 5 intentos y 60 s de espera (FR-003). El mensaje indica los segundos restantes (`auth.throttle`). El bloqueo queda en la bitácora como inicio de sesión fallido con motivo `bloqueo`.
- **Justificación:** es el patrón de Laravel; la clave combinada evita que un atacante bloquee a otra persona desde una red distinta.
- **Alternativas descartadas:** bloquear la cuenta (permite denegar el servicio a cualquiera conociendo su correo).

### D-09. Cuenta desactivada y sesiones
- **Decisión:**
  - Inicio de sesión: `AutenticacionService` valida las credenciales con `Auth::validate()` y comprueba `activo` **antes** de `Auth::login()`. Un usuario desactivado recibe el mismo mensaje genérico (FR-002).
  - Sesión abierta: middleware `App\Http\Middleware\Acceso\AsegurarCuentaActiva`, que cierra la sesión e invalida el token si el usuario ya no está activo, y redirige al inicio de sesión con el aviso (FR-006).
  - Otras sesiones tras cambiar la contraseña: middleware `auth.session` de Laravel (`AuthenticateSession`), que invalida las sesiones cuyo hash de contraseña ya no coincide (FR-010).
  - Grupo de middleware **`interno`** = `auth`, `auth.session` y `AsegurarCuentaActiva`, registrado en `AppServiceProvider`. Todas las rutas internas de esta spec y de las siguientes lo usan.
- **Justificación:** se resuelven FR-006 y FR-010 con piezas del framework sin depender del driver de sesiones (sigue siendo `file`, D-09 de la 001). El grupo con nombre deja una sola forma de proteger rutas para las demás specs.
- **Alternativas descartadas:** sesiones en base de datos para borrarlas por usuario (cambia la configuración de la 001 y MongoDB no tiene driver de sesión oficial en Laravel 13 sin configuración adicional); modificar `bootstrap/app.php` para añadir middleware global (archivo de la 001 y de la 011; `AppServiceProvider` sí es compartido con la 002).

### D-10. Recuperación y primera contraseña
- **Decisión:**
  - Se usa el broker `users` de Laravel con la colección `password_reset_tokens` en MongoDB (probado el 2026-12-05 en el contenedor: `create`, `exists`, `recentlyCreatedToken` y `delete` funcionan sin adaptadores). Caducidad 60 min (ya configurada). Pedir otro enlace borra el anterior (comportamiento del broker).
  - Para no revelar si un correo existe (FR-007), el límite de 1 envío por minuto se aplica con `RateLimiter` sobre la clave del correo **antes** de consultar si existe, y el mensaje de respuesta es siempre el mismo. Las cuentas desactivadas o inexistentes no reciben correo.
  - Dos notificaciones en español: `RestablecerContrasena` (recuperación) y `EstablecerContrasena` (alta y reenvío). Las dos usan el mismo token del broker y la ruta `password.reset`.
  - Política de contraseña: `Password::min(8)` y `different:email` más `confirmed` (FR-009).
  - Tras restablecer: `remember_token` nuevo, evento `PasswordReset`, `Auth::login()` y regeneración de la sesión.
- **Justificación:** un solo mecanismo para recuperar y para la primera contraseña (D-03); la comprobación de "sin revelar existencia" es explícita y testeable.
- **Alternativas descartadas:** `Password::sendResetLink()` directo (su respuesta `RESET_THROTTLED` solo aparece si el correo existe y revelaría la cuenta); reglas de complejidad (mayúsculas, símbolos): NIST SP 800-63B desaconseja reglas de composición y la spec pide 8 caracteres.

### D-11. Correo en desarrollo: Mailpit
- **Decisión:** servicio `mailpit` (imagen `axllent/mailpit`) en `compose.yaml`, siempre activo (no en un perfil), con la interfaz web en `127.0.0.1:${MAILPIT_PORT:-8025}` y el SMTP en el puerto 1025 de la red interna. El servicio `app` recibe `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit` y `MAIL_PORT=1025` en `environment` (igual que `DB_HOST`), para que funcione también con un `.env` ya creado. `.env.example` se actualiza igual. En los tests, `phpunit.xml` fuerza `MAIL_MAILER=array` (`force="true"`) porque las variables del contenedor tienen prioridad sobre las de PHPUnit.
- **Justificación:** sin servicios externos (pedido por Manuel); la recuperación se verifica de punta a punta en local.
- **Alternativas descartadas:** `MAIL_MAILER=log` (no se puede pulsar el enlace como lo haría un usuario); MailHog (sin mantenimiento).

### D-12. Bitácora de auditoría: servicio reutilizable
- **Decisión:** servicio `App\Services\Acceso\Auditoria\Auditoria` con un método principal `registrar(string $accion, string $descripcionAccion, ?ElementoAuditado $elemento = null, array $cambios = [], array $datos = [], ?string $proyectoId = null, ?string $correoIntentado = null): RegistroAuditoria`, objetos de valor `ElementoAuditado` (tipo, id, descripción) y `Cambio` (campo, anterior, nuevo), y el ayudante `Cambios::delModelo(Model $antes)` / `Cambios::entre(array, array)` para calcular diferencias. El servicio resuelve solo el actor (usuario autenticado, visitante o "Sistema" en consola), la IP, el navegador y la fecha. El contrato completo está en [contracts/auditoria.md](contracts/auditoria.md).
  - **Acciones como texto, no como enum:** cada spec usa sus propios códigos (`<area>.<elemento>.<verbo>`, por ejemplo `acceso.usuario.creado` o `portafolio.proyecto.actualizado`) y guarda la descripción legible en la entrada. Así las specs de la Ola 2 registran acciones sin editar archivos de la 002.
  - **Campo `proyecto_id`** opcional desde ya, indexado, para que las specs 003-010 filtren la auditoría de un proyecto sin cambiar el contrato.
  - **Datos sensibles:** el servicio sustituye por `"(valor protegido)"` cualquier campo cuyo nombre contenga `password`, `contrasena`, `token` o `secret`, en `cambios` y en `datos` (FR-027). Hay test para cada caso.
- **Justificación:** FR-029 pide un servicio reutilizable con interfaz clara. Un registro explícito (en lugar de observers automáticos sobre todos los modelos) deja claro en cada Service qué se audita y con qué descripción, y se prueba igual de fácil.
- **Alternativas descartadas:** paquetes de auditoría (`owen-it/laravel-auditing`, `spatie/laravel-activitylog`): orientados a SQL, añaden dependencia y no encajan con el requisito de valores anteriores en MongoDB sin adaptadores; observers globales de Eloquent (registran ruido, no tienen contexto de la acción ni descripción en español, y no cubren acciones sin modelo como el inicio de sesión fallido).

### D-13. Inmutabilidad de la bitácora
- **Decisión:** el modelo `App\Models\RegistroAuditoria` (colección `auditoria`) lanza una excepción en los eventos `updating` y `deleting`; la Policy deniega `update` y `delete` a todos; no hay rutas ni vistas de edición o borrado. Las entradas solo se crean a través del servicio.
- **Justificación:** FR-026 dentro de lo que controla la aplicación. Los tests comprueban que `save()` sobre una entrada existente y `delete()` fallan.
- **Alternativas descartadas:** roles de MongoDB con solo `insert` sobre la colección (requiere autenticación en MongoDB, que la 001 desactivó en local, D-08 de la 001); queda como mejora para producción.

### D-14. Atomicidad entre la acción y su registro (FR-030): réplica de un nodo y transacciones
- **Decisión** (revisada en la fase B a petición de Manuel; la versión del punto de control usaba compensación manual):
  - **MongoDB como réplica de un solo nodo** (`rs0`) en local y en CI:
    - `compose.yaml`: `command: --replSet rs0 --bind_ip_all`; el `healthcheck` ejecuta `rs.initiate()` la primera vez (miembro `mongodb:27017`) y solo da `healthy` cuando el nodo es primario (`db.hello().isWritablePrimary`), así que `app` no arranca antes de poder escribir.
    - `.github/workflows/ci.yml`: los servicios de GitHub Actions no admiten argumentos de arranque, así que el contenedor se lanza en un paso con `docker run … --replSet rs0` y se espera al primario (miembro `127.0.0.1:27017`).
    - No cambia `config/database.php`: el nombre del miembro se resuelve desde el cliente en los dos entornos (`mongodb` dentro de compose, `127.0.0.1` en el runner). Las herramientas del anfitrión (Compass, `mongosh`) se conectan con `mongodb://127.0.0.1:27017/?directConnection=true` (README).
  - **Acciones que conceden o cambian algo** (inicio de sesión correcto, cambio de contraseña, alta, edición, cambio de rol, desactivación, reactivación, reenvío de enlace): el cambio y su entrada de auditoría se escriben dentro de `DB::connection('mongodb')->transaction()`. Si la entrada falla, MongoDB deshace también el cambio. En el inicio de sesión, la transacción guarda `ultimo_acceso_en` y la entrada, y `Auth::login()` solo se ejecuta después del commit. Los correos de alta y de reenvío se envían **dentro** de la transacción, después de la entrada: si el correo no sale, se deshacen el alta o el reenvío y su entrada, y se puede reintentar (ajuste de la revisión, D-30). El enlace de recuperación usado se borra en la misma transacción que el cambio de contraseña.
  - **Acciones que reducen privilegios o se rechazan** (cierre de sesión, inicio de sesión fallido, acceso denegado, petición de enlace de recuperación): se completan siempre y, si la entrada falla, el error queda en el log técnico (FR-030). Bloquear un cierre de sesión o convertir un rechazo en un error 500 empeoraría la seguridad.
  - El servicio `Auditoria` no abre transacciones: participa en la de quien lo llama (contracts/auditoria.md). La spec 008 podrá envolver "nueva versión de la línea base + entrada de auditoría" en una transacción con el mismo patrón.
- **Comprobación de viabilidad (2026-12-05, en el contenedor):** la réplica arrancó sobre el volumen existente de la 001 sin perder datos y quedó `PRIMARY` en menos de 10 s; una transacción sobre dos colecciones hizo commit, otra con excepción hizo rollback de las dos, y un `create()` de Eloquent dentro de una transacción fallida no quedó guardado.
- **Justificación:** atomicidad real en lugar de compensación a mano (menos código y sin ventanas de inconsistencia), y la base que necesitará la 008 entre la línea base y la auditoría. El riesgo es bajo: misma imagen `mongo:8`, mismo volumen y sin cambios en la aplicación ni en la configuración de Laravel.
- **Alternativas descartadas:** compensación manual (era el plan inicial: más código, cada Service tiene que saber deshacer su cambio y hay una ventana en la que el cambio existe sin auditoría); `directConnection=true` en `config/database.php` (no hace falta y tocaría otro archivo de la 001); un script de inicialización en `/docker-entrypoint-initdb.d` (no se ejecuta sobre un volumen ya existente, como el del equipo).
- **Limitación encontrada en la implementación (2026-12-05):** tras `DB::disconnect('mongodb')` (lo hace `db:wipe`, y por tanto `migrate:fresh`), `laravel-mongodb` 5.12 vuelve a conectar en las consultas normales pero **no** al abrir una transacción (`Call to a member function startSession() on null`). Afecta a `migrate:fresh --seed` y a los tests; en las peticiones web no ocurre. Se resuelve con `DB::purge('mongodb')` cuando el cliente es `null`, en `UsuariosDePruebaSeeder` y en `tests/Support/TruncaMongo.php`.

### D-15. Regla de acceso por proyecto (infraestructura para la 003)
- **Decisión:**
  - Interfaz `App\Services\Acceso\Proyectos\AsignadoAGerente` con `gerenteAsignadoId(): ?string`. La implementará el modelo `Proyecto` de la 003 y, delegando en su proyecto, los modelos hijos (riesgos, tareas…).
  - Servicio `App\Services\Acceso\Proyectos\AccesoProyectos` con `ver()`, `gestionar()` y `administrar()` que devuelven `Illuminate\Auth\Access\Response` (permitido, `denyAsNotFound()` o `deny()` con mensaje en español, según D-01), y `limitarConsulta(Builder $consulta, User $usuario, string $campo = 'gerente_id')` para los listados (FR-020).
  - Clase base `App\Policies\Acceso\PoliticaDeProyecto` con `view`, `update` (gestionar contenido) y `administrar`, que delega en `AccesoProyectos`. La `ProyectoPolicy` de la 003 y las Policies de recursos hijos la extienden.
  - Gates `proyecto.ver`, `proyecto.gestionar` y `proyecto.administrar` sobre cualquier `AsignadoAGerente`, para vistas y recursos sin Policy propia.
  - Tests base en la 002 con un **doble de prueba** (`Tests\Feature\Acceso\Dobles\ProyectoDePrueba`, modelo de MongoDB en la colección `proyectos_prueba`, solo en `tests/`) y rutas registradas dentro de los tests: matriz completa rol × asignación × acción, filtro de listados, códigos 404/403 y entrada en la bitácora.
  - **División con la 003:** el test de aceptación R-8.1 ("un gerente no puede ver ni modificar proyectos no asignados") sobre el modelo `Proyecto` real se escribe en la 003. Queda registrado en `docs/trazabilidad.md` (R-2.7 y R-8.1 `en curso`).
- **Justificación:** el modelo `Proyecto` y `app/Contracts/` son de la 003 (AGENTS.md), así que la 002 no puede crearlos; una interfaz pequeña en el área `Acceso` permite escribir y probar ya la regla. Una sola fuente de verdad evita que cada spec de la Ola 2 la reinvente.
  - **Alternativas descartadas:** esperar a la 003 para toda la autorización (contradice el criterio clave de la 002 en `plan.md` §4); crear un `Proyecto` provisional en `app/Models` (pisa un contrato de la 003); `Gate::before` para el Superadmin (le daría escritura en todo, contra D-01).

### D-16. Registro de accesos denegados (FR-021, FR-022)
- **Decisión** (ajustada durante la implementación, 2026-12-05): dos piezas en `AppServiceProvider::configurarAcceso()`, con la lógica en `App\Services\Acceso\RegistroDenegaciones`:
  - `Gate::after` **solo anota** en un atributo de la petición la última habilidad denegada y su recurso (`RegistroDenegaciones::anotar`); no escribe en la bitácora.
  - Un callback `renderable` sobre `HttpException` cuya excepción previa es `AuthorizationException` (así llegan las denegaciones de `authorize()`, de `can:` y de los Form Requests, tanto 403 como `denyAsNotFound`) registra `acceso.denegado` con la habilidad anotada, la ruta, el método y el código (403/404), y devuelve `null` para que Laravel pinte la respuesta normal.
  - Las páginas `errors/403`, `errors/404`, `errors/419` y `errors/500` están en español.
- **Justificación:** el `renderable` solo se ejecuta cuando la denegación llega a ser la respuesta, así que las comprobaciones `@can` de los menús no se registran; `Gate::after` aporta la habilidad, que la excepción ya no lleva cuando Laravel la convierte en `HttpException`.
- **Alternativas descartadas:** registrar en `Gate::after` (registraría cada `@can` de las vistas); `renderable` sobre `AuthorizationException` (el plan inicial: Laravel la convierte antes en `HttpException` y el callback no llega a ejecutarse); registrar dentro de cada Policy (efectos secundarios en funciones de comprobación); `bootstrap/app.php` (archivo de la 001 y la 011, D-09).

### D-17. Sesión caducada al enviar un formulario
- **Decisión:** página `errors/419` en español que explica que la sesión caducó y enlaza al inicio de sesión (o recarga el formulario si la sesión sigue activa).
- **Justificación:** caso límite de `spec.md`; heurística de Nielsen "ayudar a reconocer y recuperarse de errores".
- **Alternativas descartadas:** redirigir sin explicación (desorienta y pierde lo escrito sin avisar).

### D-18. Gestión de usuarios
- **Decisión:** `UsuarioController` (index, create, store, edit, update), `EstadoUsuarioController` (desactivar, reactivar) y `EnlaceUsuarioController` (reenviar). Form Requests `CrearUsuarioRequest`, `ActualizarUsuarioRequest` y `FiltrarUsuariosRequest`. Policy `App\Policies\Acceso\UsuarioPolicy` (registrada con `Gate::policy` porque está en un subespacio de nombres). La lógica (normalizar correo, proteger al último Superadmin, no desactivarse, auditar con valores anteriores y nuevos en la misma transacción que el cambio, D-14) vive en `App\Services\Acceso\GestionUsuariosService`. Una edición que cambia nombre/correo y rol genera dos entradas: `acceso.usuario.editado` y `acceso.usuario.rol_cambiado`. La desactivación se confirma en una **página propia** (`usuarios.desactivar.confirmar`) que explica los efectos, enfoca "Cancelar" y envía un formulario `POST`. *Ajuste durante la implementación (2026-12-05):* se descartó el `<dialog>` abierto con `command="show-modal"` porque Invoker Commands es Baseline solo desde diciembre de 2025 y, según Modern Web Guidance, necesitaría el polyfill `invokers-polyfill` (dependencia npm nueva) o JavaScript en `resources/js/app.js` (archivo de la 001); la página funciona en cualquier navegador y sin JavaScript, y cumple FR-017 igual.
- **Justificación:** controladores delgados (principio VII); entradas separadas facilitan filtrar los cambios de rol en la bitácora.
- **Alternativas descartadas:** una sola acción "actualizar" para todo (mezcla en la bitácora cambios de datos y de permisos); borrar usuarios (FR-017).
- **Condición de carrera conocida:** dos Superadmin que se desactivan mutuamente a la vez podrían dejar cero activos. Riesgo aceptado: el sistema tiene muy pocos Superadmin y siempre queda el seeder (`php artisan db:seed`) para recuperar el acceso en local.

### D-19. Consulta de la bitácora
- **Decisión:** `AuditoriaController` (index, show) con `FiltrarAuditoriaRequest` (persona, acción, tipo de elemento, desde, hasta) y `App\Services\Acceso\Auditoria\ConsultaAuditoria`, que construye la consulta, pagina de 25 en 25 (`paginate()->withQueryString()`) y obtiene las opciones de los filtros con `distinct` sobre la colección (las acciones que registren las specs futuras aparecen solas). Las fechas del filtro se interpretan en `America/Guayaquil` (inclusive) y se convierten a UTC. La persona "Visitantes (sin sesión)" filtra las entradas sin `actor_id`.
- **Justificación:** FR-028 y SC-005; los índices de [data-model.md](data-model.md) cubren cada filtro combinado con el orden por fecha.
- **Alternativas descartadas:** paginación por cursor (más rápida en volúmenes enormes, pero sin números de página; 10 000 entradas no lo necesitan).

### D-20. Ruta `/` y paneles por rol
- **Decisión:** `InicioController` en `routes/web/acceso.php` con el grupo `interno`: el visitante es redirigido a `/iniciar-sesion` (y vuelve a `/` al entrar); el Superadmin ve `acceso/panel/superadmin` (accesos y número de usuarios activos por rol) y el gerente `acceso/panel/gerente` ("Mis proyectos" con estado vacío). Se elimina `Route::redirect('/', '/estado')` de `routes/web/estado.php` y su test en `tests/Feature/Estado/EstadoPaginaTest.php` (lo prevé D-26 de la 001).
- **Justificación:** FR-031. La 003 sustituirá el estado vacío del gerente por su listado de proyectos.
- **Alternativas descartadas:** renderizar el formulario de inicio de sesión en `/` (dos URL para la misma página y peor experiencia al volver tras iniciar sesión).

### D-21. Rutas en español
- **Decisión:** `/iniciar-sesion` (nombre `login`, que usa el middleware `auth` para redirigir), `/cerrar-sesion`, `/recuperar-contrasena`, `/restablecer-contrasena/{token}` (nombre `password.reset`, que usan las notificaciones), `/usuarios…` y `/auditoria…`. Detalle en [contracts/rutas-http.md](contracts/rutas-http.md).
- **Justificación:** interfaz completamente en español (`prompt.md` §5), manteniendo los nombres de ruta que el framework espera.
- **Alternativas descartadas:** rutas en inglés (`/login`) por defecto de Laravel.

### D-22. Traducciones
- **Decisión:** `lang/es/` con `auth.php`, `passwords.php`, `pagination.php` y `validation.php` (reglas usadas por el proyecto y nombres de atributos en español), escritos a mano. Las specs siguientes añaden claves sin cambiar las existentes (AGENTS.md).
- **Justificación:** FR-034 sin añadir dependencias.
- **Alternativas descartadas:** `laravel-lang/lang` (dependencia con cientos de idiomas que no se usan).

### D-23. Componentes de formulario accesibles
- **Decisión:** componentes Blade anónimos en `resources/views/components/formulario/` (`campo`, `resumen-errores`, `boton`) que generan: etiqueta visible con `for`, `aria-invalid` y `aria-describedby` hacia el error en línea, `autocomplete` adecuado, resumen de errores con `role="alert"`, foco al resumen al recargar con errores y foco visible de 2 px con contraste ≥ 3:1. Los usan todas las specs para mantener un sistema de diseño consistente (`prompt.md` §5). Se consultará la skill `modern-web-guidance` en la implementación (formularios, `<dialog>`, accesibilidad).
- **Justificación:** FR-033 y WCAG 2.2 AA (1.3.1, 2.4.7, 2.4.11, 3.3.1, 3.3.2, 3.3.3, 4.1.2) de forma uniforme; los tests de Pest comprueban la estructura en cada formulario.
- **Alternativas descartadas:** marcado repetido en cada vista (inconsistente y difícil de auditar).

### D-24. Tests y base de datos
- **Decisión:** los tests que tocan MongoDB usan el trait propio `Tests\Support\TruncaMongo` (`uses(TruncaMongo::class)`): ejecuta `migrate:fresh` una vez por proceso (marca `RefreshDatabaseState::$migrated`) y vacía con `deleteMany` todas las colecciones salvo `migrations` antes de cada test. `DatabaseTruncation` de Laravel se probó y **no** es compatible con `laravel-mongodb` (`BadMethodCallException: compileDisableForeignKeyConstraints`). No se usa `RefreshDatabase`: envuelve cada test en una transacción y los Services de la 002 abren las suyas (D-14), y `laravel-mongodb` no admite transacciones anidadas. `tests/Support/` es de la 001 (mismo responsable): se añade como archivo compartido en D-28.
- **Justificación:** aislamiento entre tests sin réplica; no hace falta tocar `tests/Pest.php` (archivo de la 001).
- **Alternativas descartadas:** `RefreshDatabase` (falla sin transacciones); limpiar a mano en cada test (propenso a errores).

### D-25. Índices: migración en `database/migrations`
- **Decisión:** una migración de la 002 crea los índices de `users`, `auditoria` y `password_reset_tokens` (ver [data-model.md](data-model.md)). Se añade al `entrypoint.sh` de la 001 un `php artisan migrate --force` en cada arranque (idempotente). La tabla "Propiedad de archivos" de `AGENTS.md` se actualiza: la migración de índices de usuarios y auditoría es de la 002; el resto de `database/migrations/` sigue siendo de la 003.
- **Justificación:** sin el índice único, dos altas simultáneas con el mismo correo podrían duplicarse; sin los índices de la bitácora no se cumple SC-005. Migrar en el arranque mantiene el "un solo comando" de la 001.
- **Alternativas descartadas:** crear los índices al vuelo desde los modelos (oculto y repetido en cada petición); pedir a cada persona que ejecute `migrate` a mano (rompe el arranque con un comando).

### D-26. Datos de prueba
- **Decisión:** `Database\Seeders\Acceso\UsuariosDePruebaSeeder`, llamado desde `DatabaseSeeder`, idempotente (`firstOrCreate` por correo, sin pisar contraseñas cambiadas) y que no hace nada en producción. Crea 1 Superadmin y 3 gerentes activos con la contraseña común `Pmbok2026!`:
  - `pmo@pmbok.local` (Superadmin, "Laura Méndez")
  - `gerente1@pmbok.local`, `gerente2@pmbok.local` y `gerente3@pmbok.local` (Administrador; "Carlos Ruiz", "Ana Torres" y "Diego Paredes")

  Las credenciales se documentan en el README como **solo para local y demostración**. El seeder se ejecuta a mano (`docker compose exec app php artisan db:seed`), no en el arranque, para no imponer datos de prueba en otros entornos.
  - **Solo en `local` y `testing`** (indicación de Manuel en la fase B): el seeder comprueba `app()->environment(['local', 'testing'])` y, en cualquier otro entorno (`production`, `staging`…), no crea nada y escribe un aviso en la consola. Es una lista de entornos permitidos, no de prohibidos, para que un entorno nuevo nunca reciba credenciales públicas por descuido.
- **Justificación:** FR-035 y `prompt.md` §8-§9; la 012 ampliará los datos de demostración con los proyectos.
- **Alternativas descartadas:** contraseñas distintas por usuario (más difícil de recordar en la demo sin aportar seguridad: son públicas igualmente); sembrar en cada arranque (efectos sorpresa al reiniciar).

### D-27. Accesibilidad verificable
- **Decisión:** tests estructurales de Pest en cada formulario (etiquetas asociadas, `aria-invalid`/`aria-describedby` con errores, resumen de errores, `lang="es"`, un solo `h1`, `autocomplete`) y revisión manual con axe DevTools y con teclado en la verificación de la fase B, documentada en el PR. La revisión automática en CI sigue reservada a la spec 012 (D-13 de la 001).
- **Justificación:** coherente con la 001; no cambia el orden del pipeline.
- **Alternativas descartadas:** añadir pa11y o axe al CI ahora (cambia el pipeline y necesita navegador sin interfaz).

### D-28. Archivos compartidos y nuevos que toca la 002
- **Decisión:** además de los de su fila en `AGENTS.md`, la 002 modifica, en lo mínimo necesario y avisándolo en el PR (Manuel lo aprobó en el punto de control 1):
  - `compose.yaml` (servicio `mailpit`, variables de correo en `app` y MongoDB como réplica de un nodo, D-14), `.github/workflows/ci.yml` (MongoDB como réplica de un nodo en un paso, D-14), `.env.example` (correo y `MAILPIT_PORT`), `docker/app/entrypoint.sh` (`migrate --force`), `phpunit.xml` (`force="true"` en `MAIL_MAILER`), `README.md` (credenciales, Mailpit, migraciones) y `CLAUDE.md` (estado del proyecto). Todos son de la 001, cuyo responsable también es Manuel.
  - `tests/Feature/Estado/EstadoPaginaTest.php` (quita el test de la redirección de `/`).
  - Archivos nuevos que se añaden a la tabla "Propiedad de archivos": `app/Http/Middleware/Acceso/`, `app/Notifications/Acceso/`, `app/Models/Rol.php`, `resources/views/components/formulario/` (compartido por todas las specs; cambios acordados con la 002), `resources/views/errors/` y la migración de índices de la 002.
- **Justificación:** principio IX: los cambios fuera de la fila propia se declaran y se acuerdan; aquí el dueño de la 001 y de la 002 es la misma persona.
- **Alternativas descartadas:** evitar Mailpit o las migraciones para no tocar archivos de la 001 (incumple lo pedido por Manuel y SC-005).

### D-29. Test de rendimiento de la bitácora sin intermitencias (SC-005)
- **Decisión** (indicación de Manuel en la fase B): el test que bloquea el CI no mide tiempo. Inserta 10 000 entradas y, para la consulta sin filtros y para cada filtro (persona, acción, tipo de elemento, fechas y una combinación), comprueba con `explain` (`executionStats`) que el plan ganador usa un índice (`IXSCAN`, sin `COLLSCAN` ni `SORT` en memoria) y que `totalDocsExamined` no supera las entradas de la página más un margen pequeño. `ConsultaAuditoria` expone la consulta construida para poder explicarla sin duplicar la lógica. La medición de tiempo real (< 2 s) se hace en la verificación manual de la fase B y se documenta en el PR; no forma parte de la suite.
- **Justificación:** el uso del índice es determinista y es la causa de que la consulta escale; el tiempo depende de la máquina del runner y daría fallos intermitentes.
- **Índice añadido durante la implementación:** `auditoria_tipo` (`elemento_tipo: 1, ocurrido_en: -1`). Con solo `auditoria_elemento` (`elemento_tipo, elemento_id, ocurrido_en`), filtrar por tipo y ordenar por fecha obliga a un `SORT` en memoria, porque `elemento_id` queda entre la igualdad y el orden. El test de `explain` (T067) comprueba el filtro por tipo.
- **Alternativas descartadas:** medir el tiempo con un umbral generoso (sigue siendo intermitente y no detecta un plan malo con pocos datos); marcar el test como omitible en CI (la regla debe protegerse siempre).

### D-30. Ajustes tras la revisión con `revisor-spec` (2026-12-05)
- **Decisión:**
  - **Mismo tiempo de respuesta en los rechazos del inicio de sesión (FR-002):** `AutenticacionService` llama siempre a `Auth::validate()` (también con un correo inexistente) y envuelve la comprobación de credenciales y de cuenta activa en un `Illuminate\Support\Timebox` de 200 ms, que solo termina antes cuando el inicio es correcto. Así no se distingue por el tiempo un correo inexistente, una contraseña errónea o una cuenta desactivada con la contraseña correcta.
  - **Bloqueo de 60 s completos (FR-003):** los fallos se cuentan en `correo|ip`; al quinto se crea la clave `bloqueo|correo|ip` con 60 s de vida y se reinicia el contador. El limitador de ventana fija que había antes podía bloquear menos de 60 s.
  - **Fallos del correo:** el alta y el reenvío envían el correo dentro de la transacción (D-14), de modo que un fallo del servidor de correo no deja un alta sin enlace ni una entrada de reenvío falsa. La petición de enlace de recuperación responde igual aunque el correo falle (si no, el error solo con cuentas existentes revelaría cuáles existen): el fallo va al log y la entrada guarda `enviado: false`.
  - **Página 500 autónoma:** no usa `layouts.app`, cuyo menú consulta el usuario en MongoDB, para poder pintarse con la base de datos caída. Su texto no afirma si el cambio se guardó, porque la usarán también las specs siguientes.
  - **Contraseña distinta del correo sin distinguir mayúsculas (FR-009).**
- **Riesgos aceptados y anotados:**
  - Un Superadmin podría cambiar el correo de otra persona por uno suyo y pedir la recuperación, saltándose FR-015 por un camino indirecto. Queda en la bitácora (`acceso.usuario.editado` con el correo anterior y el nuevo, y la petición de enlace). Avisar al correo anterior se deja para una spec posterior si el equipo lo pide.
  - La petición de enlace de recuperación tarda más con una cuenta activa (genera el token y envía el correo de forma síncrona, `QUEUE_CONNECTION=sync`). Es el comportamiento estándar de Laravel y el riesgo es bajo; se mitigaría con una cola, fuera del alcance de la 002.
  - La inmutabilidad de la bitácora (FR-026) se aplica a nivel de modelo (`updating`/`deleting` lanzan excepción) y no hay rutas ni métodos para cambiarla, pero una actualización o un borrado masivo con el query builder (`RegistroAuditoria::query()->update()`) no pasa por esos eventos. Está documentado en contracts/auditoria.md como regla para las specs siguientes.
- **Justificación:** hallazgos IMPORTANTES y MENORES del subagente `revisor-spec` (T088), cada uno con su test.
