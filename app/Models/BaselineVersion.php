<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BaselineVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Versión (≥ 2) de la línea base, creada al aprobarse una solicitud de cambio. Nunca se modifica.
 *
 * @property string $id
 * @property string $project_id
 * @property int $number
 * @property string|null $approach
 * @property string|null $approach_rationale
 * @property list<array<string, mixed>> $scope
 * @property list<array<string, mixed>> $schedule
 * @property array<string, mixed> $cost
 * @property string|null $change_request_id
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property-read Project|null $project
 */
class BaselineVersion extends Model
{
    /** @use HasFactory<BaselineVersionFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'baseline_versions';

    /** @var list<string> */
    protected $fillable = [
        'project_id', 'number', 'approach', 'approach_rationale',
        'scope', 'schedule', 'cost', 'change_request_id', 'created_by',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
