# Especificación: Usuarios, roles, aislamiento y auditoría

**Rama**: `feature/spec-002-usuarios-roles`

**Carpeta**: `specs/002-usuarios-roles`

**Creada**: 2026-12-05

**Estado**: Borrador

**Entrada**: descripción de `plan.md` §4 (spec 002): "Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin."

## Clarifications

### Session 2026-12-05

Modo autónomo autorizado por Manuel: en cada pregunta se adoptó la opción recomendada (registrado en `research.md`).

- Q: ¿Qué puede hacer el Superadmin con un proyecto, además de verlo? → A: Puede ver cualquier proyecto y editar solo sus datos generales y la asignación del gerente (pantallas de la spec 003); el contenido de las fases lo gestiona solo el gerente asignado. Cuando se le deniega una acción sobre un proyecto que sí puede ver, recibe un "acceso denegado" explícito (no un "no existe").
- Q: ¿Puede el Superadmin dar el rol de Superadmin a otros usuarios? → A: Sí. Puede haber varios Superadmin, con la protección de que siempre quede al menos uno activo.
- Q: ¿Cuánto dura el enlace con el que un usuario nuevo establece su primera contraseña? → A: Lo mismo que el de recuperación (60 minutos). El Superadmin puede reenviarlo desde la gestión de usuarios (queda en la bitácora) y la persona puede usar "¿Olvidaste tu contraseña?".
- Q: ¿Incluye esta spec que un usuario con la sesión iniciada cambie su propia contraseña desde su perfil? → A: No. Queda fuera de alcance; para cambiarla se usa la recuperación de contraseña.

## Escenarios de usuario y pruebas *(obligatorio)*

Los usuarios de esta spec son:

- **Superadmin**: líder de la PMO. Administra usuarios y roles, consulta todo el portafolio en modo lectura y revisa la bitácora de auditoría.
- **Administrador** (en la interfaz, **gerente de proyecto**): gestiona solo los proyectos que tiene asignados.
- **Visitante**: cualquier persona que todavía no ha iniciado sesión.

Los proyectos todavía no existen en el sistema: los crea la spec 003. Esta spec define y prueba la **regla de acceso por proyecto** para que la 003 y las siguientes solo tengan que aplicarla.

### Historia 1 - Iniciar y cerrar sesión (Prioridad: P1)

Una persona con una cuenta activa entra con su correo y su contraseña, llega a la pantalla de inicio que corresponde a su rol y puede cerrar la sesión cuando termina. Una cuenta desactivada no puede entrar.

**Por qué esta prioridad**: sin identificar a la persona no se puede autorizar nada ni registrar quién hizo qué. Todas las demás historias y specs dependen de esta.

**Prueba independiente**: con las cuentas de prueba documentadas, iniciar sesión con cada rol, comprobar la pantalla de inicio, cerrar la sesión e intentar entrar con una cuenta desactivada y con una contraseña incorrecta.

**Escenarios de aceptación**:

1. **Dado** un visitante, **cuando** abre cualquier página interna del sistema, **entonces** se le lleva al formulario de inicio de sesión y, tras entrar, vuelve a la página que pedía.
2. **Dado** un usuario activo, **cuando** introduce su correo (sin distinguir mayúsculas y minúsculas) y su contraseña correctos, **entonces** entra al sistema y ve la pantalla de inicio de su rol con su nombre y su rol visibles.
3. **Dado** un visitante, **cuando** introduce un correo inexistente o una contraseña incorrecta, **entonces** ve un único mensaje genérico ("El correo o la contraseña no son correctos") que no revela cuál de los dos falló, y el intento queda en la bitácora.
4. **Dado** un usuario desactivado, **cuando** introduce su correo y su contraseña correctos, **entonces** no entra y ve el mismo mensaje genérico; el intento queda en la bitácora como rechazado por cuenta desactivada.
5. **Dado** un correo con 5 intentos fallidos seguidos desde la misma dirección de red, **cuando** se intenta de nuevo, **entonces** el sistema bloquea temporalmente los intentos e indica cuántos segundos hay que esperar.
6. **Dado** un usuario con la sesión iniciada, **cuando** cierra la sesión, **entonces** vuelve al formulario de inicio de sesión, ya no puede abrir páginas internas sin entrar de nuevo y el cierre queda en la bitácora.
7. **Dado** un usuario con la sesión iniciada que el Superadmin desactiva, **cuando** hace su siguiente petición, **entonces** su sesión termina y se le lleva al inicio de sesión con un aviso de que su cuenta está desactivada.

---

### Historia 2 - Aislamiento por proyecto (Prioridad: P1)

Cada gerente solo puede ver y gestionar los proyectos que tiene asignados. El Superadmin puede consultar todos los proyectos en modo lectura. La regla es única y la aplican todas las pantallas y acciones que trabajan con un proyecto.

**Por qué esta prioridad**: es el criterio de aceptación R-8.1 de `prompt.md` y el principio II de la constitución. Si la regla no existe antes de la spec 003, cada spec la reinventaría de forma distinta.

**Prueba independiente**: con proyectos de prueba asignados a gerentes distintos, comprobar con tests automáticos cada combinación de rol, asignación y tipo de acción (ver o gestionar). En esta spec la prueba se hace sobre proyectos de prueba creados solo para los tests; la spec 003 la repite sobre los proyectos reales.

**Escenarios de aceptación**:

1. **Dado** un gerente activo y un proyecto asignado a él, **cuando** pide ver o gestionar ese proyecto, **entonces** el sistema lo permite.
2. **Dado** un gerente activo y un proyecto asignado a otro gerente (o sin gerente), **cuando** pide verlo o gestionarlo, **entonces** el sistema lo deniega como si el proyecto no existiera para él (no revela su existencia) y el intento queda en la bitácora.
3. **Dado** el Superadmin y cualquier proyecto, **cuando** pide verlo, **entonces** el sistema lo permite.
4. **Dado** el Superadmin y cualquier proyecto, **cuando** pide gestionar su contenido (el trabajo del gerente en las fases), **entonces** el sistema lo deniega con un mensaje de acceso denegado: su acceso al contenido es de solo lectura.
5. **Dado** el Superadmin y cualquier proyecto, **cuando** pide editar sus datos generales o cambiar el gerente asignado, **entonces** el sistema lo permite (las pantallas son de la spec 003); un gerente nunca puede hacerlo, ni en sus propios proyectos.
6. **Dado** un usuario desactivado o un visitante, **cuando** pide cualquier acción sobre un proyecto, **entonces** el sistema lo deniega.
7. **Dado** un listado de proyectos, **cuando** lo consulta un gerente, **entonces** solo contiene sus proyectos asignados; cuando lo consulta el Superadmin, contiene todos.

---

### Historia 3 - Gestión de usuarios por el Superadmin (Prioridad: P2)

El Superadmin da de alta a las personas que usarán el sistema, les asigna su rol, corrige sus datos y desactiva (o reactiva) sus cuentas. Cada cambio queda en la bitácora.

**Por qué esta prioridad**: sin altas no hay gerentes a los que asignar proyectos en la spec 003. Los datos de prueba permiten demostrar el resto mientras tanto.

**Prueba independiente**: con la cuenta de prueba del Superadmin, crear un gerente, cambiarle el rol, corregir su nombre, desactivarlo y reactivarlo, y comprobar cada paso en la lista de usuarios y en la bitácora.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre la gestión de usuarios, **entonces** ve la lista de todos los usuarios con nombre, correo, rol, estado (activo o desactivado) y fecha de alta, con búsqueda por nombre o correo y filtros por rol y por estado.
2. **Dado** el Superadmin, **cuando** crea un usuario con nombre, correo y rol (Superadmin o gerente de proyecto) válidos, **entonces** la cuenta queda activa, el sistema envía al correo un enlace para que la persona establezca su contraseña y el alta queda en la bitácora.
3. **Dado** un usuario activo cuyo enlace para establecer la contraseña caducó o se perdió, **cuando** el Superadmin pulsa "Reenviar enlace", **entonces** el sistema envía un enlace nuevo, invalida el anterior y lo registra en la bitácora.
4. **Dado** el Superadmin, **cuando** intenta crear un usuario con un correo ya registrado (sin distinguir mayúsculas y minúsculas) o con datos no válidos, **entonces** el formulario muestra el error junto al campo afectado y conserva lo que ya había escrito.
5. **Dado** el Superadmin, **cuando** cambia el rol de un usuario, **entonces** el nuevo rol se aplica desde la siguiente petición de ese usuario y la bitácora guarda el rol anterior y el nuevo.
6. **Dado** el Superadmin, **cuando** corrige el nombre o el correo de un usuario, **entonces** el cambio se guarda y la bitácora guarda los valores anterior y nuevo.
7. **Dado** el Superadmin, **cuando** desactiva un usuario tras confirmar la acción, **entonces** la cuenta queda desactivada, la persona no puede iniciar sesión y la bitácora lo registra; si la reactiva, puede volver a entrar con su contraseña.
8. **Dado** que solo queda un Superadmin activo, **cuando** alguien intenta desactivarlo o quitarle el rol de Superadmin, **entonces** el sistema lo impide con un mensaje que explica el motivo. Además, el Superadmin nunca puede desactivarse a sí mismo.
9. **Dado** un gerente, **cuando** intenta abrir la gestión de usuarios o enviar cualquiera de sus acciones, **entonces** el sistema lo deniega.

---

### Historia 4 - Recuperar la contraseña (Prioridad: P2)

Una persona que olvidó su contraseña pide un enlace desde el formulario de inicio de sesión, lo recibe por correo y establece una nueva. El mismo mecanismo sirve para que un usuario recién creado establezca su primera contraseña.

**Por qué esta prioridad**: sin recuperación, cada olvido obliga a intervenir al Superadmin. No bloquea el resto de historias.

**Prueba independiente**: pedir el enlace para una cuenta de prueba, abrir el correo en el buzón de pruebas del entorno local, establecer una contraseña nueva y entrar con ella.

**Escenarios de aceptación**:

1. **Dado** un visitante en el formulario de inicio de sesión, **cuando** pulsa "¿Olvidaste tu contraseña?" e introduce un correo, **entonces** ve siempre el mismo mensaje de confirmación ("Si el correo está registrado, recibirás un enlace…"), exista o no la cuenta.
2. **Dado** un correo de una cuenta activa, **cuando** se pide el enlace, **entonces** llega un correo en español con un enlace personal que caduca a los 60 minutos.
3. **Dado** un enlace válido, **cuando** la persona introduce y confirma una contraseña nueva que cumple la política, **entonces** la contraseña se cambia, el enlace deja de servir, se cierran sus otras sesiones abiertas, entra al sistema y el cambio queda en la bitácora (sin la contraseña).
4. **Dado** un enlace caducado, ya usado o manipulado, **cuando** la persona intenta usarlo, **entonces** ve un mensaje claro y la opción de pedir uno nuevo.
5. **Dado** un correo de una cuenta desactivada, **cuando** se pide el enlace, **entonces** el sistema muestra el mismo mensaje genérico pero no envía el correo.
6. **Dado** varias peticiones seguidas para el mismo correo, **cuando** se repiten antes de 60 segundos, **entonces** el sistema no envía correos nuevos y lo indica con un mensaje que no revela si la cuenta existe.

---

### Historia 5 - Consultar la bitácora de auditoría (Prioridad: P2)

El Superadmin consulta qué pasó en el sistema: quién hizo cada acción, cuándo, sobre qué y con qué valores anterior y nuevo. Filtra por persona, tipo de acción, elemento afectado y fechas. Nadie puede modificar ni borrar la bitácora.

**Por qué esta prioridad**: es el principio III de la constitución. Las specs siguientes (fases, cambios en líneas base) registrarán sus acciones en la misma bitácora, así que debe existir y ser fiable desde ahora.

**Prueba independiente**: con la cuenta del Superadmin, generar acciones (inicios de sesión, alta y cambio de rol de un usuario) y encontrarlas en la bitácora con cada filtro.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre la bitácora, **entonces** ve las entradas de la más reciente a la más antigua, paginadas, cada una con fecha y hora, quién la hizo, la acción en lenguaje claro, el elemento afectado y la dirección de red de origen.
2. **Dado** una entrada con cambios, **cuando** el Superadmin abre su detalle, **entonces** ve cada campo modificado con su valor anterior y su valor nuevo.
3. **Dado** el Superadmin, **cuando** filtra por persona, tipo de acción, tipo de elemento afectado o rango de fechas (combinables), **entonces** solo ve las entradas que cumplen todos los filtros, y el filtro aplicado se mantiene al cambiar de página.
4. **Dado** un filtro sin resultados, **cuando** se aplica, **entonces** la pantalla explica que no hay entradas con esos criterios y ofrece quitar los filtros.
5. **Dado** cualquier usuario (incluido el Superadmin), **cuando** intenta modificar o borrar una entrada de la bitácora, **entonces** el sistema no ofrece esa posibilidad y la entrada no cambia.
6. **Dado** un gerente, **cuando** intenta abrir la bitácora, **entonces** el sistema lo deniega.
7. **Dado** cualquier acción registrada, **cuando** se consulta su entrada, **entonces** nunca aparecen contraseñas, enlaces de recuperación ni otros secretos, ni siquiera cifrados.

---

### Historia 6 - Pantalla de inicio según el rol (Prioridad: P3)

La dirección principal del sistema lleva a cada persona a donde tiene sentido: al inicio de sesión si no ha entrado, y a un panel adaptado a su rol si ya entró.

**Por qué esta prioridad**: mejora la orientación (heurísticas de Nielsen) pero no añade capacidades nuevas.

**Prueba independiente**: abrir la dirección principal como visitante, como Superadmin y como gerente.

**Escenarios de aceptación**:

1. **Dado** un visitante, **cuando** abre la dirección principal, **entonces** ve el formulario de inicio de sesión.
2. **Dado** el Superadmin, **cuando** abre la dirección principal, **entonces** ve un panel con accesos a la gestión de usuarios, a la bitácora y al estado del sistema, y un resumen con el número de usuarios activos por rol.
3. **Dado** un gerente, **cuando** abre la dirección principal, **entonces** ve su panel con el apartado "Mis proyectos"; mientras no tenga proyectos asignados, un estado vacío explica que el Superadmin le asignará proyectos.
4. **Dado** cualquier usuario con la sesión iniciada, **cuando** navega por el sistema, **entonces** el menú muestra solo las opciones de su rol, su nombre, su rol y la opción de cerrar sesión.

---

### Casos límite

- **Correo con mayúsculas o espacios alrededor**: se normaliza (minúsculas, sin espacios al inicio ni al final) al crear, editar, iniciar sesión y recuperar la contraseña, de modo que `Ana@X.com` y `ana@x.com` son la misma cuenta.
- **Último Superadmin activo**: no se puede desactivar ni pasar a gerente; el sistema explica por qué.
- **El Superadmin se desactiva a sí mismo**: no se permite aunque haya otros Superadmin activos (evita bloquearse por error).
- **Usuario desactivado con la sesión abierta**: la sesión termina en su siguiente petición.
- **Cambio de rol con la sesión abierta**: los permisos nuevos se aplican en la siguiente petición, sin volver a iniciar sesión.
- **Gerente desactivado con proyectos asignados** (cuando existan, spec 003): los proyectos siguen asignados y visibles para el Superadmin; la reasignación es de la spec 003.
- **Enlace de recuperación pedido dos veces**: solo sirve el último enlace enviado.
- **Formulario enviado tras caducar la sesión**: el sistema pide iniciar sesión de nuevo con un mensaje claro en lugar de mostrar un error técnico.
- **La bitácora no puede escribirse** (por ejemplo, la base de datos no responde): una acción que concede o cambia algo no se da por hecha; el usuario ve un error claro y se puede reintentar. Un cierre de sesión o un rechazo se completan igualmente (FR-030).
- **Usuarios eliminados**: no se eliminan cuentas, solo se desactivan, para que la bitácora siempre pueda decir quién hizo cada acción.
- **Bitácora con muchas entradas**: se pagina y los filtros responden en el tiempo de SC-005.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Autenticación**

- **FR-001**: El sistema MUST permitir iniciar sesión con correo y contraseña, comparando el correo sin distinguir mayúsculas y minúsculas.
- **FR-002**: El sistema MUST rechazar el inicio de sesión de cuentas desactivadas, con el mismo mensaje genérico que un correo o una contraseña incorrectos.
- **FR-003**: Tras 5 intentos fallidos seguidos para un mismo correo desde la misma dirección de red, el sistema MUST bloquear los intentos durante 60 segundos e indicar el tiempo de espera.
- **FR-004**: Todas las páginas, salvo el inicio de sesión, la recuperación de contraseña y la página de estado del sistema (spec 001), MUST exigir una sesión iniciada; un visitante MUST ser llevado al inicio de sesión y, después de entrar, a la página que pedía.
- **FR-005**: El usuario MUST poder cerrar la sesión desde cualquier página interna. La sesión MUST terminar también tras 120 minutos de inactividad.
- **FR-006**: Si una cuenta se desactiva, su sesión abierta MUST terminar en la siguiente petición, con un aviso en el inicio de sesión.

**Recuperación de contraseña**

- **FR-007**: El sistema MUST permitir pedir un enlace de recuperación desde el inicio de sesión y MUST responder siempre con el mismo mensaje, exista o no la cuenta, para no revelar qué correos están registrados.
- **FR-008**: El enlace MUST ser personal, de un solo uso, caducar a los 60 minutos y quedar invalidado al pedir otro. Solo se MUST enviar a cuentas activas. Entre dos envíos al mismo correo MUST pasar al menos 60 segundos.
- **FR-009**: La contraseña nueva MUST tener al menos 8 caracteres, confirmarse escribiéndola dos veces y no coincidir con el correo de la cuenta.
- **FR-010**: Al cambiar la contraseña, el sistema MUST invalidar el enlace usado y cerrar las demás sesiones abiertas de esa cuenta.
- **FR-011**: El correo de recuperación MUST estar en español e identificar el sistema, explicar para qué sirve el enlace y cuándo caduca, e indicar qué hacer si la persona no lo pidió.

**Roles y gestión de usuarios**

- **FR-012**: Cada usuario MUST tener exactamente un rol: **Superadmin** o **Administrador** (que la interfaz muestra como "Gerente de proyecto"), y un estado: **activo** o **desactivado**.
- **FR-013**: Solo el Superadmin MUST poder listar, buscar, crear, editar (nombre y correo), cambiar el rol (a Superadmin o a Administrador), desactivar, reactivar y reenviar el enlace para establecer la contraseña. Puede haber varios Superadmin.
- **FR-014**: El correo MUST ser único entre todos los usuarios (activos o no), sin distinguir mayúsculas y minúsculas. El nombre es obligatorio (máximo 120 caracteres) y el correo debe tener formato válido (máximo 254 caracteres).
- **FR-015**: Al crear un usuario, el sistema MUST enviarle un correo para establecer su primera contraseña, con el mecanismo y las garantías de la recuperación (FR-008 a FR-011, incluida la caducidad de 60 minutos). El Superadmin MUST poder reenviar ese enlace a un usuario activo, lo que invalida el anterior. El Superadmin MUST NOT conocer ni fijar la contraseña de otra persona.
- **FR-016**: El sistema MUST impedir dejar el sistema sin ningún Superadmin activo (no se puede desactivar ni cambiar de rol al último) y MUST impedir que un Superadmin se desactive a sí mismo.
- **FR-017**: Desactivar un usuario MUST pedir una confirmación que explique sus efectos. Las cuentas MUST NOT eliminarse; solo se desactivan y se pueden reactivar.
- **FR-018**: Los cambios de rol y de estado MUST aplicarse desde la siguiente petición del usuario afectado.

**Autorización y aislamiento por proyecto**

- **FR-019**: El sistema MUST ofrecer una única regla de acceso por proyecto, que reutilizan todas las specs:
  - **Ver un proyecto**: el Superadmin, cualquier proyecto; un gerente, solo los que tiene asignados.
  - **Gestionar el contenido de un proyecto** (el trabajo de las fases): solo el gerente asignado.
  - **Administrar un proyecto** (crearlo, editar sus datos generales y asignar o cambiar su gerente; pantallas de la spec 003): solo el Superadmin.
  - Usuarios desactivados y visitantes: ninguna acción.
- **FR-020**: Los listados de proyectos MUST filtrarse con la misma regla: un gerente solo recibe sus proyectos asignados y el Superadmin recibe todos.
- **FR-021**: Cuando la regla deniega a un usuario con sesión el acceso a un proyecto que no puede ver, el sistema MUST responder como si el proyecto no existiera (sin revelar su existencia). Cuando deniega una acción sobre un proyecto que sí puede ver (por ejemplo, el Superadmin intentando gestionar su contenido o un gerente intentando reasignarlo), MUST responder con un mensaje de acceso denegado. En ambos casos MUST registrar el intento en la bitácora.
- **FR-022**: Las acciones exclusivas del Superadmin (gestión de usuarios, bitácora) MUST denegarse a los gerentes con un mensaje de acceso denegado, y MUST registrarse en la bitácora.
- **FR-023**: Cada regla de autorización MUST estar cubierta por tests automáticos que incluyan el caso permitido y el denegado, para cada rol.

**Bitácora de auditoría**

- **FR-024**: El sistema MUST registrar en la bitácora, como mínimo: inicio de sesión correcto, inicio de sesión fallido (con el correo intentado y el motivo: credenciales incorrectas, cuenta desactivada o bloqueo temporal), cierre de sesión, petición de enlace de recuperación, cambio de contraseña, alta de usuario, reenvío del enlace para establecer la contraseña, edición de sus datos, cambio de rol, desactivación, reactivación y accesos denegados.
- **FR-025**: Cada entrada MUST guardar: quién (el usuario o, si no hay sesión, "visitante" con el correo intentado), qué acción, sobre qué elemento (tipo, identificador y una descripción legible que siga siendo válida aunque el elemento cambie), cuándo (fecha y hora), los valores anterior y nuevo de cada campo cambiado, y la dirección de red y el navegador de origen.
- **FR-026**: La bitácora MUST ser de solo añadir: nadie, ni siquiera el Superadmin, puede modificar ni borrar entradas desde el sistema.
- **FR-027**: La bitácora MUST NOT guardar contraseñas, enlaces o códigos de recuperación ni otros secretos, en claro ni cifrados.
- **FR-028**: El Superadmin MUST poder consultar la bitácora de la más reciente a la más antigua, paginada (25 entradas por página), con el detalle de valores anterior y nuevo de cada entrada, y filtrar por persona, tipo de acción, tipo de elemento y rango de fechas, de forma combinable. Ningún otro rol puede consultarla en esta spec.
- **FR-029**: El registro en la bitácora MUST estar disponible como un servicio reutilizable para que las specs siguientes registren sus propias acciones (por ejemplo, los cambios en proyectos) con el mismo formato, sin modificar esta spec.
- **FR-030**: Si una acción que concede o cambia algo (inicio de sesión correcto, cambio de contraseña, alta, edición, cambio de rol, desactivación, reactivación o reenvío de enlace) no puede registrarse en la bitácora, la acción MUST NOT darse por completada. Las acciones que reducen privilegios o se rechazan (cierre de sesión, inicio de sesión fallido, acceso denegado, petición de enlace) se completan siempre y el fallo del registro queda en el registro técnico del sistema.

**Navegación e interfaz**

- **FR-031**: La dirección principal MUST mostrar el inicio de sesión a un visitante, el panel del Superadmin (accesos a usuarios, bitácora y estado del sistema; número de usuarios activos por rol) al Superadmin y el panel del gerente (apartado "Mis proyectos" con su estado vacío) al gerente.
- **FR-032**: El menú MUST mostrar solo las opciones del rol del usuario, junto con su nombre, su rol y la opción de cerrar sesión.
- **FR-033**: Todos los formularios de esta spec MUST cumplir WCAG 2.2 AA: etiqueta visible asociada a cada campo, errores en línea junto al campo y anunciados a los lectores de pantalla, resumen de errores al principio del formulario con enlaces a cada campo, foco visible, uso completo con teclado en un orden lógico, y autocompletado adecuado en correo y contraseñas.
- **FR-034**: Toda la interfaz y los correos de esta spec MUST estar en español, incluidos los mensajes de validación y de autenticación.

**Datos de prueba**

- **FR-035**: El sistema MUST incluir datos de prueba con 1 Superadmin y 3 gerentes activos, con credenciales documentadas en el README para la demostración (`prompt.md` §8 y §9). Estas credenciales son solo para entornos locales y de demostración.

### Entidades clave

- **Usuario**: persona que usa el sistema. Nombre, correo (único), rol (Superadmin o Administrador), estado (activo o desactivado), fecha de alta, fecha del último acceso y contraseña (nunca visible).
- **Rol**: Superadmin o Administrador (en la interfaz, "Gerente de proyecto"). Determina las acciones permitidas. No es configurable en esta spec: los dos roles y sus permisos son fijos. Puede haber varios usuarios con cada rol.
- **Enlace de recuperación**: autorización temporal y de un solo uso para establecer una contraseña. Pertenece a un usuario y caduca a los 60 minutos.
- **Entrada de la bitácora**: registro inmutable de una acción. Quién (usuario o visitante con el correo intentado), acción, elemento afectado (tipo, identificador y descripción), momento, cambios (campo, valor anterior, valor nuevo), dirección de red y navegador.
- **Asignación de proyecto**: relación entre un proyecto y su gerente. El proyecto y la asignación los crea la spec 003; esta spec define la regla que los usa.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Una persona con una cuenta activa inicia sesión y llega a su pantalla de inicio en menos de 30 segundos.
- **SC-002**: Una persona que olvidó su contraseña la recupera y vuelve a entrar en menos de 3 minutos, contando la recepción del correo.
- **SC-003**: El Superadmin da de alta a un gerente (hasta que el correo para establecer la contraseña sale del sistema) en menos de 1 minuto.
- **SC-004**: El 100 % de las combinaciones de rol, asignación y acción de la regla de acceso por proyecto, y el 100 % de las acciones exclusivas del Superadmin, están cubiertas por tests con el caso permitido y el denegado.
- **SC-005**: Con 10 000 entradas en la bitácora, el Superadmin encuentra una acción concreta con los filtros y la primera página de resultados aparece en menos de 2 segundos.
- **SC-006**: El 100 % de las acciones de la lista de FR-024 generan su entrada en la bitácora, y ninguna entrada contiene una contraseña o un enlace de recuperación (comprobado con tests).
- **SC-007**: Los formularios de esta spec no tienen errores críticos en una revisión automática de accesibilidad WCAG 2.2 AA y se pueden completar solo con el teclado.
- **SC-008**: La cobertura de la lógica nueva de esta spec (reglas de autorización y servicios) es ≥ 80 %.

## Supuestos

- Los proyectos y su asignación a un gerente se crean en la spec 003. Esta spec define la regla de acceso por proyecto y la prueba con proyectos de prueba creados solo para los tests; el test de aceptación "un gerente no ve proyectos ajenos" sobre proyectos reales se completa en la spec 003 (R-8.1 queda `en curso` hasta entonces).
- Un proyecto tiene un único gerente asignado. Si en el futuro hiciera falta más de uno, se cambiaría en un PR de contrato (spec 003).
- El Superadmin crea proyectos y asigna gerentes (spec 003), pero no gestiona el contenido de las fases: eso es trabajo del gerente. Su acceso de lectura global no le permite editar el trabajo del gerente.
- En el entorno local, los correos se envían a un buzón de pruebas que no los entrega a nadie y que el equipo consulta en el navegador; no se usan servicios de correo externos.
- No hay registro abierto de usuarios: solo el Superadmin da de alta cuentas.
- No se incluye "recordarme", verificación en dos pasos, inicio de sesión con proveedores externos ni una página de perfil para cambiar la propia contraseña con la sesión iniciada (se usa la recuperación); quedan fuera de esta spec.
- Los datos de prueba incluyen solo usuarios; los 5 proyectos de la demostración son de las specs 003 y 012.
- La bitácora se conserva indefinidamente durante la vida del proyecto académico; no hay política de purga.
- Las fechas se guardan en UTC y se muestran en la zona horaria del equipo (spec 001).
