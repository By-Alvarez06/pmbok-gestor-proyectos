<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use Carbon\CarbonInterface;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Proyecto gestionado bajo el ciclo de vida secuencial del PMBOK 7.ª edición.
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string $manager_id
 * @property ProjectStatus $status
 * @property ProjectPhase $current_phase
 * @property string|null $summary
 * @property CarbonInterface|null $planned_start_date
 * @property CarbonInterface|null $planned_end_date
 * @property float|null $planned_budget
 * @property array<string, array<string, mixed>> $deliverable_states
 * @property array<string, array<string, mixed>> $closed_phase_snapshots
 * @property CarbonInterface|null $closed_at
 * @property-read User|null $manager
 * @property-read ProjectCharter|null $charter
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'projects';

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'manager_id',
        'status',
        'current_phase',
        'summary',
        'planned_start_date',
        'planned_end_date',
        'planned_budget',
        'deliverable_states',
        'closed_phase_snapshots',
        'closed_at',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => ProjectStatus::Activo->value,
        'current_phase' => ProjectPhase::Inicio->value,
        'deliverable_states' => [],
        'closed_phase_snapshots' => [],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'current_phase' => ProjectPhase::class,
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'planned_budget' => 'float',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id', '_id');
    }

    /**
     * @return HasMany<PhaseTransition, $this>
     */
    public function phaseTransitions(): HasMany
    {
        return $this->hasMany(PhaseTransition::class, 'project_id', '_id');
    }

    /**
     * @return HasOne<ProjectCharter, $this>
     */
    public function charter(): HasOne
    {
        return $this->hasOne(ProjectCharter::class, 'project_id', '_id');
    }

    /**
     * @return HasMany<Stakeholder, $this>
     */
    public function stakeholders(): HasMany
    {
        return $this->hasMany(Stakeholder::class, 'project_id', '_id');
    }

    /**
     * Restringe el listado de proyectos al gerente asignado salvo para Superadmin en lectura.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperadmin()) {
            return;
        }

        $query->where('manager_id', (string) $user->getKey());
    }

    public function isActive(): bool
    {
        return $this->status === ProjectStatus::Activo;
    }

    public function isArchived(): bool
    {
        return $this->status === ProjectStatus::Archivado;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function deliverableStates(): array
    {
        $states = $this->getAttribute('deliverable_states');

        return is_array($states) ? $states : [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function closedPhaseSnapshots(): array
    {
        $snapshots = $this->getAttribute('closed_phase_snapshots');

        return is_array($snapshots) ? $snapshots : [];
    }
}
