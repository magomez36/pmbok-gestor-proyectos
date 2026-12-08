# Contrato: rutas HTTP del CMI completo (spec 010)

Archivo: `routes/web/cmi.php`, en el grupo `interno`. Se añaden a las de la [005](../../005-cmi-basico/contracts/rutas-http.md).

| Método | URI | Nombre | Quién |
|---|---|---|---|
| GET | `/cuadro-de-mando/exportar/{formato}` | `cmi.exportar` | Superadmin y gerente |
| GET | `/proyectos/{proyecto}/cuadro-de-mando/exportar/{formato}` | `cmi.proyecto.exportar` | Superadmin y gerente asignado |
| GET, POST | `/proyectos/{proyecto}/cuadro-de-mando/satisfaccion` | `cmi.satisfaccion.create`, `.store` | Gerente asignado |
| GET | `/cuadro-de-mando/indicadores` | `cmi.indicadores.index` | Superadmin |
| GET, PUT | `/cuadro-de-mando/indicadores/{clave}` | `cmi.indicadores.edit`, `.update` | Superadmin |
| GET | `/cuadro-de-mando/catalogos` | `cmi.catalogos.index` | Superadmin |
| GET, POST | `/cuadro-de-mando/catalogos/{tipo}/valores` | `cmi.catalogos.valores.create`, `.store` | Superadmin |
| GET, PUT | `/cuadro-de-mando/catalogos/{tipo}/valores/{valor}` | `cmi.catalogos.valores.edit`, `.update` | Superadmin |

`{formato}` es `pdf` o `xlsx`; otro valor da 404.

| Caso | Respuesta |
|---|---|
| Sin sesión | Redirección al inicio de sesión |
| Gerente con un proyecto ajeno | 404 |
| Gerente en la configuración | 403 |
| Superadmin en la satisfacción | 403: solo consulta |
| Satisfacción de un proyecto cerrado | Vuelve al cuadro con el motivo |
| Indicador, catálogo o valor que no existe | 404 |
