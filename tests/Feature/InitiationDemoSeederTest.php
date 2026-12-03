<?php

declare(strict_types=1);

use App\Enums\CharterStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('crea en local 2 gerentes y 3 proyectos de Inicio sin duplicar al repetir', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $managerA = User::query()->where('email', 'gerente.a@pmbok.local')->firstOrFail();
    $statuses = Project::query()->where('code', 'like', 'DEMO-INI-%')->orderBy('code')->get()
        ->map(fn (Project $project): ?string => ProjectCharter::query()->where('project_id', (string) $project->getKey())->first()?->status->value)
        ->all();

    expect(User::query()->where('email', 'like', 'gerente.%@pmbok.local')->count())->toBe(2)
        ->and(Project::query()->where('manager_id', (string) $managerA->getKey())->count())->toBe(3)
        ->and($statuses)->toBe([null, CharterStatus::ListaParaAprobacion->value, CharterStatus::Aprobada->value]);

    $approved = Project::query()->where('code', 'DEMO-INI-3')->firstOrFail();
    expect(collect($approved->deliverableStates())->where('completed', true))->toHaveCount(3);
});

it('no siembra datos de demostración en producción', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->seed(DatabaseSeeder::class);

    expect(Project::query()->count())->toBe(0)
        ->and(User::query()->where('email', 'gerente.a@pmbok.local')->exists())->toBeFalse();
});
