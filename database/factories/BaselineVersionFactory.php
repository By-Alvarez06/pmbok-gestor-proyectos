<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BaselineVersion;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BaselineVersion>
 */
class BaselineVersionFactory extends Factory
{
    protected $model = BaselineVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'number' => 2,
            'approach' => 'hibrido',
            'approach_rationale' => null,
            'scope' => [],
            'schedule' => [],
            'cost' => ['items' => [], 'total' => 0.0],
            'change_request_id' => null,
            'created_by' => null,
        ];
    }
}
