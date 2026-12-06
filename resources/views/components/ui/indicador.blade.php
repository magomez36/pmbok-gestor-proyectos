{{--
    Indicador (docs/sistema-de-diseno.md → "Indicador"): una cifra con su etiqueta, dentro de x-ui.indicadores.
    El slot opcional va debajo de la cifra (un x-ui.semaforo, una variación…).
    Uso: <x-ui.indicador etiqueta="CPI" valor="1,05"><x-ui.semaforo estado="verde">Dentro del presupuesto</x-ui.semaforo></x-ui.indicador>
--}}
@props(['etiqueta', 'valor'])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-1 rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta']) }}>
    <dt class="text-pequeno text-texto-secundario">{{ $etiqueta }}</dt>
    <dd class="text-cifra font-bold text-texto">{{ $valor }}</dd>
    @if ($slot->isNotEmpty())
        <dd>{{ $slot }}</dd>
    @endif
</div>
