# Quickstart: validar el CMI básico (spec 005)

```bash
docker compose up -d
docker compose exec app php artisan db:seed      # usuarios y 5 proyectos de demostración (solo local)
docker compose exec app npm ci && docker compose exec app npm run build
docker compose exec app vendor/bin/pest tests/Feature/Cmi tests/Unit/Cmi
docker compose exec app composer calidad         # lo mismo que el CI
```

Cuentas: las del [README](../../README.md).

| # | Pasos | Resultado esperado |
|---|---|---|
| 1 | Como `pmo@pmbok.local`, abrir la portada | La tarjeta "Cuadro de mando" es un enlace; la sección dice 2 en verde, 1 en amarillo y 1 en rojo |
| 2 | Abrir el cuadro de mando | 4 abiertos y 1 cerrado; `PRY-003` (rojo) aparece antes que `PRY-004` (amarillo y en pausa) |
| 3 | Comparar cada gráfica con su tabla | Mismas cifras |
| 4 | Abrir `PRY-003` | Rojo; CPI 0,82 en rojo y SPI 0,93 en amarillo; fase Ejecución |
| 5 | Abrir `PRY-004` | Amarillo por el cronograma: CPI 0,97 en verde y SPI 0,89 en amarillo; alerta de pausa |
| 6 | Abrir `PRY-001` | Verde con "Sin mediciones todavía"; CPI y SPI "Sin datos" |
| 7 | Abrir `PRY-005` | Fecha de cierre y ninguna alerta |
| 8 | Como `gerente1@pmbok.local`, abrir el cuadro | Solo `PRY-001` y `PRY-004`; sin distribución por gerente |
| 9 | Como `gerente1`, abrir la URL del cuadro de `PRY-003` | 404 |
| 10 | Cambiar el tema con el cuadro abierto | Las gráficas cambian de color sin recargar |
| 11 | Recorrer con el teclado en 1440 y 768 px, en los dos modos, con axe DevTools | Foco visible, nada se sale en horizontal y 0 problemas |
