<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use Database\Factories\PhaseDeliverableTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Plantilla configurable de entregable por fase vinculada a dominios PMBOK 7.
 *
 * @property string $id
 * @property string $code
 * @property ProjectPhase $phase
 * @property string $name
 * @property string|null $description
 * @property list<string> $performance_domains
 * @property bool $is_required
 * @property bool $is_active
 * @property int $sort_order
 */
class PhaseDeliverableTemplate extends Model
{
    /** @use HasFactory<PhaseDeliverableTemplateFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'phase_deliverable_templates';

    /** @var list<string> */
    protected $fillable = [
        'code',
        'phase',
        'name',
        'description',
        'performance_domains',
        'is_required',
        'is_active',
        'sort_order',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'performance_domains' => [],
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phase' => ProjectPhase::class,
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return list<PerformanceDomain>
     */
    public function performanceDomainEnums(): array
    {
        $raw = $this->getAttribute('performance_domains');
        if (! is_array($raw)) {
            return [];
        }

        $domains = [];
        foreach ($raw as $value) {
            if (is_string($value)) {
                $enum = PerformanceDomain::tryFrom($value);
                if ($enum !== null) {
                    $domains[] = $enum;
                }
            }
        }

        return $domains;
    }
}
