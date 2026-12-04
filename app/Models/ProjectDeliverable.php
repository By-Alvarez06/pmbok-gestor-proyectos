<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliverableAcceptanceStatus;
use Database\Factories\ProjectDeliverableFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregable del proyecto (elemento de alcance de la línea base) con su ciclo de aceptación del cliente.
 *
 * @property string $id
 * @property string $project_id
 * @property string $scope_item_id
 * @property string|null $code
 * @property string $name
 * @property list<array<string, mixed>> $acceptance_criteria
 * @property DeliverableAcceptanceStatus $status
 * @property list<array<string, mixed>> $decisions
 * @property-read Project|null $project
 */
class ProjectDeliverable extends Model
{
    /** @use HasFactory<ProjectDeliverableFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'project_deliverables';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'scope_item_id',
        'code',
        'name',
        'acceptance_criteria',
        'status',
        'decisions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliverableAcceptanceStatus::class,
        ];
    }

    /**
     * Última decisión registrada (presentado, aceptado, rechazado o reabierto).
     *
     * @return array<string, mixed>|null
     */
    public function lastDecision(): ?array
    {
        $decisions = $this->decisions;

        return $decisions === [] ? null : $decisions[array_key_last($decisions)];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
