<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro de solicitud, aprobación, rechazo o retroceso de fase.
 * Es inmutable una vez resuelto (aprobada o rechazada).
 *
 * @property string $id
 * @property string $project_id
 * @property PhaseTransitionType $transition_type
 * @property ProjectPhase $from_phase
 * @property ProjectPhase|null $to_phase
 * @property PhaseTransitionStatus $status
 * @property string $requested_by
 * @property string $requested_by_name
 * @property string $request_comment
 * @property CarbonInterface $requested_at
 * @property string|null $reviewed_by
 * @property string|null $reviewed_by_name
 * @property string|null $decision_comment
 * @property CarbonInterface|null $decided_at
 * @property-read Project|null $project
 */
class PhaseTransition extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'phase_transitions';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'transition_type',
        'from_phase',
        'to_phase',
        'status',
        'requested_by',
        'requested_by_name',
        'request_comment',
        'requested_at',
        'reviewed_by',
        'reviewed_by_name',
        'decision_comment',
        'decided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transition_type' => PhaseTransitionType::class,
            'from_phase' => ProjectPhase::class,
            'to_phase' => ProjectPhase::class,
            'status' => PhaseTransitionStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }

    protected static function booted(): void
    {
        static::updating(static function (self $transition): void {
            $originalStatus = $transition->getRawOriginal('status');
            $statusValue = $originalStatus instanceof PhaseTransitionStatus
                ? $originalStatus->value
                : $originalStatus;

            if ($statusValue !== PhaseTransitionStatus::Pendiente->value) {
                throw new LogicException('Las transiciones de fase resueltas son inmutables.');
            }
        });

        static::deleting(static function (): void {
            throw new LogicException('Los registros históricos de transiciones de fase no pueden eliminarse.');
        });
    }
}
