<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeRequestType;
use App\Models\ChangeRequest;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChangeRequest>
 */
class ChangeRequestFactory extends Factory
{
    protected $model = ChangeRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'type' => ChangeRequestType::Costo->value,
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'justification' => fake()->sentence(),
            'impact' => ['scope' => 'Sin impacto', 'schedule' => 'Sin impacto', 'cost' => 'Aumenta el costo'],
            'changes' => [],
            'status' => ChangeRequestStatus::Borrador->value,
            'decision' => null,
            'submitted_at' => null,
            'created_by' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(function (): array {
            return ['status' => ChangeRequestStatus::Pendiente->value, 'submitted_at' => now('UTC')->toIso8601String()];
        });
    }
}
