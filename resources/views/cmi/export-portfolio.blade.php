<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>CMI del portafolio</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0 0 4px; } h2 { font-size: 12px; margin: 14px 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #94a3b8; padding: 3px 5px; text-align: left; }
        th { background: #e2e8f0; }
    </style>
</head>
<body>
    @php($data = $portfolio->toArray())
    <h1>Cuadro de mando del portafolio</h1>
    <p>Generado: {{ $data['generated_at'] }}</p>
    <h2>Ranking de salud</h2>
    <table>
        <thead><tr><th>Puesto</th><th>Proyecto</th><th>Gerente</th><th>Fase</th><th>Salud</th><th>Rojos</th><th>Ámbar</th><th>Puntuación</th></tr></thead>
        <tbody>
            @foreach ($data['ranking'] as $row)
                <tr><td>{{ $row['position'] }}</td><td>{{ $row['project'] }}</td><td>{{ $row['manager'] }}</td><td>{{ $row['phase'] }}</td><td>{{ $row['health'] }}</td><td>{{ $row['red'] }}</td><td>{{ $row['amber'] }}</td><td>{{ $row['score'] ?? 'Sin datos' }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <h2>Presupuesto total frente al ejecutado</h2>
    <p>BAC: {{ number_format($data['budget']['total_budget'], 2, ',', '.') }} — AC: {{ number_format($data['budget']['total_actual'], 2, ',', '.') }} — Ejecutado: {{ $data['budget']['executed_percent'] ?? 'Sin datos' }} %</p>
    <table>
        <thead><tr><th>Proyecto</th><th>BAC</th><th>AC</th><th>% ejecutado</th></tr></thead>
        <tbody>
            @foreach ($data['budget']['rows'] as $row)
                <tr><td>{{ $row['project'] }}</td><td>{{ number_format($row['bac'], 2, ',', '.') }}</td><td>{{ number_format($row['ac'], 2, ',', '.') }}</td><td>{{ $row['percent'] ?? 'Sin datos' }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @if ($data['budget']['without_baseline'] !== [])
        <p>Sin presupuesto base: {{ implode(', ', $data['budget']['without_baseline']) }}</p>
    @endif
</body>
</html>
