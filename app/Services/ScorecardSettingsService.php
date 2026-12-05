<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CmiPerspective;
use App\Models\CmiIndicatorSetting;
use App\Models\User;
use App\Support\Scorecard\IndicatorDefinition;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Catálogo efectivo de indicadores: valores por defecto de `config/scorecard.php` más lo que el Superadmin configure.
 */
final class ScorecardSettingsService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ScorecardEvaluator $evaluator,
    ) {}

    /**
     * @return array<string, IndicatorDefinition>
     */
    public function all(): array
    {
        $overrides = CmiIndicatorSetting::query()->get()->keyBy('key');
        $definitions = [];

        foreach ((array) config('scorecard.indicators') as $key => $row) {
            $override = $overrides->get($key);
            $definitions[(string) $key] = new IndicatorDefinition(
                key: (string) $key,
                perspective: CmiPerspective::from((string) $row['perspective']),
                name: (string) $row['name'],
                unit: (string) $row['unit'],
                direction: (string) $row['direction'],
                target: (float) ($override instanceof CmiIndicatorSetting ? $override->target : $row['target']),
                warning: (float) ($override instanceof CmiIndicatorSetting ? $override->warning : $row['warning']),
                critical: (float) ($override instanceof CmiIndicatorSetting ? $override->critical : $row['critical']),
                needsExecution: (bool) $row['needs_execution'],
                customized: $override instanceof CmiIndicatorSetting,
            );
        }

        return $definitions;
    }

    public function find(string $key): IndicatorDefinition
    {
        return $this->all()[$key] ?? throw new DomainException('El indicador no existe.');
    }

    /**
     * @param  array{target: float|int|string, warning: float|int|string, critical: float|int|string}  $values
     */
    public function update(User $actor, string $key, array $values, ?string $ipAddress = null): IndicatorDefinition
    {
        $before = $this->find($key);
        $target = (float) $values['target'];
        $warning = (float) $values['warning'];
        $critical = (float) $values['critical'];

        $errors = $this->evaluator->coherenceErrors($before->direction, $target, $warning, $critical);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        CmiIndicatorSetting::query()->updateOrCreate(
            ['key' => $key],
            ['target' => $target, 'warning' => $warning, 'critical' => $critical, 'updated_by' => (string) $actor->getKey()],
        );

        $this->auditService->record(
            actor: $actor,
            action: 'scorecard.threshold_updated',
            entityType: 'scorecard',
            entityId: $key,
            oldValues: ['target' => $before->target, 'warning' => $before->warning, 'critical' => $before->critical],
            newValues: ['target' => $target, 'warning' => $warning, 'critical' => $critical],
            ipAddress: $ipAddress,
        );

        return $this->find($key);
    }

    public function reset(User $actor, string $key, ?string $ipAddress = null): IndicatorDefinition
    {
        $before = $this->find($key);
        CmiIndicatorSetting::query()->where('key', $key)->delete();

        $this->auditService->record(
            actor: $actor,
            action: 'scorecard.threshold_reset',
            entityType: 'scorecard',
            entityId: $key,
            oldValues: ['target' => $before->target, 'warning' => $before->warning, 'critical' => $before->critical],
            newValues: null,
            ipAddress: $ipAddress,
        );

        return $this->find($key);
    }
}
