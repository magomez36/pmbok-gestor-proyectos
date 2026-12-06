{{--
    Fase actual del proyecto y sus acciones (spec 003; contracts/motor-fases.md → "Acciones en la pantalla").
    Las acciones combinan el ciclo de vida ($estado->puede*) con el permiso (@can('cambiarFase')): el Superadmin solo lee.
--}}
<x-ui.tarjeta :titulo="'Fase actual: '.$proyecto->fase->etiqueta()" id="titulo-fase">
    <p class="flex flex-wrap items-center gap-2">
        <x-ui.insignia :tipo="$estado->puedeAvanzar || $proyecto->estaCerrado() ? 'exito' : 'advertencia'">{{ $estado->resumen }}</x-ui.insignia>
        <span>En esta fase desde el <x-ui.fecha :valor="$proyecto->fase_iniciada_en" formato="fecha" />.</span>
    </p>
    <x-formulario.error id="campo-fase" :mensaje="$errors->first('fase')" />

    @if ($proyecto->estaCerrado())
        <x-ui.alerta titulo="Proyecto cerrado">El proyecto está cerrado: ya no admite cambios ni cambios de fase.</x-ui.alerta>
    @elseif ($proyecto->estaEnPausa())
        <x-ui.alerta titulo="Proyecto en pausa">El proyecto está en pausa: no se puede avanzar ni retroceder de fase hasta que el Superadmin lo reanude.</x-ui.alerta>
    @elseif ($estado->faltantes !== [])
        @can('cambiarFase', $proyecto)
            <x-ui.alerta tipo="advertencia" titulo="Qué falta para avanzar">
                <ul class="list-disc ps-5">
                    @foreach ($estado->faltantes as $faltante)
                        <li>{{ $faltante->definicion->nombre }}</li>
                    @endforeach
                </ul>
            </x-ui.alerta>
        @endcan
    @endif

    @can('cambiarFase', $proyecto)
        @if ($estado->puedeAvanzar || $estado->puedeRetroceder)
            <x-slot:acciones>
                @if ($estado->puedeAvanzar)
                    <x-formulario.boton :href="route('proyectos.fase.avanzar.formulario', $proyecto)">
                        {{ $proyecto->fase->siguiente() ? 'Pasar a '.$proyecto->fase->siguiente()->etiqueta() : 'Cerrar el proyecto' }}
                    </x-formulario.boton>
                @endif
                @if ($estado->puedeRetroceder)
                    <x-formulario.boton variante="secundario" :href="route('proyectos.fase.retroceder.confirmar', $proyecto)">
                        Volver a {{ $proyecto->fase->anterior()->etiqueta() }}
                    </x-formulario.boton>
                @endif
            </x-slot:acciones>
        @endif
    @endcan
</x-ui.tarjeta>
