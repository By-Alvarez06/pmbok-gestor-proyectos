<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PMBOK-###')),
            'name' => fake()->sentence(3),
            'manager_id' => static fn (): string => (string) User::factory()->administrador()->create()->getKey(),
            'status' => 'activo',
            'summary' => fake()->paragraph(),
        ];
    }
}
