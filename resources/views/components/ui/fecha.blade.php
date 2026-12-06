{{--
    Fecha visible (docs/sistema-de-diseno.md → "Fecha"; AGENTS.md → "Sistema de diseño").
    Convierte la fecha guardada en UTC a la zona de presentación (config app.display_timezone) con App\Support\Fechas
    y la pinta en un <time> con su valor máquina. Toda fecha que se muestra pasa por aquí.
    valor: DateTimeInterface o null. formato: fecha | fecha-hora (por defecto) | fecha-hora-segundos | larga.
    vacio: texto si no hay fecha ("Nunca").
    Uso: <x-ui.fecha :valor="$usuario->ultimo_acceso_en" vacio="Nunca" />
--}}
@props(['valor' => null, 'formato' => 'fecha-hora', 'vacio' => ''])

@if ($valor)
    <time {{ $attributes->merge(['datetime' => \App\Support\Fechas::atributoDatetime($valor, $formato)]) }}>{{ \App\Support\Fechas::formatear($valor, $formato) }}</time>
@else
    {{ $vacio }}
@endif
