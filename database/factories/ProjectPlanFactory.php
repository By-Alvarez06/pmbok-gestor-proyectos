<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DevelopmentApproach;
use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectPlan>
 */
class ProjectPlanFactory extends Factory
{
    protected $model = ProjectPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'version' => 1,
            'approach' => null,
            'approach_rationale' => null,
            'scope' => [],
            'schedule' => [],
            'budget' => [],
            'team' => [],
            'raci' => [],
            'risks' => [],
            'communications' => [],
            'quality' => [],
        ];
    }

    /** Plan con al menos un elemento en cada sección. */
    public function complete(): static
    {
        return $this->state(function (): array {
            return [
                'approach' => DevelopmentApproach::Hibrido->value,
                'approach_rationale' => 'Alcance estable con módulos inciertos.',
                'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'description' => null, 'priority' => 'alta']],
                'schedule' => [
                    ['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05', 'is_milestone' => false, 'depends_on' => []],
                    ['id' => 'ac2', 'name' => 'Diseño aprobado', 'start_date' => '2027-02-05', 'end_date' => '2027-02-05', 'is_milestone' => true, 'depends_on' => ['ac1']],
                ],
                'budget' => [['id' => 'bu1', 'name' => 'Desarrollo', 'category' => 'personal', 'amount' => 12000.0]],
                'team' => [['id' => 'tm1', 'name' => 'Ana Ruiz', 'role' => 'Desarrolladora'], ['id' => 'tm2', 'name' => 'Luis Paz', 'role' => 'Líder técnico']],
                'raci' => [['id' => 'ra1', 'activity' => 'Diseño', 'responsible' => 'tm1', 'accountable' => 'tm2', 'consulted' => [], 'informed' => []]],
                'risks' => [['id' => 'ri1', 'description' => 'Retraso del proveedor', 'probability' => 4, 'impact' => 5, 'severity' => 20, 'response' => 'Contratar alterno', 'owner' => 'Luis Paz']],
                'communications' => [['id' => 'co1', 'audience' => 'Sponsor', 'information' => 'Avance', 'frequency' => 'quincenal', 'channel' => 'Correo', 'owner' => 'Ana Ruiz']],
                'quality' => [['id' => 'qu1', 'deliverable' => 'Portal web', 'criterion' => 'Sin defectos críticos', 'acceptance_criteria' => 'Aceptación del cliente']],
            ];
        });
    }
}
