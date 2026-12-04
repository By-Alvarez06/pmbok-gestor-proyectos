<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskStatus;
use Database\Factories\ProjectTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Tarea de ejecución del tablero Kanban, opcionalmente vinculada a la línea base.
 *
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string|null $source_type
 * @property string|null $source_id
 * @property string|null $assignee_id
 * @property string $assignee_name
 * @property TaskStatus $status
 * @property int $progress
 * @property list<array{date: string, progress: int}> $progress_history
 * @property string $start_date
 * @property string $end_date
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property-read Project|null $project
 */
class ProjectTask extends Model
{
    /** @use HasFactory<ProjectTaskFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'project_tasks';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'name',
        'source_type',
        'source_id',
        'assignee_id',
        'assignee_name',
        'status',
        'progress',
        'progress_history',
        'start_date',
        'end_date',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'progress' => 'integer',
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
