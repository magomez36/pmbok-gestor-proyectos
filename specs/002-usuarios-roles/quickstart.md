# Quickstart: validación de la spec 002

Guía para comprobar de punta a punta que la spec 002 funciona. Las rutas están en [contracts/rutas-http.md](contracts/rutas-http.md), la bitácora en [contracts/auditoria.md](contracts/auditoria.md), la regla de proyectos en [contracts/autorizacion-proyectos.md](contracts/autorizacion-proyectos.md) y los datos en [data-model.md](data-model.md).

## Requisitos previos

- Los de la spec 001 (Docker con Compose v2 en marcha).
- Puertos libres: `8080` (aplicación) y `8025` (Mailpit). Se cambian con `APP_PORT` y `MAILPIT_PORT` en `.env`.

## 1. Arranque y datos de prueba

```bash
docker compose up -d                                  # app, mongodb y mailpit; el arranque ejecuta las migraciones
docker compose exec app php artisan db:seed           # 1 Superadmin y 3 gerentes (idempotente)
```

**Resultado esperado**: `docker compose ps` muestra `app`, `mongodb` y `mailpit` en marcha (`app` y `mongodb` `healthy`). Mailpit responde en <http://localhost:8025>.

Credenciales (solo local y demostración; también en el README):

| Rol | Correo | Contraseña |
|---|---|---|
| Superadmin | `pmo@pmbok.local` | `Pmbok2026!` |
| Gerente de proyecto | `gerente1@pmbok.local`, `gerente2@pmbok.local`, `gerente3@pmbok.local` | `Pmbok2026!` |

## 2. Inicio y cierre de sesión (historia 1)

| Comprobación | Acción | Resultado esperado |
|---|---|---|
| Ruta protegida | Abrir <http://localhost:8080/usuarios> sin sesión | Redirige a `/iniciar-sesion` |
| Entrada correcta | Entrar como `pmo@pmbok.local` | Vuelve a `/usuarios`; el menú muestra "Laura Méndez · Superadmin" y "Cerrar sesión" |
| Correo con mayúsculas | Entrar como `PMO@pmbok.local` | Entra igual |
| Credenciales incorrectas | Contraseña errónea | "El correo o la contraseña no son correctos." sin decir cuál; el correo se conserva |
| Bloqueo | 6 intentos fallidos seguidos | Mensaje con los segundos de espera |
| Cierre | Pulsar "Cerrar sesión" | Vuelve a `/iniciar-sesion` con aviso; `/` vuelve a pedir sesión |
| `/estado` sigue pública | Abrir `/estado` sin sesión | `200` (spec 001) |

## 3. Gestión de usuarios (historia 3)

Como `pmo@pmbok.local`:

1. **Crear**: `/usuarios/crear` → "Prueba Gerente", `prueba@pmbok.local`, rol Gerente de proyecto → aviso de creado; la persona aparece en la lista como activa.
2. **Correo de alta**: en Mailpit aparece "Te damos acceso al Gestor de proyectos PMBOK" para `prueba@pmbok.local`, en español, con el botón "Establecer mi contraseña".
3. **Primera contraseña**: abrir el enlace, poner `Prueba2026` dos veces → entra como gerente y ve "Mis proyectos" con el estado vacío.
4. **Duplicado**: crear otro usuario con `PRUEBA@pmbok.local` → error junto al campo correo y datos conservados.
5. **Cambio de rol**: editar "Prueba Gerente" y ponerle Superadmin → aviso; en la siguiente petición de esa persona su menú muestra Usuarios y Bitácora.
6. **Desactivar**: "Desactivar cuenta…" → página de confirmación → "Sí, desactivar la cuenta". Intentar entrar como `prueba@pmbok.local` → mensaje genérico. Si tenía la sesión abierta en otro navegador, la siguiente petición la lleva al inicio de sesión con el aviso de cuenta desactivada.
7. **Reactivar**: "Reactivar" → puede volver a entrar con `Prueba2026`.
8. **Protecciones**: intentar desactivar la propia cuenta y, con un solo Superadmin activo, quitarle el rol → mensajes que explican por qué no se puede.
9. **Gerente sin acceso**: como `gerente1@pmbok.local`, abrir `/usuarios` y `/auditoria` → página "Acceso denegado" (403).

## 4. Recuperación de contraseña (historia 4)

1. En `/iniciar-sesion`, "¿Olvidaste tu contraseña?" → `gerente2@pmbok.local` → aviso genérico.
2. Mailpit: correo "Restablece tu contraseña…" con caducidad de 60 minutos.
3. Abrir el enlace → nueva contraseña `Nueva2026` → entra al sistema.
4. Reutilizar el mismo enlace → "El enlace no es válido o ha caducado".
5. Pedir enlace para `noexiste@pmbok.local` → el mismo aviso genérico y **ningún** correo en Mailpit.
6. Pedir dos veces seguidas para el mismo correo → la segunda muestra el aviso de espera y no llega un segundo correo.
7. Restaurar la contraseña del seeder si se quiere: `docker compose exec app php artisan tinker --execute="App\Models\User::where('email','gerente2@pmbok.local')->first()->update(['password'=>'Pmbok2026!'])"`.

## 5. Bitácora (historia 5)

Como `pmo@pmbok.local`, abrir `/auditoria`:

| Comprobación | Resultado esperado |
|---|---|
| Lista | Entradas de los pasos anteriores, de la más reciente a la más antigua, con fecha y hora (Guayaquil), persona, acción, elemento e IP |
| Detalle de un cambio de rol | Tabla con `rol`: "administrador" → "superadmin" |
| Detalle de un cambio de contraseña | `password`: "(valor protegido)"; ningún token ni contraseña |
| Filtros | Por persona, acción ("Cambio de rol"), tipo ("Usuario") y fechas; combinados; se mantienen al cambiar de página |
| Sin resultados | Mensaje explicativo y "Quitar filtros" |
| Inicios fallidos | Entradas de "Visitante" con el correo intentado y el motivo |
| Accesos denegados | Las del paso 3.9 aparecen como "Acceso denegado" del gerente |

## 6. Pantalla de inicio (historia 6)

| Usuario | Abrir `/` | Resultado |
|---|---|---|
| Visitante | | Redirige a `/iniciar-sesion` |
| Superadmin | | Panel de la PMO con accesos y usuarios activos por rol |
| Gerente | | Panel "Mis proyectos" con estado vacío explicativo |

## 7. Accesibilidad (FR-033, SC-007)

- Recorrer con **solo el teclado** los formularios de inicio de sesión, recuperación, restablecimiento, usuarios y filtros de la bitácora: orden lógico, foco siempre visible, el diálogo de desactivación atrapa el foco y `Esc` lo cierra.
- Enviar formularios vacíos: resumen de errores al principio con enlaces a cada campo y error en línea junto a cada campo.
- **axe DevTools** en cada página nueva: 0 problemas críticos o graves.

## 8. Tests y calidad (FR-023, SC-004, SC-006, SC-008)

```bash
docker compose exec app composer calidad
docker compose exec app php artisan calidad:verificar-marcas --base=origin/main
docker compose exec app vendor/bin/pest --filter=Acceso   # solo los tests de la spec
```

**Resultado esperado**: Pint, Larastan y Pest en verde; cobertura global ≥ 80 % y de `app/Services/Acceso` y `app/Policies/Acceso` ≥ 80 %; sin marcas de no verificado.
