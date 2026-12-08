# Quickstart: validar el CMI completo (spec 010)

```bash
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan db:seed
docker compose exec app vendor/bin/pest tests/Feature/Cmi tests/Unit/Cmi
docker compose exec app composer calidad
```

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Como `gerente3@pmbok.local`, abrir el cuadro de `PRY-003` | Cuatro perspectivas con 14 indicadores; CPI 0,82 en rojo |
| 2 | Registrar una satisfacción del sponsor de 5 | El indicador pasa a "5 de 5" |
| 3 | Como `pmo@pmbok.local`, abrir el cuadro general | `PRY-003` en el puesto 1 y `PRY-004` en el 2; presupuesto total y ejecutado |
| 4 | Cambiar el umbral verde del SPI a 0,89 | El SPI de `PRY-004` pasa a verde |
| 5 | Añadir una categoría de lección y desactivar otra | La nueva se ofrece al registrar una lección y la otra no |
| 6 | Exportar los dos cuadros a PDF y a Excel | Las mismas cifras que la pantalla |
| 7 | Como `gerente2@pmbok.local`, exportar `PRY-004` | 404 |
| 8 | axe y teclado a 1440 y 768 px, en los dos modos | 0 problemas |
