<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InfluenceLevel;
use App\Models\Project;
use App\Models\Stakeholder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stakeholder>
 */
class StakeholderFactory extends Factory
{
    protected $model = Stakeholder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'name' => fake()->name(),
            'role' => 'Usuario clave',
            'organization' => null,
            'contact' => null,
            'power' => InfluenceLevel::Alto->value,
            'interest' => InfluenceLevel::Alto->value,
            'engagement_strategy' => 'Gestionar de cerca: involucrar activamente en las decisiones clave.',
            'notes' => null,
        ];
    }
}
