{{--
    Eliminación desde la pantalla de edición (spec 006; research D-17, D-19): un diálogo de confirmación
    (x-ui.confirmacion en modo diálogo) o, si algo lo impide, el motivo.
    Parámetros: $accion (url DELETE), $titulo, $confirmar, $consecuencias, $impedimento (o null), $id.
--}}
<x-ui.tarjeta titulo="Eliminar" id="titulo-eliminar">
    @if ($impedimento !== null)
        <p class="text-texto-secundario">{{ $impedimento }}</p>
    @else
        <p class="text-texto-secundario">Se pedirá confirmación antes de eliminarlo. Sus datos quedan en la bitácora.</p>
        <div>
            <x-ui.confirmacion :titulo="$titulo" :action="$accion" metodo="DELETE" :confirmar="$confirmar" disparador="Eliminar…" :id="$id">
                <p>{{ $consecuencias }}</p>
            </x-ui.confirmacion>
        </div>
    @endif
</x-ui.tarjeta>
