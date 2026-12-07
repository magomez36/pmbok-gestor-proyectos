# Contrato: rutas HTTP del CMI básico (spec 005)

Archivo: `routes/web/cmi.php`. Todas en el grupo de middleware `interno` de la 002. Solo hay rutas `GET`.

| Método | URI | Nombre | Quién | Respuesta |
|---|---|---|---|---|
| GET | `/cuadro-de-mando` | `cmi.index` | Superadmin y gerente | Cuadro del portafolio (Superadmin) o de sus proyectos (gerente). `?page=N` pagina la lista completa; un valor no válido lleva a la primera página y uno posterior a la última, a la última |
| GET | `/proyectos/{proyecto}/cuadro-de-mando` | `cmi.proyecto` | Superadmin y gerente asignado | Cuadro de un proyecto |

| Caso | Respuesta |
|---|---|
| Sin sesión | Redirección al inicio de sesión |
| Gerente con un proyecto ajeno, o proyecto inexistente | **404**; el intento sobre uno ajeno queda en la bitácora (`acceso.denegado`, 002) |
| Superadmin | 200 en las dos; ninguna acción de escritura |

## Contenido de `cmi.index`

1. Indicadores: abiertos, en verde, en amarillo, en rojo y cerrados.
2. "Proyectos con alertas": proyecto (enlace a `cmi.proyecto`), gerente (solo Superadmin), salud y motivos.
3. "Proyectos por fase": gráfica y tabla.
4. "Proyectos por gerente" (solo Superadmin): gráfica y tabla con el total y los colores.
5. "Todos los proyectos", de 20 en 20.

Sin proyectos, un estado vacío sustituye a todo lo anterior.

## Contenido de `cmi.proyecto`

Indicador del ciclo de vida, enlace al detalle, salud con su explicación, alertas, indicadores (fase, días en la fase o fecha de cierre, entregables completos, pendientes, CPI y SPI), fecha de corte y lista de entregables de la fase.

## Portada

`cmi.partes.resumen-portada` (parcial; usa la persona con sesión): verdes, amarillos y rojos entre los abiertos visibles, y enlace a `cmi.index`. Sin proyectos visibles, pinta el estado vacío de su rol.

## Gráficas (`resources/js/cmi/graficas.js`)

```html
<div data-grafica-cmi data-tabla="id-de-la-tabla" hidden><canvas aria-hidden="true"></canvas></div>
```

- Etiqueta de cada barra: texto del `<th scope="row">`. Valor: la celda con `data-valor`.
- `resources/js/app.js` importa el módulo solo si la página tiene `[data-grafica-cmi]`.
- Colores de `colorDeToken()`; se repinta con `tema:cambio`; sin animaciones, así que no cambia con movimiento reducido.
