<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro de la spec 010 (CMI completo).
 *
 * @property string $project_id
 * @property string $date
 * @property int $score
 * @property string|null $comment
 * @property string|null $created_by
 */
class SponsorSatisfaction extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'sponsor_satisfactions';

    protected $fillable = ['project_id', 'date', 'score', 'comment', 'created_by'];
}
