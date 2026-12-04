<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PerformanceMeasurement;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceMeasurement>
 */
class PerformanceMeasurementFactory extends Factory
{
    protected $model = PerformanceMeasurement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'cutoff_date' => '2026-11-30',
            'baseline_version' => 1,
            'bac' => 10000.0, 'pv' => 5000.0, 'ev' => 4000.0, 'ac' => 4500.0,
            'cv' => -500.0, 'sv' => -1000.0, 'cpi' => 0.8889, 'spi' => 0.8,
            'eac' => 11250.0, 'etc' => 6750.0, 'vac' => -1250.0,
            'cpi_status' => 'ambar', 'spi_status' => 'rojo',
            'created_by' => null,
        ];
    }
}
