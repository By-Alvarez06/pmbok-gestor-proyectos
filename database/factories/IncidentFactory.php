<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'priority' => IncidentPriority::Media->value,
            'owner' => fake()->name(),
            'task_id' => null,
            'status' => IncidentStatus::Abierto->value,
            'resolution' => null,
            'resolved_at' => null,
            'resolved_by_name' => null,
            'history' => [],
        ];
    }

    public function critical(): static
    {
        return $this->state(function (): array {
            return ['priority' => IncidentPriority::Critica->value];
        });
    }
}
