<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WorkEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Horas y costo real de una persona en una fecha sobre una tarea.
 *
 * @property string $id
 * @property string $project_id
 * @property string $task_id
 * @property string $date
 * @property float $hours
 * @property float $cost
 * @property string $member_name
 * @property string|null $note
 * @property string|null $created_by
 * @property-read Project|null $project
 */
class WorkEntry extends Model
{
    /** @use HasFactory<WorkEntryFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'work_entries';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'task_id',
        'date',
        'hours',
        'cost',
        'member_name',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours' => 'float',
            'cost' => 'float',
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
