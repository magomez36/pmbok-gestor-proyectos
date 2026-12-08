{{-- Día del calendario guardado a medianoche UTC, mostrado como ese mismo día (spec 007, FR-025; research D-10). --}}
<x-ui.fecha :valor="App\Services\Inicio\FechasInicio::diaVisible($dia)" formato="fecha" :vacio="$vacio ?? '—'" />
