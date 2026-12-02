<?php

declare(strict_types=1);

use App\Services\HealthCheckService;
use App\Support\ServiceCheckResult;
use App\Support\SystemHealthStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

it('devuelve estado operativo cuando la aplicación y el almacenamiento responden correctamente', function (): void {
    $service = new HealthCheckService(
        mongoPing: static fn (): bool => true,
        appVersion: '0.1.0',
        environment: 'testing',
    );

    $status = $service->check();

    expect($status)->toBeInstanceOf(SystemHealthStatus::class)
        ->and($status->overallStatus)->toBe('operational')
        ->and($status->isOperational())->toBeTrue()
        ->and($status->appVersion)->toBe('0.1.0')
        ->and($status->environment)->toBe('testing')
        ->and($status->checkedAt)->toBeInstanceOf(CarbonImmutable::class)
        ->and($status->checkedAt->timezoneName)->toBe('UTC')
        ->and($status->checks)->toHaveCount(2);

    $checksByName = [];
    foreach ($status->checks as $check) {
        expect($check)->toBeInstanceOf(ServiceCheckResult::class);
        $checksByName[$check->name] = $check;
    }

    expect($checksByName['application']->status)->toBe('ok')
        ->and($checksByName['application']->label)->toBe('Aplicación web')
        ->and($checksByName['mongodb']->status)->toBe('ok')
        ->and($checksByName['mongodb']->label)->toBe('Almacenamiento (MongoDB)')
        ->and($checksByName['mongodb']->latencyMs)->toBeInt()->toBeGreaterThanOrEqual(0);
});

it('devuelve estado degradado sin exponer trazas ni credenciales cuando falla el almacenamiento', function (): void {
    Log::spy();

    $service = new HealthCheckService(
        mongoPing: static function (): never {
            throw new RuntimeException('Failed to connect to mongodb://admin:supersecret@10.0.0.12:27017');
        },
        appVersion: '0.1.0',
        environment: 'testing',
    );

    $status = $service->check();
    $payload = $status->toHealthArray();

    expect($status->overallStatus)->toBe('degraded')
        ->and($status->isOperational())->toBeFalse()
        ->and($payload['status'])->toBe('degraded')
        ->and($payload['checks']['application']['status'])->toBe('ok')
        ->and($payload['checks']['mongodb']['status'])->toBe('error')
        ->and($payload['checks']['mongodb']['latency_ms'])->toBeNull()
        ->and($payload['checks']['mongodb']['message'])->not->toContain('supersecret')
        ->and($payload['checks']['mongodb']['message'])->not->toContain('mongodb://')
        ->and($payload['checks']['mongodb']['message'])->not->toContain('10.0.0.12');

    Log::shouldHaveReceived('warning')->once();
});

it('rechaza valores inválidos en los objetos de valor de estado', function (): void {
    expect(fn () => new ServiceCheckResult(
        name: 'invalido',
        label: 'Otro',
        status: 'ok',
        message: 'Ok',
        latencyMs: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => new SystemHealthStatus(
        overallStatus: 'unknown',
        checkedAt: CarbonImmutable::now('UTC'),
        appVersion: '0.1.0',
        environment: 'testing',
        checks: [],
    ))->toThrow(InvalidArgumentException::class);
});
