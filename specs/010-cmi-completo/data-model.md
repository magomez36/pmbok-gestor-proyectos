# Modelo de datos: CMI completo (spec 010)

Sin colecciones, índices ni migraciones: usa los contratos de la 003.

| Colección | Lee | Escribe |
|---|---|---|
| `indicadores_kpi` | Activos, por perspectiva y orden | `meta`, `umbral_verde`, `umbral_amarillo` |
| `mediciones_kpi` | Las del proyecto | `satisfaccion_sponsor`, de origen `manual` |
| `catalogos` | Los cuatro | `valores` (añadir, renombrar, activar y desactivar) |

## Reglas

- **Indicador:** si mayor es mejor, `umbral_verde` ≥ `umbral_amarillo`; si menor es mejor, `umbral_verde` ≤ `umbral_amarillo`. Números de 0 a 1000 con dos decimales como mucho; la puntuación, de 1 a 5.
- **Valor de catálogo:** nombre de hasta 60 caracteres, único en su catálogo. La clave no cambia. Siempre queda al menos un valor activo.
- **Satisfacción:** entero de 1 a 5, fecha no futura y nota opcional de hasta 500 caracteres.

## Bitácora

| Acción | Cuándo |
|---|---|
| `cmi.indicador.editado` | Cambia la meta o un umbral |
| `cmi.catalogo.valor_creado` | Se añade un valor |
| `cmi.catalogo.valor_editado` | Se renombra, desactiva o reactiva un valor |
| `cmi.satisfaccion.registrada` | El gerente registra la satisfacción |

Guardar sin cambios no escribe en la bitácora.
