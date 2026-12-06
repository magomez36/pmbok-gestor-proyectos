{{--
    Fila de botones al final de un formulario o un panel (docs/sistema-de-diseno.md → "Formulario").
    Orden: la acción principal primero; Cancelar o el enlace secundario después. Se reparte en varias líneas si no cabe.
--}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-4']) }}>
    {{ $slot }}
</div>
