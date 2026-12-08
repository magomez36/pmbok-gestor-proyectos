# Contratos del dominio (spec 003)

Guía para las specs de la Ola 2 (004 a 012): qué deja preparado la spec 003 y cómo se usa. El detalle técnico está en [`specs/003-portafolio-fases/data-model.md`](../specs/003-portafolio-fases/data-model.md) y en [`specs/003-portafolio-fases/contracts/`](../specs/003-portafolio-fases/contracts/). Cómo se trabaja en paralelo sobre estos contratos: [ADR 0001](adr/0001-trabajo-paralelo-contract-first.md).

> **Regla:** los modelos, factories, seeders, enums y la interfaz de indicadores **no se cambian dentro de una spec de la Ola 2**. Si necesitas un campo, un estado o una factory nueva, abre un PR propio y pequeño (rama `chore/contrato-…` o `fix/spec-003-…`) que revisan los responsables de las specs afectadas. Mientras tanto, trabaja con lo que hay.

## 1. Modelos

Todos en `App\Models\`, sobre MongoDB (`mongodb/laravel-mongodb`). La lista completa, con sus campos, reglas e índices, está en [data-model.md](../specs/003-portafolio-fases/data-model.md); quién usa cada uno, en [modelos-y-datos-de-prueba.md](../specs/003-portafolio-fases/contracts/modelos-y-datos-de-prueba.md).

| Spec | Modelos |
|---|---|
| Todas | `Proyecto` |
| 004 Inicio | `ActaConstitucion`, `Interesado` |
| 006 Planificación | `PlanProyecto`, `MiembroEquipo`, `ElementoAlcance`, `Actividad`, `PartidaPresupuesto`, `AsignacionRaci`, `Riesgo`, `Comunicacion`, `LineaBase`, `Catalogo` |
| 007 Ejecución | `Tarea`, `RegistroHoras`, `CostoReal`, `Incidente`, `EntregableProducto` |
| 008 Control | `SolicitudCambio`, `MedicionKpi`, `IndicadorKpi` |
| 009 Cierre | `LeccionAprendida`, `InformeCierre` |
| 005 y 010 CMI | `IndicadorKpi`, `MedicionKpi` (y lectura de todos los anteriores) |

Lo que garantizan:

- **Pertenencia al proyecto.** Cada modelo de información de un proyecto usa el trait `App\Models\Concerns\PerteneceAProyecto` (campo `proyecto_id`, relación `proyecto()`) e implementa `AsignadoAGerente`. Por eso la regla de acceso de la spec 002 se aplica sin código adicional:

  ```php
  Gate::authorize('proyecto.ver', $riesgo);        // 404 a un gerente ajeno
  Gate::authorize('proyecto.gestionar', $riesgo);  // además, 403 al Superadmin (solo lectura)
  ```

  Si prefieres una Policy, extiende `App\Policies\Acceso\PoliticaDeProyecto` en tu área. Para listados, filtra con `AccesoProyectos::limitarConsulta($consulta, $usuario)`.
- **Enums** en `App\Models\Enums\` (fase, estados, dominios del PMBOK 7…), todos con `etiqueta()` en español para mostrarlos.
- **Sin lógica de negocio en los modelos:** guardan lo que tu servicio calcula (severidad de un riesgo, avance de una tarea, costo de unas horas).
- **El ciclo de vida del proyecto** (`fase`, `estado`, `fase_iniciada_en`, `cerrado_en`, `transiciones`) solo lo cambia `MotorFases`. No lo escribas desde tu spec.
- **Dinero** en enteros de centavos de USD. Para mostrarlo: `App\Support\Dinero::formatear($centavos)` ("$ 12.345,67"); para leer un importe de un formulario: `Dinero::aCentavos(12345.67)`.
- **Fechas** en UTC. En las vistas, `<x-ui.fecha :valor="$fecha" />`; fuera de un `<time>`, `App\Support\Fechas::formatear($fecha)`; las que escribe la persona se interpretan en `Fechas::zona()` (guía del [sistema de diseño](sistema-de-diseno.md)).

## 2. Factories y datos de prueba

- Hay una factory por modelo, con estados para los casos habituales (por ejemplo `Proyecto::factory()->paraGerente($gerente)->enFase(Fase::Ejecucion)`, `->enPausa()`, `->cerrado()`; `SolicitudCambio::factory()->aprobada()`). La lista de estados está en [modelos-y-datos-de-prueba.md](../specs/003-portafolio-fases/contracts/modelos-y-datos-de-prueba.md#factories-databasefactories).
- Los tests que usan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)` y, si necesitan el catálogo de entregables e indicadores, `$this->seed(CatalogoInicialSeeder::class)`.
- **Datos de demostración** (`php artisan db:seed`, solo en `local` y `testing`): 5 proyectos fijos, de `PRY-001` a `PRY-005`, en distintas fases y con distinta salud (tabla en el [README](../README.md#datos-de-demostración)). Cada uno tiene los datos de las fases que ya recorrió. La spec 012 los amplía en `database/seeders/Demo/`.

## 3. Servicios que puedes usar

| Servicio | Para qué |
|---|---|
| `App\Services\Acceso\Auditoria\Auditoria` (spec 002) | Registrar cada acción relevante en la bitácora, **dentro de la misma transacción** que el cambio: `registrar($accion, $descripcion, $elemento, $cambios, $datos, $proyectoId)`. `Cambios::delModelo($modelo)` calcula los cambios de un `save()`. |
| `App\Services\Acceso\Proyectos\AccesoProyectos` (spec 002) | Regla de acceso por proyecto y `limitarConsulta()` para los listados. |
| `App\Services\Portafolio\Fases\EntregablesDeFase` | Marcar como completos (o reabrir) los entregables de fase que tu spec cumple. Ver el punto 4. |
| `App\Services\Portafolio\Fases\MotorFases` | Leer la situación de un proyecto: `estado($proyecto)` (entregables de la fase actual, qué falta, si puede avanzar) y `pasosDelIndicador($proyecto)`. |
| `App\Support\Fechas`, `App\Support\Dinero` | Fechas visibles y dinero (ver arriba). |

## 4. Entregables de fase: cómo los cumple tu spec

Cada fase tiene una lista de entregables (catálogo inicial en [data-model.md](../specs/003-portafolio-fases/data-model.md#colección-definiciones_entregables-modelo-definicionentregable)). Los del catálogo inicial son **automáticos**: los marca la spec dueña cuando se cumple su regla, en la misma transacción que el cambio que la cumple. Los que crea el Superadmin son **manuales** y los marca el gerente desde el detalle del proyecto; tu spec no los toca.

```php
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;

DB::connection('mongodb')->transaction(function () use ($acta, $entregables) {
    $acta->update(['estado' => EstadoActa::Aprobada /* … */]);
    $this->auditoria->registrar(/* … */);

    $entregables->completar(
        $acta->proyecto,
        'inicio.acta_constitucion',
        'Acta aprobada por Rosa Vega (Sponsor).',
        new ReferenciaEntregable('Acta de constitución', $acta->id, 'Aprobada por Rosa Vega'),
    );
});

// Si la regla deja de cumplirse (por ejemplo, se borra el último interesado):
$entregables->reabrir($proyecto, 'inicio.registro_interesados', 'Ya no hay interesados registrados.');
```

- `completar()` y `reabrir()` son idempotentes y registran en la bitácora solo cuando el estado cambia.
- Lanzan `LogicException` si la clave no existe, si el entregable es manual o si el proyecto está cerrado: es un error de programación, no de la persona.
- Se puede completar un entregable de cualquier fase; solo cuentan para avanzar los de la fase actual.
- Las claves de cada spec están en la tabla del catálogo inicial. Si necesitas una clave nueva o cambiar su obligatoriedad, es un PR de contrato (migración de datos nueva).

Detalle: [motor-fases.md](../specs/003-portafolio-fases/contracts/motor-fases.md).

## 5. Indicador de progreso del ciclo de vida

Toda pantalla de un proyecto muestra las cinco fases y qué falta para avanzar (FR-023). Inclúyelo así en cada vista de tu área:

```blade
@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection
```

## 6. Indicadores: valor ganado y KPIs

- **Interfaz:** `App\Contracts\Indicadores\ServicioIndicadores`, con `valorGanado()`, `kpisDeProyecto()` y `kpisDePortafolio()`, que devuelven objetos inmutables (`ValorGanado`, `KpisProyecto`, `KpisPortafolio`). Fórmulas, redondeos y la regla de salud: [indicadores.md](../specs/003-portafolio-fases/contracts/indicadores.md).
- **Implementación:** la escribe la spec 008 en su área y la registra en `AppServiceProvider`. Hasta entonces, resolver la interfaz fuera de un test falla con un error del contenedor.
- **Doble de prueba para las specs 005 y 010** (`tests/Dobles/Indicadores/`):

  ```php
  use Tests\Dobles\Indicadores\CasosConocidos;
  use Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba;

  $doble = new ServicioIndicadoresDePrueba();                            // por defecto, CasosConocidos::enPlan()
  $doble->fijar($proyecto, CasosConocidos::sobrecosto($proyecto->id));    // un caso concreto (enPlan, sobrecosto, retrasado)
  $this->app->instance(ServicioIndicadores::class, $doble);

  $doble->llamadas();   // para comprobar qué se pidió
  ```

  Los casos conocidos cumplen las mismas fórmulas que la implementación real; cuando la 008 esté en `main`, la 010 añade un test de integración con ella.

## 7. Rutas y pantallas de la 003 que puedes enlazar

| Ruta | Para qué |
|---|---|
| `proyectos.index` | Portafolio (Superadmin) o "Mis proyectos" (gerente), con filtros. |
| `proyectos.show` | Detalle del proyecto: fase actual, entregables, acciones de fase, accesos de las demás specs ([§8](#8-accesos-desde-el-detalle-del-proyecto)) e historial. Enlázalo desde las migas de tus pantallas: `[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Tu pantalla']]`. |
| `entregables.index` | Configuración de los entregables por fase (solo Superadmin). |

Todas, con su respuesta, en [rutas-http.md](../specs/003-portafolio-fases/contracts/rutas-http.md).

## 8. Accesos desde el detalle del proyecto

El detalle del proyecto (`proyectos.show`) tiene una sección **"Accesos del proyecto"** donde cada spec pone las tarjetas que llevan a sus pantallas de ese proyecto (el acta y los interesados, la planificación, el seguimiento, el CMI…). **No se toca la vista de detalle:** basta con crear un parcial en tu área.

- **Archivo:** `resources/views/{area}/partes/enlaces-proyecto.blade.php`, con `{area}` una de las áreas que consulta `App\Services\Portafolio\EnlacesDelProyecto::AREAS`, en este orden: `inicio`, `planificacion`, `ejecucion`, `control`, `cierre` y `cmi`.
- **Recibe:** `$proyecto`. La persona con sesión es `auth()->user()`.
- **Pinta:** cero o más `x-ui.acceso-rapido` (cada uno es un `<li>`; la lista y el `<h2>` los pone el detalle). Sin `href` sale como "Próximamente". Usa títulos que se entiendan fuera de contexto ("Acta de constitución", no "Ver").
- **Permisos:** el parcial decide quién ve cada tarjeta con `@can` (los Gates `proyecto.*` de la 002 o tu Policy). Si no pinta nada para esa persona, se omite; si ningún área pinta nada, la sección no aparece.
- **Test:** en tu área, que el detalle muestre tus tarjetas a quien debe y no a quien no (por ejemplo, `tests/Feature/Inicio/EnlacesDetalleProyectoTest.php`).

```blade
{{-- Accesos de la fase de Inicio en el detalle del proyecto (spec 004, FR-020; docs/contratos.md §8). --}}
@can('proyecto.ver', $proyecto)
    <x-ui.acceso-rapido titulo="Acta de constitución" icono="proyectos" :href="route('inicio.acta.show', $proyecto)">Objetivo, alcance, presupuesto y aprobación del sponsor.</x-ui.acceso-rapido>
@endcan
```

Un área nueva que necesite tarjetas en el detalle se añade a `EnlacesDelProyecto::AREAS` en un PR propio de la 003 (rama `fix/spec-003-…`).
