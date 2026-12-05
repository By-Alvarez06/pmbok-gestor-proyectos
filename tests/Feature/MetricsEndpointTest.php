<?php

declare(strict_types=1);

use App\Observability\MetricsRegistry;

beforeEach(function (): void {
    $this->path = tempnam(sys_get_temp_dir(), 'metrics');
    config(['observability.enabled' => true, 'observability.storage_path' => $this->path, 'observability.token' => 'secreto-de-prueba']);
});

afterEach(function (): void {
    @unlink($this->path);
});

it('responde 404 si no hay token configurado', function (): void {
    config(['observability.token' => null]);

    $this->get('/metrics')->assertNotFound();
});

it('exige el token de portador', function (): void {
    $this->get('/metrics')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
    $this->withToken('otro')->get('/metrics')->assertUnauthorized();
});

it('publica las métricas de las peticiones con clase de estado y plantilla de ruta', function (): void {
    $this->get('/estado')->assertOk();
    $this->get('/ruta-que-no-existe');
    $this->get('/login')->assertOk();

    $response = $this->withToken('secreto-de-prueba')->get('/metrics');
    $response->assertOk();
    $text = $response->getContent();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($text)->toContain('app_http_requests_total{method="GET",status="2xx"} 2')
        ->and($text)->toContain('status="4xx"')
        ->and($text)->toContain('app_http_request_duration_seconds_bucket{route="/estado",le="+Inf"} 1')
        ->and($text)->toContain('app_memory_peak_bytes')
        ->and($text)->toContain('app_up 1')
        ->and($text)->toContain('app_mongodb_up 1');
});

it('no cuenta el propio punto de métricas ni la comprobación de salud', function (): void {
    $this->get('/health');
    $this->withToken('secreto-de-prueba')->get('/metrics');
    $text = $this->withToken('secreto-de-prueba')->get('/metrics')->getContent();

    expect($text)->not->toContain('route="/metrics"')->not->toContain('route="/health"');
});

it('no registra nada con las métricas desactivadas', function (): void {
    config(['observability.enabled' => false]);

    $this->get('/estado')->assertOk();

    expect(app(MetricsRegistry::class)->snapshot()['counters'])->toBe([]);
});

it('no expone datos de negocio', function (): void {
    $text = $this->withToken('secreto-de-prueba')->get('/metrics')->getContent();

    expect($text)->not->toContain('@')->not->toContain('proyecto');
});
