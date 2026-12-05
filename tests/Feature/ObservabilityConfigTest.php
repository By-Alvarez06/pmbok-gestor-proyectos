<?php

declare(strict_types=1);

function observabilityFile(string $path): string
{
    return (string) file_get_contents(base_path('observability/'.$path));
}

it('versiona umbrales coherentes con las reglas de alerta de Prometheus', function (): void {
    $thresholds = json_decode(observabilityFile('thresholds.json'), true, flags: JSON_THROW_ON_ERROR);
    $alerts = observabilityFile('prometheus/alerts.yml');

    expect($thresholds)->toHaveKeys(['error_rate_percent', 'p95_seconds', 'memory_mb'])
        ->and($alerts)->toContain('> '.$thresholds['error_rate_percent'].'
')
        ->and($alerts)->toContain('> '.$thresholds['p95_seconds'].'
')
        ->and($alerts)->toContain('alert: TasaDeErroresAlta')
        ->and($alerts)->toContain('alert: LatenciaP95Alta')
        ->and($alerts)->toContain('alert: AplicacionNoDisponible')
        ->and($alerts)->toContain('description:');
});

it('provisiona un panel con latencia p95, errores, peticiones por segundo y memoria', function (): void {
    $dashboard = json_decode(observabilityFile('grafana/dashboards/pmbok-app.json'), true, flags: JSON_THROW_ON_ERROR);
    $titles = array_column($dashboard['panels'], 'title');
    $expressions = implode(' ', array_map(static fn (array $panel): string => implode(' ', array_column($panel['targets'], 'expr')), $dashboard['panels']));

    expect($dashboard['uid'])->toBe('pmbok-app')
        ->and($titles)->toContain('Latencia p95', 'Tasa de errores', 'Peticiones por segundo', 'Memoria (pico por petición)')
        ->and($expressions)->toContain('histogram_quantile(0.95')->toContain('app_http_requests_total')->toContain('app_memory_peak_bytes');
    foreach ($dashboard['panels'] as $panel) {
        expect($panel['datasource']['uid'])->toBe('prometheus');
    }
});

it('configura la fuente de datos y el proveedor de paneles', function (): void {
    expect(observabilityFile('grafana/provisioning/datasources/prometheus.yml'))->toContain('uid: prometheus')->toContain('http://prometheus:9090')
        ->and(observabilityFile('grafana/provisioning/dashboards/dashboards.yml'))->toContain('/var/lib/grafana/dashboards')
        ->and(observabilityFile('prometheus/prometheus.yml'))->toContain('job_name: pmbok-app')->toContain('credentials_file');
});

it('define el perfil de monitoreo en Docker Compose sin levantarlo por defecto', function (): void {
    $compose = (string) file_get_contents(base_path('docker-compose.yml'));

    expect($compose)->toContain('prometheus:')->toContain('grafana:')
        ->and(substr_count($compose, 'profiles: ["observability"]'))->toBe(2)
        ->and($compose)->toContain('METRICS_TOKEN');
});

it('integra la medición en el pipeline y en el comentario del Pull Request', function (): void {
    $workflow = (string) file_get_contents(base_path('.github/workflows/ci.yml'));

    expect($workflow)->toContain('observability:')
        ->and($workflow)->toContain('./observability/load-test.sh')
        ->and($workflow)->toContain('collect-metrics.mjs')
        ->and($workflow)->toContain('docker compose down -v')
        ->and($workflow)->toContain('observability-report')
        ->and($workflow)->toContain('needs: [static-analysis, tests, quality-gate, observability]')
        ->and($workflow)->toContain('observabilitySummary: process.env.OBS_SUMMARY');
});
