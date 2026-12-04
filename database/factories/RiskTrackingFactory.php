<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RiskTrackingStatus;
use App\Models\Project;
use App\Models\RiskTracking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiskTracking>
 */
class RiskTrackingFactory extends Factory
{
    protected $model = RiskTracking::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'risk_id' => null,
            'source' => 'nuevo',
            'description' => fake()->sentence(),
            'probability' => 3,
            'impact' => 3,
            'response' => fake()->sentence(),
            'owner' => fake()->name(),
            'status' => RiskTrackingStatus::Identificado->value,
            'trigger' => null,
            'incident_id' => null,
            'change_request_id' => null,
            'history' => [],
            'created_by' => null,
        ];
    }
}
