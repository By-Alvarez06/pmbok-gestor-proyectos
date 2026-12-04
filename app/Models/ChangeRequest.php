<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeRequestType;
use Database\Factories\ChangeRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Solicitud de cambio sobre una sección de la línea base.
 *
 * @property string $id
 * @property string $project_id
 * @property ChangeRequestType $type
 * @property string $title
 * @property string $description
 * @property string $justification
 * @property array<string, mixed> $impact
 * @property list<array<string, mixed>> $changes
 * @property ChangeRequestStatus $status
 * @property array<string, mixed>|null $decision
 * @property string|null $submitted_at
 * @property string|null $created_by
 * @property-read Project|null $project
 */
class ChangeRequest extends Model
{
    /** @use HasFactory<ChangeRequestFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'change_requests';

    /** @var list<string> */
    protected $fillable = [
        'project_id', 'type', 'title', 'description', 'justification',
        'impact', 'changes', 'status', 'decision', 'submitted_at', 'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChangeRequestType::class,
            'status' => ChangeRequestStatus::class,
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
