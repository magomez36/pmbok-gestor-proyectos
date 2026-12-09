# Contrato HTTP: spec 012

## `GET /guia` → `demo.guia`

| | |
|---|---|
| Middleware | `interno` (sesión, cuenta activa) |
| Autorización | Cualquier persona con sesión |
| Parámetros | `rol` opcional: `superadmin` o `gerente`. Sin él, la guía del rol de la persona |
| Validación | `VerGuiaRequest`: `rol` en la lista; si no, vuelve a `/guia` con el error |
| Respuesta | 200 con la vista `demo.guia` |

Contenido de la pantalla:

- `x-ui.encabezado-pagina` «Guía de uso», con migas Inicio → Guía de uso.
- Navegación «Guía por rol» entre las dos guías; la actual con `aria-current="page"`.
- Si es la guía del otro rol: `x-ui.alerta` «Es la guía de otro rol».
- Una `x-ui.tarjeta` por sección, con sus pasos en una lista numerada. Un paso enlaza («Ir a …») solo si `PasoGuia::urlPara()` devuelve una URL.
- Tarjeta «Para moverte mejor» (barra de fases, migas, teclado, modo oscuro, confirmaciones).
- Si hay proyectos de demostración visibles: tabla «Recorrido con los datos de demostración» con proyecto (enlace al detalle), fase y qué enseña.

## Menú principal (layout)

En todas las pantallas con sesión, después de «Inicio» y «Portafolio» / «Mis proyectos»: «Cuadro de mando» (si puede ver proyectos), «Lecciones aprendidas»; al final, «Guía de uso». La sección actual lleva `aria-current="page"`.
