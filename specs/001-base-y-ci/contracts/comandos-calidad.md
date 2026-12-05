# Contrato: comandos Artisan de calidad

Se ejecutan en CI (y en local) desde la raíz del repositorio. Viven en `app/Console/Commands/Calidad/` y delegan en `app/Services/Calidad/`.

## calidad:verificar-marcas

Detecta la marca de no verificado en las **líneas añadidas** de un diff.

```text
php artisan calidad:verificar-marcas [--diff=RUTA] [--base=REF] [--json=RUTA]
```

| Opción | Descripción | Por defecto |
|---|---|---|
| `--diff` | Archivo con un diff unificado. Si se indica, se usa en lugar de git. | — |
| `--base` | Referencia de git contra la que comparar: `git diff --unified=0 <base>...HEAD`. | `origin/main` |
| `--json` | Ruta donde escribir el resultado en JSON (lo lee `calidad:resumen-pr`). | — |

**Reglas**: las de `AparicionMarca` en [data-model.md](../data-model.md). Las exclusiones están en una constante pública del servicio `VerificadorMarcas`, para que sea la única fuente.

**Salida estándar**:

- Sin apariciones: `✔ No hay marcas de no verificado en las líneas añadidas.`
- Con apariciones: una línea por aparición, `ruta:línea: texto`, y un resumen con el total. En GitHub Actions se emite además `::error file=ruta,line=N::…` por cada una, para que aparezca anotada en el diff del PR.

**Códigos de salida**: `0` sin apariciones; `1` con apariciones; `2` error de uso (diff ilegible, referencia inexistente).

**JSON (`--json`)**:

```json
{ "total": 1, "apariciones": [ { "archivo": "app/X.php", "linea": 12, "texto": "…" } ] }
```

## calidad:resumen-pr

Genera el Markdown del comentario del PR.

```text
php artisan calidad:resumen-pr --salida=RUTA
    [--junit=build/logs/junit.xml] [--clover=build/coverage/clover.xml]
    [--sonar=build/sonar/resumen.json] [--marcas=build/marcas.json]
    [--paso-pint=success|failure|skipped|cancelled] [--paso-larastan=…]
    [--paso-tests=…] [--paso-sonar=…] [--paso-marcas=…]
    [--pr=N] [--proyecto-sonar=magomez36_pmbok-gestor-proyectos]
```

- Cada entrada que falte o esté vacía se muestra como "no disponible"; no es un error. Ejemplo: si los tests no llegaron a ejecutarse, la cobertura sale como "no disponible" y no como 0 %.
- `--sonar` apunta a un JSON con `{"project_status": <respuesta de api/qualitygates/project_status>, "measures": <respuesta de api/measures/component>}`. Lo genera el workflow con `curl`.
- **Código de salida**: siempre `0` si pudo escribir la salida, porque el comentario no debe impedir que se publique; `2` si no puede escribir el archivo.

### Formato del comentario

La primera línea es un marcador HTML que permite actualizar el comentario en lugar de duplicarlo (la acción sticky usa además su propio `header`).

```markdown
<!-- pmbok-ci-resumen -->
## Resultado del pipeline de calidad

| Paso | Resultado |
|---|---|
| Formato (Pint) | ✅ Correcto |
| Análisis estático (Larastan) | ✅ Correcto |
| Tests (Pest) | ❌ Falló |
| SonarQube Cloud | ⏭️ No ejecutado |
| Marca de no verificado | ✅ Sin apariciones |

**Tests:** 42 en total · 41 superados · 1 fallido · 0 omitidos
**Cobertura global:** 86,4 %
**Cobertura del código nuevo:** no disponible
**Quality Gate:** ⚪ No disponible · [Ver detalle en SonarQube Cloud](https://sonarcloud.io/dashboard?id=…&pullRequest=7)

<details><summary>Apariciones de la marca (n)</summary>

- `app/X.php:12`

</details>
```

Iconos de resultado: ✅ éxito, ❌ fallo, ⏭️ no ejecutado (`skipped`/`cancelled`), ⚪ no disponible. Los porcentajes usan coma decimal y un decimal.
