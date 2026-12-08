{{--
    Un índice de desempeño con su semáforo (spec 005, FR-004), dentro de x-ui.indicadores.
    etiqueta: nombre del índice. valor: float|null. semaforo: App\Services\Cmi\Semaforo|null.
--}}
<x-ui.indicador :etiqueta="$etiqueta" :valor="$valor === null ? 'Sin datos' : number_format($valor, 2, ',', '.')">
    @if ($semaforo)
        <x-ui.semaforo :estado="$semaforo->value">{{ ucfirst($semaforo->situacion()) }}</x-ui.semaforo>
    @endif
</x-ui.indicador>
