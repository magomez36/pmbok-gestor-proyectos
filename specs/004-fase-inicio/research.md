# Research: Fase de Inicio (spec 004)

Decisiones de la spec 004. Modo autónomo autorizado por Valentina: en cada duda se adoptó la opción recomendada, salvo que contradijera `prompt.md` o la constitución. D-01 a D-05 son las respuestas de `/speckit-clarify` (sección "Clarifications" de la spec); D-06 en adelante son decisiones de `/speckit-plan`.

## Decisiones de la aclaración (`/speckit-clarify`)

### D-01. Quién aprueba el acta: el sponsor registrado en el acta
- **Decisión:** la aprobación la registra el gerente asignado con la **fecha** (no posterior a hoy) y un **comentario**. El **nombre** y el **rol** de quien aprobó son los del sponsor del acta (`patrocinador.nombre` y `patrocinador.cargo`): el formulario los muestra sin poder cambiarlos. Se guardan en el subdocumento `aprobacion` del contrato de la 003 tal como está: `aprobada_por` = nombre del sponsor, `aprobada_en` = fecha, `comentario`, `registrada_por` = `{id, nombre}` del gerente. El rol (cargo del sponsor) se lee de `patrocinador.cargo`, que no puede cambiar mientras el acta está aprobada (D-02), y se copia también en los `datos` de la entrada de la bitácora.
- **Justificación:** `prompt.md` §3 pide "aprobación del sponsor"; fijar a quien aprueba evita un acta "aprobada" por otra persona. El modelo `ActaConstitucion` no tiene un campo de rol en `aprobacion`: con esta decisión **no hace falta cambiar el contrato** (`docs/contratos.md`: los modelos no se cambian en la Ola 2).
- **Alternativas descartadas:** nombre y rol libres (permitiría aprobar sin el sponsor, y obligaría a añadir `aprobacion.rol`: cambio de contrato); añadir la clave `rol` al subdocumento sin cambiar el modelo (se saldría de la forma documentada en el `@property` del modelo y en data-model.md de la 003).

### D-02. Corregir un acta aprobada: retirar antes la aprobación
- **Decisión:** un acta aprobada no se edita directamente. Mientras el proyecto está en Inicio, el gerente puede **retirar la aprobación** en una página de confirmación (`x-ui.confirmacion` en modo página) que explica las consecuencias. Al confirmar, en una transacción: el acta vuelve a `borrador`, `aprobacion` pasa a `null`, se reabre `inicio.acta_constitucion` y la bitácora guarda la aprobación retirada (`inicio.acta.aprobacion_retirada`). Después edita el acta y registra una aprobación nueva.
- **Justificación:** es una acción difícil de deshacer (se pierde la aprobación del sponsor), así que pasa por `x-ui.confirmacion` (`prompt.md` §5). Separarla de la edición hace explícita la consecuencia y mantiene siempre coherentes "acta aprobada" y "entregable completo".
- **Alternativas descartadas:** acta aprobada inmutable (no se podría corregir un error antes de avanzar); editar con un aviso y volver a borrador al guardar (la consecuencia queda escondida en un guardado normal y es más fácil perder la aprobación sin querer).

### D-03. Umbral de "alto" en la matriz de poder e interés: 3 o más
- **Decisión:** en la escala de 1 a 5, poder alto e interés alto son los valores **≥ 3**. Cuadrantes (matriz de Mendelow): Gestionar de cerca (poder alto, interés alto), Mantener satisfecho (alto, bajo), Mantener informado (bajo, alto), Monitorear (bajo, bajo).
- **Justificación:** con una escala impar el valor medio tiene que caer en algún lado; ante la duda, más atención al interesado (gestión conservadora). Coincide con los estados de `InteresadoFactory::cuadrante()` de la 003 (4-5 alto, 1-2 bajo), que quedan en el mismo cuadrante.
- **Alternativas descartadas:** ≥ 4 (el valor medio quedaría como "bajo" y un interesado dudoso solo se monitorearía); una matriz de 5 × 5 (25 celdas, difícil de leer con lector de pantalla y sin valor añadido para decidir la estrategia).

### D-04. En qué fases se cambia cada cosa
- **Decisión:** el **acta** se crea, edita, aprueba y retira su aprobación **solo con el proyecto en Inicio** y no cerrado; fuera de Inicio se muestra en modo lectura con el motivo. El **registro de interesados** se cambia en **cualquier fase** mientras el proyecto no esté cerrado. En pausa se puede trabajar (la pausa solo bloquea los cambios de fase, spec 003).
- **Justificación:** el acta autoriza el proyecto y se fija en Inicio; los cambios posteriores del proyecto van por las líneas base y el control de cambios (specs 006 y 008). En el PMBOK 7 (dominio Interesados) el registro de interesados se mantiene durante todo el proyecto. `EntregablesDeFase` lanza `LogicException` con un proyecto cerrado, así que la 004 impide los cambios antes de llamarlo.
- **Alternativas descartadas:** acta editable en cualquier fase (rompería la trazabilidad con el paso de fase aprobado); interesados solo en Inicio (contradice el PMBOK 7 y la spec 006 los necesita en Planificación).

### D-05. Eliminar un interesado
- **Decisión:** se **borra** tras una página de confirmación; la bitácora guarda todos sus datos (`inicio.interesado.eliminado`, con los valores anteriores). No se puede borrar si su `_id` está en `interesado_ids` de alguna `Comunicacion` del proyecto (spec 006): el sistema lo explica. Si era el último, se reabre `inicio.registro_interesados`.
- **Justificación:** el contrato de la 003 no tiene un campo de "activo" en `Interesado` (añadirlo sería cambio de contrato); la bitácora cumple la trazabilidad (principio III). Bloquear el borrado evita referencias rotas en el plan de comunicaciones.
- **Alternativas descartadas:** baja lógica (cambio de contrato); borrar también la referencia en las comunicaciones (modificaría datos de la spec 006).

## Decisiones del plan (`/speckit-plan`)

### D-06. Autorización: Gates de proyecto de la 002, sin Policy propia
- **Decisión:** los controladores autorizan con los Gates `proyecto.ver` y `proyecto.gestionar` (contrato de la 002) sobre el `Proyecto` de la ruta: un gerente ajeno recibe 404 y queda en la bitácora (`RegistroDenegaciones`, automático), el Superadmin recibe 403 con el mensaje de solo lectura al gestionar. Las rutas de un interesado usan enlaces con ámbito (`scopeBindings`): un interesado de otro proyecto da 404.
- **Justificación:** es lo que recomienda `docs/contratos.md` §1. Una Policy de área (`app/Policies/Inicio/`) obligaría a registrarla en `AppServiceProvider` (archivo de la 001, no de la 004) y no añadiría reglas: las reglas de la 004 que no son de acceso (fase y proyecto cerrado) son del ciclo de vida y van en el servicio (D-07).
- **Alternativas descartadas:** `ActaConstitucionPolicy`/`InteresadoPolicy` que extienden `PoliticaDeProyecto` (requieren tocar `AppServiceProvider`; si más adelante se quieren, es un cambio pequeño en un PR acordado con Manuel).

### D-07. Reglas del ciclo de vida en el servicio, con el patrón de la 003
- **Decisión:** `App\Services\Inicio\ReglasInicio` devuelve el **impedimento** (texto o `null`) para cambiar el acta (proyecto cerrado; fuera de Inicio) y para cambiar interesados (proyecto cerrado). Las páginas de formulario redirigen con el mensaje si hay impedimento, y los servicios vuelven a comprobarlo y lanzan `ValidationException` (campo `acta` o `interesado`), igual que `EntregablesDeFase::impedimentoManual()` de la 003. Las vistas usan el mismo impedimento para ocultar las acciones.
- **Justificación:** una sola fuente para la regla, probada con tests unitarios; mismo comportamiento que las pantallas de la 003 (coherencia, heurística de Nielsen n.º 4).
- **Alternativas descartadas:** responder 403 (no es un problema de permisos sino del estado del proyecto; la persona necesita el motivo, no un error).

### D-08. Transacciones, auditoría y entregables de fase
- **Decisión:** cada acción abre **una** transacción de MongoDB (`DB::connection('mongodb')->transaction`) en su servicio (`ActaConstitucionService`, `InteresadosService`) y dentro hace: el cambio, `Auditoria::registrar()` con `proyectoId` y, si corresponde, `EntregablesDeFase::completar()` o `reabrir()`, que participan en la misma transacción (no abren otra). Si algo falla, no queda nada.
  - Aprobar el acta → `completar($proyecto, 'inicio.acta_constitucion', 'Acta aprobada por {sponsor} ({cargo}).', new ReferenciaEntregable('Acta de constitución', $acta->id, 'Aprobada por {sponsor} ({cargo})'))`.
  - Retirar la aprobación → `reabrir($proyecto, 'inicio.acta_constitucion', 'Se retiró la aprobación del acta para corregirla.')`.
  - Alta de un interesado → `completar($proyecto, 'inicio.registro_interesados', 'Registro con N interesados.', new ReferenciaEntregable('Registro de interesados', $proyecto->id, 'N interesados'))` (idempotente: solo audita si cambia el estado).
  - Baja del último interesado → `reabrir($proyecto, 'inicio.registro_interesados', 'Ya no hay interesados registrados.')`.
- **Códigos de acción de la bitácora** (propios de la 004, prefijo del área): `inicio.acta.creada`, `inicio.acta.editada`, `inicio.acta.aprobada`, `inicio.acta.aprobacion_retirada`, `inicio.interesado.creado`, `inicio.interesado.editado`, `inicio.interesado.eliminado`. Elemento auditado: `ElementoAuditado('Acta de constitución', $acta->id, 'Acta de {codigo}')` y `ElementoAuditado('Interesado', $interesado->id, '{nombre} ({codigo})')`. Cambios con `Cambios::entre()` / `Cambios::delModelo()`; una edición sin cambios no escribe en la bitácora.
- **Justificación:** FR-017 y la regla de `AGENTS.md` ("dentro de la misma transacción que el cambio"). Mismo patrón que `GestionProyectosService`.

### D-09. Concurrencia
- **Decisión:** la **aprobación** es una actualización condicional atómica (`where _id = X and estado = borrador`); si no modifica ningún documento, el acta ya estaba aprobada y se responde con el aviso (FR-007). La **retirada** igual con `estado = aprobada`. La **creación** del acta se apoya en el índice único `actas_proyecto_unique` de la 003: si otra petición la creó antes, se redirige a su edición. Las ediciones normales: gana la última (la bitácora guarda las dos).
- **Justificación:** el mismo criterio que el paso de fase de la 003 (D-10 de la 003), sin bloqueos.

### D-10. Presupuesto preliminar: importe en formato español, en centavos
- **Decisión:** el campo es texto con `inputmode="decimal"` y ayuda "Usa coma para los decimales: 45000,50". Acepta dígitos con puntos de miles opcionales y hasta dos decimales con coma (`45000`, `45.000,50`, `45000,5`). El Form Request lo valida con una expresión regular, exige > 0 y ≤ 1.000.000.000,00 y lo convierte a centavos enteros (de la cadena, sin pasar por `float`). Se muestra con `Dinero::formatear()`.
- **Justificación:** dinero en centavos enteros (contrato de la 003, D-08); formato de Ecuador; el sistema de diseño desaconseja `type="number"` para importes.

### D-11. Fechas
- **Decisión:**
  - **Fechas preliminares** (días del calendario, D-09 de la 003): se guardan con el cast `immutable_date` del modelo (medianoche UTC del día escrito). Para mostrarlas con `x-ui.fecha` sin que la conversión de zona las mueva al día anterior, la vista recibe el mismo día a medianoche de la zona de presentación (`FechasInicio::diaCalendario()` en el área: `CarbonImmutable::createFromFormat('Y-m-d', $fecha->format('Y-m-d'), Fechas::zona())`). La fin debe ser posterior a la de inicio.
  - **Fecha de la aprobación**: la persona escribe un día (`AAAA-MM-DD`) que se interpreta en `Fechas::zona()`; no puede ser posterior a `Fechas::ahora()`. Se guarda en `aprobacion.aprobada_en` como ISO 8601 UTC de la medianoche local de ese día, así `x-ui.fecha formato="fecha"` muestra el día escrito.
- **Justificación:** regla del sistema de diseño (toda fecha visible por `x-ui.fecha`; las que escribe la persona, en `Fechas::zona()`) y D-09 de la 003.
- **Riesgo anotado:** el sistema de diseño no tiene un modo "día del calendario" en `x-ui.fecha`; la 006 y la 007 tendrán el mismo problema. Se propone a Manuel añadirlo en un PR propio; mientras tanto, la 004 usa el ajuste de su área.

### D-12. Supuestos y restricciones: un elemento por línea
- **Decisión:** se escriben en un `x-formulario.area-texto`, uno por línea. El Form Request separa por líneas, quita espacios y líneas vacías y exige de 1 a 20 elementos de ≤ 500 caracteres; los errores se muestran en el campo. Al editar se muestran unidos por saltos de línea.
- **Justificación:** no hay componente de lista editable y el diseño está congelado; no requiere JavaScript propio (`resources/js/app.js` no es de la 004) y es accesible con teclado y lector de pantalla.
- **Alternativas descartadas:** filas dinámicas con JavaScript (componente nuevo y JS fuera del área); un número fijo de campos (límite artificial y formulario largo).

### D-13. Matriz de poder e interés accesible sin componente nuevo
- **Decisión:** la matriz es una `<section>` con un título y una descripción de los ejes, y cuatro `x-ui.tarjeta` (nivel 3) en una rejilla de 2 × 2 (`grid gap-bloque md:grid-cols-2`, solo utilidades de maquetación, sin colores). El orden del HTML es el de la matriz clásica, el mismo que se ve: fila de poder alto (Mantener satisfecho, Gestionar de cerca) y después la de poder bajo (Monitorear, Mantener informado); por debajo de 768 px, una columna en el mismo orden. Cada tarjeta tiene en su título el nombre del cuadrante y el número de interesados; debajo, en texto, "Poder alto · Interés bajo" y la estrategia recomendada; y una lista (`<ul>`) con cada interesado (enlace a su ficha, cargo, poder e interés en texto). Un cuadrante vacío dice "Ningún interesado en este cuadrante.". No se usa el color para distinguir cuadrantes: el texto lo dice todo, así que vale igual en modo claro y oscuro. El registro en tabla (`x-ui.tabla`) debajo es la alternativa tabular con la columna "Cuadrante".
- **Justificación:** FR-014 y WCAG 2.2 AA (1.3.1, 1.3.2, 1.4.1, 2.1.1, 2.4.3, 2.4.7) con los componentes existentes (diseño congelado). El orden visual y el del DOM coinciden, así que el recorrido con el teclado sigue la vista.
- **Alternativas descartadas:** gráfico de dispersión con una librería (la dependencia es de la 005 y un gráfico de puntos es difícil de usar con lector de pantalla); `<table>` de 2 × 2 con listas en las celdas (las tablas con contenido estructurado en celdas se anuncian peor); componente `x-ui.matriz` nuevo (PR del sistema de diseño, innecesario).

### D-14. Ayuda del cuadrante sin JavaScript
- **Decisión:** el formulario del interesado incluye, junto a poder e interés (`x-formulario.opciones`, 5 opciones: 1 Muy bajo … 5 Muy alto), una ayuda fija con los cuatro cuadrantes, su regla ("poder 3 o más e interés 3 o más: Gestionar de cerca"…) y su estrategia recomendada. La ficha, el registro y la matriz muestran el cuadrante resultante, calculado por `CuadranteInteresado` (enum del área `Inicio`, no del contrato).
- **Justificación:** FR-015 sin JS fuera del área; el enum vive en `app/Services/Inicio/` porque `app/Models/Enums/` es contrato de la 003.

### D-15. Pantallas y navegación
- **Decisión:** rutas bajo `/proyectos/{proyecto}/acta…` y `/proyectos/{proyecto}/interesados…` en `routes/web/inicio.php` con el grupo `interno` (contrato en [contracts/rutas-http.md](contracts/rutas-http.md)). Cada pantalla incluye el indicador del ciclo de vida y migas `Portafolio › {proyecto} › Acta de constitución | Interesados`. Las dos pantallas principales se enlazan entre sí.
- **Pendiente (fuera de la 004):** el detalle del proyecto (`resources/views/portafolio/proyectos/detalle.blade.php`, de la 003) no tiene enlaces a las pantallas de las specs de fase y no hay forma de añadirlos desde la 004 (el `@stack('menu')` es del menú global y `MotorFases::pasosDelIndicador()` enlaza siempre al detalle). FR-020 necesita **un cambio en un archivo de la 003** (Manuel). Se propone en el punto de control 1; ver plan.md → Riesgos.

### D-16. Sin datos de demostración nuevos ni dependencias
- **Decisión:** la 004 no añade seeders (los de la 003 ya generan actas e interesados coherentes en los 5 proyectos de demostración) ni paquetes de Composer o npm.
- **Justificación:** constitución VII y `docs/contratos.md` §2.

### D-17. Validación y textos
- **Decisión:** Form Requests en `app/Http/Requests/Inicio/` con `attributes()` en español; mensajes estándar de `lang/es/` (de la 002, sin cambiarlos). Si hace falta un mensaje propio, va en `messages()` del Form Request, no en `lang/`.
- **Justificación:** propiedad de archivos (`lang/es/` es de la 002; solo se pueden añadir claves y no hace falta).
