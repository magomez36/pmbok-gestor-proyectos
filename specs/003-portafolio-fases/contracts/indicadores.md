# Contrato: servicio de valor ganado y KPIs

Interfaz del servicio de indicadores (FR-031; research D-05, D-16 y D-17; ADR 0001). La **003** la define sin implementarla, la **008** la implementa y registra el binding, y la **005** y la **010** la usan (con el doble de prueba hasta que la 008 esté en `main`). Cambiarla es un cambio de contrato.

Espacio de nombres: `App\Contracts\Indicadores`.

## Interfaz

```php
namespace App\Contracts\Indicadores;

use App\Models\Proyecto;
use Carbon\CarbonImmutable;

interface ServicioIndicadores
{
    /**
     * Valor ganado de un proyecto en una fecha de corte (día del calendario, incluido).
     * Si el proyecto no tiene línea base de costo vigente, BAC y PV son 0 y los índices null.
     */
    public function valorGanado(Proyecto $proyecto, CarbonImmutable $fechaCorte): ValorGanado;

    /** Los 14 KPIs del CMI de prompt.md §4 (cuatro perspectivas) de un proyecto en una fecha de corte. */
    public function kpisDeProyecto(Proyecto $proyecto, CarbonImmutable $fechaCorte): KpisProyecto;

    /**
     * KPIs agregados de un conjunto de proyectos (el que el usuario puede ver: quien llama aplica
     * AccesoProyectos::limitarConsulta antes).
     *
     * @param  iterable<Proyecto>  $proyectos
     */
    public function kpisDePortafolio(iterable $proyectos, CarbonImmutable $fechaCorte): KpisPortafolio;
}
```

## Objetos de valor (inmutables, `final readonly`)

Importes en **centavos** (`int`); índices y porcentajes en `float`; `null` cuando el valor no se puede calcular (división por cero o sin datos).

### `ValorGanado`

| Propiedad | Tipo | Significado |
|---|---|---|
| `fechaCorte` | `CarbonImmutable` | Fecha de corte |
| `bac` | `int` | Presupuesto a la conclusión (línea base de costo vigente, sin reserva) |
| `pv` | `int` | Valor planificado a la fecha de corte |
| `ev` | `int` | Valor ganado |
| `ac` | `int` | Costo real |
| `cv` | `int` | Variación del costo = EV − AC |
| `sv` | `int` | Variación del cronograma = EV − PV |
| `cpi` | `?float` | EV / AC |
| `spi` | `?float` | EV / PV |
| `eac` | `?int` | Estimación a la conclusión = BAC / CPI |
| `etc` | `?int` | Estimación hasta la conclusión = EAC − AC |
| `vac` | `?int` | Variación a la conclusión = BAC − EAC |

### `KpisProyecto`

| Propiedad | Tipo | Clave en `indicadores_kpi` | Perspectiva |
|---|---|---|---|
| `proyectoId` | `string` | — | — |
| `valorGanado` | `ValorGanado` | — | — |
| `cpi` | `?float` | `cpi` | Financiera |
| `desviacionPresupuesto` | `?float` (%) | `desviacion_presupuesto` | Financiera |
| `eacFrenteBac` | `?float` | `eac_frente_bac` | Financiera |
| `entregablesAceptados` | `?float` (%) | `entregables_aceptados` | Cliente |
| `satisfaccionSponsor` | `?float` (1-5) | `satisfaccion_sponsor` | Cliente |
| `incidentesClienteAbiertos` | `int` | `incidentes_cliente_abiertos` | Cliente |
| `spi` | `?float` | `spi` | Procesos |
| `hitosCumplidos` | `?float` (%) | `hitos_cumplidos` | Procesos |
| `cambiosAprobados` | `int` | `cambios_aprobados` | Procesos |
| `cambiosRechazados` | `int` | `cambios_rechazados` | Procesos |
| `riesgosAltosAbiertos` | `int` | `riesgos_altos_abiertos` | Procesos |
| `leccionesRegistradas` | `int` | `lecciones_registradas` | Aprendizaje |
| `horasCapacitacion` | `?float` (h/miembro) | `horas_capacitacion` | Aprendizaje |
| `rotacionEquipo` | `?float` (%) | `rotacion_equipo` | Aprendizaje |

```php
/** @return array<string, int|float|null> valor de cada KPI por su clave del catálogo (14 claves) */
public function valores(): array;
```

`valores()` permite a la 010 recorrer el catálogo de indicadores (meta, umbrales, perspectiva) sin conocer las propiedades. Construcción: constructor con argumentos con nombre.

### `KpisPortafolio`

| Propiedad | Tipo | Significado |
|---|---|---|
| `fechaCorte` | `CarbonImmutable` | — |
| `presupuestoTotal` | `int` | Σ BAC |
| `ejecutadoTotal` | `int` | Σ AC |
| `valorGanadoTotal` | `int` | Σ EV |
| `cpi`, `spi` | `?float` | Índices agregados (Σ EV / Σ AC, Σ EV / Σ PV) |
| `proyectos` | `array<string, KpisProyecto>` | Por `proyectoId` |

El semáforo (verde, amarillo, rojo), el ranking y las tendencias **no** son parte del servicio: los calculan la 005 y la 010 con el catálogo `indicadores_kpi` (umbrales, D-05) y las mediciones guardadas (`mediciones_kpi`).

## Binding

La 003 **no** registra implementación. La 008 añade en `AppServiceProvider::register()`:

```php
$this->app->bind(ServicioIndicadores::class, CalculadoraIndicadores::class); // App\Services\Control\…
```

Hasta entonces, resolver la interfaz fuera de un test falla con un error de contenedor explícito.

## Doble de prueba (specs 005 y 010)

`Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba` (en `tests/Dobles/`, propiedad de la 003).

```php
$doble = new ServicioIndicadoresDePrueba();               // por defecto: CasosConocidos::enPlan() para cualquier proyecto
$doble->fijar($proyecto, CasosConocidos::sobrecosto($proyecto->id));   // resultado de un proyecto concreto
$this->app->instance(ServicioIndicadores::class, $doble);

$doble->llamadas();   // list<array{metodo: string, proyectoId: ?string, fechaCorte: string}> para comprobar que se usó
```

`Tests\Dobles\Indicadores\CasosConocidos` devuelve `KpisProyecto` con números calculados a mano (BAC 100 000,00 USD; fecha de corte la que se pase):

| Caso | PV | EV | AC | CPI | SPI | EAC | Salud (D-05) |
|---|---|---|---|---|---|---|---|
| `enPlan()` | 50 000,00 | 50 000,00 | 48 000,00 | 1,0417 | 1,0000 | 96 000,00 | Verde |
| `sobrecosto()` | 50 000,00 | 45 000,00 | 56 250,00 | 0,8000 | 0,9000 | 125 000,00 | Rojo |
| `retrasado()` | 50 000,00 | 45 000,00 | 45 000,00 | 1,0000 | 0,9000 | 100 000,00 | Amarillo |

Un test de la 003 comprueba que cada caso cumple las fórmulas de la tabla de `ValorGanado` (con redondeo a centavos), para que el doble no contradiga la implementación real de la 008. Cuando la 008 esté en `main`, la 010 añade un test de integración con la implementación real (ADR 0001).

## Regla de referencia para los datos de prueba

La 008 decide el cálculo final. Para que los datos de prueba de la 003 tengan una salud verificable (D-18), se generan para que **esta regla de referencia** dé los CPI y SPI de la tabla de D-18:

- **BAC** = `contenido.total_centavos` de la línea base de costo vigente.
- **PV(t)** = Σ, sobre las actividades de la línea base de cronograma vigente, `valor_planificado_centavos` × fracción transcurrida (0 antes del inicio, 1 desde el fin, lineal en días entre medias). Los datos de prueba solo usan actividades completamente pasadas o futuras, así que la fracción es 0 o 1.
- **EV(t)** = Σ, sobre esas mismas actividades, `valor_planificado_centavos` × `porcentaje_avance` / 100 (de la actividad viva).
- **AC(t)** = Σ `registros_horas.costo_centavos` + Σ `costos_reales.monto_centavos` con `fecha` ≤ t.
- **Riesgo alto**: `severidad` ≥ 15 y `estado` ≠ `cerrado`.
- **Hito cumplido**: actividad con `es_hito` y `hito_cumplido_en` ≤ `fin_planificado`; el porcentaje se calcula sobre los hitos con `fin_planificado` ≤ t.

Si la 008 cambia la regla, actualiza los datos de prueba en el mismo PR de contrato.
