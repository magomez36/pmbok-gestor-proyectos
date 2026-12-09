{{-- Día del calendario guardado como texto AAAA-MM-DD (comparación del informe), mostrado como ese mismo día (spec 009, FR-021). --}}
<x-ui.fecha :valor="filled($dia ?? null) ? App\Services\Inicio\FechasInicio::diaVisible(Carbon\CarbonImmutable::parse($dia, 'UTC')) : null" formato="fecha" :vacio="$vacio ?? '—'" />
