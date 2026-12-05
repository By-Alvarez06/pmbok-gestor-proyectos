<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CharterDecisionType;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\RiskTracking;
use App\Models\SponsorSatisfaction;
use App\Models\TeamMovement;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkEntry;
use App\Services\ProjectCharterService;
use App\Services\StakeholderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración del portafolio (spec 012): 3 gerentes y 5 proyectos en distintas fases y estados de salud.
 * Las fechas son relativas a hoy para que los semáforos sean estables. Idempotente por correo y código de proyecto.
 */
class DemoPortfolioSeeder extends Seeder
{
    public const array MANAGERS = [
        ['gerente.a@pmbok.local', 'Ana Gerente'],
        ['gerente.b@pmbok.local', 'Bruno Gerente'],
        ['gerente.c@pmbok.local', 'Carla Gerente'],
    ];

    public const array PROJECTS = ['DEMO-VERDE', 'DEMO-AMBAR', 'DEMO-ROJO', 'DEMO-INICIO', 'DEMO-ARCHIVO'];

    private CarbonImmutable $today;

    public function __construct(
        private readonly ProjectCharterService $charters,
        private readonly StakeholderService $stakeholders,
    ) {
        $this->today = CarbonImmutable::now('UTC')->startOfDay();
    }

    public function run(): void
    {
        $managers = array_map(fn (array $data): User => $this->manager($data[0], $data[1]), self::MANAGERS);
        [$ana, $bruno, $carla] = $managers;

        $this->executionProject('DEMO-VERDE', 'Portal de solicitudes académicas', $ana, ProjectPhase::Ejecucion, progress: 70, cost: 20000.0, satisfaction: [4, 5], healthy: true);
        $this->executionProject('DEMO-AMBAR', 'Migración del sistema de biblioteca', $bruno, ProjectPhase::SeguimientoControl, progress: 60, cost: 19500.0, satisfaction: [3, 4]);
        $this->planningProject($carla);
        $this->initiationProject($ana);
        $this->archivedProject($bruno);
    }

    private function manager(string $email, string $name): User
    {
        $rawPassword = env('SEED_DEMO_PASSWORD', 'DemoGerente2026!');
        $password = is_string($rawPassword) && $rawPassword !== '' ? $rawPassword : 'DemoGerente2026!';

        return User::query()->where('email', $email)->first() ?? User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Administrador->value,
            'is_active' => true,
        ]);
    }

    private function date(int $offsetDays): string
    {
        return $this->today->addDays($offsetDays)->format('Y-m-d');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function create(string $code, string $name, User $manager, array $attributes, int $createdDaysAgo): ?Project
    {
        if (Project::query()->where('code', $code)->exists()) {
            return null;
        }

        $project = Project::query()->create($attributes + [
            'code' => $code,
            'name' => $name,
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo->value,
            'current_phase' => ProjectPhase::Inicio->value,
            'summary' => 'Proyecto de demostración: '.$name.'.',
            'deliverable_states' => [],
            'closed_phase_snapshots' => [],
        ]);

        $project->timestamps = false;
        $project->forceFill(['created_at' => $this->today->subDays($createdDaysAgo)])->save();

        return $project;
    }

    /**
     * @return array<string, mixed>
     */
    private function planSnapshot(): array
    {
        return ['planificacion' => ['artifacts' => [
            'baseline' => [
                'approach' => 'predictivo',
                'scope' => [
                    ['id' => 'sc1', 'code' => '1.1', 'name' => 'Módulo de solicitudes'],
                    ['id' => 'sc2', 'code' => '1.2', 'name' => 'Panel de seguimiento'],
                ],
                'schedule' => [
                    ['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => $this->date(-20), 'end_date' => $this->date(10), 'is_milestone' => false],
                    ['id' => 'm1', 'name' => 'Entrega del prototipo', 'start_date' => $this->date(-10), 'end_date' => $this->date(-10), 'is_milestone' => true],
                    ['id' => 'm2', 'name' => 'Cierre de pruebas', 'start_date' => $this->date(-4), 'end_date' => $this->date(-4), 'is_milestone' => true],
                ],
                'cost' => ['items' => [['id' => 'bu1', 'name' => 'Desarrollo y pruebas', 'amount' => 30000.0]], 'total' => 30000.0],
            ],
            'plan' => [
                'team' => [
                    ['id' => 't1', 'name' => 'Líder técnico', 'role' => 'Líder técnico', 'allocation' => 100, 'cost_rate' => 25.0],
                    ['id' => 't2', 'name' => 'Analista', 'role' => 'Analista funcional', 'allocation' => 100, 'cost_rate' => 20.0],
                    ['id' => 't3', 'name' => 'Desarrollador', 'role' => 'Desarrollador', 'allocation' => 100, 'cost_rate' => 18.0],
                    ['id' => 't4', 'name' => 'QA', 'role' => 'Aseguramiento de calidad', 'allocation' => 50, 'cost_rate' => 16.0],
                ],
                'risks' => [['id' => 'r1', 'description' => 'Retraso del proveedor de infraestructura', 'probability' => 4, 'impact' => 5, 'response' => 'Contratar respaldo', 'owner' => 'Líder técnico']],
                'quality' => [['id' => 'qu1', 'deliverable' => 'Módulo de solicitudes', 'criterion' => 'Sin defectos críticos', 'acceptance_criteria' => 'Pruebas de aceptación firmadas']],
            ],
        ]]];
    }

    /**
     * @param  array{0: int, 1: int}  $satisfaction
     */
    private function executionProject(string $code, string $name, User $manager, ProjectPhase $phase, int $progress, float $cost, array $satisfaction, bool $healthy = false): void
    {
        $project = $this->create($code, $name, $manager, [
            'current_phase' => $phase->value,
            'planned_start_date' => $this->date(-20),
            'planned_end_date' => $this->date(10),
            'planned_budget' => 30000,
            'closed_phase_snapshots' => $this->planSnapshot(),
        ], 25);
        if (! $project instanceof Project) {
            return;
        }

        $this->completePhaseDeliverables($project);
        $id = (string) $project->getKey();
        $task = ProjectTask::query()->create([
            'project_id' => $id, 'name' => 'Construir el módulo principal', 'source_type' => 'activity', 'source_id' => 'a1',
            'assignee_id' => null, 'assignee_name' => 'Desarrollador', 'status' => 'en_curso', 'progress' => $progress,
            'progress_history' => [], 'start_date' => $this->date(-20), 'end_date' => $this->date(10),
        ]);
        $this->milestoneTask($id, 'Cierre de pruebas', 'm2', -4, $healthy);
        ProjectTask::query()->create([
            'project_id' => $id, 'name' => 'Entrega del prototipo', 'source_type' => 'activity', 'source_id' => 'm1',
            'assignee_id' => null, 'assignee_name' => 'Analista', 'status' => 'hecha', 'progress' => 100,
            'progress_history' => [], 'start_date' => $this->date(-10), 'end_date' => $this->date(-10),
        ]);

        foreach ([[-15, $cost * 0.5], [-5, $cost * 0.5]] as [$offset, $amount]) {
            WorkEntry::query()->create([
                'project_id' => $id, 'task_id' => (string) $task->getKey(), 'date' => $this->date($offset), 'hours' => 40.0,
                'cost' => round($amount, 2), 'member_name' => 'Desarrollador', 'note' => null,
            ]);
        }

        ProjectDeliverable::query()->create(['project_id' => $id, 'scope_item_id' => 'sc1', 'code' => '1.1', 'name' => 'Módulo de solicitudes', 'acceptance_criteria' => [], 'status' => 'aceptado', 'decisions' => []]);
        ProjectDeliverable::query()->create(['project_id' => $id, 'scope_item_id' => 'sc2', 'code' => '1.2', 'name' => 'Panel de seguimiento', 'acceptance_criteria' => [], 'status' => $healthy ? 'aceptado' : 'en_trabajo', 'decisions' => []]);
        Incident::query()->create(['project_id' => $id, 'title' => 'Entorno de pruebas inestable', 'description' => 'El servidor de pruebas se reinicia cada día.', 'priority' => 'media', 'owner' => 'Líder técnico', 'task_id' => null, 'status' => 'abierto', 'resolution' => null, 'resolved_at' => null, 'resolved_by_name' => null, 'history' => []]);
        LessonLearned::query()->create(['project_id' => $id, 'title' => 'Validar requisitos con prototipos', 'description' => 'Los prototipos tempranos redujeron cambios.', 'category' => 'funciono', 'domain' => null, 'shared' => true, 'created_by' => (string) $manager->getKey(), 'created_by_name' => $manager->name]);
        LessonLearned::query()->create(['project_id' => $id, 'title' => 'Reservar el entorno de pruebas', 'description' => 'Sin entorno propio se perdieron días de trabajo.', 'category' => 'recomendacion', 'domain' => null, 'shared' => false, 'created_by' => (string) $manager->getKey(), 'created_by_name' => $manager->name]);

        ChangeRequest::query()->create(['project_id' => $id, 'type' => 'alcance', 'title' => 'Añadir reporte mensual', 'description' => 'El sponsor pide un reporte adicional.', 'justification' => 'Necesidad de la dirección', 'impact' => ['scope' => 'Aumenta', 'schedule' => 'Sin impacto', 'cost' => 'Aumenta'], 'changes' => [], 'status' => 'aprobada', 'decision' => null, 'submitted_at' => $this->today->subDays(8), 'created_by' => (string) $manager->getKey()]);
        $extraApproved = $healthy ? 2 : 0;
        for ($i = 1; $i <= $extraApproved; $i++) {
            ChangeRequest::query()->create(['project_id' => $id, 'type' => 'costo', 'title' => 'Ajuste menor '.$i, 'description' => 'Ajuste acordado con el sponsor.', 'justification' => 'Mejora de calidad', 'impact' => ['scope' => 'Sin impacto', 'schedule' => 'Sin impacto', 'cost' => 'Sin impacto'], 'changes' => [], 'status' => 'aprobada', 'decision' => null, 'submitted_at' => $this->today->subDays(7), 'created_by' => (string) $manager->getKey()]);
        }
        ChangeRequest::query()->create(['project_id' => $id, 'type' => 'cronograma', 'title' => 'Adelantar el piloto', 'description' => 'Reducir un mes el piloto.', 'justification' => 'Evento institucional', 'impact' => ['scope' => 'Sin impacto', 'schedule' => 'Reduce', 'cost' => 'Aumenta'], 'changes' => [], 'status' => 'rechazada', 'decision' => null, 'submitted_at' => $this->today->subDays(6), 'created_by' => (string) $manager->getKey()]);
        RiskTracking::query()->create(['project_id' => $id, 'risk_id' => 'r1', 'source' => 'plan', 'description' => 'Retraso del proveedor de infraestructura', 'probability' => 4, 'impact' => 5, 'response' => 'Contratar respaldo', 'owner' => 'Líder técnico', 'status' => 'vigilado', 'trigger' => null, 'incident_id' => null, 'change_request_id' => null, 'history' => [], 'created_by' => (string) $manager->getKey()]);

        // Mediciones históricas coherentes entre sí: SPI = EV/PV y CPI = EV/AC valen $ratio.
        foreach ([[-12, 0.82], [-6, 0.9]] as [$offset, $ratio]) {
            $bac = 30000.0;
            $pv = 15000.0;
            $ev = round($pv * $ratio, 2);
            $ac = round($ev / $ratio, 2);
            $eac = round($bac / $ratio, 2);
            PerformanceMeasurement::query()->create([
                'project_id' => $id, 'cutoff_date' => $this->date($offset), 'baseline_version' => 1, 'bac' => $bac,
                'pv' => $pv, 'ev' => $ev, 'ac' => $ac, 'cv' => round($ev - $ac, 2), 'sv' => round($ev - $pv, 2),
                'cpi' => round($ratio, 4), 'spi' => round($ratio, 4), 'eac' => $eac, 'etc' => round($eac - $ac, 2), 'vac' => round($bac - $eac, 2),
                'cpi_status' => 'ambar', 'spi_status' => 'ambar', 'created_by' => (string) $manager->getKey(),
            ]);
        }

        SponsorSatisfaction::query()->create(['project_id' => $id, 'date' => $this->date(-14), 'score' => $satisfaction[0], 'comment' => 'Primera revisión', 'created_by' => (string) $manager->getKey()]);
        SponsorSatisfaction::query()->create(['project_id' => $id, 'date' => $this->date(-3), 'score' => $satisfaction[1], 'comment' => 'Segunda revisión', 'created_by' => (string) $manager->getKey()]);
        TrainingSession::query()->create(['project_id' => $id, 'date' => $this->date(-18), 'description' => 'Taller de pruebas automatizadas', 'hours' => 8.0, 'created_by' => (string) $manager->getKey()]);
        TeamMovement::query()->create(['project_id' => $id, 'date' => $this->date(-9), 'type' => $healthy ? 'alta' : 'baja', 'person' => 'Desarrollador junior', 'created_by' => (string) $manager->getKey()]);
    }

    private function milestoneTask(string $projectId, string $name, string $activityId, int $offset, bool $done): void
    {
        ProjectTask::query()->create([
            'project_id' => $projectId, 'name' => $name, 'source_type' => 'activity', 'source_id' => $activityId,
            'assignee_id' => null, 'assignee_name' => 'QA', 'status' => $done ? 'hecha' : 'en_curso', 'progress' => $done ? 100 : 50,
            'progress_history' => [], 'start_date' => $this->date($offset), 'end_date' => $this->date($offset),
        ]);
    }

    private function completePhaseDeliverables(Project $project): void
    {
        $states = [];
        $templates = PhaseDeliverableTemplate::query()->where('phase', $project->current_phase->value)->where('is_active', true)->where('is_required', true)->get();
        foreach ($templates as $template) {
            $states[(string) $template->getKey()] = [
                'completed' => true, 'evidence_note' => 'Completado en la demostración.', 'completed_at' => $this->today->toIso8601String(),
                'completed_by' => null, 'completed_by_name' => 'Demostración',
            ];
        }
        $project->update(['deliverable_states' => $states]);
    }

    private function planningProject(User $manager): void
    {
        $this->create('DEMO-ROJO', 'Plataforma de becas', $manager, [
            'current_phase' => ProjectPhase::Planificacion->value,
            'planned_start_date' => $this->date(-70),
            'planned_end_date' => $this->date(120),
            'planned_budget' => 45000,
        ], 70);
    }

    private function initiationProject(User $manager): void
    {
        $project = $this->create('DEMO-INICIO', 'Sistema de gestión de laboratorios', $manager, [], 4);
        if (! $project instanceof Project) {
            return;
        }

        $superadmin = User::query()->where('role', UserRole::Superadmin->value)->where('is_active', true)->first();
        $charter = $this->charters->save($manager, $project, [
            'objective' => 'Reservar y controlar el uso de los laboratorios de la facultad.',
            'success_criteria' => 'Cero conflictos de reserva en el primer semestre.',
            'business_case' => 'Hoy las reservas se hacen por correo y generan duplicados.',
            'high_level_scope' => 'Reservas, inventario básico y reportes; excluye compras.',
            'milestones' => "Prototipo: febrero 2027\nPiloto: abril 2027",
            'preliminary_budget' => 18000,
            'preliminary_start_date' => $this->date(5),
            'preliminary_end_date' => $this->date(150),
            'sponsor_name' => 'Marcos Peña',
            'sponsor_title' => 'Decano de la facultad',
        ], null);
        $this->stakeholders->create($manager, $project, ['name' => 'Marcos Peña', 'role' => 'Sponsor', 'power' => 'alto', 'interest' => 'alto']);
        $this->stakeholders->create($manager, $project, ['name' => 'Técnicos de laboratorio', 'role' => 'Usuarios clave', 'power' => 'bajo', 'interest' => 'alto']);

        if ($superadmin instanceof User) {
            $this->charters->decide($superadmin, $project, CharterDecisionType::Aprobada, $charter->version, 'Marcos Peña', $this->today, 'Aprobada en el comité de demostración.');
        }
    }

    private function archivedProject(User $manager): void
    {
        $project = $this->create('DEMO-ARCHIVO', 'Intranet de la facultad', $manager, [
            'status' => ProjectStatus::Archivado->value,
            'current_phase' => ProjectPhase::Cierre->value,
            'planned_budget' => 12000,
            'closed_at' => $this->today->subDays(10),
            'closed_phase_snapshots' => $this->planSnapshot(),
        ], 200);
        if (! $project instanceof Project) {
            return;
        }

        LessonLearned::query()->create(['project_id' => (string) $project->getKey(), 'title' => 'Congelar el alcance antes de diseñar', 'description' => 'Evitó retrabajo en la maquetación.', 'category' => 'funciono', 'domain' => null, 'shared' => true, 'created_by' => (string) $manager->getKey(), 'created_by_name' => $manager->name]);
    }
}
