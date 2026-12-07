# Modelo de datos: CMI básico (spec 005)

La spec **no crea ni modifica** colecciones, índices ni documentos. Lee los contratos de la 003 ([data-model.md](../003-portafolio-fases/data-model.md)) y calcula el resto al mostrarlo.

## Qué lee

| Colección | Campos | Para qué |
|---|---|---|
| `proyectos` | `codigo`, `nombre`, `gerente_id`, `estado`, `fase`, `fase_iniciada_en`, `cerrado_en` | Fase, días, estado y reparto |
| `users` | `name` | Nombre del gerente |
| `definiciones_entregables`, `entregables_proyecto` | a través de `MotorFases::estado()` y `ResumenPortafolio::obligatoriosDe()` | Entregables de la fase |
| `indicadores_kpi` | `clave` (`cpi`, `spi`), `umbral_verde`, `umbral_amarillo` | Semáforos |
| `mediciones_kpi` | `proyecto_id`, `indicador`, `fecha_corte`, `valor` | Último CPI y SPI mientras no exista la 008 (D-03). Índice `mediciones_unique` de la 003 |

## Calculado, sin guardar (`App\Services\Cmi`)

### `Semaforo` (enum)

`verde`, `amarillo`, `rojo`, con `etiqueta()` y `gravedad()` (0, 1, 2).

### `Desempeno`

| Propiedad | Tipo | Significado |
|---|---|---|
| `cpi`, `spi` | `?float` | Redondeados a dos decimales; `null` si no hay dato |
| `fechaCorte` | `?CarbonImmutable` | Día de los datos en la zona de presentación (el más reciente de los dos) |

### `Salud`

| Propiedad | Tipo | Regla |
|---|---|---|
| `semaforo` | `Semaforo` | El peor de los disponibles; verde si no hay ninguno |
| `costo`, `cronograma` | `?Semaforo` | El de cada índice |
| `medida` | `bool` | Hay al menos un índice |
| `explicacion` | `string` | Causa en una frase |

| Valor (dos decimales) | Semáforo |
|---|---|
| ≥ `umbral_verde` (0,95) | Verde |
| ≥ `umbral_amarillo` (0,85) | Amarillo |
| menor | Rojo |

### `FichaCmi`

Un proyecto con su `Desempeno`, su `Salud`, `dias` (`null` si está cerrado) y `alertas` (`list<string>`, D-04).

### `ResumenCmi`

| Propiedad | Regla |
|---|---|
| `fichas` | Todos los proyectos visibles, por nombre |
| `abiertos`, `cerrados` | Conteos |
| `porSalud` | `verde`, `amarillo` y `rojo` entre los abiertos |
| `porFase` | Las cinco fases en orden, con los abiertos de cada una |
| `porGerente` | Por nombre: total de abiertos y cuántos de cada color |
| `conAlertas` | Fichas con alertas: peor salud primero y después por nombre |
