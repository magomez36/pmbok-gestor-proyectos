{{--
    Resumen de errores al principio del formulario (docs/sistema-de-diseno.md → "Formulario"; spec 002, research D-23; WCAG 3.3.1).
    Recibe el foco al cargar la página con errores (autofocus + tabindex=-1) y enlaza cada campo
    por su id (campo-{name}), el mismo que generan x-formulario.campo y x-formulario.opciones.
--}}
@if ($errors->any())
    <div id="resumen-errores" tabindex="-1" autofocus role="alert" aria-labelledby="resumen-errores-titulo"
         class="rounded-tarjeta border-2 border-error bg-error-suave p-4 text-texto focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">
        <h2 id="resumen-errores-titulo" class="flex items-center gap-2 font-semibold text-error"><span aria-hidden="true">▲</span>Revisa los siguientes campos</h2>
        <ul class="mt-2 list-disc ps-5">
            @foreach ($errors->getMessages() as $campo => $mensajes)
                <li><a href="#campo-{{ $campo }}" class="text-enlace underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">{{ $mensajes[0] }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
