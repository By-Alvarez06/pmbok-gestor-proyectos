<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>CMI · {{ $scorecard->project->name }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0 0 4px; } h2 { font-size: 12px; margin: 14px 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #94a3b8; padding: 3px 5px; text-align: left; vertical-align: top; }
        th { background: #e2e8f0; }
    </style>
</head>
<body>
    <h1>Cuadro de mando del proyecto</h1>
    <p>{{ $scorecard->project->code }} · {{ $scorecard->project->name }} — Salud general: {{ $scorecard->health->label() }} — Generado: {{ $scorecard->generatedAt->format('Y-m-d H:i') }}</p>
    @foreach ($scorecard->byPerspective() as $key => $results)
        <h2>Perspectiva {{ \App\Enums\CmiPerspective::from($key)->label() }}</h2>
        <table>
            <thead><tr><th>Indicador</th><th>Valor</th><th>Meta</th><th>Estado</th><th>Tendencia</th><th>Umbrales</th></tr></thead>
            <tbody>
                @foreach ($results as $result)
                    <tr>
                        <td>{{ $result->definition->name }}</td>
                        <td>{{ $result->display() }}</td>
                        <td>{{ $result->definition->format($result->definition->target) }}</td>
                        <td>{{ $result->status->label() }}</td>
                        <td>{{ $result->trend }}</td>
                        <td>{{ $result->definition->directionLabel() }}. {{ $result->definition->thresholdText() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
    @if ($scorecard->budget !== null)
        <h2>Presupuesto</h2>
        <p>BAC: {{ number_format($scorecard->budget['bac'], 2, ',', '.') }} — AC: {{ number_format($scorecard->budget['ac'], 2, ',', '.') }}</p>
    @endif
</body>
</html>
