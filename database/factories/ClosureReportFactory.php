<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ClosureReport;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClosureReport>
 */
class ClosureReportFactory extends Factory
{
    protected $model = ClosureReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'generation' => 1,
            'generated_at' => now('UTC')->toIso8601String(),
            'generated_by' => null,
            'generated_by_name' => fake()->name(),
            'baseline_version' => 1,
            'scope' => ['planned' => 0, 'delivered' => 0, 'items' => [], 'removed' => []],
            'schedule' => null,
            'cost' => null,
            'quality' => [],
            'versions' => [],
        ];
    }
}
