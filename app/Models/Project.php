<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Proyecto base para control de aislamiento estricto por gerente asignado.
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string $manager_id
 * @property string $status
 * @property string|null $summary
 * @property-read User|null $manager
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
        'summary',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'activo',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id', '_id');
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
}
