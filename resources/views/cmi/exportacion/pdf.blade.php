{{--
    Documento PDF de un cuadro de mando (spec 010, FR-009; research D-06). Lo convierte Dompdf, que no conoce Tailwind ni los
    tokens: usa estilos propios, sin colores. informe: App\Services\Cmi\Exportacion\Informe.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $informe->titulo }}</title>
    <style>
        @page { margin: 15mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; }
        h1 { font-size: 16pt; margin: 0 0 4mm; }
        h2 { font-size: 12pt; margin: 6mm 0 2mm; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 0.5pt solid; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>{{ $informe->titulo }}</h1>
    <p>{{ config('app.name') }} · Generado el {{ App\Support\Fechas::formatear(now()) }}</p>
    @foreach ($informe->tablas as $tabla)
        <h2>{{ $tabla->titulo }}</h2>
        @if ($tabla->filas === [])
            <p>Sin datos.</p>
        @else
            <table>
                <thead><tr>@foreach ($tabla->cabecera as $titulo)<th scope="col">{{ $titulo }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($tabla->filas as $fila)
                        <tr>@foreach ($fila as $celda)<td>{{ $celda instanceof App\Services\Cmi\Exportacion\Cifra ? $celda->texto : $celda }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
