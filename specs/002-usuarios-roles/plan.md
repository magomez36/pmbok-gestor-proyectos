# Plan de implementación: Usuarios, roles, aislamiento y auditoría

**Rama**: `feature/spec-002-usuarios-roles` | **Fecha**: 2026-12-05 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación de `specs/002-usuarios-roles/spec.md`

## Resumen

Se añade la autenticación propia en Blade y en español (inicio y cierre de sesión, recuperación y primera contraseña) sobre el modelo `User` de `mongodb/laravel-mongodb`, con dos roles fijos (enum `Rol`) y un estado activo/desactivado. El Superadmin gestiona usuarios (crear, editar, cambiar rol, desactivar, reactivar, reenviar enlace) y consulta una bitácora inmutable y filtrable. La bitácora es un servicio reutilizable (`Auditoria::registrar`) que usarán todas las specs. Se deja lista la regla de acceso por proyecto (`AccesoProyectos`, `PoliticaDeProyecto`, Gates `proyecto.*` y el grupo de middleware `interno`), probada con un doble; la 003 la aplicará al modelo `Proyecto`. En local, los correos van a Mailpit. Todas las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4 (spec 001, D-05)

**Dependencias principales**: Laravel 13.45, `mongodb/laravel-mongodb` 5.12.2, Tailwind CSS 4 + Vite. **Sin dependencias nuevas** de Composer ni de npm (D-06, D-07, D-12, D-22). Imagen Docker nueva: `axllent/mailpit` (solo entorno local, D-11).

**Almacenamiento**: MongoDB 8 como **réplica de un solo nodo** en local y en CI, con transacciones multi-documento entre cada cambio y su entrada de auditoría (D-14). Colecciones `users`, `auditoria` y `password_reset_tokens`, con índices creados por una migración (D-25, [data-model.md](data-model.md)).

**Tests**: Pest 5 con el trait propio `TruncaMongo` (D-24); dobles para la regla de proyectos (D-15); `Notification::fake()` y `Mail` `array` para los correos.

**Plataforma**: la de la 001 (Docker Compose en local, GitHub Actions + SonarQube Cloud en CI) más el contenedor `mailpit`.

**Tipo de proyecto**: aplicación web monolítica MVC (Laravel).

**Objetivos de rendimiento**: inicio de sesión < 500 ms en servidor; primera página de la bitácora con 10 000 entradas y filtros < 2 s (SC-005): el test comprueba con `explain` que cada filtro usa un índice y el tiempo se mide en la verificación manual (D-29).

**Restricciones**: sin SPA; sin paquetes de permisos ni de auditoría; sin transacciones anidadas (D-14, D-24); no tocar `bootstrap/app.php` ni `tests/Pest.php` (D-09, D-16, D-24); no crear el modelo `Proyecto` ni `app/Contracts` (son de la 003).

**Alcance**: 19 rutas, 8 controladores, 7 Form Requests, 2 Policies + 1 Policy base, 3 Gates, 1 middleware, 6 Services con sus objetos de valor, 2 modelos, 2 notificaciones, 1 migración, 1 seeder, ~14 vistas, 3 componentes de formulario, 4 archivos de traducción.

## Constitution Check

*Puerta: se evalúa antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo se cumple en la 002 | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Sin funcionalidad de fases. Los roles reflejan la gobernanza de la PMO (dominio Interesados/Equipo): Superadmin = líder de la PMO, Administrador = gerente de proyecto. | ✅ No aplica / preparado |
| II. Aislamiento por proyecto | Regla única `AccesoProyectos` + `PoliticaDeProyecto` + Gates, con tests de toda la matriz (permitido y denegado) sobre un doble; la 003 la aplica a `Proyecto` (D-15). Gestión de usuarios y bitácora con Policies y tests por rol. | ✅ (R-8.1 sobre proyectos reales: 003) |
| III. Trazabilidad | Bitácora inmutable con quién, qué, cuándo, valores anterior y nuevo (D-12, D-13); servicio reutilizable para las specs siguientes; sin cambios sin auditoría (D-14). | ✅ |
| IV. Test-first | `tasks.md` pone los tests antes de cada pieza; cobertura ≥ 80 % en `Services/Acceso` y `Policies/Acceso`; test de cada criterio de aceptación. | ✅ |
| V. Calidad continua | Sin cambios en el pipeline; la 002 pasa por Pint, Larastan, Pest, SonarQube y el comentario automático. | ✅ |
| VI. Usabilidad y accesibilidad | Interfaz y correos en español (D-21, D-22); componentes de formulario WCAG 2.2 AA (D-23); errores en línea, confirmación antes de desactivar, estados vacíos; tests estructurales y revisión con axe (D-27). | ✅ |
| VII. MVC simple | Controllers delgados; Policies; Form Requests; Services en `App\Services\Acceso`. Sin dependencias nuevas; sin capas nuevas (las interfaces son de Services). | ✅ |
| VIII. Specs pequeñas | Valor demostrable con los seeders: entrar con cada rol, gestionar usuarios y ver la bitácora. Ciclo completo de Spec Kit. | ✅ |
| IX. Trabajo paralelo por contratos | Archivos en el área `Acceso` y en los propios de la 002. Los compartidos que se tocan están declarados (D-28) y su dueño es el mismo (Manuel). Contratos publicados para las specs siguientes: [auditoria.md](contracts/auditoria.md) y [autorizacion-proyectos.md](contracts/autorizacion-proyectos.md). | ✅ con archivos compartidos declarados |
| X. Verificación obligatoria | La fase B verifica en Docker (login, Mailpit, gestión de usuarios) y marca lo no verificable. | ✅ |
| XI. Uso responsable de IA | El PR declara el uso de IA. | ✅ |

**Resultado antes de la fase 0**: la puerta se supera sin desviaciones.
**Resultado después de la fase 1**: se mantiene. El diseño no añade dependencias; los únicos archivos fuera de la fila de la 002 son los de D-28, todos del mismo responsable.

## Estructura del proyecto

### Documentación (de esta spec)

```text
specs/002-usuarios-roles/
├── spec.md
├── plan.md                 # este archivo
├── research.md             # decisiones D-01 a D-28
├── data-model.md           # users, auditoria, password_reset_tokens, índices
├── quickstart.md           # validación de punta a punta
├── contracts/
│   ├── rutas-http.md               # rutas, respuestas, correos y páginas de error
│   ├── auditoria.md                # servicio Auditoria (para todas las specs)
│   └── autorizacion-proyectos.md   # regla de acceso por proyecto (para la 003 y siguientes)
├── checklists/
│   └── requirements.md
└── tasks.md                # lo genera /speckit-tasks
```

### Código fuente (raíz del repositorio)

★ = nuevo en la 002; ✎ = archivo existente que se modifica.

```text
app/
├── Http/
│   ├── Controllers/Acceso/            ★ SesionController, RecuperacionController, RestablecimientoController,
│   │                                    InicioController, UsuarioController, EstadoUsuarioController,
│   │                                    EnlaceUsuarioController, AuditoriaController
│   ├── Middleware/Acceso/             ★ AsegurarCuentaActiva
│   └── Requests/Acceso/               ★ IniciarSesionRequest, SolicitarEnlaceRequest, RestablecerContrasenaRequest,
│                                        CrearUsuarioRequest, ActualizarUsuarioRequest, FiltrarUsuariosRequest,
│                                        FiltrarAuditoriaRequest
├── Models/
│   ├── User.php                       ✎ extiende MongoDB\Laravel\Auth\User; rol, activo, ayudantes
│   ├── Rol.php                        ★ enum Superadmin | Administrador
│   └── RegistroAuditoria.php          ★ inmutable
├── Notifications/Acceso/              ★ RestablecerContrasena, EstablecerContrasena
├── Policies/Acceso/                   ★ UsuarioPolicy, RegistroAuditoriaPolicy, PoliticaDeProyecto (base)
├── Providers/AppServiceProvider.php   ✎ Policies, Gates proyecto.*, grupo `interno`, registro de denegaciones
└── Services/Acceso/                   ★ AutenticacionService, RecuperacionContrasenaService, GestionUsuariosService
    ├── Auditoria/                     ★ Auditoria, ConsultaAuditoria, ElementoAuditado, Cambio, Cambios,
    │                                    FiltrosAuditoria, OpcionesFiltroAuditoria
    └── Proyectos/                     ★ AsignadoAGerente, AccesoProyectos
database/
├── factories/UserFactory.php          ✎ estados superadmin(), gerente(), desactivado(), sinContrasena()
├── factories/RegistroAuditoriaFactory.php ★
├── migrations/2026_12_05_000001_crear_indices_de_acceso.php ★
└── seeders/
    ├── DatabaseSeeder.php             ✎ llama a UsuariosDePruebaSeeder
    └── Acceso/UsuariosDePruebaSeeder.php ★
lang/es/                               ★ auth.php, passwords.php, pagination.php, validation.php
resources/views/
├── layouts/app.blade.php              ✎ menú por rol, usuario, cerrar sesión, avisos
├── components/formulario/             ★ campo, resumen-errores, boton
├── errors/                            ★ 403, 404, 419, 500
└── acceso/                            ★ sesion/, recuperacion/, panel/, usuarios/, auditoria/
routes/web/
├── acceso.php                         ★
└── estado.php                         ✎ se quita la redirección de `/`
tests/
├── Feature/Acceso/                    ★ (+ Dobles/ProyectoDePrueba.php)
├── Unit/Acceso/                       ★
└── Feature/Estado/EstadoPaginaTest.php ✎ se quita el test de la redirección
compose.yaml                           ✎ servicio mailpit, variables de correo y MongoDB como réplica de un nodo
.github/workflows/ci.yml               ✎ MongoDB como réplica de un nodo en un paso
.env.example                           ✎ correo y MAILPIT_PORT
docker/app/entrypoint.sh               ✎ php artisan migrate --force
phpunit.xml                            ✎ MAIL_MAILER=array con force
README.md, CLAUDE.md, AGENTS.md        ✎ credenciales, Mailpit, estado y propiedad de archivos
docs/trazabilidad.md                   ✎ filas de la 002
```

**Decisión de estructura**: la misma de la 001 (monolito por áreas). Todo lo nuevo de la spec cuelga del área `Acceso`; los componentes de formulario y las páginas de error son piezas compartidas que crea la 002 y se añaden a la tabla "Propiedad de archivos" de `AGENTS.md` (D-28).

## Fase 0: Research

Completado en [research.md](research.md). No queda nada por aclarar. Se comprobó en el contenedor que el broker de contraseñas de Laravel funciona sobre MongoDB (D-10) y que el `Schema` de `laravel-mongodb` admite índices únicos, TTL y `dropAllTables` (D-24, D-25).

## Fase 1: Diseño y contratos

- [data-model.md](data-model.md): colecciones `users`, `auditoria` y `password_reset_tokens`; índices; transiciones del usuario; catálogo de acciones auditadas; convenciones para la 003.
- [contracts/rutas-http.md](contracts/rutas-http.md): rutas, middleware, respuestas, mensajes, correos y páginas de error.
- [contracts/auditoria.md](contracts/auditoria.md): interfaz del servicio de auditoría para todas las specs.
- [contracts/autorizacion-proyectos.md](contracts/autorizacion-proyectos.md): regla de acceso por proyecto y cómo la usa la 003.
- [quickstart.md](quickstart.md): validación de punta a punta en local.

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| La réplica de un nodo no arranca o tarda en ser primaria (local o CI) | `app` o los tests fallan al escribir | El `healthcheck` y el paso de CI esperan a `isWritablePrimary`; probado sobre el volumen existente (D-14) |
| Una acción podría quedar sin auditoría si falla la entrada | FR-030 | Transacción entre el cambio y la entrada, con tests que simulan el fallo (D-14) |
| `DatabaseTruncation` no es compatible con `laravel-mongodb` (confirmado en la implementación) | Tests más lentos o inestables | Resuelto con el trait propio `TruncaMongo` (D-24) |
| Las variables del contenedor tienen prioridad sobre `phpunit.xml` | Los tests enviarían correos reales a Mailpit | `force="true"` en `MAIL_MAILER` y `Notification::fake()` en los tests de correo (D-11) |
| El `.env` local de cada persona ya existe y conserva `MAIL_MAILER=log` | Los correos no llegan a Mailpit | `compose.yaml` fija las variables de correo en `environment` del servicio `app` (D-11) |
| Cambiar la clase base de `User` rompe algo de la 001 | Regresiones | La 001 no usa `User`; la suite completa se ejecuta en cada commit |
| Condición de carrera al desactivar Superadmin a la vez | Cero Superadmin activos | Riesgo aceptado y documentado; el seeder recupera el acceso en local (D-18) |
| Rendimiento de la bitácora con 10 000 entradas | SC-005 | Índices compuestos con `ocurrido_en` (data-model) y test con `explain` que no depende del tiempo (D-29) |
| La 003 necesita algo distinto de la regla | Cambio de contrato | La regla se diseñó con la matriz de `prompt.md` §2; cualquier cambio va en PR propio (AGENTS.md) |

## Complexity Tracking

Sin violaciones de la constitución que justificar. Los archivos compartidos que se modifican fuera de la fila de la 002 se declaran en research D-28 y en el PR.
