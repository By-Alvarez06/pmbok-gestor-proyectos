<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonCategory;
use Database\Factories\LessonLearnedFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Lección aprendida registrada durante el proyecto.
 *
 * @property string $id
 * @property string $project_id
 * @property string $title
 * @property string $description
 * @property LessonCategory $category
 * @property string|null $domain
 * @property bool $shared
 * @property string|null $created_by
 * @property string|null $created_by_name
 * @property-read Project|null $project
 */
class LessonLearned extends Model
{
    /** @use HasFactory<LessonLearnedFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'lessons_learned';

    /** @var list<string> */
    protected $fillable = ['project_id', 'title', 'description', 'category', 'domain', 'shared', 'created_by', 'created_by_name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['category' => LessonCategory::class, 'shared' => 'boolean'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
