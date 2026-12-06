{{--
    Mensaje de error en línea de un campo (docs/sistema-de-diseno.md → "Campo"). No depende solo del color:
    lleva un icono y el prefijo "Error:" para lectores de pantalla. No pinta nada si no hay mensaje.
    El control debe apuntar a este id con aria-describedby y llevar aria-invalid="true".
    Uso: <x-formulario.error id="campo-estado-error" :mensaje="$errors->first('estado')" />
--}}
@props(['id', 'mensaje' => null])

@if (filled($mensaje))
    <p id="{{ $id }}" {{ $attributes->merge(['class' => 'flex items-start gap-1 text-pequeno font-medium text-error']) }}>
        <span aria-hidden="true">▲</span>
        <span><span class="sr-only">Error: </span>{{ $mensaje }}</span>
    </p>
@endif
