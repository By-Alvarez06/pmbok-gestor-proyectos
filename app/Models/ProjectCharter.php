<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CharterDecisionType;
use App\Enums\CharterStatus;
use Carbon\CarbonInterface;
use Database\Factories\ProjectCharterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Acta de constitución del proyecto (fase de Inicio, PMBOK 7).
 *
 * @property string $id
 * @property string $project_id
 * @property CharterStatus $status
 * @property int $version
 * @property string|null $objective
 * @property string|null $success_criteria
 * @property string|null $business_case
 * @property string|null $high_level_scope
 * @property string|null $milestones
 * @property string|null $high_level_risks
 * @property float|null $preliminary_budget
 * @property CarbonInterface|null $preliminary_start_date
 * @property CarbonInterface|null $preliminary_end_date
 * @property string|null $sponsor_name
 * @property string|null $sponsor_title
 * @property string|null $assumptions
 * @property string|null $constraints
 * @property CarbonInterface|null $approved_at
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property-read Project|null $project
 */
class ProjectCharter extends Model
{
    /** @use HasFactory<ProjectCharterFactory> */
    use HasFactory;

    /** Campos de contenido editables por el gerente, en el orden del formulario. */
    public const array CONTENT_FIELDS = [
        'objective',
        'success_criteria',
        'business_case',
        'high_level_scope',
        'milestones',
        'high_level_risks',
        'preliminary_budget',
        'preliminary_start_date',
        'preliminary_end_date',
        'sponsor_name',
        'sponsor_title',
        'assumptions',
        'constraints',
    ];

    /** Campos obligatorios para dejar el acta lista para aprobación (FR-002), con su etiqueta. */
    public const array REQUIRED_FIELDS = [
        'objective' => 'Objetivo del proyecto',
        'success_criteria' => 'Criterios de éxito',
        'business_case' => 'Justificación de negocio',
        'high_level_scope' => 'Alcance de alto nivel',
        'preliminary_budget' => 'Presupuesto preliminar',
        'preliminary_start_date' => 'Fecha de inicio preliminar',
        'preliminary_end_date' => 'Fecha de fin preliminar',
        'sponsor_name' => 'Nombre del sponsor',
        'sponsor_title' => 'Cargo del sponsor',
    ];

    protected $connection = 'mongodb';

    protected $table = 'project_charters';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'status',
        'version',
        ...self::CONTENT_FIELDS,
        'approved_at',
        'decisions',
        'created_by',
        'updated_by',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'borrador',
        'version' => 1,
        'decisions' => [],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CharterStatus::class,
            'version' => 'integer',
            'preliminary_budget' => 'float',
            'preliminary_start_date' => 'date',
            'preliminary_end_date' => 'date',
            'approved_at' => 'datetime',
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
     * Historial de decisiones del sponsor, del más antiguo al más reciente.
     *
     * @return list<array<string, mixed>>
     */
    public function decisionList(): array
    {
        $decisions = $this->getAttribute('decisions');

        return is_array($decisions) ? array_values(array_filter($decisions, 'is_array')) : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestDecision(?CharterDecisionType $type = null): ?array
    {
        $matches = array_filter(
            $this->decisionList(),
            static fn (array $decision): bool => $type === null || ($decision['type'] ?? null) === $type->value,
        );

        return $matches === [] ? null : end($matches);
    }
}
