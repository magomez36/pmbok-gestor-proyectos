{{-- Nueva contraseña desde el enlace del correo (spec 002, historia 4; FR-009). --}}
@extends('layouts.app')

@section('titulo', 'Elegir una contraseña nueva')

@section('contenido')
    <div class="mx-auto flex max-w-acceso flex-col gap-bloque">
        <x-ui.encabezado-pagina titulo="Elegir una contraseña nueva" id="titulo-formulario" />

        <x-formulario.resumen-errores />

        @error('email')
            @if ($message === __('passwords.token'))
                <p><x-formulario.boton variante="secundario" :href="route('password.request')">Pedir un enlace nuevo</x-formulario.boton></p>
            @endif
        @enderror

        <x-ui.tarjeta>
            <x-formulario.formulario :action="route('password.store')" titulo="titulo-formulario">
                <input type="hidden" name="token" value="{{ $token }}">
                <x-formulario.campo name="email" type="email" label="Correo electrónico" :value="$email" autocomplete="username" requerido />
                <x-formulario.campo name="password" type="password" label="Contraseña nueva" autocomplete="new-password" minlength="8"
                    ayuda="Al menos 8 caracteres y distinta de tu correo. Una frase larga es más segura y fácil de recordar." requerido />
                <x-formulario.campo name="password_confirmation" type="password" label="Repite la contraseña nueva" autocomplete="new-password" minlength="8" requerido />
                <x-formulario.acciones>
                    <x-formulario.boton>Guardar la contraseña y entrar</x-formulario.boton>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    </div>
@endsection
