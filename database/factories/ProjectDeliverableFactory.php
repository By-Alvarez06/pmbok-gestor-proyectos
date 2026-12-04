<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DeliverableAcceptanceStatus;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectDeliverable>
 */
class ProjectDeliverableFactory extends Factory
{
    protected $model = ProjectDeliverable::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'scope_item_id' => (string) fake()->unique()->numerify('sc-####'),
            'code' => '1.1',
            'name' => fake()->sentence(2),
            'acceptance_criteria' => [],
            'status' => DeliverableAcceptanceStatus::EnTrabajo->value,
            'decisions' => [],
        ];
    }

    public function accepted(): static
    {
        return $this->state(function (): array {
            return ['status' => DeliverableAcceptanceStatus::Aceptado->value];
        });
    }
}
