<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\User;
use App\Services\ScorecardService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoPortfolioSeeder;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

function healthOf(string $code): string
{
    $project = Project::query()->where('code', $code)->firstOrFail();

    return app(ScorecardService::class)->forProject($project)->health->value;
}

it('crea 1 Superadmin, 3 gerentes y 5 proyectos sin duplicar al repetir', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', 'superadmin')->count())->toBe(1)
        ->and(User::query()->where('role', 'administrador')->count())->toBe(3)
        ->and(Project::query()->count())->toBe(5)
        ->and(Project::query()->pluck('code')->sort()->values()->all())->toBe(collect(DemoPortfolioSeeder::PROJECTS)->sort()->values()->all());
});

it('reparte los proyectos por las cinco fases con los gerentes asignados', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoPortfolioSeeder::class);

    $phases = Project::query()->get()->map(fn (Project $project): string => $project->current_phase->value)->unique()->sort()->values()->all();
    $managers = Project::query()->pluck('manager_id')->unique();

    expect($phases)->toBe(collect(ProjectPhase::values())->sort()->values()->all())
        ->and($managers)->toHaveCount(3)
        ->and(Project::query()->where('code', 'DEMO-ARCHIVO')->firstOrFail()->isArchived())->toBeTrue();
});

it('produce salud verde, ámbar, roja y archivada en el portafolio', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoPortfolioSeeder::class);

    expect(healthOf('DEMO-VERDE'))->toBe('verde')
        ->and(healthOf('DEMO-AMBAR'))->toBe('ambar')
        ->and(healthOf('DEMO-ROJO'))->toBe('rojo')
        ->and(healthOf('DEMO-ARCHIVO'))->toBe('archivado')
        ->and(healthOf('DEMO-INICIO'))->toBe('verde');
});

it('da valores reales a los cuadros de mando de los proyectos avanzados', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoPortfolioSeeder::class);

    $project = Project::query()->where('code', 'DEMO-VERDE')->firstOrFail();
    $scorecard = app(ScorecardService::class)->forProject($project);
    $values = collect($scorecard->indicators)->mapWithKeys(fn ($result): array => [$result->definition->key => $result->value]);

    expect($values['cpi'])->toBeGreaterThanOrEqual(0.95)
        ->and($values['spi'])->not->toBeNull()
        ->and($values['sponsor_satisfaction'])->toBe(5.0)
        ->and($values['lessons_count'])->toBe(2.0)
        ->and($values['training_hours'])->toBe(8.0)
        ->and($scorecard->budget['bac'])->toBe(30000.0);
});

it('carga la demostración con un comando e imprime las credenciales', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->artisan('demo:cargar')
        ->expectsOutputToContain('Demostración cargada')
        ->expectsOutputToContain('admin@pmbok.local')
        ->expectsOutputToContain('gerente.a@pmbok.local')
        ->assertSuccessful();

    expect(Project::query()->count())->toBe(5);
});

it('se niega a cargar la demostración en producción sin confirmación explícita', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->artisan('demo:cargar')->assertFailed();
    expect(Project::query()->count())->toBe(0);

    expect(Artisan::call('list'))->toBe(0);
});
