<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CharterStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectCharter>
 */
class ProjectCharterFactory extends Factory
{
    protected $model = ProjectCharter::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => static fn (): string => (string) Project::factory()->create()->getKey(),
            'status' => CharterStatus::Borrador->value,
            'version' => 1,
            'objective' => 'Objetivo de prueba',
            'decisions' => [],
        ];
    }

    public function ready(): static
    {
        return $this->state(function (): array {
            return [
                ...self::completeContent(),
                'status' => CharterStatus::ListaParaAprobacion->value,
            ];
        });
    }

    public function approved(): static
    {
        return $this->state(function (): array {
            return [
                ...self::completeContent(),
                'status' => CharterStatus::Aprobada->value,
                'approved_at' => now('UTC'),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function completeContent(): array
    {
        return [
            'objective' => 'Digitalizar la gestión de solicitudes académicas.',
            'success_criteria' => 'Reducir a la mitad el tiempo de respuesta en seis meses.',
            'business_case' => 'El proceso manual genera retrasos y reclamos.',
            'high_level_scope' => 'Portal web, flujo de aprobación y reportes.',
            'preliminary_budget' => 25000.0,
            'preliminary_start_date' => '2027-01-11',
            'preliminary_end_date' => '2027-07-30',
            'sponsor_name' => 'María Torres',
            'sponsor_title' => 'Directora académica',
        ];
    }
}
