# Arquitectura

Visión general del Gestor de proyectos PMBOK (spec 012, `prompt.md` §9.2). El detalle de cada parte está en el `plan.md` y el `research.md` de su spec; las reglas de trabajo, en [`AGENTS.md`](../AGENTS.md). El modelo de datos está en [`modelo-de-datos.md`](modelo-de-datos.md).

## 1. Contexto

Quién usa el sistema y con qué se comunica.

```mermaid
flowchart LR
    pmo([Superadmin<br/>líder de la PMO])
    gerente([Gerente de proyecto])

    subgraph sistema[Gestor de proyectos PMBOK]
        app[Aplicación web<br/>Laravel 13 · FrankenPHP]
        mongo[(MongoDB 8<br/>réplica de un nodo)]
    end

    correo[Correo<br/>Mailpit en local]
    prom[Prometheus y Grafana<br/>local y Grafana Cloud]

    pmo -- navegador --> app
    gerente -- navegador --> app
    app -- transacciones --> mongo
    app -- alta de usuarios y recuperación de contraseña --> correo
    prom -- lee /metrics con token --> app
```

- Dos roles (spec 002): el **Superadmin** administra usuarios, crea proyectos, configura indicadores y catálogos y ve todo el portafolio en lectura; el **gerente** gestiona solo los proyectos que tiene asignados.
- MongoDB corre como réplica de un nodo para tener transacciones: cada cambio y su entrada en la bitácora se guardan juntos o no se guarda ninguno (spec 002, research D-14).

## 2. Capas de la aplicación (MVC)

Cada petición sigue el mismo camino. Los controladores son delgados: validan con un Form Request, autorizan con una Policy y delegan en un Service.

```mermaid
flowchart TB
    nav[Navegador] --> rutas["Rutas por área<br/>routes/web/&lt;area&gt;.php"]
    rutas --> mw["Middleware interno<br/>auth · sesión · cuenta activa · métricas"]
    mw --> req["Form Request<br/>validación en español"]
    req --> ctrl[Controlador]
    ctrl --> pol["Policy o Gate<br/>proyecto.ver · proyecto.gestionar"]
    ctrl --> srv["Services<br/>reglas de negocio"]
    srv --> aud["Auditoria<br/>bitácora en la misma transacción"]
    srv --> mod["Modelos Eloquent<br/>mongodb/laravel-mongodb"]
    aud --> db[(MongoDB)]
    mod --> db
    ctrl --> vista["Vistas Blade<br/>componentes x-ui y x-formulario"]
    vista --> js["JavaScript mínimo<br/>tema, botones, gráficas Chart.js"]
```

| Capa | Dónde | Regla |
|---|---|---|
| Rutas | `routes/web/<area>.php` | Toda ruta interna usa el grupo `interno` |
| Validación | `app/Http/Requests/<Area>/` | Mensajes en español (`lang/es/`) |
| Autorización | `app/Policies/<Area>/` y Gates `proyecto.*` | `AccesoProyectos`: el gerente solo ve lo suyo (404 si no), el Superadmin todo en lectura |
| Lógica | `app/Services/<Area>/` | Transacción y bitácora juntas; cobertura ≥ 80 % |
| Datos | `app/Models/` (contratos de la spec 003) | Ver [`modelo-de-datos.md`](modelo-de-datos.md) |
| Interfaz | `resources/views/<area>/` y `resources/views/components/` | Solo componentes y tokens del [sistema de diseño](sistema-de-diseno.md); WCAG 2.2 AA en modo claro y oscuro |

## 3. Áreas funcionales

El código se organiza por área: cada spec usa el mismo nombre de área en todas las capas (spec 001, research D-21). Las áreas de las fases dependen solo de los **contratos del dominio** de la spec 003, lo que permitió construirlas en paralelo ([ADR 0001](adr/0001-trabajo-paralelo-contract-first.md)).

```mermaid
flowchart LR
    subgraph base[Base]
        Estado[Estado · 001]
        Calidad[Calidad · 001]
        Acceso[Acceso · 002<br/>usuarios, roles, bitácora]
        Portafolio[Portafolio · 003<br/>proyectos, motor de fases]
    end

    subgraph fases[Fases del proyecto]
        Inicio[Inicio · 004]
        Planificacion[Planificación · 006]
        Ejecucion[Ejecución · 007]
        Control[Control · 008<br/>valor ganado y cambios]
        Cierre[Cierre · 009]
    end

    subgraph gestion[Gestión y operación]
        Cmi[Cmi · 005 y 010<br/>cuadros de mando]
        Observabilidad[Observabilidad · 011]
        Demo[Demo · 012<br/>guía de uso]
    end

    contratos{{Contratos del dominio · 003<br/>modelos, motor de fases,<br/>interfaz ServicioIndicadores}}

    Acceso --> Portafolio --> contratos
    contratos --> Inicio & Planificacion & Ejecucion & Control & Cierre & Cmi
    Control -. implementa ServicioIndicadores .-> contratos
    Cmi -. usa ServicioIndicadores .-> contratos
```

- **Motor de fases** (`app/Services/Portafolio/Fases/`): el gerente pasa de fase solo con los entregables obligatorios completos y la aprobación registrada; cada spec de fase marca sus entregables con `EntregablesDeFase::completar()`.
- **Valor ganado e indicadores**: la interfaz `App\Contracts\Indicadores\ServicioIndicadores` (spec 003) la implementa `CalculadoraIndicadores` (spec 008) y la usan los cuadros de mando (specs 005 y 010).
- **Bitácora**: `App\Services\Acceso\Auditoria\Auditoria` registra quién, qué, cuándo y los valores anterior y nuevo, siempre en la transacción del cambio.

## 4. Integración continua y despliegue

```mermaid
flowchart LR
    pr[Pull request] --> ci

    subgraph ci[GitHub Actions · job calidad]
        direction TB
        a[Pint y Larastan] --> b[Colores del sistema de diseño]
        b --> c[Tests Pest con cobertura]
        c --> d[SonarQube Cloud<br/>Quality Gate e issues nuevos]
        d --> e[Marca NO VERIFICADO]
        e --> f[Entorno temporal con la imagen de producción<br/>k6, Prometheus y Grafana]
        f --> g[Accesibilidad<br/>axe-core en todas las pantallas]
        g --> h[Comentario en el PR]
    end

    ci -- merge a main --> img[Imagen en GHCR]
    img --> render[Render con MongoDB Atlas<br/>prueba de humo]
    img --> gcloud[Panel y alertas<br/>en Grafana Cloud]
```

- Configuración: [`.github/workflows/ci.yml`](../.github/workflows/ci.yml), [`sonar-project.properties`](../sonar-project.properties), [`docker/prometheus/`](../docker/prometheus/) y [`docker/grafana/`](../docker/grafana/).
- Despliegue, secretos y alertas: [`despliegue.md`](despliegue.md).
- La revisión de accesibilidad (spec 012) se puede repetir en local: ver el [README](../README.md#accesibilidad).

## 5. Entorno local

`docker compose up -d` levanta `app` (FrankenPHP con PHP 8.4, Composer y Node dentro del contenedor), `mongodb` y `mailpit`. Los perfiles opcionales añaden `sonarqube` (`--profile calidad`) y `prometheus` y `grafana` (`--profile monitoreo`). Instalación y variables: [README](../README.md#puesta-en-marcha).
