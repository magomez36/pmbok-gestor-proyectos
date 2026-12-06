# Contrato: autorización y aislamiento por proyecto

Regla única de acceso por proyecto (FR-019 a FR-023, research D-01 y D-15). La 002 la implementa y la prueba con un doble; la **003** la aplica al modelo `Proyecto` real y las specs 004-010 a sus recursos. Cambiarla después de la 002 es un cambio de contrato (PR propio).

## Matriz de la regla

| Usuario | Ver | Gestionar contenido | Administrar (datos generales, gerente) |
|---|---|---|---|
| Superadmin activo | ✅ cualquier proyecto | ❌ `403` "Como Superadmin tienes acceso de solo lectura al contenido de los proyectos." | ✅ cualquier proyecto |
| Gerente activo, proyecto asignado | ✅ | ✅ | ❌ `403` "Solo el Superadmin puede cambiar los datos generales o el gerente de un proyecto." |
| Gerente activo, proyecto ajeno o sin gerente | ❌ `404` | ❌ `404` | ❌ `404` |
| Usuario desactivado | ❌ (el middleware `interno` cierra la sesión antes) | ❌ | ❌ |
| Visitante | ❌ (redirigido al inicio de sesión) | ❌ | ❌ |

Toda denegación queda en la bitácora como `acceso.denegado` (research D-16).

## Piezas

Espacio de nombres `App\Services\Acceso\Proyectos` salvo que se indique otro.

### `AsignadoAGerente` (interfaz)

```php
interface AsignadoAGerente
{
    /** _id (cadena) del gerente asignado al proyecto al que pertenece el recurso, o null si no tiene. */
    public function gerenteAsignadoId(): ?string;
}
```

- `Proyecto` (003) la implementa devolviendo su `gerente_id`.
- Un recurso hijo (riesgo, tarea, acta…) la implementa delegando en su proyecto: `return $this->proyecto?->gerenteAsignadoId();`.

### `AccesoProyectos` (servicio)

```php
public function ver(User $usuario, AsignadoAGerente $recurso): Response;
public function gestionar(User $usuario, AsignadoAGerente $recurso): Response;
public function administrar(User $usuario, AsignadoAGerente $recurso): Response;

/** Limita un listado a lo que el usuario puede ver: el Superadmin, todo; un gerente, solo lo suyo; otro, nada. */
public function limitarConsulta(Builder $consulta, User $usuario, string $campoGerente = 'gerente_id'): Builder;
```

`Response` es `Illuminate\Auth\Access\Response` (`allow()`, `deny($mensaje)` → 403, `denyAsNotFound()` → 404).

### `App\Policies\Acceso\PoliticaDeProyecto` (clase base abstracta)

```php
public function view(User $usuario, AsignadoAGerente $recurso): Response;        // AccesoProyectos::ver
public function update(User $usuario, AsignadoAGerente $recurso): Response;      // AccesoProyectos::gestionar
public function delete(User $usuario, AsignadoAGerente $recurso): Response;      // AccesoProyectos::gestionar
public function administrar(User $usuario, AsignadoAGerente $recurso): Response; // AccesoProyectos::administrar
```

Uso en la 003:

```php
namespace App\Policies\Portafolio;

final class ProyectoPolicy extends PoliticaDeProyecto
{
    public function viewAny(User $usuario): bool { return $usuario->activo; }   // el listado se filtra con limitarConsulta
    public function create(User $usuario): bool { return $usuario->esSuperadmin(); }
}
// AppServiceProvider: Gate::policy(Proyecto::class, ProyectoPolicy::class);
```

### Gates

| Gate | Argumentos | Delega en |
|---|---|---|
| `proyecto.ver` | `AsignadoAGerente $recurso` | `AccesoProyectos::ver` |
| `proyecto.gestionar` | `AsignadoAGerente $recurso` | `AccesoProyectos::gestionar` |
| `proyecto.administrar` | `AsignadoAGerente $recurso` | `AccesoProyectos::administrar` |

Uso: `Gate::authorize('proyecto.gestionar', $riesgo)`, `@can('proyecto.gestionar', $proyecto)` o `->can('proyecto.ver', 'proyecto')` en rutas.

### Grupo de middleware `interno`

`auth` + `auth.session` + `App\Http\Middleware\Acceso\AsegurarCuentaActiva`. **Toda ruta interna de cualquier spec MUST usarlo**:

```php
Route::middleware('interno')->group(function () { /* rutas de la spec */ });
```

### Ayudantes del modelo `User`

```php
$usuario->rol;              // App\Models\Rol
$usuario->esSuperadmin();   // rol Superadmin y activo
$usuario->esGerente();      // rol Administrador y activo
$usuario->activo;           // bool
```

## Tests que deja la 002 y que completa la 003

| Test | Spec | Sobre |
|---|---|---|
| Matriz completa rol × asignación × acción (`AccesoProyectosTest`) | 002 | `ProyectoDePrueba` (doble) |
| Filtro de listados (`limitarConsulta`) | 002 | `ProyectoDePrueba` |
| Respuestas `404`/`403` y entrada `acceso.denegado` en la bitácora por HTTP | 002 | rutas de prueba registradas en el test |
| **R-8.1: un gerente no puede ver ni modificar proyectos no asignados** | **003** | modelo `Proyecto` real y sus rutas |
