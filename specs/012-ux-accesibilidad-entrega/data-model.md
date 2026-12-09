# Modelo de datos: spec 012

Esta spec **no crea colecciones, campos ni índices**. Usa los usuarios (spec 002) y los proyectos (spec 003) para la guía y comprueba los datos de demostración existentes. El modelo completo de la aplicación está en [`docs/modelo-de-datos.md`](../../docs/modelo-de-datos.md).

## Guía de uso (contenido fijo, no se guarda)

`App\Services\Demo\GuiaDeUso` lee `app/Services/Demo/guia-de-uso.json` y devuelve, para un rol (`superadmin` o `gerente`), una lista de secciones. En el JSON, `ruta`, `enlace` y `soloSuperadmin` se omiten cuando no aplican.

| Objeto | Campo | Tipo | Regla |
|---|---|---|---|
| `SeccionGuia` | `titulo` | string | Único dentro del rol; aparece como `### titulo` en `docs/guia-de-uso.md` |
| | `descripcion` | string | Una frase |
| | `pasos` | list<`PasoGuia`> | En el orden en que se hacen |
| `PasoGuia` | `texto` | string | Qué hacer, en segunda persona |
| | `ruta` | ?string | Nombre de una ruta **sin parámetros**; si no existe, el paso no enlaza |
| | `enlace` | ?string | Texto del enlace: «Ir a {enlace}» |
| | `soloSuperadmin` | bool | Si es true, el gerente no ve el enlace |
| `ProyectoDeRecorrido` | `proyecto` | `Proyecto` | Uno de `PRY-001` a `PRY-005` que la persona puede abrir (`AccesoProyectos::limitarConsulta`) |
| | `paraDemostrar` | string | De `GuiaDeUso::RECORRIDO` |

## Datos de demostración (sin cambios, de las specs 002 y 003)

| Requisito (R-8.7) | Dónde se cumple | Lo comprueba |
|---|---|---|
| 1 Superadmin y 3 gerentes | `UsuariosDePruebaSeeder` (002) | `DatosDemostracionTest`, `UsuariosDePruebaSeederTest` |
| 5 proyectos en distintas fases | `ProyectosDemostracionSeeder` (003): uno por fase, `PRY-004` en pausa y `PRY-005` cerrado | `DatosDemostracionTest` |
| Distintos estados de salud | Verde, amarillo y rojo con los cálculos de `CalculadoraIndicadores` (008) | `DatosDemostracionTest`, `SaludDemostracionTest` |
| Cada pantalla abre | Todas las rutas GET de un proyecto, con su gerente y con el Superadmin | `DatosDemostracionTest` |
