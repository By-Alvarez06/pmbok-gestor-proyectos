<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InfluenceLevel;
use App\Enums\StakeholderQuadrant;
use Database\Factories\StakeholderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Interesado del proyecto ubicado en la matriz de poder e interés.
 *
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string $role
 * @property string|null $organization
 * @property string|null $contact
 * @property InfluenceLevel $power
 * @property InfluenceLevel $interest
 * @property string $engagement_strategy
 * @property string|null $notes
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property-read Project|null $project
 */
class Stakeholder extends Model
{
    /** @use HasFactory<StakeholderFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'stakeholders';

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'name',
        'role',
        'organization',
        'contact',
        'power',
        'interest',
        'engagement_strategy',
        'notes',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'power' => InfluenceLevel::class,
            'interest' => InfluenceLevel::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }

    public function quadrant(): StakeholderQuadrant
    {
        return StakeholderQuadrant::fromLevels($this->power, $this->interest);
    }
}
