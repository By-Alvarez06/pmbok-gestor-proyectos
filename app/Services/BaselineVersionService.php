<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestType;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\PlanSection;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DomainException;
use Illuminate\Support\Str;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Aplica los cambios estructurados de una solicitud aprobada y crea la nueva versión de la línea base (spec 008, US2).
 * Las versiones anteriores nunca se modifican: la nueva es una copia completa con el cambio aplicado.
 */
final class BaselineVersionService
{
    /** Operaciones permitidas por tipo de solicitud. */
    private const array OPERATIONS = [
        'alcance' => ['add', 'update', 'remove'],
        'cronograma' => ['update'],
        'costo' => ['add', 'update'],
    ];

    /** Campos editables por tipo de solicitud. */
    private const array FIELDS = [
        'alcance' => ['code', 'name', 'description', 'priority'],
        'cronograma' => ['start_date', 'end_date'],
        'costo' => ['name', 'category', 'amount'],
    ];

    public function __construct(
        private readonly BaselineService $baseline,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Convierte un cambio capturado en un formulario a la forma estructurada `{op, item_id, fields}`.
     *
     * @param  array<string, mixed>  $raw
     * @return array{op: string, item_id: string|null, fields: array<string, mixed>}
     */
    public function normalize(ChangeRequestType $type, array $raw): array
    {
        $operation = is_string($raw['op'] ?? null) && $raw['op'] !== '' ? $raw['op'] : ($type === ChangeRequestType::Cronograma ? 'update' : '');
        if (! in_array($operation, self::OPERATIONS[$type->value], true)) {
            throw new DomainException('La operación «'.$operation.'» no está permitida en una solicitud de '.mb_strtolower($type->label()).'.');
        }

        $itemId = is_string($raw['item_id'] ?? null) && trim($raw['item_id']) !== '' ? trim($raw['item_id']) : null;
        $fields = [];
        if ($operation !== 'remove') {
            foreach (self::FIELDS[$type->value] as $field) {
                $value = $raw[$field] ?? null;
                if (! is_scalar($value) || trim((string) $value) === '') {
                    continue;
                }

                $fields[$field] = $field === 'amount' ? $this->amount($value) : trim((string) $value);
            }
        }

        return ['op' => $operation, 'item_id' => $operation === 'add' ? null : $itemId, 'fields' => $fields];
    }

    /**
     * Comprueba que los cambios se pueden aplicar sobre la línea base vigente, sin escribir nada.
     */
    public function validate(Project $project, ChangeRequest $request): void
    {
        $this->plan($project, $request);
    }

    public function createFrom(Project $project, ChangeRequest $request, User $actor, ?string $ipAddress = null): BaselineVersion
    {
        $plan = $this->plan($project, $request);

        try {
            $version = BaselineVersion::query()->create([
                'project_id' => (string) $project->getKey(),
                'number' => $plan['number'],
                'approach' => $plan['baseline']['approach'] ?? null,
                'approach_rationale' => $plan['baseline']['approach_rationale'] ?? null,
                'scope' => $plan['baseline']['scope'],
                'schedule' => $plan['baseline']['schedule'],
                'cost' => $plan['baseline']['cost'],
                'change_request_id' => (string) $request->getKey(),
                'created_by' => (string) $actor->getKey(),
            ]);
        } catch (BulkWriteException) {
            throw new DomainException('Otra versión de la línea base se creó al mismo tiempo; vuelve a intentarlo.');
        }

        foreach ($plan['deliverables'] as $deliverable) {
            $this->auditService->record(
                actor: $actor,
                action: 'project_deliverable.removed',
                entityType: 'project_deliverable',
                entityId: (string) $deliverable->getKey(),
                oldValues: ['code' => $deliverable->code, 'name' => $deliverable->name],
                newValues: ['project_id' => (string) $project->getKey(), 'baseline_version' => $plan['number']],
                ipAddress: $ipAddress,
            );
            $deliverable->delete();
        }

        $this->auditService->record(
            actor: $actor,
            action: 'baseline_version.created',
            entityType: 'baseline_version',
            entityId: (string) $version->getKey(),
            newValues: ['project_id' => (string) $project->getKey(), 'number' => $plan['number'], 'change_request_id' => (string) $request->getKey()],
            ipAddress: $ipAddress,
        );

        return $version;
    }

    /**
     * @return array{number: int, baseline: array<string, mixed>, deliverables: list<ProjectDeliverable>}
     */
    private function plan(Project $project, ChangeRequest $request): array
    {
        $current = $this->baseline->current($project);
        if ($current === null) {
            throw new DomainException('El proyecto no tiene línea base congelada: no se puede crear una versión nueva.');
        }

        $applied = $this->apply($current, $request->type, $request->changes);

        return [
            'number' => (int) ($current['version'] ?? 1) + 1,
            'baseline' => $applied['baseline'],
            'deliverables' => $this->removableDeliverables($project, $applied['removed']),
        ];
    }

    /**
     * Entregables en trabajo de los elementos de alcance quitados; falla si alguno ya fue presentado o aceptado.
     *
     * @param  array<string, string>  $removed  id => nombre
     * @return list<ProjectDeliverable>
     */
    private function removableDeliverables(Project $project, array $removed): array
    {
        if ($removed === []) {
            return [];
        }

        $deliverables = ProjectDeliverable::query()
            ->where('project_id', (string) $project->getKey())
            ->whereIn('scope_item_id', array_keys($removed))
            ->get();

        foreach ($deliverables as $deliverable) {
            if ($deliverable->status !== DeliverableAcceptanceStatus::EnTrabajo) {
                throw new DomainException('No se puede quitar «'.$removed[$deliverable->scope_item_id].'»: su entregable ya fue presentado o aceptado.');
            }
        }

        return $deliverables->all();
    }

    /**
     * @param  array<string, mixed>  $baseline
     * @param  list<array<string, mixed>>  $changes
     * @return array{baseline: array<string, mixed>, removed: array<string, string>}
     */
    private function apply(array $baseline, ChangeRequestType $type, array $changes): array
    {
        $key = $type->section();
        $items = $key === 'cost' ? $this->list($baseline['cost']['items'] ?? []) : $this->list($baseline[$key] ?? []);
        $removed = [];

        foreach ($changes as $change) {
            $operation = (string) ($change['op'] ?? '');
            if (! in_array($operation, self::OPERATIONS[$type->value], true)) {
                throw new DomainException('La operación «'.$operation.'» no está permitida en una solicitud de '.mb_strtolower($type->label()).'.');
            }

            $fields = is_array($change['fields'] ?? null) ? $change['fields'] : [];
            if ($operation === 'add') {
                $items[] = $this->finish($type, ['id' => (string) Str::ulid()], $fields);

                continue;
            }

            $itemId = (string) ($change['item_id'] ?? '');
            if ($itemId === '') {
                throw new DomainException('Indica el elemento que se modifica.');
            }

            $index = $this->indexOf($items, $itemId);
            if ($operation === 'remove') {
                $removed[$itemId] = (string) ($items[$index]['name'] ?? $itemId);
                array_splice($items, $index, 1);

                continue;
            }

            $items[$index] = $this->finish($type, $items[$index], $fields);
        }

        if ($type === ChangeRequestType::Alcance) {
            $this->assertScopeRules($items, (string) ($baseline['approach'] ?? ''));
        }

        if ($key === 'cost') {
            $baseline['cost'] = ['items' => $items, 'total' => round(array_sum(array_map(static fn (array $item): float => (float) ($item['amount'] ?? 0), $items)), 2)];
        } else {
            $baseline[$key] = $items;
        }

        unset($baseline['version'], $baseline['frozen_version'], $baseline['change_request_id']);

        return ['baseline' => $baseline, 'removed' => $removed];
    }

    /**
     * Mezcla los campos del cambio en el elemento y valida el resultado según el tipo.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function finish(ChangeRequestType $type, array $item, array $fields): array
    {
        $item = array_merge($item, $fields);

        return match ($type) {
            ChangeRequestType::Alcance => $this->scopeItem($item),
            ChangeRequestType::Cronograma => $this->activity($item),
            ChangeRequestType::Costo => $this->budgetItem($item),
        };
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function scopeItem(array $item): array
    {
        $name = trim((string) ($item['name'] ?? ''));
        if ($name === '') {
            throw new DomainException('Indica el nombre del elemento de alcance.');
        }

        $priority = trim((string) ($item['priority'] ?? ''));
        if ($priority !== '' && ! array_key_exists($priority, PlanSection::PRIORITIES)) {
            throw new DomainException('La prioridad indicada no es válida.');
        }

        return [
            'id' => (string) $item['id'],
            'code' => trim((string) ($item['code'] ?? '')),
            'name' => $name,
            'description' => trim((string) ($item['description'] ?? '')),
            'priority' => $priority,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function activity(array $item): array
    {
        $start = $this->date($item['start_date'] ?? null);
        $end = ! empty($item['is_milestone']) ? $start : $this->date($item['end_date'] ?? $item['start_date'] ?? null);
        if ($end->lessThan($start)) {
            throw new DomainException('La fecha de fin no puede ser anterior a la de inicio.');
        }

        return [...$item, 'start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function budgetItem(array $item): array
    {
        $name = trim((string) ($item['name'] ?? ''));
        if ($name === '') {
            throw new DomainException('Indica el nombre de la partida.');
        }

        $category = (string) ($item['category'] ?? '');
        if (! array_key_exists($category, PlanSection::BUDGET_CATEGORIES)) {
            throw new DomainException('Selecciona una categoría de presupuesto válida.');
        }

        $amount = $this->amount($item['amount'] ?? null);
        if ($amount < 0) {
            throw new DomainException('El monto de la partida no puede ser negativo.');
        }

        return ['id' => (string) $item['id'], 'name' => $name, 'category' => $category, 'amount' => $amount];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function assertScopeRules(array $items, string $approach): void
    {
        foreach ($items as $item) {
            if ($approach === 'predictivo' && trim((string) ($item['code'] ?? '')) === '') {
                throw new DomainException('El código EDT es obligatorio en enfoque predictivo («'.$item['name'].'»).');
            }

            if ($approach === 'agil' && trim((string) ($item['priority'] ?? '')) === '') {
                throw new DomainException('La prioridad es obligatoria en enfoque ágil («'.$item['name'].'»).');
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function indexOf(array $items, string $itemId): int
    {
        foreach ($items as $index => $item) {
            if ((string) ($item['id'] ?? '') === $itemId) {
                return $index;
            }
        }

        throw new DomainException('El elemento «'.$itemId.'» no existe en la línea base vigente.');
    }

    private function date(mixed $value): CarbonImmutable
    {
        $text = is_string($value) ? $value : '';
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $text);
        } catch (InvalidFormatException) {
            $date = null;
        }

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== $text) {
            throw new DomainException('La fecha «'.$text.'» no es válida (usa AAAA-MM-DD).');
        }

        return $date;
    }

    private function amount(mixed $value): float
    {
        if (! is_numeric($value)) {
            throw new DomainException('El monto debe ser un número.');
        }

        return round((float) $value, 2);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(mixed $items): array
    {
        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }
}
