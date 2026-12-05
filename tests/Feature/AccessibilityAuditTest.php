<?php

declare(strict_types=1);

use App\Enums\PlanSection;
use App\Models\ChangeRequest;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\Support\HtmlAudit;

uses(RefreshesMongoDatabase::class);

/** Rutas GET que no devuelven una página HTML y por eso no se auditan, con el motivo. */
const AUDIT_EXCLUDED_ROUTES = [
    'status.health' => 'Respuesta JSON de salud.',
    'metrics' => 'Formato de texto de Prometheus.',
    'cmi.portfolio.export' => 'Descarga PDF o Excel.',
    'projects.cmi.export' => 'Descarga PDF o Excel.',
];

/**
 * @return array<string, array{url: string, role: string}>
 */
function auditTargets(): array
{
    $verde = Project::query()->where('code', 'DEMO-VERDE')->firstOrFail();
    $inicio = Project::query()->where('code', 'DEMO-INICIO')->firstOrFail();
    $archivo = Project::query()->where('code', 'DEMO-ARCHIVO')->firstOrFail();
    $rojo = Project::query()->where('code', 'DEMO-ROJO')->firstOrFail();
    $id = static fn (Project $project): string => (string) $project->getKey();
    $change = ChangeRequest::query()->where('project_id', $id($verde))->firstOrFail();
    $stakeholder = Stakeholder::query()->where('project_id', $id($inicio))->firstOrFail();
    $template = PhaseDeliverableTemplate::query()->firstOrFail();
    $user = User::query()->where('role', 'administrador')->firstOrFail();

    $targets = [
        'status.home' => '/',
        'status.show' => '/estado',
        'login' => '/login',
        'password.request' => '/contrasena/olvide',
        'password.reset' => '/contrasena/restablecer/token-de-prueba',
        'dashboard' => '/panel',
        'projects.index' => '/proyectos',
        'lessons.library' => '/lecciones',
        'cmi.portfolio' => '/cmi',
        'admin.scorecard.index' => '/admin/cmi/indicadores',
        'admin.audit.index' => '/admin/auditoria',
        'admin.users.index' => '/admin/usuarios',
        'admin.users.create' => '/admin/usuarios/crear',
        'admin.users.edit' => '/admin/usuarios/'.$user->getKey().'/editar',
        'admin.deliverables.index' => '/admin/entregables',
        'admin.deliverables.create' => '/admin/entregables/crear',
        'admin.deliverables.edit' => '/admin/entregables/'.$template->getKey().'/editar',
        'admin.projects.create' => '/admin/proyectos/crear',
        'admin.projects.edit' => '/admin/proyectos/'.$id($verde).'/editar',
        'projects.show' => '/proyectos/'.$id($verde),
        'projects.cmi.show' => '/proyectos/'.$id($verde).'/cmi',
        'projects.charter.show' => '/proyectos/'.$id($inicio).'/acta',
        'projects.stakeholders.index' => '/proyectos/'.$id($inicio).'/interesados',
        'projects.stakeholders.create' => '/proyectos/'.$id($inicio).'/interesados/crear',
        'projects.stakeholders.edit' => '/proyectos/'.$id($inicio).'/interesados/'.$stakeholder->getKey().'/editar',
        'projects.plan.show' => '/proyectos/'.$id($rojo).'/planificacion',
        'projects.plan.section' => '/proyectos/'.$id($rojo).'/planificacion/'.PlanSection::cases()[0]->value,
        'projects.execution.show' => '/proyectos/'.$id($verde).'/ejecucion',
        'projects.execution.deliverables.index' => '/proyectos/'.$id($verde).'/ejecucion/entregables',
        'projects.execution.entries.index' => '/proyectos/'.$id($verde).'/ejecucion/horas',
        'projects.execution.incidents.index' => '/proyectos/'.$id($verde).'/ejecucion/incidentes',
        'projects.control.show' => '/proyectos/'.$id($verde).'/seguimiento',
        'projects.control.changes.index' => '/proyectos/'.$id($verde).'/seguimiento/cambios',
        'projects.control.changes.show' => '/proyectos/'.$id($verde).'/seguimiento/cambios/'.$change->getKey(),
        'projects.control.risks.index' => '/proyectos/'.$id($verde).'/seguimiento/riesgos',
        'projects.control.lessons.index' => '/proyectos/'.$id($verde).'/seguimiento/lecciones',
        'projects.control.baselines.index' => '/proyectos/'.$id($verde).'/seguimiento/lineas-base',
        'projects.control.baselines.show' => '/proyectos/'.$id($verde).'/seguimiento/lineas-base/1',
        'projects.closure.show' => '/proyectos/'.$id($archivo).'/cierre',
        'projects.closure.report.show' => '/proyectos/'.$id($archivo).'/cierre/informe',
        'projects.closure.lessons.show' => '/proyectos/'.$id($archivo).'/cierre/lecciones',
    ];

    return array_map(static fn (string $url): array => ['url' => $url, 'role' => in_array($url, [$targets['projects.stakeholders.create'], $targets['projects.stakeholders.edit']], true) ? 'manager' : 'superadmin'], $targets);
}

beforeEach(function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    $this->seed(DatabaseSeeder::class);
    $this->superadmin = User::query()->where('role', 'superadmin')->firstOrFail();
});

it('cubre todas las rutas GET de la aplicación o las excluye con motivo', function (): void {
    $names = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => in_array('GET', $route->methods(), true) && is_string($route->getName()) && ! str_starts_with($route->getName(), 'storage.') && ! str_starts_with($route->getName(), 'sanctum'))
        ->map(fn ($route): string => (string) $route->getName())
        ->unique()->sort()->values()->all();

    $covered = array_merge(array_keys(auditTargets()), array_keys(AUDIT_EXCLUDED_ROUTES));
    $missing = array_values(array_diff($names, $covered));

    expect($missing)->toBe([]);
});

it('no encuentra errores de accesibilidad verificables en ninguna pantalla de la aplicación', function (): void {
    $failures = [];
    $audited = 0;

    foreach (auditTargets() as $name => $target) {
        $guest = in_array($name, ['status.home', 'status.show', 'login', 'password.request', 'password.reset'], true);
        $actor = $target['role'] === 'manager' ? User::query()->where('email', 'gerente.a@pmbok.local')->firstOrFail() : $this->superadmin;
        $response = $guest ? $this->get($target['url']) : $this->actingAs($actor)->get($target['url']);

        if ($response->getStatusCode() !== 200) {
            $failures[] = $name.' respondió '.$response->getStatusCode().' en '.$target['url'];

            continue;
        }

        $audited++;
        foreach (HtmlAudit::check((string) $response->getContent()) as $violation) {
            $failures[] = $name.' ['.$violation['rule'].'] '.$violation['detail'];
        }
    }

    expect($failures)->toBe([])->and($audited)->toBeGreaterThanOrEqual(40);
});

it('audita también las pantallas del gerente asignado, la página 403 y la 404', function (): void {
    $manager = User::query()->where('email', 'gerente.a@pmbok.local')->firstOrFail();
    $project = Project::query()->where('code', 'DEMO-VERDE')->firstOrFail();
    $failures = [];

    foreach (['/panel', '/proyectos', '/proyectos/'.$project->getKey(), '/proyectos/'.$project->getKey().'/cmi', '/proyectos/'.$project->getKey().'/ejecucion', '/lecciones'] as $url) {
        $response = $this->actingAs($manager)->get($url);
        if ($response->getStatusCode() !== 200) {
            $failures[] = $url.' respondió '.$response->getStatusCode();

            continue;
        }
        foreach (HtmlAudit::check((string) $response->getContent()) as $violation) {
            $failures[] = $url.' ['.$violation['rule'].'] '.$violation['detail'];
        }
    }

    foreach (['/admin/usuarios' => 403, '/ruta-inexistente' => 404] as $url => $status) {
        $response = $this->actingAs($manager)->get($url);
        $response->assertStatus($status);
        foreach (HtmlAudit::check((string) $response->getContent()) as $violation) {
            $failures[] = $url.' ['.$violation['rule'].'] '.$violation['detail'];
        }
    }

    expect($failures)->toBe([]);
});

it('detecta las violaciones que busca', function (): void {
    $bad = '<html><head></head><body><h1>Uno</h1><h1>Dos</h1><form><input name="correo"><button></button></form>'
        .'<table><tr><th>Nombre</th></tr></table><img src="x.png"><a href="/x" onclick="x()"></a></body></html>';

    $rules = array_unique(array_column(HtmlAudit::check($bad), 'rule'));

    expect($rules)->toContain('lang', 'title', 'h1-unico', 'salto', 'etiqueta-campo', 'tabla-caption', 'tabla-th-scope', 'nombre-accesible', 'img-alt', 'sin-handlers');
});
