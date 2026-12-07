# Quickstart: validar Seguimiento y control (spec 008)

```bash
docker compose up -d
docker compose exec app php artisan db:seed
docker compose exec app vendor/bin/pest tests/Feature/Control tests/Unit/Control
docker compose exec app composer calidad
```

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Como `gerente3@pmbok.local`, abrir `/proyectos/{id de PRY-003}/control/valor-ganado` | CPI 0,82 en rojo y SPI 0,93 en amarillo |
| 2 | Guardar la medición | Aparece en el historial con la fecha de hoy |
| 3 | Como `gerente1@pmbok.local`, abrir el valor ganado de `PRY-004` | CPI 0,97 en verde y SPI 0,89 en amarillo |
| 4 | Aprobar `SC-02` de `PRY-004` | Tres versiones nuevas; el presupuesto sube 15 000,00 |
| 5 | Abrir las líneas base | La versión anterior de cada una se conserva |
| 6 | Registrar y rechazar una solicitud | Las líneas base no cambian |
| 7 | Registrar un seguimiento de cada riesgo abierto | Se completa el entregable de riesgos |
| 8 | Registrar una lección | Aparece en la lista |
| 9 | Como `pmo@pmbok.local`, abrir las cuatro pantallas | Se ven sin acciones |
| 10 | Como `gerente2@pmbok.local`, abrir las URL de `PRY-004` | 404 |
| 11 | axe y teclado a 1440 y 768 px, en los dos modos | 0 problemas |
