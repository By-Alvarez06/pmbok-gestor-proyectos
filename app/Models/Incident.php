<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Incidente operativo de la ejecución con prioridad, responsable y resolución.
 *
 * @property string $id
 * @property string $project_id
 * @property string $title
 * @property string $description
 * @property IncidentPriority $priority
 * @property string $owner
 * @property string|null $task_id
 * @property IncidentStatus $status
 * @property string|null $resolution
 * @property string|null $resolved_at
 * @property string|null $resolved_by_name
 * @property list<array<string, mixed>> $history
 * @property string|null $created_by
 * @property-read Project|null $project
 */
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'incidents';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'title',
        'description',
        'priority',
        'owner',
        'task_id',
        'status',
        'resolution',
        'resolved_at',
        'resolved_by_name',
        'history',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => IncidentPriority::class,
            'status' => IncidentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
