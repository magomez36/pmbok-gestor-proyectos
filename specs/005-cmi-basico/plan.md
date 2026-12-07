# Plan de implementación: CMI básico de proyecto y de portafolio

**Rama**: `feature/spec-005-cmi-basico` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

## Resumen

Dos pantallas de solo lectura sobre los contratos de la 003: el cuadro de mando de un **proyecto** y el **general** (todo el portafolio para el Superadmin, los suyos para un gerente). Un servicio del área `Cmi` reúne fase, días, entregables, CPI y SPI, calcula la salud con los umbrales del catálogo y deduce las alertas. Los índices salen de `ServicioIndicadores` si está registrado (spec 008) y, mientras tanto, de las mediciones guardadas. Dos gráficas de barras con Chart.js leen sus datos de las tablas de la página. Decisiones en [research.md](research.md).

## Contexto técnico

- **Lenguaje y dependencias**: PHP 8.4, Laravel 13, `mongodb/laravel-mongodb` 5, Tailwind CSS 4 y Vite. **Nueva dependencia de npm: `chart.js` 4** (MIT; justificada en D-07, asignada a esta spec por `AGENTS.md`). Ninguna de Composer.
- **Almacenamiento**: MongoDB 8, solo lectura. Sin colecciones, índices ni migraciones ([data-model.md](data-model.md)).
- **Tests**: Pest con `TruncaMongo`; doble `ServicioIndicadoresDePrueba` y datos de demostración de la 003. Tests escritos antes del código.
- **Rendimiento**: número de consultas constante en el cuadro general (D-14), comprobado con un test.
- **Restricciones**: contratos de la 003 sin cambios, diseño congelado, solo archivos de la 005 y los compartidos declarados abajo.
- **Alcance**: 2 rutas, 2 controladores, 8 clases de servicio, 7 vistas y 1 módulo de JavaScript.

## Constitution Check

| Principio | Cómo se cumple | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Dominio Medición; ciclo de vida y entregables de la 003 | ✅ |
| II. Aislamiento | `view` de `ProyectoPolicy` y `limitarConsulta()`; tests con el caso denegado (D-10) | ✅ |
| III. Trazabilidad | Solo lectura; los accesos denegados los registra la 002 (D-15) | ✅ |
| IV. Test-first | Tests antes de cada pieza; casos numéricos conocidos para los semáforos | ✅ |
| V. Calidad continua | `composer calidad` antes del push; CI con SonarQube | ✅ |
| VI. Usabilidad y accesibilidad | Componentes existentes; tabla para cada gráfica; indicador del ciclo de vida; estados vacíos | ✅ |
| VII. MVC simple | Controladores delgados y servicios. Sin Policy ni Form Request nuevos: no hay regla ni datos de entrada que los pidan | ✅ |
| VIII. Specs pequeñas | Cierra el MVP con la 004; demostrable con los datos de la 003 | ✅ |
| IX. Contratos | Sin cambios de contrato; archivos ajenos declarados abajo | ✅ |
| X. Verificación | Lo no comprobado se marca en `tasks.md` y en el PR | ✅ |
| XI. Uso de IA | Declarado en el PR; Davide debe poder explicarlo | ✅ |

**Resultado**: se supera antes de la fase 0 y después de la fase 1.

## Estructura

```text
app/Http/Controllers/Cmi/    ★ CuadroGeneralController, CuadroProyectoController
app/Services/Cmi/            ★ Semaforo, Desempeno, Salud, EvaluadorSalud, LectorDesempeno,
                               FichaCmi, ResumenCmi, CuadroDeMando
resources/views/cmi/         ★ general, proyecto, partes/{menu,indice,por-salud,grafica,resumen-portada}
resources/js/cmi/            ★ graficas.js
routes/web/cmi.php           ★
tests/Unit/Cmi/, tests/Feature/Cmi/   ★
```

### Archivos compartidos o de otras specs

| Archivo | Dueño | Cambio |
|---|---|---|
| `package.json`, `package-lock.json` | 001 | `chart.js` (previsto en `AGENTS.md`) |
| `resources/js/app.js` | 001 | Carga diferida de las gráficas (previsto en `AGENTS.md`) |
| `resources/views/acceso/panel/{superadmin,gerente}.blade.php` | 002 | Tarjeta y sección del cuadro de mando (D-11) |
| `tests/Feature/Acceso/InicioTest.php`, `tests/Feature/Portafolio/ResumenPortafolioTest.php` | 002, 003 | Comprobaciones de "Próximamente" (D-11) |
| `AGENTS.md` | Equipo | Fila de la 005: añade `resources/js/cmi/` y la portada |
| `CLAUDE.md`, `docs/trazabilidad.md` | Equipo | Estado de la spec y filas R-2.4, R-2.6, R-4.2, R-4.3 y R-6.2 |

## Riesgos

| Riesgo | Mitigación |
|---|---|
| La 008 cambia el origen de los índices | Un solo punto (`LectorDesempeno`) y tests con las dos fuentes |
| Choque con la 010, que amplía el área | La salud y la lectura están separadas de las vistas |
| La 003 comprueba que no hay implementación registrada | La 005 no registra ninguna |
