<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LessonConsolidationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Confirmación de la consolidación de lecciones; válida mientras la huella coincida.
 *
 * @property string $id
 * @property string $project_id
 * @property string $summary
 * @property string $fingerprint
 * @property int $lessons_count
 * @property string|null $confirmed_by
 * @property string|null $confirmed_by_name
 * @property string $confirmed_at
 * @property-read Project|null $project
 */
class LessonConsolidation extends Model
{
    /** @use HasFactory<LessonConsolidationFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'lesson_consolidations';

    /** @var list<string> */
    protected $fillable = ['project_id', 'summary', 'fingerprint', 'lessons_count', 'confirmed_by', 'confirmed_by_name', 'confirmed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lessons_count' => 'integer'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
