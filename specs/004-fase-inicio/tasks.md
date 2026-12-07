---
description: "Tareas de la spec 004: fase de Inicio (acta de constitución, aprobación del sponsor, interesados y matriz de poder e interés)"
---

# Tareas: Fase de Inicio

**Entrada**: documentos de diseño de `specs/004-fase-inicio/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas-http.md](contracts/rutas-http.md), [quickstart.md](quickstart.md)

**Tests**: obligatorios (TDD, principio IV). En cada historia los tests se escriben primero y **deben fallar** antes de implementar. Los tests que tocan MongoDB declaran `uses(Tests\Support\TruncaMongo::class)` y siembran `CatalogoInicialSeeder` en `beforeEach` (los entregables de Inicio están en el catálogo).

**Organización**: por historia de usuario de la spec. Las historias 1 y 2 (acta y aprobación) y las 3 y 4 (interesados y matriz) se pueden hacer en paralelo tras la fase fundacional; la 5 (aislamiento) y la 6 (fase completa) cierran sobre todas.

**Ejecución**: todo dentro de Docker. Ejemplo: `docker compose exec app vendor/bin/pest tests/Feature/Inicio`. Antes de cada push: `docker compose exec app composer calidad`. Nunca `migrate:fresh` ni las variantes que borran la base.

**Commits**: pequeños, con el formato `test(spec-004): …`, `feat(spec-004): …`, `docs(spec-004): …` (`AGENTS.md`).

**Vistas**: antes de escribirlas se lee `docs/sistema-de-diseno.md` y se consulta la skill `modern-web-guidance`. Solo componentes `x-formulario.*`/`x-ui.*` y tokens; fechas con `x-ui.fecha`; dinero con `Dinero::formatear()`; sin JS ni estilos propios.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[US1]…[US6]**: historia de [spec.md](spec.md) a la que pertenece.

---

## Fase 1: Setup

**Propósito**: punto de partida verde y archivo de rutas del área.

- [X] T001 Punto de control: `docker compose exec app composer calidad` en verde en la rama recién creada (línea base antes de la 004). **Línea base reproducida a posteriori (2026-12-07):** sobre `9f4ef54`, el commit de `main` del que sale la rama, con solo el `process-timeout` del PR #12 añadido a `composer.json`: código de salida 0, 859 tests, cobertura total 99,5 %. Con la 004 completa (tras traer el PR #12): código de salida 0, 1152 tests, cobertura total 99 %
- [X] T002 [P] Crear routes/web/inicio.php con el comentario de cabecera de la spec y un grupo `Route::middleware('interno')` vacío (contracts/rutas-http.md)

---

## Fase 2: Fundacional (prerrequisitos que bloquean)

**Propósito**: reglas del ciclo de vida, cuadrantes, importes, líneas y días del calendario que usan varias historias. **Ninguna historia empieza antes de que esta fase termine.**

### Tests de la fase 2 (primero, deben fallar)

- [X] T003 [P] Test unitario de `CuadranteInteresado`: los 25 pares (poder, interés) de 1 a 5 caen en el cuadrante de data-model.md → "Calculado, sin guardar" (umbral ≥ 3, D-03), con su etiqueta, sus ejes en texto y su estrategia recomendada, y el orden de presentación de la matriz (D-13), en tests/Unit/Inicio/CuadranteInteresadoTest.php
- [X] T004 [P] Test unitario de `ImporteEnTexto`: acepta `45000`, `45.000,50`, `45000,5`; rechaza `45.00,5`, `-1`, `1,234`, `abc`, `0`, `1.000.000.000,01`; convierte a centavos enteros sin `float` (data-model.md → `ActaConstitucion.presupuesto_preliminar_centavos`, D-10), en tests/Unit/Inicio/ImporteEnTextoTest.php
- [X] T005 [P] Test unitario de `FechasInicio`: `diaDelCalendario()` guarda el día escrito a medianoche UTC y `diaVisible()` lo devuelve como el mismo día en `Fechas::zona()` (D-11; finales de mes y de año, 29/02), y `mediodiaUtc('2026-12-05')` da `2026-12-05T12:00:00Z`; `ListaDeLineas` separa por líneas, recorta y quita vacías (D-12, tests/Unit/Inicio/ListaDeLineasTest.php), en tests/Unit/Inicio/FechasInicioTest.php
- [X] T006 [P] Test de `ReglasInicio`: impedimento para cambiar el acta con el proyecto cerrado, fuera de Inicio (cada fase) y ninguno en Inicio (también en pausa); impedimento para cambiar interesados solo con el proyecto cerrado (D-04, D-07), en tests/Feature/Inicio/ReglasInicioTest.php

### Implementación de la fase 2

- [X] T007 [P] Enum `CuadranteInteresado` con `deNiveles()`, `etiqueta()`, `ejes()`, `estrategiaRecomendada()`, `ordenMatriz()` en app/Services/Inicio/CuadranteInteresado.php (hace pasar T003)
- [X] T008 [P] `ImporteEnTexto::esValido()` y `::aCentavos()` en app/Services/Inicio/ImporteEnTexto.php (hace pasar T004)
- [X] T009 [P] `FechasInicio::diaDelCalendario()`, `::diaVisible()`, `::mediodiaUtc()` en app/Services/Inicio/FechasInicio.php y `ListaDeLineas::desdeTexto()`, `::aTexto()` en app/Services/Inicio/ListaDeLineas.php (hace pasar T005)
- [X] T010 `ReglasInicio::impedimentoParaActa()` e `::impedimentoParaInteresados()` con los mensajes de contracts/rutas-http.md en app/Services/Inicio/ReglasInicio.php (hace pasar T006)

**Punto de control**: base del área lista; `composer calidad` en verde.

---

## Fase 3: Historia 1 - Elaborar el acta de constitución (P1) 🎯 MVP

**Objetivo**: el gerente crea y corrige el acta en borrador; todo queda en la bitácora.

**Prueba independiente**: crear un acta en un proyecto en Inicio, corregirla y ver la bitácora con anterior y nuevo.

### Tests de la historia 1 (primero, deben fallar)

- [X] T011 [P] [US1] Test de `GuardarActaRequest`: campos obligatorios y límites de data-model.md → `ActaConstitucion.objetivo`, `.justificacion`, `.alcance_alto_nivel`, `.presupuesto_preliminar_centavos`, `.fecha_inicio_preliminar`, `.fecha_fin_preliminar` (fin posterior a inicio), `.patrocinador` (nombre y cargo ≤ 150, correo opcional válido), `.supuestos` y `.restricciones` (1-20 líneas de ≤ 500); nombres de campo legibles en español y `datosValidados()` con centavos y listas, en tests/Feature/Inicio/GuardarActaRequestTest.php
- [X] T012 [P] [US1] Test de `ActaConstitucionService::crear()` y `::actualizar()`: crea en `borrador` con `aprobacion = null`; bitácora `inicio.acta.creada` con los valores y `proyecto_id`; edición con `inicio.acta.editada` y solo los campos cambiados (nada si no cambia nada); segunda creación lanza el error "ya tiene acta"; impedimentos de `ReglasInicio` (cerrado, fuera de Inicio) y acta aprobada no editable (D-02); si la bitácora falla, no queda acta (transacción, D-08), en tests/Feature/Inicio/ActaConstitucionServiceTest.php
- [X] T013 [P] [US1] Test HTTP del acta: `show` con estado vacío y "Redactar el acta" para el gerente; `create`/`store` → borrador con aviso; errores en línea y `old()`; `create` con acta existente redirige a `edit`; `edit`/`update`; `edit` de un acta aprobada redirige con el error; ficha con presupuesto "$ 45.000,50", fechas del mismo día escrito, supuestos y restricciones en lista; indicador del ciclo de vida y migas; fuera de Inicio: modo lectura con el motivo y sin acciones, también sin acta (estado vacío sin "Redactar el acta", que remite al retroceso de fase), en tests/Feature/Inicio/ActaHttpTest.php

### Implementación de la historia 1

- [X] T014 [US1] `GuardarActaRequest` (reglas de contracts/rutas-http.md para data-model.md → `ActaConstitucion.objetivo`, `.justificacion`, `.alcance_alto_nivel`, `.presupuesto_preliminar_centavos`, `.fecha_inicio_preliminar`, `.fecha_fin_preliminar`, `.patrocinador`, `.supuestos`, `.restricciones`; `attributes()` en español, `datosValidados()` con `ImporteEnTexto` y `FechasInicio::lineas()`) en app/Http/Requests/Inicio/GuardarActaRequest.php (hace pasar T011)
- [X] T015 [US1] `ActaConstitucionService::crear()`, `::actualizar()`, `::elemento()` (data-model.md → `ActaConstitucion.proyecto_id` único por proyecto, `ActaConstitucion.estado` = `borrador` al crear, `ActaConstitucion.aprobacion` = `null`) en una transacción con `Auditoria::registrar()` (D-08) y la comprobación de `ReglasInicio` en app/Services/Inicio/ActaConstitucionService.php (hace pasar T012)
- [X] T016 [US1] `ActaConstitucionController` (`show`, `create`, `store`, `edit`, `update`) con `Gate::authorize('proyecto.ver'|'proyecto.gestionar', $proyecto)` (D-06) en app/Http/Controllers/Inicio/ActaConstitucionController.php y sus rutas en routes/web/inicio.php
- [X] T017 [US1] Vistas `show`, `crear`, `editar` y `_campos` del acta (encabezado con migas, `progreso-ciclo`, `resumen-errores`, `x-ui.datos`, `x-ui.estado-vacio`, `x-ui.alerta` de modo lectura, `x-formulario.*`) en resources/views/inicio/acta/ (hace pasar T013)

**Punto de control**: historia 1 demostrable y en verde.

---

## Fase 4: Historia 2 - Registrar la aprobación del sponsor (P1)

**Objetivo**: el gerente registra la aprobación del sponsor y el entregable del acta queda completo; puede retirarla para corregir el acta.

**Prueba independiente**: aprobar un acta en borrador y ver el entregable completo y la bitácora; retirar la aprobación y verlo reabierto.

### Tests de la historia 2 (primero, deben fallar)

- [X] T018 [P] [US2] Test de `AprobarActaRequest`: fecha obligatoria `Y-m-d`, no posterior a hoy en `Fechas::zona()` (incluido el caso de las 21:00 en Guayaquil, cuando en UTC ya es mañana); comentario obligatorio ≤ 1000 (data-model.md → `ActaConstitucion.aprobacion`), en tests/Feature/Inicio/AprobarActaRequestTest.php
- [X] T019 [P] [US2] Test de `ActaConstitucionService::aprobar()` y `::retirarAprobacion()`: estado `aprobada` y `aprobacion` con `aprobada_por` = nombre del sponsor, `aprobada_en` = el día escrito a las 12:00 UTC (D-11), comentario y `registrada_por` del gerente (D-01, D-11); bitácora `inicio.acta.aprobada` con el rol (cargo) en `datos`; `inicio.acta_constitucion` completo con la referencia al acta **en la misma transacción** (si la bitácora falla, ni acta aprobada ni entregable completo); segunda aprobación rechazada por la actualización condicional (D-09); retirada: `borrador`, `aprobacion = null`, bitácora `inicio.acta.aprobacion_retirada` con la aprobación anterior y entregable reabierto; impedimentos fuera de Inicio y cerrado, en tests/Feature/Inicio/AprobacionActaServiceTest.php
- [X] T020 [P] [US2] Test HTTP de la aprobación: formulario con el sponsor (nombre y cargo) en solo lectura; aprobación con aviso y entregable completo visible en el detalle del proyecto; acta ya aprobada → error; página de confirmación de la retirada (`x-ui.confirmacion`, foco en Cancelar) y retirada → `edit` con aviso; acciones visibles según el estado del acta, en tests/Feature/Inicio/AprobacionActaHttpTest.php

### Implementación de la historia 2

- [X] T021 [US2] `AprobarActaRequest` con `fechaAprobacion()` y `comentario()` (la conversión a las 12:00 UTC la hace `FechasInicio::mediodiaUtc()`, D-11) (data-model.md → `ActaConstitucion.aprobacion`: `aprobada_en` y `comentario`) en app/Http/Requests/Inicio/AprobarActaRequest.php (hace pasar T018)
- [X] T022 [US2] `ActaConstitucionService::aprobar()` y `::retirarAprobacion()` (data-model.md → `ActaConstitucion.estado` y `ActaConstitucion.aprobacion`: `aprobada_por`, `aprobada_en`, `comentario`, `registrada_por`; transiciones del acta) con actualización condicional, `Auditoria` y `EntregablesDeFase::completar()`/`reabrir()` en la misma transacción (D-08, D-09) en app/Services/Inicio/ActaConstitucionService.php (hace pasar T019)
- [X] T023 [US2] `AprobacionActaController` (`create`, `store`, `confirmarRetirada`, `retirar`) y sus rutas en app/Http/Controllers/Inicio/AprobacionActaController.php y routes/web/inicio.php
- [X] T024 [US2] Vistas `aprobar` y `confirmar-retirada`, y bloque de aprobación con sus acciones en la ficha del acta, en resources/views/inicio/acta/ (hace pasar T020)

**Punto de control**: historias 1 y 2 en verde; el entregable del acta se completa y se reabre.

---

## Fase 5: Historia 3 - Registro de interesados (P1)

**Objetivo**: el gerente registra, corrige y elimina interesados; el entregable del registro se completa con el primero y se reabre sin ninguno.

**Prueba independiente**: alta del primer interesado (entregable completo), baja del último (reabierto), todo en la bitácora.

### Tests de la historia 3 (primero, deben fallar)

- [X] T025 [P] [US3] Test de `GuardarInteresadoRequest`: data-model.md → `Interesado.nombre`, `.cargo`, `.organizacion` (obligatorios ≤ 150), `.correo` (opcional, válido, ≤ 254), `.es_interno` y `.es_patrocinador` (`1`/`0`), `.poder` e `.interes` (enteros 1-5), `.estrategia` (obligatoria ≤ 1000), en tests/Feature/Inicio/GuardarInteresadoRequestTest.php
- [X] T026 [P] [US3] Test de `InteresadosService::crear()`, `::actualizar()`, `::eliminar()`: alta con `inicio.interesado.creado` y `inicio.registro_interesados` completo en la misma transacción (idempotente con el segundo); edición con anterior y nuevo; baja con los valores anteriores; baja del último reabre el entregable y la de uno que no es el último no; baja bloqueada si el interesado está en `interesado_ids` de una `Comunicacion` (D-05); proyecto cerrado → impedimento; fallo de la bitácora → nada cambia; funciona en una fase posterior a Inicio y en pausa (D-04), en tests/Feature/Inicio/InteresadosServiceTest.php
- [X] T027 [P] [US3] Test HTTP de interesados: estado vacío con "Registrar el primer interesado"; alta y edición con errores en línea; registro paginado (20) por nombre con cargo, organización, interno/externo, poder, interés, cuadrante y sponsor (FR-011); ficha con el cuadrante y su estrategia; confirmación de la baja y baja con aviso; baja bloqueada con el motivo; ayuda de los cuadrantes en el formulario (FR-015); proyecto cerrado sin acciones, en tests/Feature/Inicio/InteresadosHttpTest.php

### Implementación de la historia 3

- [X] T028 [US3] `GuardarInteresadoRequest` (data-model.md → `Interesado.nombre`, `.cargo`, `.organizacion`, `.correo`, `.es_interno`, `.poder`, `.interes`, `.estrategia`, `.es_patrocinador`) en app/Http/Requests/Inicio/GuardarInteresadoRequest.php (hace pasar T025)
- [X] T029 [US3] `InteresadosService` (data-model.md → `Interesado.proyecto_id` del proyecto de la ruta; acciones de alta, edición y baja) (`crear`, `actualizar`, `eliminar`, `impedimentoParaEliminar`, `listar`, `elemento`) con `Auditoria` y `EntregablesDeFase` en la misma transacción en app/Services/Inicio/InteresadosService.php (hace pasar T026)
- [X] T030 [US3] `InteresadoController` (`index`, `create`, `store`, `show`, `edit`, `update`, `confirmarEliminacion`, `destroy`) con el interesado buscado dentro del proyecto de la ruta (404 si es de otro; `Proyecto` no tiene la relación `interesados()` y es contrato de la 003) en app/Http/Controllers/Inicio/InteresadoController.php y routes/web/inicio.php
- [X] T031 [US3] Vistas `index` (registro), `crear`, `editar`, `_campos` (con la ayuda de cuadrantes), `show` y `confirmar-eliminacion` en resources/views/inicio/interesados/ (hace pasar T027)

**Punto de control**: historia 3 en verde.

---

## Fase 6: Historia 4 - Matriz de poder e interés (P1)

**Objetivo**: matriz de cuatro cuadrantes accesible en la pantalla de interesados.

**Prueba independiente**: proyecto con interesados en los cuatro cuadrantes; cada uno en el suyo, con estructura accesible.

### Tests de la historia 4 (primero, deben fallar)

- [X] T032 [P] [US4] Test de `MatrizPoderInteres::agrupar()`: cuatro cuadrantes en el orden de la matriz (D-13), siempre presentes aunque estén vacíos, interesados ordenados por nombre y recuento correcto; un cambio de poder o interés mueve al interesado de cuadrante, en tests/Feature/Inicio/MatrizPoderInteresTest.php
- [X] T033 [P] [US4] Test HTTP de la matriz: sección con título y descripción de los ejes; cuatro títulos de cuadrante con su número de interesados en el orden del DOM de la matriz clásica; ejes y estrategia en texto; lista de interesados con enlace a su ficha, cargo, poder e interés; "Ningún interesado en este cuadrante." en uno vacío; aviso si ningún interesado es el sponsor; sin colores escritos a mano (lo comprueba también `composer estilos`), en tests/Feature/Inicio/MatrizHttpTest.php

### Implementación de la historia 4

- [X] T034 [US4] `MatrizPoderInteres::agrupar()` en app/Services/Inicio/MatrizPoderInteres.php (hace pasar T032)
- [X] T035 [US4] Parcial `_matriz` con rejilla 2 × 2 de `x-ui.tarjeta` (nivel 3), listas y textos de los ejes (D-13), incluido en `index`, en resources/views/inicio/interesados/_matriz.blade.php (hace pasar T033)

**Punto de control**: historias 3 y 4 en verde.

---

## Fase 7: Historia 5 - Aislamiento y solo lectura (P1)

**Objetivo**: cada ruta de la 004 aplica la regla de acceso por proyecto.

**Prueba independiente**: matriz completa rol × asignación × ruta.

- [X] T036 [US5] Test de aislamiento con un dataset de las 17 rutas de contracts/rutas-http.md: gerente asignado (200/302), gerente ajeno (404 y entrada `acceso.denegado` en la bitácora), Superadmin en consulta (200, sin enlaces de acción) y en gestión (403 con el mensaje de solo lectura), invitado (redirección al login), interesado de otro proyecto (404), en tests/Feature/Inicio/AislamientoInicioTest.php
- [X] T037 [US5] Corregir cualquier ruta o vista que falle T036 (sin cambios esperados si T016, T023 y T030 aplican D-06)

---

## Fase 8: Historia 6 - Fase de Inicio completa y paso a Planificación (P1)

**Objetivo**: con el acta aprobada y un interesado, el proyecto puede pasar a Planificación con el motor de la 003.

- [X] T038 [US6] Test de integración: proyecto en Inicio → sin entregables, `MotorFases::estado()` no permite avanzar y lista los dos faltantes; tras aprobar el acta, falta el registro; tras registrar un interesado, `puedeAvanzar`; el detalle del proyecto muestra "Pasar a Planificación" y `MotorFases::avanzar()` funciona; retirar la aprobación o borrar el último interesado lo vuelve a impedir; las pantallas de la 004 muestran el indicador del ciclo de vida con qué falta, en tests/Feature/Inicio/FaseInicioCompletaTest.php
- [X] T039 [US6] Enlaces cruzados acta ↔ interesados y aviso "Qué falta para avanzar" en las pantallas de la 004 si el test lo pide, en resources/views/inicio/
- [X] T040 [US6] Enlaces al acta y a los interesados desde el detalle del proyecto (FR-020) con resources/views/inicio/partes/enlaces-proyecto.blade.php y su test en tests/Feature/Inicio/EnlacesDetalleProyectoTest.php. **Desbloqueada (R-1 acordado con Manuel, 2026-12-07):** el punto de extensión de la sección "Accesos del proyecto" lo añade la 003 en su PR propio (`fix/spec-003-enlaces-fase`, PR #13; docs/contratos.md §8), que esta rama trae con un merge; la 004 no toca `detalle.blade.php`

---

## Fase 9: Pulido y transversal

- [X] T041 [P] Actualizar la fila R-3.3 de docs/trazabilidad.md a `cumplido` con los enlaces a los tests (y la evidencia de la 004 en R-2.x/R-8.1 si procede, sin tocar filas ajenas)
- [X] T042 [P] Revisar la cobertura de app/Services/Inicio (≥ 80 %) con `composer calidad` y añadir tests si falta
- [X] T043 Verificación manual del [quickstart.md](quickstart.md) en Docker (escenarios 1-12) con los datos de demostración, midiendo SC-001 (acta completa en menos de 10 min, interesado en menos de 1 min) y SC-005 (identificar en la matriz a quién gestionar de cerca en menos de 10 s). **Hecha de forma automatizada (07/12/2026):** los 15 escenarios con Playwright, con 58 comprobaciones, todas correctas; los tiempos de SC-001 y SC-005 son de la ejecución automatizada, no de una persona (research → "Verificación automatizada del quickstart")
- [X] T044 Verificación de accesibilidad: axe DevTools en cada pantalla en modo claro y oscuro, teclado en 1440 y 768 px, zoom 200 % y movimiento reducido; lo que no pueda comprobar el agente se anota con la marca de no verificado y el motivo. **Hecha de forma automatizada (07/12/2026):** axe-core en las 13 pantallas (104 análisis, 0 violaciones) y recorrido con el teclado de la matriz, los accesos y el formulario del acta (12 recorridos, todos correctos). Problema fuera de la 004: scroll horizontal al 200 % en el detalle del proyecto (insignia de `_fase-actual`, spec 003), que corrige Manuel (research → "Verificación automática de accesibilidad")
- [X] T045 `/speckit-converge` y subagente `revisor-spec`; corregir lo que encuentren
- [X] T046 `docker compose exec app composer calidad` en verde y `php artisan calidad:verificar-marcas --base=origin/main` sin marcas antes del push; PR con la plantilla

---

## Dependencias y orden

- **Fase 1 → Fase 2 → historias.** La fase 2 bloquea todo.
- **US1 → US2** (la aprobación necesita el acta). **US3 → US4** (la matriz está en la pantalla del registro).
- **US1/US2 y US3/US4 son independientes entre sí** y se pueden hacer en paralelo.
- **US5 y US6** al final: prueban todas las rutas y el flujo completo.
- **T040** dependía de una decisión externa (R-1), ya acordada: necesita el punto de extensión de la 003 (PR #13).

## Ejemplos de paralelismo

```text
# Fase 2: los cuatro tests a la vez, después las cuatro piezas
T003, T004, T005, T006  →  T007, T008, T009, T010

# Tras la fase 2, dos líneas:
Línea A: T011, T012, T013 → T014 → T015 → T016 → T017 → T018, T019, T020 → T021 → T022 → T023 → T024
Línea B: T025, T026, T027 → T028 → T029 → T030 → T031 → T032, T033 → T034 → T035
```

## Estrategia de implementación

1. **MVP**: fases 1-4 (acta y aprobación) ya completan el entregable del acta y se pueden demostrar con `PRY-001`.
2. **Incremento 2**: fases 5-6 (interesados y matriz) completan el segundo entregable: la fase de Inicio queda completa.
3. **Cierre**: fases 7-9 (aislamiento, flujo completo, trazabilidad, verificación, converge, revisor y PR).

## Phase 10: Convergence

- [X] T047 Test HTTP de los formularios del acta y del interesado con errores: el formulario vuelve a mostrarse con el mensaje junto a cada campo, el resumen de errores y los valores escritos (`old()`), en tests/Feature/Inicio/FormulariosConErroresTest.php per T013/T027, FR-021 (partial)
- [X] T048 Test del gerente reasignado: tras cambiar el gerente del proyecto, el nuevo gestiona el acta y los interesados existentes, el anterior recibe 404 y la bitácora conserva quién hizo cada cambio, en tests/Feature/Inicio/GerenteReasignadoTest.php per spec → Casos límite "Gerente reasignado", FR-021 (partial)
