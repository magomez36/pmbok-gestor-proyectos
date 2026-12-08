# Quickstart: validar la fase de Ejecución (spec 007)

Reglas en [spec.md](spec.md), rutas en [contracts/rutas-http.md](contracts/rutas-http.md) y datos en [data-model.md](data-model.md).

## Requisitos previos

```bash
docker compose up -d
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app npm run build
```

Para la prueba se crea un proyecto nuevo en Ejecución con cronograma, equipo y líneas base aprobadas (con las factories de la 003), asignado a `gerente1@pmbok.local`. Los proyectos de demostración solo se abren.

## Tests automáticos

```bash
docker compose exec app vendor/bin/pest tests/Feature/Ejecucion tests/Unit/Ejecucion
docker compose exec app composer calidad
```

## Escenarios

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Detalle del proyecto de prueba | Tarjeta "Ejecución" en "Accesos del proyecto"; el resumen lista los 4 entregables de la fase pendientes |
| 2 | Tablero vacío → "Crear las tareas del cronograma" | Una tarea por actividad que no es hito, en "Por hacer"; entregable de tareas completo si todas tienen responsable |
| 3 | Mover una tarea a "En progreso" y después a "Hecha" | Fecha real de inicio y de fin; avance 100 %; la actividad refleja el avance y las fechas |
| 4 | Formulario de tarea con avance 120 y fin antes del inicio | Errores en línea |
| 5 | Registrar 2,5 h de un miembro de 30,00 $/h | Costo $ 75,00; entregable de horas completo; totales |
| 6 | Registrar horas con fecha de mañana y 25 h | Errores en línea |
| 7 | Registrar un costo real de licencias | Totales con el costo real total y el BAC |
| 8 | Marcar el hito como cumplido hoy | Hito cumplido, avance 100 % |
| 9 | Registrar un incidente del cliente, pasarlo a "En proceso", resolverlo sin resolución y con ella, cerrarlo | INC-01; error sin resolución; fechas; entregable de incidentes completo |
| 10 | Crear un entregable, presentarlo, rechazarlo con motivo, presentarlo y aceptarlo | Historial de dos presentaciones; "Aceptado"; entregable de fase completo |
| 11 | Detalle del proyecto | Los 4 entregables completos y "Pasar a Seguimiento y control" |
| 12 | Valor ganado (spec 008) del proyecto de prueba | El costo real y el avance reflejan lo registrado |
| 13 | Bitácora (Superadmin) por acción `ejecucion.*` | Entradas con anterior y nuevo |
| 14 | Otro gerente abre las pantallas | 404 |
| 15 | Superadmin abre las pantallas y envía un POST | Sin acciones; 403 |
| 16 | PRY-002 (Planificación): tablero | Solo lectura con el motivo |

## Accesibilidad

En cada pantalla: axe sin problemas en modo claro y oscuro, a 1440 y 768 px; recorrido con el teclado del tablero y de un formulario; zoom al 200 % sin scroll horizontal.
