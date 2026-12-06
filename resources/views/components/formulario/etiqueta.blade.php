{{--
    Etiqueta de un campo (docs/sistema-de-diseno.md → "Campo"). La usan campo, seleccion, fecha y area-texto;
    úsala tú solo si construyes un control que no existe todavía (y entonces, mejor propón el componente).
    El asterisco es decorativo: el lector de pantalla oye "(obligatorio)" y el control lleva required.
--}}
@props(['para', 'requerido' => false])

<label for="{{ $para }}" {{ $attributes->merge(['class' => 'font-medium text-texto']) }}>
    {{ $slot }}
    @if ($requerido)
        <span class="text-error" aria-hidden="true">*</span>
        <span class="sr-only">(obligatorio)</span>
    @endif
</label>
