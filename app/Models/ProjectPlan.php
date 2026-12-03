<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DevelopmentApproach;
use App\Enums\PlanSection;
use Database\Factories\ProjectPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Plan del proyecto (fase de Planificación): enfoque y listas embebidas.
 *
 * @property string $id
 * @property string $project_id
 * @property int $version
 * @property DevelopmentApproach|null $approach
 * @property string|null $approach_rationale
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property-read Project|null $project
 */
class ProjectPlan extends Model
{
    /** @use HasFactory<ProjectPlanFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'project_plans';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'version',
        'approach',
        'approach_rationale',
        'scope',
        'schedule',
        'budget',
        'team',
        'raci',
        'risks',
        'communications',
        'quality',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'approach' => DevelopmentApproach::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function items(PlanSection $section): array
    {
        $items = $this->getAttribute($section->key());

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    /**
     * @return array<string, string> id => "Nombre (rol)"
     */
    public function teamOptions(): array
    {
        $options = [];
        foreach ($this->items(PlanSection::Equipo) as $member) {
            $options[(string) $member['id']] = $member['name'].' ('.$member['role'].')';
        }

        return $options;
    }

    /**
     * @return array<string, string> id => nombre de la actividad
     */
    public function activityOptions(): array
    {
        $options = [];
        foreach ($this->items(PlanSection::Cronograma) as $activity) {
            $options[(string) $activity['id']] = (string) $activity['name'];
        }

        return $options;
    }

    public function budgetTotal(): float
    {
        return round(array_sum(array_map(static fn (array $item): float => (float) ($item['amount'] ?? 0), $this->items(PlanSection::Presupuesto))), 2);
    }

    /**
     * Cumplimiento de los entregables gestionados de Planificación, por código de plantilla (FR-011).
     *
     * @return array<string, array{done: bool, note: string}>
     */
    public function completeness(): array
    {
        $count = fn (PlanSection $section): int => count($this->items($section));
        $rationale = is_string($this->approach_rationale) && trim($this->approach_rationale) !== '';
        $approach = $this->getAttribute('approach');
        $approachLabel = $approach instanceof DevelopmentApproach ? $approach->label() : null;
        $approachDone = $approachLabel !== null && $rationale;

        return [
            'pla-enfoque-desarrollo' => [
                'done' => $approachDone,
                'note' => $approachDone ? 'Enfoque '.$approachLabel.' definido y justificado.' : 'Falta elegir el enfoque y su justificación.',
            ],
            'pla-alcance-edt-backlog' => [
                'done' => $count(PlanSection::Alcance) >= 1,
                'note' => 'Elementos de alcance registrados: '.$count(PlanSection::Alcance).'.',
            ],
            'pla-cronograma-presupuesto' => [
                'done' => $count(PlanSection::Cronograma) >= 1 && $count(PlanSection::Presupuesto) >= 1,
                'note' => 'Actividades: '.$count(PlanSection::Cronograma).' · Partidas: '.$count(PlanSection::Presupuesto).'.',
            ],
            'pla-raci-riesgos-comunicaciones' => [
                'done' => $count(PlanSection::Raci) >= 1 && $count(PlanSection::Riesgos) >= 1 && $count(PlanSection::Comunicaciones) >= 1,
                'note' => 'RACI: '.$count(PlanSection::Raci).' · Riesgos: '.$count(PlanSection::Riesgos).' · Comunicaciones: '.$count(PlanSection::Comunicaciones).'.',
            ],
            'pla-criterios-calidad' => [
                'done' => $count(PlanSection::Calidad) >= 1,
                'note' => 'Criterios de calidad registrados: '.$count(PlanSection::Calidad).'.',
            ],
        ];
    }
}
