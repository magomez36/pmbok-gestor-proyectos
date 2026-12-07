# Contrato de los comandos de Artisan (spec 011)

## `observabilidad:metricas-pr`

Consulta Prometheus al terminar la prueba de carga del PR, evalúa los umbrales y escribe el JSON de métricas (D-14).

```text
php artisan observabilidad:metricas-pr
    --prometheus=http://127.0.0.1:9090   URL base de Prometheus (obligatoria)
    --desde=<epoch en segundos>           inicio de la prueba de carga (obligatoria)
    --hasta=<epoch en segundos>           fin de la prueba de carga (obligatoria)
    --salida=build/monitoreo/metricas.json
```

**Consultas** (instantáneas, `time = hasta + 10`, ventana `V = (hasta − desde + 10)s`):

| Métrica | PromQL |
|---|---|
| Peticiones | `sum(increase(pmbok_http_peticiones_total[V]))` |
| Latencia p95 (s → ms) | `histogram_quantile(0.95, sum by (le) (increase(pmbok_http_duracion_segundos_bucket[V])))` |
| Tasa de errores (→ %) | `(sum(increase(pmbok_http_peticiones_total{clase="5xx"}[V])) or vector(0)) / sum(increase(pmbok_http_peticiones_total[V]))` |
| Peticiones por segundo | `sum(increase(pmbok_http_peticiones_total[V])) / V` |
| Memoria máxima (bytes → MB) | `max(max_over_time(pmbok_memoria_residente_bytes[V]))` |

**Reglas:**

- Una consulta sin resultado, con `NaN` o con un error HTTP deja esa métrica como `no_disponible`. Si hay alguna así, `estado = sin_datos`.
- Peticiones = 0 → `estado = sin_datos`, con el motivo "La prueba de carga no generó peticiones".
- Cada métrica con umbral se compara con `config('observabilidad.umbrales_pr')` (`valor <= umbral` está dentro).
- Tiempo máximo de cada consulta: 10 s. Si Prometheus no responde, el motivo es "Prometheus no respondió".

**Salida:** el JSON de [data-model.md](../data-model.md) §2 y una tabla en la consola.

| Código | Cuándo |
|---|---|
| 0 | `estado = correcto` |
| 1 | `estado = fuera_de_umbral` o `sin_datos` (el JSON se escribe igualmente) |
| 2 | faltan opciones obligatorias o no se puede escribir la salida |

## `despliegue:demostracion`

Crea o repara los datos de demostración del entorno desplegado (D-25). Lo ejecutan el *entrypoint* de producción y el entorno temporal.

```text
php artisan despliegue:demostracion
```

| Situación | Efecto | Log | Código |
|---|---|---|---|
| `DEMO_HABILITADA` no es `true` | ninguno | `info`: "Demostración desactivada" | 0 |
| contraseña ausente o con menos de 12 caracteres | ninguno | `warning`: "DEMO_CONTRASENA falta o es demasiado corta (mínimo 12)" | 0 |
| contraseña igual a la pública de local | ninguno | `warning`: "DEMO_CONTRASENA no puede ser la contraseña pública del entorno local" | 0 |
| activada y válida | crea los usuarios y proyectos que faltan y repara los usuarios (data-model §4) | `info`: resumen ("usuarios creados: n, reparados: n; proyectos creados: n") | 0 |
| error de base de datos | lo hecho hasta ese momento se conserva (cada proyecto en su transacción) | `error` con la excepción | 1 |

En el *entrypoint*, un código 1 **no** detiene el arranque: se escribe en el log y la aplicación arranca igual. La demostración no debe impedir que la aplicación responda.

## `calidad:resumen-pr` (ampliación del contrato `comandos-calidad.md` de la spec 001)

Opciones nuevas:

```text
    --monitoreo=build/monitoreo/metricas.json   JSON de observabilidad:metricas-pr
    --paso-reglas=<outcome>                     resultado del paso de promtool
    --paso-monitoreo=<outcome>                  resultado del paso de monitoreo
    --enlace-captura=<url>                      URL del artefacto con la captura
    --enlace-ejecucion=<url>                    URL de la ejecución del workflow
```

Cambios en el comentario:

1. La tabla de pasos añade, después de "Issues nuevos de SonarQube", las filas **"Reglas de alerta (promtool)"** y **"Monitoreo (Prometheus y Grafana)"**. Esta última muestra "✅ Correcto", "❌ Falló", "⏭️ No ejecutado" o "⚪ No disponible", con las mismas reglas que los demás pasos.
2. Después de **Quality Gate** se añade:

```markdown
### Monitoreo del entorno temporal

| Métrica | Valor | Umbral | Resultado |
|---|---|---|---|
| Latencia p95 | 184,2 ms | ≤ 1.000 ms | ✅ Dentro |
| Tasa de errores | 0,0 % | ≤ 1 % | ✅ Dentro |
| Peticiones por segundo | 11,6 | — | ℹ️ Informativa |
| Memoria máxima | 143,5 MB | ≤ 512 MB | ✅ Dentro |

812 peticiones en 70 s · [Captura del panel de Grafana](<enlace-captura>) · [Ejecución del pipeline](<enlace-ejecucion>)
```

- Valor no disponible → "no disponible" y resultado "⚪ No disponible".
- Métrica fuera de umbral → "❌ Fuera".
- Sin `--enlace-captura` → "Captura del panel no disponible".
- Sin JSON de monitoreo (paso no ejecutado o fallido antes de medir) → la sección muestra una sola línea: "Monitoreo no disponible: el entorno temporal no se ejecutó o no arrancó. Revisa la ejecución." con el enlace a la ejecución.
- Con `estado ≠ correcto` y un `motivo`, este se muestra en una línea "**Motivo:** …".
- Los números se formatean como el resto del comentario (coma decimal y punto de miles).
