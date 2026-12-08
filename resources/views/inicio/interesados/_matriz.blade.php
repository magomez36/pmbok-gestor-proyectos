{{--
    Matriz de poder e interés (spec 004, historia 4; FR-012 a FR-014; research D-13).
    Rejilla de 2 × 2 de tarjetas en el orden de la matriz clásica, que es también el orden del HTML y del teclado:
    fila de poder alto (Mantener satisfecho, Gestionar de cerca) y después la de poder bajo (Monitorear, Mantener
    informado). En pantallas estrechas, una columna en el mismo orden. El cuadrante se dice siempre en texto:
    no se usa el color para distinguirlos (vale igual en modo claro y oscuro).
    $matriz: MatrizPoderInteres::agrupar().
--}}
<section aria-labelledby="titulo-matriz" class="flex flex-col gap-bloque">
    <div class="flex flex-col gap-2">
        <h2 id="titulo-matriz" class="text-titulo-seccion font-semibold text-texto">Matriz de poder e interés</h2>
        <p id="ejes-matriz" class="text-texto-secundario">
            Arriba, los interesados con poder alto; abajo, con poder bajo. A la izquierda, interés bajo; a la derecha, interés alto.
            Poder e interés van de 1 (muy bajo) a 5 (muy alto); se considera alto un valor de 3 o más.
        </p>
    </div>

    <div class="grid gap-bloque md:grid-cols-2">
        @foreach ($matriz as ['cuadrante' => $cuadrante, 'interesados' => $enCuadrante])
            @php($cantidad = $enCuadrante->count())
            <x-ui.tarjeta :titulo="$cuadrante->etiqueta().' ('.$cantidad.')'" nivel="3" :id="'cuadrante-'.$cuadrante->value">
                <p><span class="font-semibold">{{ $cuadrante->ejes() }}.</span> {{ $cuadrante->estrategiaRecomendada() }}</p>
                @if ($cantidad === 0)
                    <p class="text-texto-secundario">Ningún interesado en este cuadrante.</p>
                @else
                    <ul class="flex flex-col gap-2">
                        @foreach ($enCuadrante as $interesado)
                            <li>
                                <x-ui.enlace :href="route('inicio.interesados.show', [$proyecto, $interesado->id])">{{ $interesado->nombre }}</x-ui.enlace>,
                                {{ $interesado->cargo }}. Poder {{ $interesado->poder }} e interés {{ $interesado->interes }}.
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.tarjeta>
        @endforeach
    </div>
</section>
