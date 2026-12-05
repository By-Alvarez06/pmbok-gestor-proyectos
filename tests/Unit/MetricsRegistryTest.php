<?php

declare(strict_types=1);

use App\Observability\MetricsRegistry;
use App\Observability\PrometheusRenderer;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    $this->path = tempnam(sys_get_temp_dir(), 'metrics');
    $this->registry = new MetricsRegistry($this->path);
});

afterEach(function (): void {
    @unlink($this->path);
});

it('acumula contadores por etiquetas sin mezclar series', function (): void {
    $this->registry->increment('app_http_requests_total', ['method' => 'GET', 'status' => '2xx']);
    $this->registry->increment('app_http_requests_total', ['status' => '2xx', 'method' => 'GET']);
    $this->registry->increment('app_http_requests_total', ['method' => 'GET', 'status' => '5xx'], 3);

    $series = array_values($this->registry->snapshot()['counters']['app_http_requests_total']);

    expect($series)->toHaveCount(2)
        ->and($series[0]['value'])->toBe(2.0)
        ->and($series[1]['value'])->toBe(3.0);
});

it('guarda histogramas acumulativos con suma y cuenta', function (): void {
    foreach ([0.02, 0.2, 3.0] as $value) {
        $this->registry->observe('d', ['route' => '/x'], $value, [0.025, 0.25, 1.0]);
    }

    $histogram = array_values($this->registry->snapshot()['histograms']['d'])[0];

    expect($histogram['buckets'])->toBe(['0.025' => 1, '0.25' => 2, '1' => 2])
        ->and($histogram['count'])->toBe(3)
        ->and(round($histogram['sum'], 2))->toBe(3.22);
});

it('sobrescribe los medidores', function (): void {
    $this->registry->set('app_memory_peak_bytes', [], 100.0);
    $this->registry->set('app_memory_peak_bytes', [], 250.0);

    expect(array_values($this->registry->snapshot()['gauges']['app_memory_peak_bytes'])[0]['value'])->toBe(250.0);
});

it('no pierde incrementos con procesos concurrentes', function (): void {
    $script = 'require "'.str_replace('\\', '/', base_path('vendor/autoload.php')).'"; $r = new App\Observability\MetricsRegistry($argv[1]); for ($i = 0; $i < 50; $i++) { $r->increment("c"); }';
    $processes = [];
    for ($i = 0; $i < 4; $i++) {
        $processes[] = proc_open([PHP_BINARY, '-r', $script, $this->path], [], $pipes);
    }
    foreach ($processes as $process) {
        proc_close($process);
    }

    expect(array_values($this->registry->snapshot()['counters']['c'])[0]['value'])->toBe(200.0);
});

it('no falla si el almacén no es escribible', function (): void {
    $registry = new MetricsRegistry('/ruta/que/no/existe/metrics.json');
    $registry->increment('c');

    expect($registry->snapshot())->toBe(['counters' => [], 'gauges' => [], 'histograms' => []]);
});

it('tolera un archivo corrupto', function (): void {
    file_put_contents($this->path, '{no es json');

    expect($this->registry->snapshot()['counters'])->toBe([]);
    $this->registry->increment('c');
    expect($this->registry->snapshot()['counters'])->toHaveKey('c');
});

it('renderiza el formato de texto de Prometheus con ayuda, tipo y escapes', function (): void {
    $this->registry->increment('app_http_requests_total', ['method' => 'GET', 'status' => '2xx']);
    $this->registry->observe('app_http_request_duration_seconds', ['route' => '/a"b'], 0.1, [0.25, 1.0]);
    $this->registry->set('app_memory_peak_bytes', [], 1048576.0);
    $this->registry->set('ratio', [], 0.5);

    $text = (new PrometheusRenderer)->render($this->registry->snapshot());

    expect($text)
        ->toContain('# HELP app_http_requests_total Peticiones HTTP')
        ->toContain('# TYPE app_http_requests_total counter')
        ->toContain('app_http_requests_total{method="GET",status="2xx"} 1')
        ->toContain('# TYPE app_http_request_duration_seconds histogram')
        ->toContain('app_http_request_duration_seconds_bucket{route="/a\\"b",le="0.25"} 1')
        ->toContain('app_http_request_duration_seconds_bucket{route="/a\\"b",le="+Inf"} 1')
        ->toContain('app_http_request_duration_seconds_count{route="/a\\"b"} 1')
        ->toContain('app_memory_peak_bytes 1048576')
        ->toContain('ratio 0.5')
        ->and($text)->toEndWith("\n");
});
