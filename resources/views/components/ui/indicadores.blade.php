{{--
    Rejilla de indicadores (docs/sistema-de-diseno.md → "Indicador"): cifras destacadas de un panel o un CMI.
    Contiene x-ui.indicador. Es un <dl>: cada indicador es un par etiqueta (dt) / cifra (dd).
    Uso: <x-ui.indicadores><x-ui.indicador etiqueta="Gerentes activos" :valor="3" /></x-ui.indicadores>
--}}
<dl {{ $attributes->merge(['class' => 'grid grid-cols-[repeat(auto-fill,minmax(min(100%,12rem),1fr))] gap-4']) }}>
    {{ $slot }}
</dl>
