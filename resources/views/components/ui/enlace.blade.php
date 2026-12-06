{{--
    Enlace de texto (docs/sistema-de-diseno.md → "Enlace"). Subrayado siempre: no depende solo del color (WCAG 1.4.1).
    Para un enlace con aspecto de botón usa x-formulario.boton con href.
    Uso: <x-ui.enlace :href="route('password.request')">¿Olvidaste tu contraseña?</x-ui.enlace>
--}}
@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'font-medium text-enlace underline underline-offset-2 hover:decoration-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco']) }}>{{ $slot }}</a>
