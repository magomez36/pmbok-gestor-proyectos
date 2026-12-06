{{-- Vista solo para tests (sistema de diseño): rellena el hueco del progreso del ciclo de vida del layout. --}}
@extends('layouts.app')

@section('titulo', 'Proyecto de prueba')

@section('progreso-ciclo')
    <x-ui.progreso-fases :pasos="[['etiqueta' => 'Inicio', 'estado' => 'actual']]" />
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Proyecto de prueba" />
@endsection
