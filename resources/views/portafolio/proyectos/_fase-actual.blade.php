{{--
    Fase actual del proyecto y sus acciones (spec 003; contracts/motor-fases.md → "Acciones en la pantalla").
    Las acciones combinan el ciclo de vida ($estado->puede*) con el permiso (@can('cambiarFase')): el Superadmin solo lee.
--}}
@php
    $gestionaEntregables = ! $proyecto->estaCerrado() && Gate::allows('gestionarEntregables', $proyecto);
@endphp

<x-ui.tarjeta :titulo="'Fase actual: '.$proyecto->fase->etiqueta()" id="titulo-fase">
    <p class="flex flex-wrap items-center gap-2">
        <x-ui.insignia :tipo="$estado->puedeAvanzar || $proyecto->estaCerrado() ? 'exito' : 'advertencia'">{{ $estado->resumen }}</x-ui.insignia>
        <span>En esta fase desde el <x-ui.fecha :valor="$proyecto->fase_iniciada_en" formato="fecha" />.</span>
    </p>
    <x-formulario.error id="campo-fase" :mensaje="$errors->first('fase')" />
    <x-formulario.error id="campo-entregable" :mensaje="$errors->first('entregable')" />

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

    <x-ui.tabla id="entregables-fase" :vacia="$estado->entregables === []"
        :titulo="'Entregables de '.$proyecto->fase->etiqueta().': '.count($estado->entregables).', en el orden del catálogo'">
        <x-slot:cabecera>
            <th scope="col">Entregable</th>
            <th scope="col">Dominios de desempeño</th>
            <th scope="col">Tipo</th>
            <th scope="col">Estado</th>
            @if ($gestionaEntregables)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($estado->entregables as $entregable)
            <tr>
                <th scope="row">{{ $entregable->definicion->nombre }}</th>
                <td>{{ collect($entregable->definicion->dominios)->map(fn ($dominio) => $dominio->etiqueta())->implode(', ') }}</td>
                <td>
                    <x-ui.insignia :tipo="$entregable->definicion->obligatorio ? 'primario' : 'neutro'">{{ $entregable->definicion->obligatorio ? 'Obligatorio' : 'Opcional' }}</x-ui.insignia>
                </td>
                <td>
                    @if ($entregable->completado)
                        <x-ui.insignia tipo="exito">Completo</x-ui.insignia>
                        <span class="block">
                            <x-ui.fecha :valor="$entregable->registro->completado_en" /> · {{ $entregable->registro->completado_por['nombre'] ?? 'Sistema' }}
                        </span>
                        @if ($entregable->registro->comentario)
                            <span class="block text-texto-secundario">{{ $entregable->registro->comentario }}</span>
                        @endif
                    @else
                        <x-ui.insignia tipo="advertencia">Pendiente</x-ui.insignia>
                        @if ($entregable->registro?->motivo_reapertura)
                            <span class="block text-texto-secundario">Reabierto: {{ $entregable->registro->motivo_reapertura }}</span>
                        @endif
                    @endif
                </td>
                @if ($gestionaEntregables)
                    <td>
                        @if ($entregable->definicion->esManual())
                            <x-ui.enlace :href="route($entregable->completado ? 'proyectos.entregables.reabrir.formulario' : 'proyectos.entregables.completar.formulario', [$proyecto, $entregable->definicion->clave])">
                                {{ $entregable->completado ? 'Reabrir' : 'Marcar como completo' }}<span class="sr-only">: {{ $entregable->definicion->nombre }}</span>
                            </x-ui.enlace>
                        @else
                            <span class="text-texto-secundario">Automático: {{ $entregable->definicion->descripcion }}</span>
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Esta fase no tiene entregables activos.">
                Puede pasar a la fase siguiente cuando su gerente registre la aprobación.
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>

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
