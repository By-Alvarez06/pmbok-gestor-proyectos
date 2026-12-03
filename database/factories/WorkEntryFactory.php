<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use App\Models\WorkEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkEntry>
 */
class WorkEntryFactory extends Factory
{
    protected $model = WorkEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'task_id' => 'task-1',
            'date' => '2027-03-02',
            'hours' => 4.0,
            'cost' => 100.0,
            'member_name' => fake()->name(),
            'note' => null,
        ];
    }
}
