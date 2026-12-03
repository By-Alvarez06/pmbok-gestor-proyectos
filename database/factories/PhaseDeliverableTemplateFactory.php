<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PhaseDeliverableTemplate>
 */
class PhaseDeliverableTemplateFactory extends Factory
{
    protected $model = PhaseDeliverableTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtolower(fake()->unique()->bothify('entregable-###-??')),
            'phase' => ProjectPhase::Inicio->value,
            'name' => fake()->sentence(4),
            'description' => fake()->sentence(8),
            'performance_domains' => [PerformanceDomain::Interesados->value],
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
