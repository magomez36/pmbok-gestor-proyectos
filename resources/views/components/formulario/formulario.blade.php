{{--
    Formulario de una columna (docs/sistema-de-diseno.md → "Formulario"). Pone el token CSRF, simula PUT/PATCH/DELETE
    con @method, separa los campos con el ritmo del diseño y limita el ancho para que se lea bien.
    titulo: id del encabezado que nombra el formulario (aria-labelledby); obligatorio si la página tiene varios.
    Uso: <x-formulario.formulario :action="route('usuarios.update', $u)" metodo="PUT" titulo="titulo-datos"> … </x-formulario.formulario>
--}}
@props(['action', 'metodo' => 'POST', 'titulo' => null])

@php($metodo = strtoupper($metodo))

<form method="{{ $metodo === 'GET' ? 'GET' : 'POST' }}" action="{{ $action }}"
      @if ($titulo) aria-labelledby="{{ $titulo }}" @endif
      {{ $attributes->merge(['class' => 'flex max-w-formulario flex-col gap-campo']) }}>
    @if ($metodo !== 'GET')
        @csrf
    @endif
    @if (! in_array($metodo, ['GET', 'POST'], true))
        @method($metodo)
    @endif
    {{ $slot }}
</form>
