# ADR 0001: Trabajo en paralelo con contratos del dominio (contract-first)

- **Estado:** aceptado
- **Fecha:** 2026-12-05
- **Responsable:** Manuel (líder del equipo)
- **Relacionado con:** [`plan.md`](../../plan.md) §3

## Contexto

El equipo tiene tres personas (Manuel, Valentina y Davide) y doce specs. En el roadmap inicial, las specs formaban una cadena casi lineal: 004 → 006 → 007 → 008 → 009, con 005 y 010 colgando de ellas. Con ese grafo, dos de las tres personas habrían pasado la mayor parte del taller esperando a que otra terminara.

Casi todas esas dependencias eran **de datos**, no de comportamiento: la 008 necesita líneas base, tareas y costos para calcular el valor ganado, pero no necesita las pantallas de la 006 ni de la 007 que los crean. La única dependencia de **lógica** es la de la 010, que debe mostrar los KPIs con los mismos cálculos de valor ganado que la 008.

## Decisión

1. Las specs **001, 002 y 003** se mantienen separadas, cada una en su propia rama y su PR, y se hacen en ese orden.
2. La spec **003** publica los **contratos del dominio**: modelos de MongoDB, factories y seeders de todas las entidades que usarán las specs 004 a 011 (acta, interesados, líneas base, WBS/backlog, cronograma, presupuesto, RACI, riesgos, comunicaciones, tareas, horas, costos, incidentes, solicitudes de cambio, lecciones aprendidas y KPIs). Solo estructura y datos de prueba, sin pantallas ni lógica de negocio.
3. La 003 define también la **interfaz** del servicio de valor ganado y KPIs, sin implementarla. La 008 la implementa y la 010 la usa con un doble de prueba hasta que la 008 esté en `main`.
4. El nuevo grafo es: Constitución → 001 → 002 → 003 → {004 a 011 en paralelo} → 012.
5. Asignación: Manuel 001, 002, 003 y 011; Valentina 004, 006, 007 y 009; Davide 005, 008, 010 y 012.
6. Las iteraciones de `plan.md` se mantienen como hitos de entrega (MVP primero, según `prompt.md` §10). Las olas solo organizan el trabajo.

## Consecuencias

**Positivas**

- Tras la 003, ocho specs avanzan a la vez, sin que nadie bloquee a nadie.
- Cada spec se puede probar y demostrar con datos semilla realistas, aunque la spec que en el producto crea esos datos no esté terminada.
- El modelo de datos de MongoDB se diseña una sola vez y de forma coherente, en lugar de crecer por partes.

**Negativas y riesgos**

- La 003 es grande y es un **cuello de botella**: hasta que esté en `main`, solo Manuel avanza en código. Para mitigarlo, Valentina y Davide adelantan `/speckit-specify` y `/speckit-clarify` de sus specs durante la Ola 1.
- Diseñar los contratos antes de las specs que los usan obliga a anticipar campos; es probable que haya ajustes. **Todo cambio de contrato después de la 003 va en un PR propio, pequeño, revisado por los responsables de las specs afectadas.**
- La 010 se prueba con un doble del servicio de valor ganado. Hace falta un test de integración cuando la 008 se integre, para confirmar que el doble y la implementación real coinciden.
- Con ocho ramas abiertas a la vez aumenta el riesgo de conflictos en archivos compartidos (rutas, menú, seeders principales). Por eso cada persona hace rebase sobre `main` a menudo y se respeta la tabla "Propiedad de archivos" de `AGENTS.md`, que se completa en la spec 001.
