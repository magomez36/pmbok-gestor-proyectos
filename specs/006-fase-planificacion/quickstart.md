# Quickstart: validar la fase de Planificación (spec 006)

Guía para comprobar de punta a punta que la spec funciona. Las reglas están en [spec.md](spec.md), las rutas en [contracts/rutas-http.md](contracts/rutas-http.md) y los datos en [data-model.md](data-model.md).

## Requisitos previos

```bash
docker compose up -d
docker compose exec app php artisan migrate          # nunca las variantes que borran la base
docker compose exec app php artisan db:seed           # usuarios y 5 proyectos de demostración (solo local/testing)
docker compose exec app npm run build
```

Cuentas de prueba: las del README. Para planificar desde cero, el Superadmin crea un proyecto de prueba (por ejemplo `PRY-906`) asignado a un gerente; el gerente redacta y aprueba el acta, registra dos interesados y pasa el proyecto a Planificación desde el detalle (specs 003 y 004).

## Tests automáticos

```bash
docker compose exec app vendor/bin/pest tests/Feature/Planificacion tests/Unit/Planificacion
docker compose exec app composer calidad              # Pint + Larastan + estilos + Pest con cobertura (lo mismo que el CI)
```

Resultado esperado: todos los tests en verde y cobertura ≥ 80 % en `app/Services/Planificacion`.

## Escenarios manuales

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Detalle del proyecto de prueba en Planificación | Tarjeta "Planificación" en "Accesos del proyecto" que lleva al resumen; el resumen lista los 9 entregables pendientes con su motivo |
| 2 | Enfoque: enviar vacío; después "Predictivo" con justificación | Errores en línea; después el entregable del enfoque "Completo" |
| 3 | Equipo: registrar 2 miembros (uno con dedicación 120) | Error en la dedicación; después los 2 en la lista |
| 4 | Alcance: "1 Portal" (entregable) y "1.1 Formularios" (paquete); intentar un hijo de "1.1" y un tipo "Épica" | Árbol con la jerarquía; errores en el padre y en el tipo |
| 5 | Cronograma: 2 actividades fin a inicio y un hito; mover la segunda antes del fin de la primera | Gantt con barras y el hito ◆; error en las dependencias; entregable del cronograma completo con el hito |
| 6 | Presupuesto: 2 partidas y una de reserva | Totales por categoría, BAC, reserva, diferencia con el acta y aviso si el valor planificado ≠ BAC |
| 7 | RACI: el elemento "1" con un Aprobador y un Responsable; intentar dos Aprobadores | Error de un solo Aprobador; después la fila "Completa" y el entregable completo |
| 8 | Riesgos: probabilidad 4 e impacto 5 | R-01, severidad 20, "Alta"; entregable completo |
| 9 | Comunicaciones: una dirigida a los 2 interesados | Entregable completo; en Inicio, esos interesados ya no se pueden eliminar |
| 10 | Criterios: uno de calidad y uno de aceptación | Entregable completo |
| 11 | Aprobación con el valor planificado ≠ BAC; después igualado | Primero la comprobación falla con el motivo; después se confirma y el resumen dice "Líneas base aprobadas"; en Seguimiento y control → Líneas base, las tres en versión 1 |
| 12 | Tras aprobar: abrir la edición de una actividad | Redirección al Gantt con el aviso y el enlace a las solicitudes de cambio |
| 13 | Detalle del proyecto | Los 9 entregables completos y "Pasar a Ejecución" disponible |
| 14 | Bitácora (Superadmin), filtrando por acción (por ejemplo `planificacion.lineas_base.aprobadas`) | Entradas `planificacion.*` del gerente con anterior y nuevo, y las de los entregables |
| 15 | Como otro gerente, abrir las URL de la planificación del proyecto | 404 y `acceso.denegado` |
| 16 | Como Superadmin, abrir la planificación de PRY-002; enviar un POST a mano | Se ve sin acciones; 403 con el mensaje de solo lectura |
| 17 | PRY-003 (Ejecución): alcance y riesgos | Alcance en lectura con el motivo; riesgos editables |

## Accesibilidad (Definición de Terminado)

En cada pantalla (resumen, enfoque, equipo, alcance, Gantt, presupuesto, RACI, riesgos, comunicaciones, criterios, aprobación, formularios con errores y estados vacíos): axe sin problemas **en modo claro y oscuro**; recorrido completo con el teclado en 1440 px y 768 px; zoom al 200 %; movimiento reducido. En el Gantt y la RACI: las tablas se desplazan dentro de su región y toda la información de las barras está en texto ([guía](../../docs/sistema-de-diseno.md#cómo-verificar-la-accesibilidad)).
