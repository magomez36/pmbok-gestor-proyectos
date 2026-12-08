# Plan de implementación: CMI completo (Balanced Scorecard)

**Rama**: `feature/spec-010-cmi-completo` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

## Resumen

Amplía los dos cuadros de la 005. El de un proyecto suma los 14 indicadores por perspectiva, con meta, semáforo y tendencia, y el registro de la satisfacción del sponsor. El general suma el ranking de salud y el presupuesto total frente al ejecutado. Los dos se exportan a PDF y a Excel. El Superadmin configura las metas, los umbrales y los cuatro catálogos de valores. Decisiones en [research.md](research.md).

## Contexto técnico

- **Lenguaje y dependencias**: PHP 8.4, Laravel 13, `mongodb/laravel-mongodb` 5 y Tailwind CSS 4. **Dos dependencias nuevas de Composer** para R-4.4, sin extensiones de PHP ni servicios externos (D-06):
  - `dompdf/dompdf` 3 (LGPL-2.1): convierte una vista Blade en PDF.
  - `openspout/openspout` 5 (MIT): escribe archivos `.xlsx`.
- **Almacenamiento**: MongoDB 8, con los modelos de la 003. Sin colecciones, índices ni migraciones ([data-model.md](data-model.md)).
- **Tests**: Pest con `TruncaMongo`, antes del código. Los cuadros se prueban con la implementación real de la 008 y los datos de demostración.
- **Rendimiento**: el cuadro general no añade consultas. El de un proyecto añade dos: catálogo de indicadores y mediciones.
- **Restricciones**: contratos de la 003 sin cambios y diseño congelado.

## Constitution Check

| Principio | Cómo se cumple | Estado |
|---|---|---|
| I. Marco PMBOK 7 | Dominio Medición; las cuatro perspectivas de `prompt.md` §4 | ✅ |
| II. Aislamiento | `view`, `limitarConsulta()` y `proyecto.gestionar`; las exportaciones usan las mismas reglas | ✅ |
| III. Trazabilidad | Cada escritura y su registro en la bitácora van en la misma transacción | ✅ |
| IV. Test-first | Tests antes de cada pieza | ✅ |
| V. Calidad continua | `composer calidad` antes del push; CI con SonarQube | ✅ |
| VI. Usabilidad y accesibilidad | Componentes existentes; cada tendencia tiene texto y tabla | ✅ |
| VII. MVC simple | Controladores delgados, servicios, Form Requests y una Policy | ✅ |
| VIII. Specs pequeñas | Cinco historias que se prueban por separado | ✅ |
| IX. Contratos | Sin cambios; archivos ajenos declarados abajo | ✅ |
| X. Verificación | Lo no comprobado se marca | ✅ |
| XI. Uso de IA | Declarado en el PR | ✅ |

## Estructura

```text
app/Http/Controllers/Cmi/    + ExportacionController, SatisfaccionController, IndicadorController, CatalogoController
app/Http/Requests/Cmi/       ★ GuardarIndicadorRequest, GuardarValorCatalogoRequest, RegistrarSatisfaccionRequest
app/Policies/Cmi/            ★ ConfiguracionCmiPolicy
app/Services/Cmi/            + PerspectivasProyecto, IndicadorEvaluado, Tendencia, FormatoIndicador,
                               SatisfaccionService, IndicadoresService, CatalogosService
app/Services/Cmi/Exportacion/ ★ Informe, TablaInforme, Cifra, InformeProyecto, InformeGeneral, EscritorPdf, EscritorExcel
resources/views/cmi/         + perspectivas, satisfacción, indicadores/, catalogos/ y exportacion/pdf
routes/web/cmi.php           + rutas de contracts/rutas-http.md
```

### Archivos compartidos o de otras specs

| Archivo | Dueño | Cambio |
|---|---|---|
| `composer.json`, `composer.lock` | 001 | Las dos dependencias |
| `app/Providers/AppServiceProvider.php` | 001 | Registro de la Policy, como en la 003 |
| `AGENTS.md` | Equipo | Fila de la 010: archivos compartidos |
| `CLAUDE.md`, `docs/trazabilidad.md` | Equipo | Estado de la spec y filas R-2.4, R-2.5, R-4.1 a R-4.4 y R-8.4 |
