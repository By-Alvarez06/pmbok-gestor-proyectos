<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectTask>
 */
class ProjectTaskFactory extends Factory
{
    protected $model = ProjectTask::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'name' => fake()->sentence(3),
            'source_type' => null,
            'source_id' => null,
            'assignee_id' => null,
            'assignee_name' => fake()->name(),
            'status' => TaskStatus::PorHacer->value,
            'progress' => 0,
            'progress_history' => [],
            'start_date' => '2027-03-01',
            'end_date' => '2027-03-10',
        ];
    }
}
