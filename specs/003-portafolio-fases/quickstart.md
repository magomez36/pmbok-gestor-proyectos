# Quickstart: validar la spec 003 de punta a punta

Guía de verificación en local (Docker Compose). Detalle de rutas y mensajes en [contracts/rutas-http.md](contracts/rutas-http.md); datos de prueba en [contracts/modelos-y-datos-de-prueba.md](contracts/modelos-y-datos-de-prueba.md).

## Requisitos

- Docker Compose con la aplicación levantada: `docker compose up -d` (aplicación en <http://localhost:8080>).
- La migración crea los índices y siembra el catálogo inicial al arrancar el contenedor (`entrypoint.sh` → `migrate --force`).

## 1. Datos de prueba

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed
docker compose exec app php artisan db:seed     # segunda vez: no duplica nada
```

**Esperado**: 1 Superadmin y 3 gerentes (002), el catálogo inicial (22 entregables, 14 indicadores, 4 catálogos de valores) y 5 proyectos `PRY-001` … `PRY-005` (tabla de research D-18). La segunda ejecución no crea documentos nuevos.

## 2. Portafolio (Superadmin `pmo@pmbok.local`)

1. La portada muestra el número de proyectos por fase y los cambios de fase más recientes; el cuadro de mando sigue como "próximamente".
2. **Portafolio**: 5 proyectos con gerente, fase, estado, días en la fase y entregables obligatorios "N de M". Filtrar por fase "Ejecución" → `PRY-003`; por gerente "Carlos Ruiz" → `PRY-001` y `PRY-004`; por estado "En pausa" → `PRY-004`; combinar filtros, paginar y "Quitar filtros".
3. **Nuevo proyecto** `PRY-006` asignado a Diego Paredes → queda en Inicio y En curso; repetir el código en minúsculas → error junto al campo.
4. Editar `PRY-006`: cambiar el gerente a Ana Torres y ponerlo En pausa → la bitácora muestra `portafolio.proyecto.gerente_cambiado` y `portafolio.proyecto.pausado` con los valores anterior y nuevo.
5. Abrir `PRY-005` (cerrado): las cinco fases completadas, sin acciones; "Editar" responde acceso denegado.
6. Abrir `PRY-002`: el Superadmin ve la fase, lo que falta y el historial, pero ninguna acción de fase (solo lectura).

## 3. Paso de fase

1. Como Ana Torres (`gerente2@pmbok.local`), abrir `PRY-002`: indicador con Planificación como fase actual y "Lista para pasar a Ejecución". **Pasar a Ejecución**: enviar sin datos → errores junto a cada campo; con una fecha futura → error; con fecha de ayer, "Rosa Vega", "Sponsor" y un comentario → pasa a Ejecución; el historial muestra la aprobación, quién la registró y el comentario; la bitácora, `portafolio.fase.avanzada`.
2. En `PRY-002` (ahora en Ejecución): los entregables pendientes de la fase y sin enlace para avanzar (dice qué falta).
3. Repetir el envío del formulario anterior desde otra pestaña abierta antes del paso → "La fase del proyecto cambió mientras tanto…"; el proyecto sigue en Ejecución.
4. Como Carlos Ruiz (`gerente1@pmbok.local`), abrir `PRY-001`: falta "Acta de constitución aprobada por el sponsor"; no se puede avanzar.
5. Como Superadmin, **Entregables por fase** → crear en Inicio un entregable manual obligatorio "Reunión de arranque". Como Carlos, en `PRY-001` aparece; marcarlo completo con un comentario y reabrirlo con un motivo.
6. Como Superadmin, marcar "Acta de constitución…" como opcional. Como Carlos, en `PRY-001`, completar de nuevo "Reunión de arranque" → "Pasar a Planificación" con los datos de la aprobación.
7. Como Carlos, en `PRY-001` (ahora en Planificación): "Volver a Inicio" → escribir el motivo y "Revisar el retroceso" → página de confirmación con el foco en "Cancelar" y el motivo escrito; "Sí, volver a Inicio" → retroceso en el historial y en la bitácora (research D-28).
8. Como Carlos, abrir `PRY-004` (en pausa): sin acciones de fase y con el aviso de pausa.

## 4. Aislamiento entre gerentes

1. Como Carlos, el portafolio solo muestra `PRY-001` y `PRY-004`.
2. Abrir `/proyectos/{id de PRY-003}` (de Diego) → "Página no encontrada"; en la bitácora (como Superadmin) aparece `acceso.denegado`.
3. Enviar a mano un `POST` de paso de fase sobre `PRY-003` como Carlos → 404.
4. Como Superadmin, enviar un `POST` de paso de fase → 403 "Como Superadmin tienes acceso de solo lectura…".

## 5. Accesibilidad

En el portafolio, el detalle, la edición, el paso de fase, la confirmación del retroceso y la configuración de entregables: axe DevTools sin problemas; recorrido completo con el teclado en 1440 px y 768 px, en modo claro y oscuro y con movimiento reducido (guía del sistema de diseño).

## 6. Calidad

```bash
docker compose exec app composer calidad
docker compose exec app php artisan calidad:verificar-marcas --base=origin/main
docker compose exec app php artisan calidad:verificar-issues-sonar --sonar=tests/Fixtures/Calidad/sonar-issues-ninguno.json   # termina con 0
docker compose exec app php artisan calidad:verificar-issues-sonar --sonar=tests/Fixtures/Calidad/sonar-issues-varios.json    # termina con 1
```

**Esperado**: todo en verde y cobertura ≥ 80 %. En el PR, el comentario del pipeline incluye la fila "Issues nuevos de SonarQube".
