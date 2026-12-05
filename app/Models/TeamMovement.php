<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro de la spec 010 (CMI completo).
 *
 * @property string $project_id
 * @property string $date
 * @property string $type
 * @property string $person
 * @property string|null $created_by
 */
class TeamMovement extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'team_movements';

    protected $fillable = ['project_id', 'date', 'type', 'person', 'created_by'];
}
