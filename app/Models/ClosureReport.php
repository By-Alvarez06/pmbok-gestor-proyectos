<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClosureReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Informe final de cierre: un documento por proyecto, regenerable hasta pedir el cierre.
 *
 * @property string $id
 * @property string $project_id
 * @property int $generation
 * @property string $generated_at
 * @property string|null $generated_by
 * @property string|null $generated_by_name
 * @property int|null $baseline_version
 * @property array<string, mixed> $scope
 * @property array<string, mixed>|null $schedule
 * @property array<string, mixed>|null $cost
 * @property list<array<string, mixed>> $quality
 * @property list<array<string, mixed>> $versions
 * @property-read Project|null $project
 */
class ClosureReport extends Model
{
    /** @use HasFactory<ClosureReportFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'closure_reports';

    /** @var list<string> */
    protected $fillable = ['project_id', 'generation', 'generated_at', 'generated_by', 'generated_by_name', 'baseline_version', 'scope', 'schedule', 'cost', 'quality', 'versions'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['generation' => 'integer', 'baseline_version' => 'integer'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
