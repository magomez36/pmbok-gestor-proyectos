# Plan de implementación: Seguimiento, control y cambios

**Rama**: `feature/spec-008-seguimiento-control` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

## Resumen

Implementa `ServicioIndicadores` (valor ganado y 14 KPIs) sobre los datos de la 003 y cuatro pantallas por proyecto: valor ganado, solicitudes de cambio con el historial de líneas base, seguimiento de riesgos y lecciones en curso. Aprobar un cambio crea las versiones nuevas, actualiza la planificación y escribe la bitácora en una transacción. Decisiones en [research.md](research.md).

## Contexto técnico

- **Lenguaje y dependencias**: PHP 8.4, Laravel 13, `mongodb/laravel-mongodb` 5. Ninguna dependencia nueva.
- **Almacenamiento**: MongoDB 8 en réplica (transacciones). Sin migraciones ([data-model.md](data-model.md)).
- **Tests**: Pest con `TruncaMongo`, casos numéricos calculados a mano y los datos de demostración.
- **Rendimiento**: consultas constantes en `kpisDePortafolio()` (D-09), comprobado con un test.
- **Restricciones**: contratos de la 003 y diseño sin cambios.

## Constitution Check

| Principio | Cómo se cumple | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Dominios Medición e Incertidumbre; entregables de la fase (D-07, D-08) | ✅ |
| II. Aislamiento | Gates de la 002 y búsqueda dentro del proyecto (D-11) | ✅ |
| III. Trazabilidad | Versiones inmutables y bitácora en la misma transacción (D-03, D-13) | ✅ |
| IV. Test-first | Tests antes de cada pieza; EVM con casos conocidos | ✅ |
| V. Calidad continua | `composer calidad` antes del push; CI con SonarQube | ✅ |
| VI. Usabilidad y accesibilidad | Componentes existentes, errores en línea y estados vacíos | ✅ |
| VII. MVC simple | Form Requests, controladores delgados y servicios | ✅ |
| VIII. Specs pequeñas | Demostrable con los datos de la 003 | ✅ |
| IX. Contratos | Implementa la interfaz sin cambiarla | ✅ |
| X. Verificación | Lo no comprobado se declara en el PR | ✅ |
| XI. Uso de IA | Declarado en el PR; Davide debe poder explicarlo | ✅ |

## Estructura

```text
app/Services/Control/Indicadores/   ★ CalculoValorGanado, DatosIndicadores, FuenteIndicadores,
                                      CalculadoraIndicadores, SemaforoIndicador
app/Services/Control/               ★ ReglasControl, EntregablesControl, MedicionesService, CambiosService,
                                      AplicacionCambio, RiesgosService, LeccionesService, ImporteConSigno
app/Http/Controllers/Control/       ★ ValorGanado, Cambio, DecisionCambio, LineaBase, Riesgo, Leccion
app/Http/Requests/Control/          ★ un Form Request por formulario
resources/views/control/            ★ valor-ganado, cambios, lineas-base, riesgos, lecciones, partes
routes/web/control.php              ★
tests/Unit/Control/, tests/Feature/Control/   ★
```

### Archivos compartidos o de otras specs

| Archivo | Dueño | Cambio |
|---|---|---|
| `app/Providers/AppServiceProvider.php` | 001 | Registro de `ServicioIndicadores` (previsto en `AGENTS.md`) |
| `tests/Unit/Portafolio/Contratos/ServicioIndicadoresDePruebaTest.php` | 003 | El caso que exige que no haya implementación pasa a exigir la de la 008 |
| `CLAUDE.md`, `docs/trazabilidad.md` | Equipo | Estado de la spec y filas R-3.6, R-8.3 y R-8.4 |

## Riesgos

| Riesgo | Mitigación |
|---|---|
| La 006 decide otra forma de editar la planificación aprobada | El cambio se aplica en una sola clase (`AplicacionCambio`) |
| La 007 guarda el avance solo en las tareas | El contrato sitúa el avance en `actividades.porcentaje_avance`; confirmarlo con Valentina |
