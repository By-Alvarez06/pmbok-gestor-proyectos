<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PMBOK-###')),
            'name' => fake()->sentence(3),
            'manager_id' => static fn (): string => (string) User::factory()->administrador()->create()->getKey(),
            'status' => ProjectStatus::Activo->value,
            'current_phase' => ProjectPhase::Inicio->value,
            'summary' => fake()->paragraph(),
            'planned_start_date' => null,
            'planned_budget' => null,
            'deliverable_states' => [],
            'closed_phase_snapshots' => [],
            'closed_at' => null,
        ];
    }

    public function inPhase(ProjectPhase $phase): static
    {
        return $this->state(function () use ($phase): array {
            return [
                'current_phase' => $phase->value,
            ];
        });
    }

    public function archived(): static
    {
        return $this->state(function (): array {
            return [
                'status' => ProjectStatus::Archivado->value,
                'current_phase' => ProjectPhase::Cierre->value,
                'closed_at' => now('UTC'),
            ];
        });
    }
}
