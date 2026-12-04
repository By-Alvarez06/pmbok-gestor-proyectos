<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LessonCategory;
use App\Models\LessonLearned;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonLearned>
 */
class LessonLearnedFactory extends Factory
{
    protected $model = LessonLearned::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'category' => LessonCategory::Recomendacion->value,
            'domain' => null,
            'shared' => false,
            'created_by' => null,
            'created_by_name' => fake()->name(),
        ];
    }
}
