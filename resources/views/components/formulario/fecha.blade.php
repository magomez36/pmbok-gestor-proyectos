{{--
    Fecha con el selector nativo del navegador (docs/sistema-de-diseno.md → "Fecha"). Envía AAAA-MM-DD;
    el navegador la muestra en el formato local. Acepta una fecha (Carbon/DateTimeInterface) o un texto AAAA-MM-DD.
    min y max limitan el selector, pero la validación de verdad es la del Form Request.
    Uso: <x-formulario.fecha name="inicio" label="Fecha de inicio" :value="$proyecto?->inicio" min="2026-01-01" requerido />
--}}
@props([
    'name',
    'label',
    'value' => null,
    'ayuda' => null,
    'requerido' => false,
    'id' => null,
])

<x-formulario.campo
    type="date"
    :name="$name"
    :label="$label"
    :value="$value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value"
    :ayuda="$ayuda"
    :requerido="$requerido"
    :id="$id"
    {{ $attributes->merge(['class' => 'sm:max-w-56']) }}
/>
