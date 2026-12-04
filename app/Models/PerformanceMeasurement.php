<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PerformanceMeasurementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Medición de valor ganado guardada por el gerente a una fecha de corte.
 *
 * @property string $id
 * @property string $project_id
 * @property string $cutoff_date
 * @property int $baseline_version
 * @property float $bac
 * @property float $pv
 * @property float $ev
 * @property float $ac
 * @property float $cv
 * @property float $sv
 * @property float|null $cpi
 * @property float|null $spi
 * @property float|null $eac
 * @property float|null $etc
 * @property float|null $vac
 * @property string|null $cpi_status
 * @property string|null $spi_status
 * @property string|null $created_by
 * @property-read Project|null $project
 */
class PerformanceMeasurement extends Model
{
    /** @use HasFactory<PerformanceMeasurementFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'performance_measurements';

    /** @var list<string> */
    protected $fillable = [
        'project_id', 'cutoff_date', 'baseline_version',
        'bac', 'pv', 'ev', 'ac', 'cv', 'sv', 'cpi', 'spi', 'eac', 'etc', 'vac',
        'cpi_status', 'spi_status', 'created_by',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', '_id');
    }
}
