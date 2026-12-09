{{--
    Guía breve de uso por rol (spec 012, historia 2; FR-008 a FR-010; heurística 10 de Nielsen).
    Muestra la guía del propio rol y deja leer la del otro. Los pasos enlazan a la pantalla cuando no
    necesita un proyecto y el usuario puede abrirla. El recorrido solo aparece si están los datos de demostración.
--}}
@extends('layouts.app')

@section('titulo', 'Guía de uso')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Guía de uso" id="titulo-pagina"
        :descripcion="'Qué hace el '.mb_strtolower(\App\Services\Demo\GuiaDeUso::ROLES[$rol]).' en la aplicación, paso a paso.'"
        :migas="[['Inicio', url('/')], ['Guía de uso']]" />

    <nav aria-label="Guía por rol">
        <ul class="flex flex-wrap gap-x-6 gap-y-2" role="list">
            @foreach (\App\Services\Demo\GuiaDeUso::ROLES as $clave => $nombre)
                <li>
                    @if ($clave === $rol)
                        <span aria-current="page" class="font-semibold text-texto">Guía del {{ mb_strtolower($nombre) }}</span>
                    @else
                        <x-ui.enlace :href="route('demo.guia', ['rol' => $clave])">Guía del {{ mb_strtolower($nombre) }}</x-ui.enlace>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    @unless ($propio)
        <x-ui.alerta titulo="Es la guía de otro rol">
            La lees como referencia: algunas pantallas que describe no están disponibles con tu rol.
        </x-ui.alerta>
    @endunless

    @foreach ($secciones as $seccion)
        <x-ui.tarjeta :titulo="$seccion->titulo" :id="'seccion-'.$loop->iteration">
            <p class="max-w-lectura text-texto-secundario">{{ $seccion->descripcion }}</p>
            <ol class="flex max-w-lectura list-decimal flex-col gap-2 ps-6">
                @foreach ($seccion->pasos as $paso)
                    @php($url = $paso->urlPara($usuario))
                    <li>
                        {{ $paso->texto }}
                        @if ($url !== null)
                            <x-ui.enlace :href="$url">Ir a {{ $paso->enlace }}</x-ui.enlace>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-ui.tarjeta>
    @endforeach

    <x-ui.tarjeta titulo="Para moverte mejor">
        <ul class="flex max-w-lectura list-disc flex-col gap-2 ps-6">
            <li>La barra de fases, arriba de cada pantalla de un proyecto, dice en qué fase está y qué falta para avanzar.</li>
            <li>Las migas de pan, encima del título, te devuelven a la pantalla anterior.</li>
            <li>Con el teclado: <kbd>Tab</kbd> recorre los enlaces y los botones; al entrar, el primer <kbd>Tab</kbd> ofrece «Saltar al contenido».</li>
            <li>El botón del sol y la luna, junto a «Cerrar sesión», cambia entre el modo claro y el oscuro.</li>
            <li>Antes de borrar o de una decisión que no se puede deshacer, la aplicación siempre pide confirmación.</li>
        </ul>
    </x-ui.tarjeta>

    @if ($recorrido !== [])
        <x-ui.tabla id="recorrido" :titulo="'Recorrido con los datos de demostración: '.count($recorrido).' '.(count($recorrido) === 1 ? 'proyecto' : 'proyectos').' que puedes abrir'">
            <x-slot:cabecera><th scope="col">Proyecto</th><th scope="col">Fase</th><th scope="col">Qué enseña</th></x-slot:cabecera>
            @foreach ($recorrido as $paso)
                <tr>
                    <th scope="row"><x-ui.enlace :href="route('proyectos.show', $paso->proyecto)">{{ $paso->proyecto->descripcionCorta() }}</x-ui.enlace></th>
                    <td>{{ $paso->proyecto->estaCerrado() ? 'Cerrado' : $paso->proyecto->fase->etiqueta() }}</td>
                    <td>{{ $paso->paraDemostrar }}</td>
                </tr>
            @endforeach
        </x-ui.tabla>
    @endif
@endsection
