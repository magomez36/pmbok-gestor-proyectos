# Quickstart: validar la fase de Cierre (spec 009)

Reglas en [spec.md](spec.md), rutas en [contracts/rutas-http.md](contracts/rutas-http.md) y datos en [data-model.md](data-model.md).

## Requisitos previos

```bash
docker compose up -d
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app npm run build
```

Para la prueba se crea un proyecto nuevo en Cierre, asignado a `gerente1@pmbok.local`, con las factories de la 003 y los servicios de las specs 006 y 007:

- la planificación aprobada;
- tareas al 100 %, horas, costos y el hito cumplido;
- dos entregables al cliente (uno aceptado y uno presentado);
- una solicitud de cambio en análisis;
- dos lecciones de Seguimiento y control.

Los proyectos de demostración solo se abren; PRY-005 está cerrado.

## Tests automáticos

```bash
docker compose exec app vendor/bin/pest tests/Feature/Cierre tests/Unit/Cierre
docker compose exec app composer calidad
```

## Escenarios

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Detalle del proyecto de prueba | Tarjetas "Cierre del proyecto" y "Biblioteca de lecciones aprendidas"; el resumen lista los 3 entregables pendientes con su motivo |
| 2 | Aceptación formal | Lista con el entregable presentado y la solicitud en análisis; sin el formulario |
| 3 | Aceptar el entregable (spec 007) y rechazar la solicitud (spec 008); volver | Formulario disponible; errores en línea sin datos y con la fecha de mañana; registrada; entregable de fase completo |
| 4 | Informe final | Comparación de alcance, cronograma, costo (BAC, AC, EV, CPI, SPI, EAC) y calidad |
| 5 | Guardar el informe sin resumen; después con todo y un criterio cumplido | Error en línea; informe guardado con la evaluación |
| 6 | Aprobar el informe; reabrirlo con confirmación; aprobarlo otra vez | Entregable completo, reabierto y completo; sin edición mientras está aprobado |
| 7 | Lecciones: registrar una de cierre (spec 008) y consolidar con confirmación | Agrupadas por fase; todas consolidadas; entregable completo |
| 8 | Registrar otra lección e intentar cerrar | El cierre no se hace y reabre "Lecciones aprendidas consolidadas" con el motivo |
| 9 | Consolidar de nuevo, aprobar el cierre con errores y después bien, con confirmación | Errores en línea; proyecto cerrado con su fecha y la aprobación en el historial |
| 10 | Abrir las pantallas del cierre y de otras fases del proyecto cerrado | Solo lectura con el aviso; un POST a mano no cambia nada |
| 11 | Biblioteca: buscar una palabra de las lecciones del proyecto de prueba y filtrar | Aparecen sus lecciones con el proyecto (es del gerente); las de PRY-005 aparecen como "Otro proyecto del portafolio" para gerente1 |
| 12 | Cuadro de mando del portafolio (Superadmin) | El proyecto cerrado cuenta |
| 13 | Bitácora (Superadmin) por acción `cierre.*` | Entradas con anterior y nuevo |
| 14 | Otro gerente abre las pantallas | 404 |
| 15 | Superadmin abre las pantallas y envía un POST | Sin acciones; 403 |
| 16 | PRY-004 (Seguimiento y control): resumen del cierre | Solo lectura con el motivo |

## Accesibilidad

En cada pantalla: axe sin problemas en modo claro y oscuro, a 1440 y 768 px; recorrido con el teclado del informe y de la aprobación del cierre; zoom al 200 % sin scroll horizontal.
