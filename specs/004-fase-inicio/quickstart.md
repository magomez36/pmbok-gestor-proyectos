# Quickstart: validar la fase de Inicio (spec 004)

Guía para comprobar de punta a punta que la spec funciona. Las reglas están en [spec.md](spec.md), las rutas en [contracts/rutas-http.md](contracts/rutas-http.md) y los datos en [data-model.md](data-model.md).

## Requisitos previos

```bash
docker compose up -d
docker compose exec app php artisan migrate          # nunca las variantes que borran la base
docker compose exec app php artisan db:seed           # usuarios y 5 proyectos de demostración (solo local/testing)
docker compose exec app npm run build
```

Cuentas de prueba: las del README (Superadmin y tres gerentes). Para un proyecto nuevo en Inicio, el Superadmin lo crea en `/proyectos/crear` asignado a un gerente.

## Tests automáticos

```bash
docker compose exec app vendor/bin/pest tests/Feature/Inicio tests/Unit/Inicio
docker compose exec app composer calidad              # Pint + Larastan + estilos + Pest con cobertura (lo mismo que el CI)
```

Resultado esperado: todos los tests en verde y cobertura ≥ 80 % en `app/Services/Inicio`.

## Escenarios manuales

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Como el gerente del proyecto nuevo, abrir `/proyectos/{id}/acta` | Indicador del ciclo de vida, estado vacío y "Redactar el acta" |
| 2 | Enviar el formulario del acta vacío; luego con fin anterior al inicio y presupuesto `0` | Resumen de errores con el foco, cada error junto a su campo, lo escrito se conserva |
| 3 | Guardar el acta completa (presupuesto `45.000,50`, dos supuestos en dos líneas) | Acta en "Borrador", presupuesto "$ 45.000,50", fechas correctas (mismo día escrito) |
| 4 | "Registrar la aprobación" con fecha de mañana; después con hoy y un comentario | Mañana: error en la fecha. Hoy: acta "Aprobada" con fecha, sponsor (nombre y cargo) y comentario |
| 5 | Abrir el detalle del proyecto | "Acta de constitución aprobada por el sponsor": Completo; falta el registro de interesados. En "Accesos del proyecto", la tarjeta "Acta de constitución" dice "Aprobada por el sponsor." y "Interesados", "Sin interesados registrados todavía."; cada una lleva a su pantalla (FR-020) |
| 6 | Registrar dos interesados (poder 5/interés 5 y poder 1/interés 2) | Cada uno en su cuadrante de la matriz; el detalle del proyecto ofrece "Pasar a Planificación" |
| 7 | Eliminar uno, y luego el otro, confirmando | Con el último, el entregable del registro vuelve a "Pendiente" |
| 8 | "Retirar la aprobación" del acta y confirmar | Acta en "Borrador", entregable del acta "Pendiente", se abre la edición |
| 9 | Bitácora (Superadmin) filtrando por la persona (el gerente) y la fecha de hoy; la bitácora no tiene filtro por proyecto | Entradas `inicio.*` con anterior y nuevo, y los cambios de los entregables |
| 10 | Como otro gerente, abrir las URL del acta y de los interesados del proyecto | 404 y entrada `acceso.denegado` en la bitácora |
| 11 | Como Superadmin, abrir el acta y los interesados; enviar un POST a mano | Se ven sin acciones; el POST da 403 con el mensaje de solo lectura |
| 12 | Proyecto de demostración en Ejecución (`PRY-003` o el que corresponda) | Acta en modo lectura con el motivo; interesados editables |

## Accesibilidad (Definición de Terminado)

En cada pantalla (accesos del detalle del proyecto, acta vacía, formulario con errores, ficha, aprobación, confirmaciones, interesados con matriz, registro vacío): axe DevTools sin problemas **en modo claro y oscuro**; recorrido completo con el teclado en 1440 px y 768 px; zoom al 200 %; movimiento reducido. En la matriz: el orden de tabulación sigue los cuadrantes tal como se ven, y un lector de pantalla anuncia el título del cuadrante, sus ejes, su estrategia y la lista de interesados ([guía](../../docs/sistema-de-diseno.md#cómo-verificar-la-accesibilidad)).
