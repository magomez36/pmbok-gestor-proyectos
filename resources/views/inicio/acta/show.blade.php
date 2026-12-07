{{--
    Ficha del acta de constitución (spec 004, historias 1 y 2; contracts/rutas-http.md → "Acta de constitución").
    La ven el gerente asignado y el Superadmin (solo lectura). Las acciones dependen del permiso (@can) y de las
    reglas del ciclo de vida ($impedimento, research D-07). Las fechas preliminares son días del calendario:
    se muestran con FechasInicio::diaVisible() (research D-11).
--}}
@extends('layouts.app')

@use('App\Models\Enums\EstadoActa')
@use('App\Services\Inicio\FechasInicio')
@use('App\Support\Dinero')

@php
    $gestiona = Gate::allows('proyecto.gestionar', $proyecto) && $impedimento === null;
    $aprobada = $acta?->estado === EstadoActa::Aprobada;
@endphp

@section('titulo', 'Acta de constitución · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Acta de constitución"
        :descripcion="'Documento que autoriza el proyecto '.$proyecto->nombre.'. Lo aprueba el sponsor.'"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Acta de constitución']]">
        @if ($gestiona && $acta)
            <x-slot:acciones>
                @if ($aprobada)
                    <x-formulario.boton variante="secundario" :href="route('inicio.acta.aprobacion.confirmar-retirada', $proyecto)">Retirar la aprobación…</x-formulario.boton>
                @else
                    <x-formulario.boton variante="secundario" :href="route('inicio.acta.edit', $proyecto)">Editar el acta</x-formulario.boton>
                    <x-formulario.boton :href="route('inicio.acta.aprobacion.create', $proyecto)">Registrar la aprobación</x-formulario.boton>
                @endif
            </x-slot:acciones>
        @endif
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />
    <x-formulario.error id="campo-acta" :mensaje="$errors->first('acta')" />

    @include('inicio.partes.navegacion', ['proyecto' => $proyecto, 'actual' => 'acta'])

    @if ($impedimento !== null)
        <x-ui.alerta titulo="Solo lectura">{{ $impedimento }}</x-ui.alerta>
    @endif

    @if ($acta === null)
        <x-ui.estado-vacio titulo="Todavía no hay acta de constitución.">
            El acta recoge el objetivo, la justificación, el alcance de alto nivel, el presupuesto y las fechas preliminares,
            el sponsor, los supuestos y las restricciones. Con el acta aprobada por el sponsor se completa uno de los dos
            entregables obligatorios de Inicio.
            @if ($impedimento !== null && ! $proyecto->estaCerrado())
                Para redactarla, el proyecto tendría que volver a la fase de Inicio desde su detalle.
            @endif
            @if ($gestiona)
                <x-slot:acciones>
                    <x-formulario.boton :href="route('inicio.acta.create', $proyecto)">Redactar el acta</x-formulario.boton>
                </x-slot:acciones>
            @endif
        </x-ui.estado-vacio>
    @else
        <x-ui.tarjeta titulo="Estado y aprobación" id="titulo-estado">
            <p>
                Estado:
                <x-ui.insignia :tipo="$aprobada ? 'exito' : 'advertencia'">{{ $acta->estado->etiqueta() }}</x-ui.insignia>
            </p>
            @if ($aprobada && $acta->aprobacion)
                <x-ui.datos>
                    <dt>Aprobada por</dt>
                    <dd>{{ $acta->aprobacion['aprobada_por'] }} ({{ $acta->patrocinador['cargo'] }})</dd>
                    <dt>Fecha de la aprobación</dt>
                    <dd><x-ui.fecha :valor="Carbon\CarbonImmutable::parse($acta->aprobacion['aprobada_en'])" formato="fecha" /></dd>
                    <dt>Comentario</dt>
                    <dd class="whitespace-pre-line">{{ $acta->aprobacion['comentario'] }}</dd>
                    <dt>Registrada por</dt>
                    <dd>{{ $acta->aprobacion['registrada_por']['nombre'] }}</dd>
                </x-ui.datos>
            @else
                <p>Falta registrar la aprobación del sponsor. Hasta entonces, el entregable del acta de la fase de Inicio sigue pendiente.</p>
            @endif
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Contenido del acta" id="titulo-contenido">
            <x-ui.datos>
                <dt>Objetivo</dt>
                <dd class="whitespace-pre-line">{{ $acta->objetivo }}</dd>
                <dt>Justificación de negocio</dt>
                <dd class="whitespace-pre-line">{{ $acta->justificacion }}</dd>
                <dt>Alcance de alto nivel</dt>
                <dd class="whitespace-pre-line">{{ $acta->alcance_alto_nivel }}</dd>
                <dt>Presupuesto preliminar</dt>
                <dd>{{ Dinero::formatear($acta->presupuesto_preliminar_centavos) }}</dd>
                <dt>Fecha preliminar de inicio</dt>
                <dd><x-ui.fecha :valor="FechasInicio::diaVisible($acta->fecha_inicio_preliminar)" formato="fecha" /></dd>
                <dt>Fecha preliminar de fin</dt>
                <dd><x-ui.fecha :valor="FechasInicio::diaVisible($acta->fecha_fin_preliminar)" formato="fecha" /></dd>
            </x-ui.datos>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Sponsor" id="titulo-sponsor">
            <x-ui.datos>
                <dt>Nombre</dt>
                <dd>{{ $acta->patrocinador['nombre'] }}</dd>
                <dt>Cargo</dt>
                <dd>{{ $acta->patrocinador['cargo'] }}</dd>
                <dt>Correo</dt>
                <dd>{{ $acta->patrocinador['correo'] ?? 'Sin correo.' }}</dd>
            </x-ui.datos>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Supuestos y restricciones" id="titulo-supuestos">
            <h3 class="font-semibold text-texto">Supuestos</h3>
            <ul class="list-disc ps-5">
                @foreach ($acta->supuestos as $supuesto)
                    <li>{{ $supuesto }}</li>
                @endforeach
            </ul>
            <h3 class="font-semibold text-texto">Restricciones</h3>
            <ul class="list-disc ps-5">
                @foreach ($acta->restricciones as $restriccion)
                    <li>{{ $restriccion }}</li>
                @endforeach
            </ul>
        </x-ui.tarjeta>
    @endif
@endsection
