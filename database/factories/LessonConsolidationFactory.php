<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LessonConsolidation;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonConsolidation>
 */
class LessonConsolidationFactory extends Factory
{
    protected $model = LessonConsolidation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'summary' => fake()->sentence(),
            'fingerprint' => hash('sha256', fake()->uuid()),
            'lessons_count' => 1,
            'confirmed_by' => null,
            'confirmed_by_name' => fake()->name(),
            'confirmed_at' => now('UTC')->toIso8601String(),
        ];
    }
}
