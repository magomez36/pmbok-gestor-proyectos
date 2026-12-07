# Modelo de datos: Fase de Inicio (spec 004)

La 004 **no crea colecciones, campos, índices ni migraciones**: usa los contratos del dominio de la spec 003 tal como están ([data-model.md de la 003](../003-portafolio-fases/data-model.md#inicio-spec-004), [`docs/contratos.md`](../../docs/contratos.md)). Este documento dice cómo usa cada campo, qué reglas pone la 004 y qué se calcula sin guardarse.

## Qué se embebe y qué se referencia

| Entidad (colección) | Embebe | Referencia | Uso en la 004 |
|---|---|---|---|
| Acta de constitución (`actas_constitucion`, `ActaConstitucion`, 1:1) | Sponsor, supuestos, restricciones, aprobación | Proyecto (`proyecto_id`, índice único) | Crear, editar, aprobar, retirar la aprobación, ver |
| Interesado (`interesados`, `Interesado`) | — | Proyecto (`proyecto_id`) | Crear, editar, eliminar, ver, matriz |
| Estado de un entregable (`entregables_proyecto`) | Referencia al documento que lo prueba | Proyecto; definición por `clave` | Solo a través de `EntregablesDeFase` (`inicio.acta_constitucion`, `inicio.registro_interesados`) |
| Registro de auditoría (`registros_auditoria`, spec 002) | Cambios y datos | Proyecto (`proyecto_id`), elemento | Solo a través de `Auditoria::registrar()` |
| Comunicación (`comunicaciones`, spec 006) | — | Interesados (`interesado_ids`) | **Solo lectura**: impide borrar un interesado que es audiencia de una comunicación (D-05) |

Justificación de la estructura: la de la 003 (acta 1:1 en colección propia porque la escribe y audita la 004; interesados en colección propia porque es una lista que crece, se pagina y a la que se refieren las comunicaciones).

## `actas_constitucion` (modelo `App\Models\ActaConstitucion`)

| Campo | Tipo (contrato) | Regla de la 004 | Requisito |
|---|---|---|---|
| `proyecto_id` | string | Proyecto de la ruta; uno por proyecto (índice único `actas_proyecto_unique`) | FR-001 |
| `objetivo` | string | Obligatorio, ≤ 2000 | FR-001 |
| `justificacion` | string | Obligatoria, ≤ 2000 | FR-001 |
| `alcance_alto_nivel` | string | Obligatorio, ≤ 4000 | FR-001 |
| `presupuesto_preliminar_centavos` | int | > 0 y ≤ 100.000.000.000 (1.000 millones de USD); del texto en formato español (D-10) | FR-001 |
| `fecha_inicio_preliminar` | date (`immutable_date`) | Obligatoria, `AAAA-MM-DD` | FR-001 |
| `fecha_fin_preliminar` | date (`immutable_date`) | Obligatoria, posterior a la de inicio | FR-001 |
| `patrocinador` | `{nombre, cargo, correo}` | `nombre` y `cargo` obligatorios ≤ 150; `correo` opcional, correo válido ≤ 254, o `null` | FR-001 |
| `supuestos` | list<string> | De 1 a 20, cada uno ≤ 500, uno por línea (D-12) | FR-001 |
| `restricciones` | list<string> | De 1 a 20, cada uno ≤ 500, uno por línea (D-12) | FR-001 |
| `estado` | `EstadoActa` | `borrador` al crear; `aprobada` al aprobar; `borrador` al retirar la aprobación | FR-003, FR-006, FR-004 |
| `aprobacion` | `{aprobada_por, aprobada_en, comentario, registrada_por: {id, nombre}}` \| null | Ver abajo | FR-005, FR-006 |

**`aprobacion`** (la escribe solo `ActaConstitucionService::aprobar()`; D-01, D-11):

| Campo | Valor |
|---|---|
| `aprobada_por` | `patrocinador.nombre` del acta en el momento de aprobar |
| `aprobada_en` | ISO 8601 UTC de la medianoche, en `Fechas::zona()`, del día que escribe el gerente (no posterior a hoy) |
| `comentario` | Obligatorio, ≤ 1000 |
| `registrada_por` | `{id, nombre}` del gerente que registra la aprobación |

El **rol** de quien aprobó es `patrocinador.cargo`, que no cambia mientras el acta está aprobada porque un acta aprobada no se edita (D-02).

### Transiciones de estado del acta

```text
(sin acta) --crear--> borrador --aprobar--> aprobada
                         ^                     |
                         +--retirar aprobación-+
```

| Transición | Condiciones | Efectos en la misma transacción |
|---|---|---|
| Crear | Gerente asignado; proyecto en Inicio, no cerrado; sin acta | Acta en `borrador`; bitácora `inicio.acta.creada` con los valores |
| Editar | Igual; acta en `borrador` | Cambios guardados; bitácora `inicio.acta.editada` con anterior y nuevo (nada si no cambia nada) |
| Aprobar | Igual; acta en `borrador` (actualización condicional, D-09) | `aprobada` + `aprobacion`; bitácora `inicio.acta.aprobada`; `completar('inicio.acta_constitucion')` con referencia al acta |
| Retirar la aprobación | Igual; acta en `aprobada` (actualización condicional) | `borrador`, `aprobacion = null`; bitácora `inicio.acta.aprobacion_retirada` con la aprobación anterior; `reabrir('inicio.acta_constitucion')` |

## `interesados` (modelo `App\Models\Interesado`)

| Campo | Tipo (contrato) | Regla de la 004 | Requisito |
|---|---|---|---|
| `proyecto_id` | string | Proyecto de la ruta (las rutas con ámbito impiden usar uno de otro proyecto) | FR-008 |
| `nombre` | string | Obligatorio, ≤ 150; se permiten homónimos | FR-008 |
| `cargo` | string | Obligatorio, ≤ 150 (el "rol" del interesado en el proyecto) | FR-008 |
| `organizacion` | string | Obligatoria, ≤ 150 | FR-008 |
| `correo` | string \| null | Opcional, correo válido ≤ 254 | FR-008 |
| `es_interno` | bool | Obligatorio (Interno / Externo) | FR-008 |
| `poder` | int | Obligatorio, entero de 1 a 5 | FR-008 |
| `interes` | int | Obligatorio, entero de 1 a 5 | FR-008 |
| `estrategia` | string | Obligatoria, ≤ 1000 (estrategia de involucramiento) | FR-008 |
| `es_patrocinador` | bool | Obligatorio (Sí / No) | FR-008 |

Índice usado: `interesados_proyecto` `{proyecto_id: 1, nombre: 1}` (contrato de la 003) para el registro ordenado por nombre y para contar los interesados del proyecto.

| Acción | Condiciones | Efectos en la misma transacción |
|---|---|---|
| Alta | Gerente asignado; proyecto no cerrado | Interesado guardado; bitácora `inicio.interesado.creado`; `completar('inicio.registro_interesados')` (idempotente) |
| Edición | Igual | Cambios; bitácora `inicio.interesado.editado` con anterior y nuevo (nada si no cambia nada) |
| Baja | Igual; no está en `interesado_ids` de ninguna comunicación del proyecto | Borrado; bitácora `inicio.interesado.eliminado` con los valores anteriores; si no quedan interesados, `reabrir('inicio.registro_interesados')` |

## Calculado, sin guardar: cuadrante de la matriz

`App\Services\Inicio\CuadranteInteresado` (enum del área, D-14) con `deNiveles(int $poder, int $interes)`, `etiqueta()`, `ejes()` y `estrategiaRecomendada()`:

| Cuadrante | Poder | Interés | Estrategia recomendada |
|---|---|---|---|
| `GestionarDeCerca` | ≥ 3 | ≥ 3 | Involucrarlo de forma activa y consultarlo en las decisiones clave. |
| `MantenerSatisfecho` | ≥ 3 | ≤ 2 | Mantenerlo satisfecho con información ejecutiva y consultarlo antes de los cambios importantes. |
| `MantenerInformado` | ≤ 2 | ≥ 3 | Mantenerlo informado del avance y escuchar sus aportes. |
| `Monitorear` | ≤ 2 | ≤ 2 | Monitorearlo con comunicaciones generales, sin sobrecargarlo. |

Orden de presentación en la matriz (el de la matriz clásica, D-13): Mantener satisfecho, Gestionar de cerca, Monitorear, Mantener informado.

## Entregables de fase que mueve la 004

| Clave (catálogo inicial de la 003) | Se completa | Se reabre |
|---|---|---|
| `inicio.acta_constitucion` | Al aprobar el acta | Al retirar la aprobación |
| `inicio.registro_interesados` | Al registrar un interesado (si no estaba completo) | Al eliminar el último interesado |
