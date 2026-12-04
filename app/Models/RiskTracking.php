<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RiskTrackingStatus;
use Database\Factories\RiskTrackingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Seguimiento de un riesgo del plan congelado o de un riesgo nuevo surgido durante el proyecto.
 *
 * @property string $id
 * @property string $project_id
 * @property string|null $risk_id
 * @property string $source
 * @property string $description
 * @property int|null $probability
 * @property int|null $impact
 * @property string|null $response
 * @property string|null $owner
 * @property RiskTrackingStatus $status
 * @property string|null $trigger
 * @property string|null $incident_id
 * @property string|null $change_request_id
 * @property list<array<string, mixed>> $history
 * @property string|null $created_by
 * @property-read Project|null $project
 */
class RiskTracking extends Model
{
    /** @use HasFactory<RiskTrackingFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'risk_trackings';

    /** @var list<string> */
    protected $fillable = [
        'project_id', 'risk_id', 'source', 'description', 'probability', 'impact', 'response', 'owner',
        'status', 'trigger', 'incident_id', 'change_request_id', 'history', 'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => RiskTrackingStatus::class];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
