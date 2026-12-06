{{--
    Botón de tema del encabezado (docs/sistema-de-diseno.md → "Modo oscuro"; Modern Web Guidance, "dark-mode-toggle").
    Por defecto la página sigue al sistema operativo, también en vivo si la persona cambia el tema del sistema.
    Al pulsarlo alterna entre claro y oscuro y guarda la elección; si la elección coincide con el tema del sistema,
    la borra y la página vuelve a seguir al sistema.
    El icono muestra la ACCIÓN: luna en modo claro ("Activar modo oscuro") y sol en modo oscuro ("Activar modo claro").
    El icono lo decide el CSS (app.css → "Botón de tema"), sin esperar al JavaScript ni parpadear; el aria-label y el
    title con la acción los mantiene al día resources/js/tema.js. Sin JavaScript no se muestra y la página sigue al
    sistema. Dentro de un panel con data-modo (catálogo) muestra el icono de ese modo.
    Lo pinta el layout; ninguna vista lo usa.
--}}
@props(['id' => 'boton-tema'])

<button type="button" id="{{ $id }}" data-boton-tema aria-label="Cambiar entre modo claro y oscuro"
    {{ $attributes->merge(['class' => 'inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-control border border-borde-control bg-superficie text-texto hover:bg-superficie-alterna transicion-suave focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco focus-visible:shadow-halo']) }}>
    <span data-tema-visible="claro"><x-ui.icono nombre="luna" class="size-5" /></span>
    <span data-tema-visible="oscuro"><x-ui.icono nombre="sol" class="size-5" /></span>
</button>
