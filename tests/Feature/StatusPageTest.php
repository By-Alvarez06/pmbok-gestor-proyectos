<?php

declare(strict_types=1);

use App\Services\HealthCheckService;

it('muestra la página de estado operativa en español y accesible en la ruta raíz y en /estado', function (string $uri): void {
    $response = $this->get($uri);

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('<html lang="es"', false)
        ->assertSee('Saltar al contenido principal')
        ->assertSee('<header', false)
        ->assertSee('<main', false)
        ->assertSee('<footer', false)
        ->assertSee('<h1', false)
        ->assertSee('Sistema operativo')
        ->assertSee('Aplicación web')
        ->assertSee('Almacenamiento (MongoDB)')
        ->assertSee('Operativa')
        ->assertSee('Disponible');
})->with(['/', '/estado']);

it('devuelve el contrato JSON operativo en /health cuando la aplicación y MongoDB responden', function (): void {
    $response = $this->getJson('/health');

    $response->assertOk()
        ->assertJsonPath('status', 'operational')
        ->assertJsonPath('checks.application.status', 'ok')
        ->assertJsonPath('checks.mongodb.status', 'ok')
        ->assertJsonStructure([
            'status',
            'checked_at',
            'version',
            'environment',
            'checks' => [
                'application' => ['status', 'message'],
                'mongodb' => ['status', 'message', 'latency_ms'],
            ],
        ]);
});

it('muestra estado degradado con código 503 y sin exponer secretos cuando MongoDB falla en la vista HTML', function (string $uri): void {
    $this->app->instance(HealthCheckService::class, new HealthCheckService(
        mongoPing: static function (): never {
            throw new RuntimeException('Authentication failed at mongodb://root:secreto123@mongo-interno:27017/admin');
        },
        appVersion: '0.1.0',
        environment: 'testing',
    ));

    $response = $this->get($uri);

    $response->assertStatus(503)
        ->assertSee('<html lang="es"', false)
        ->assertSee('Estado degradado')
        ->assertSee('No disponible')
        ->assertDontSee('secreto123')
        ->assertDontSee('mongodb://')
        ->assertDontSee('mongo-interno')
        ->assertDontSee('RuntimeException');
})->with(['/', '/estado']);

it('devuelve JSON degradado con código 503 en /health sin exponer detalles internos cuando MongoDB falla', function (): void {
    $this->app->instance(HealthCheckService::class, new HealthCheckService(
        mongoPing: static function (): never {
            throw new RuntimeException('Connection timed out to mongodb://user:clave@10.20.30.40:27017');
        },
        appVersion: '0.1.0',
        environment: 'testing',
    ));

    $response = $this->getJson('/health');

    $response->assertStatus(503)
        ->assertJsonPath('status', 'degraded')
        ->assertJsonPath('checks.application.status', 'ok')
        ->assertJsonPath('checks.mongodb.status', 'error')
        ->assertJsonPath('checks.mongodb.latency_ms', null)
        ->assertDontSee('clave')
        ->assertDontSee('mongodb://')
        ->assertDontSee('10.20.30.40');
});
