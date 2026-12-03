<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CharterDecisionType;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\InitiationDeliverableSync;
use App\Services\ProjectCharterService;
use App\Services\StakeholderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de la fase de Inicio (solo entorno local). Idempotente por correo y código.
 */
class InitiationDemoSeeder extends Seeder
{
    private const array CHARTER = [
        'objective' => 'Digitalizar la gestión de solicitudes académicas de la facultad.',
        'success_criteria' => 'Reducir a la mitad el tiempo de respuesta en seis meses.',
        'business_case' => 'El proceso manual genera retrasos y reclamos de estudiantes.',
        'high_level_scope' => 'Portal web, flujo de aprobación y reportes; excluye integración con el ERP.',
        'milestones' => "Prototipo: marzo 2027\nPiloto: mayo 2027",
        'preliminary_budget' => 25000,
        'preliminary_start_date' => '2027-01-11',
        'preliminary_end_date' => '2027-07-30',
        'sponsor_name' => 'María Torres',
        'sponsor_title' => 'Directora académica',
    ];

    public function __construct(
        private readonly ProjectCharterService $charters,
        private readonly StakeholderService $stakeholders,
        private readonly InitiationDeliverableSync $deliverableSync,
    ) {}

    public function run(): void
    {
        $rawPassword = env('SEED_DEMO_PASSWORD', 'DemoGerente2026!');
        $password = is_string($rawPassword) && $rawPassword !== '' ? $rawPassword : 'DemoGerente2026!';

        $managerA = $this->manager('gerente.a@pmbok.local', 'Gerente Demo A', $password);
        $this->manager('gerente.b@pmbok.local', 'Gerente Demo B', $password);
        $superadmin = User::query()->where('role', UserRole::Superadmin->value)->where('is_active', true)->first();

        $this->project('DEMO-INI-1', 'Inicio sin acta', $managerA, function (): void {});

        $this->project('DEMO-INI-2', 'Inicio con acta lista', $managerA, function (Project $project) use ($managerA): void {
            $this->charters->save($managerA, $project, self::CHARTER, null);
            $this->stakeholders->create($managerA, $project, ['name' => 'María Torres', 'role' => 'Sponsor', 'power' => 'alto', 'interest' => 'alto']);
        });

        $this->project('DEMO-INI-3', 'Inicio con acta aprobada', $managerA, function (Project $project) use ($managerA, $superadmin): void {
            $charter = $this->charters->save($managerA, $project, self::CHARTER, null);
            $this->stakeholders->create($managerA, $project, ['name' => 'María Torres', 'role' => 'Sponsor', 'power' => 'alto', 'interest' => 'alto']);
            $this->stakeholders->create($managerA, $project, ['name' => 'Secretaría académica', 'role' => 'Usuaria clave', 'power' => 'bajo', 'interest' => 'alto']);

            if ($superadmin instanceof User) {
                $this->charters->decide($superadmin, $project, CharterDecisionType::Aprobada, $charter->version, 'María Torres', CarbonImmutable::now('UTC'), 'Aprobada en comité de demostración.');
            }
        });
    }

    private function manager(string $email, string $name, string $password): User
    {
        return User::query()->where('email', $email)->first() ?? User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Administrador->value,
            'is_active' => true,
        ]);
    }

    /**
     * @param  callable(Project): void  $populate
     */
    private function project(string $code, string $name, User $manager, callable $populate): void
    {
        if (Project::query()->where('code', $code)->exists()) {
            return;
        }

        $project = Project::query()->create([
            'code' => $code,
            'name' => $name,
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo->value,
            'current_phase' => ProjectPhase::Inicio->value,
            'summary' => 'Proyecto de demostración de la fase de Inicio.',
            'deliverable_states' => [],
            'closed_phase_snapshots' => [],
        ]);

        $populate($project);
        $this->deliverableSync->recalculate($project->refresh(), $manager, 'semilla_demo');
    }
}
