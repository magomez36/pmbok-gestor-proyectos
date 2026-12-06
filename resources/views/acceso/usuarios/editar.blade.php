{{-- Edición de usuario, estado y reenvío del enlace (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). --}}
@extends('layouts.app')

@section('titulo', 'Editar usuario')

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Editar a '.$usuario->name"
        :migas="[['Usuarios', route('usuarios.index')], [$usuario->name]]" />

    <x-formulario.resumen-errores />

    <div class="grid items-start gap-bloque lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <x-ui.tarjeta titulo="Datos y rol" id="titulo-datos">
            <x-formulario.formulario :action="route('usuarios.update', $usuario)" metodo="PUT" titulo="titulo-datos">
                @include('acceso.usuarios._campos', ['usuario' => $usuario])
                <x-formulario.acciones>
                    <x-formulario.boton>Guardar cambios</x-formulario.boton>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>

        <div class="flex flex-col gap-bloque">
            <x-ui.tarjeta titulo="Estado de la cuenta" id="titulo-estado">
                <p class="flex flex-wrap items-center gap-2">
                    La cuenta está
                    <x-ui.insignia :tipo="$usuario->activo ? 'exito' : 'neutro'">{{ $usuario->activo ? 'activa' : 'desactivada' }}</x-ui.insignia>
                    @if (! $usuario->activo && $usuario->desactivado_en)
                        <span>desde el {{ $usuario->desactivado_en->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}</span>
                    @endif
                </p>
                <x-formulario.error id="campo-estado" :mensaje="$errors->first('estado')" />

                <x-slot:acciones>
                    @if ($usuario->activo)
                        @can('desactivar', $usuario)
                            {{-- La confirmación es una página propia: funciona sin JavaScript y en cualquier navegador (research D-18). --}}
                            <x-formulario.boton variante="peligro" :href="route('usuarios.desactivar.confirmar', $usuario)">Desactivar cuenta…</x-formulario.boton>
                        @else
                            <p class="text-pequeno text-texto-secundario">No puedes desactivar tu propia cuenta.</p>
                        @endcan
                    @else
                        <form method="POST" action="{{ route('usuarios.reactivar', $usuario) }}">
                            @csrf
                            <x-formulario.boton variante="secundario">Reactivar cuenta</x-formulario.boton>
                        </form>
                    @endif
                </x-slot:acciones>
            </x-ui.tarjeta>

            @if ($usuario->activo)
                <x-ui.tarjeta titulo="Enlace para establecer la contraseña" id="titulo-enlace">
                    <p class="text-texto-secundario">Envía un enlace nuevo si la persona no recibió el anterior o caducó. El anterior dejará de funcionar.</p>
                    <x-formulario.error id="campo-enlace" :mensaje="$errors->first('enlace')" />

                    <x-slot:acciones>
                        <form method="POST" action="{{ route('usuarios.reenviar-enlace', $usuario) }}">
                            @csrf
                            <x-formulario.boton variante="secundario">Reenviar el enlace a {{ $usuario->email }}</x-formulario.boton>
                        </form>
                    </x-slot:acciones>
                </x-ui.tarjeta>
            @endif
        </div>
    </div>
@endsection
