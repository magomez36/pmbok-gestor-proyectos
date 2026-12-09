# Guía rápida: verificar la spec 012

## 1. Preparar

```bash
docker compose up -d
docker compose exec app php artisan db:seed
docker compose exec app npm ci && docker compose exec app npm run build
```

## 2. Guía de uso y menú

1. Entra con `pmo@pmbok.local` (`Pmbok2026!`). El menú muestra Inicio, Portafolio, Cuadro de mando, Lecciones aprendidas, Entregables por fase, Usuarios, Bitácora y Guía de uso.
2. Abre **Guía de uso**: cuatro secciones con enlaces y el recorrido con los 5 proyectos.
3. Pulsa «Guía del gerente de proyecto»: aparece el aviso «Es la guía de otro rol».
4. Entra con `gerente1@pmbok.local`: su guía tiene siete secciones y el recorrido solo `PRY-001` y `PRY-004`.

## 3. Revisión automática

```bash
docker run --rm --network pmbok_default -v "$PWD":/app -w /app --user "$(id -u):$(id -g)" -e HOME=/tmp \
  -e URL_BASE=http://app:8000 mcr.microsoft.com/playwright:v1.65.2-noble npm run accesibilidad
```

Resultado esperado: `✓ Sin problemas de accesibilidad.` y el detalle en `build/accesibilidad/resultado.json`. Con `-e TECLADO=1 -e MODOS=claro:1440` recorre además cada pantalla con el tabulador.

## 4. Reflujo a 320 px

Con las herramientas del navegador a 320 px de ancho, abre la ficha de un interesado (`PRY-002` → Interesados → uno), el detalle de `PRY-003` y la portada del Superadmin: no hay barra de desplazamiento horizontal; las tablas se desplazan dentro de su recuadro.

## 5. Tests

```bash
docker compose exec app vendor/bin/pest tests/Feature/Demo tests/Unit/Demo
docker compose exec -e COMPOSER_PROCESS_TIMEOUT=0 app composer calidad
```
