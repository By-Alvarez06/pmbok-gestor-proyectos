<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DevelopmentApproach;
use App\Enums\PlanSection;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Str;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Elaboración del plan del proyecto: enfoque y listas por sección (spec 006).
 */
final class ProjectPlanService
{
    private const int MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly AuditService $auditService,
        private readonly PhaseEngineService $phaseEngine,
        private readonly PlanningDeliverableSync $deliverableSync,
    ) {}

    public function find(Project $project): ?ProjectPlan
    {
        return ProjectPlan::query()->where('project_id', (string) $project->getKey())->first();
    }

    /** Plan existente o uno vacío sin guardar, para pintar las pantallas. */
    public function planOrEmpty(Project $project): ProjectPlan
    {
        return $this->find($project) ?? new ProjectPlan(['project_id' => (string) $project->getKey(), 'version' => 0]);
    }

    public function setApproach(User $actor, Project $project, DevelopmentApproach $approach, string $rationale, ?string $ipAddress = null): ProjectPlan
    {
        $this->assertWritable($project);
        $previous = $this->planOrEmpty($project);
        $oldValues = ['approach' => $previous->approach?->value, 'approach_rationale' => $previous->approach_rationale];
        $newValues = ['approach' => $approach->value, 'approach_rationale' => trim($rationale)];

        $plan = $this->mutate($actor, $project, static fn (): array => $newValues);

        if ($oldValues !== $newValues) {
            $this->audit($actor, 'project_plan.approach_set', $plan, $oldValues, $newValues, $ipAddress);
        }

        $this->deliverableSync->recalculate($project, $actor, 'plan', $ipAddress);

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> el elemento guardado
     */
    public function addItem(User $actor, Project $project, PlanSection $section, array $data, ?string $ipAddress = null): array
    {
        $this->assertWritable($project);
        $item = ['id' => (string) Str::ulid()];

        $plan = $this->mutate($actor, $project, function (ProjectPlan $plan) use ($section, $data, &$item): array {
            $item = [...$item, ...$this->normalize($section, $plan, $data)];
            $this->assertValid($section, $plan, $item, null);

            return [$section->key() => [...$plan->items($section), $item]];
        });

        $this->audit($actor, 'project_plan.item_added', $plan, null, ['section' => $section->key(), 'item' => $item], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'plan', $ipAddress);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateItem(User $actor, Project $project, PlanSection $section, string $itemId, array $data, ?string $ipAddress = null): array
    {
        $this->assertWritable($project);
        $before = [];
        $after = [];

        $plan = $this->mutate($actor, $project, function (ProjectPlan $plan) use ($section, $itemId, $data, &$before, &$after): array {
            $items = $plan->items($section);
            $index = $this->indexOf($items, $itemId);
            $before = $items[$index];
            $after = ['id' => $itemId, ...$this->normalize($section, $plan, $data)];
            $this->assertValid($section, $plan, $after, $itemId);
            $items[$index] = $after;

            return [$section->key() => $items];
        });

        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) != $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit(
                $actor,
                'project_plan.item_updated',
                $plan,
                ['section' => $section->key(), 'item_id' => $itemId, ...array_intersect_key($before, array_flip($changed))],
                ['section' => $section->key(), 'item_id' => $itemId, ...array_intersect_key($after, array_flip($changed))],
                $ipAddress,
            );
        }

        $this->deliverableSync->recalculate($project, $actor, 'plan', $ipAddress);

        return $after;
    }

    public function deleteItem(User $actor, Project $project, PlanSection $section, string $itemId, ?string $ipAddress = null): void
    {
        $this->assertWritable($project);
        $removed = [];

        $plan = $this->mutate($actor, $project, function (ProjectPlan $plan) use ($section, $itemId, &$removed): array {
            $items = $plan->items($section);
            $index = $this->indexOf($items, $itemId);
            $removed = $items[$index];
            $this->assertRemovable($section, $plan, $removed);
            unset($items[$index]);

            return [$section->key() => array_values($items)];
        });

        $this->audit($actor, 'project_plan.item_deleted', $plan, ['section' => $section->key(), 'item' => $removed], null, $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'plan', $ipAddress);
    }

    /**
     * Errores de validación entre campos (fin ≥ inicio sin hito, dependencias) por nombre de campo.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function crossErrors(PlanSection $section, ProjectPlan $plan, array $data, ?string $itemId): array
    {
        if ($section !== PlanSection::Cronograma) {
            return [];
        }

        $errors = [];
        $milestone = filter_var($data['is_milestone'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $milestone && empty($data['end_date'])) {
            $errors['end_date'] = 'Indica la fecha de fin o marca la actividad como hito.';
        }

        $dependsOn = array_map('strval', (array) ($data['depends_on'] ?? []));
        if ($itemId !== null && in_array($itemId, $dependsOn, true)) {
            $errors['depends_on'] = 'Una actividad no puede depender de sí misma.';
        } elseif ($itemId !== null && $this->createsCycle($plan, $itemId, $dependsOn)) {
            $errors['depends_on'] = 'Esa dependencia crearía un ciclo: una de las predecesoras ya depende de esta actividad.';
        }

        return $errors;
    }

    private function assertWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if ($project->current_phase !== ProjectPhase::Planificacion) {
            throw new DomainException('El plan solo puede modificarse mientras el proyecto está en la fase de Planificación.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar el plan hasta que la PMO la resuelva.');
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function assertValid(PlanSection $section, ProjectPlan $plan, array $item, ?string $itemId): void
    {
        $errors = $this->crossErrors($section, $plan, $item, $itemId);
        if ($errors !== []) {
            throw new DomainException(implode(' ', $errors));
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function assertRemovable(PlanSection $section, ProjectPlan $plan, array $item): void
    {
        $id = (string) $item['id'];

        if ($section === PlanSection::Equipo) {
            foreach ($plan->items(PlanSection::Raci) as $row) {
                $members = [$row['responsible'] ?? null, $row['accountable'] ?? null, ...(array) ($row['consulted'] ?? []), ...(array) ($row['informed'] ?? [])];
                if (in_array($id, $members, true)) {
                    throw new DomainException('No puedes eliminar a '.$item['name'].': figura en la matriz RACI (fila «'.$row['activity'].'»).');
                }
            }
        }

        if ($section === PlanSection::Cronograma) {
            $dependents = [];
            foreach ($plan->items(PlanSection::Cronograma) as $activity) {
                if (in_array($id, (array) ($activity['depends_on'] ?? []), true)) {
                    $dependents[] = $activity['name'];
                }
            }
            if ($dependents !== []) {
                throw new DomainException('No puedes eliminar «'.$item['name'].'»: dependen de ella '.implode(', ', $dependents).'.');
            }
        }
    }

    /**
     * @param  list<string>  $dependsOn
     */
    private function createsCycle(ProjectPlan $plan, string $itemId, array $dependsOn): bool
    {
        $graph = [];
        foreach ($plan->items(PlanSection::Cronograma) as $activity) {
            $graph[(string) $activity['id']] = array_map('strval', (array) ($activity['depends_on'] ?? []));
        }
        $graph[$itemId] = $dependsOn;

        $stack = $dependsOn;
        $seen = [];
        while ($stack !== []) {
            $current = array_pop($stack);
            if ($current === $itemId) {
                return true;
            }
            if (isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;
            array_push($stack, ...($graph[$current] ?? []));
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(PlanSection $section, ProjectPlan $plan, array $data): array
    {
        $item = [];

        foreach ($section->fields($plan) as $field) {
            $value = $data[$field['name']] ?? null;
            $item[$field['name']] = match ($field['type']) {
                'text', 'textarea' => is_string($value) && trim($value) !== '' ? trim($value) : null,
                'number' => $value === null || $value === '' ? null : round((float) $value, 2),
                'date' => $value === null || $value === '' ? null : CarbonImmutable::parse((string) $value, 'UTC')->format('Y-m-d'),
                'checkbox' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                'multiselect' => array_values(array_unique(array_map('strval', (array) $value))),
                default => $value === null || $value === '' ? null : (string) $value,
            };
        }

        if ($section === PlanSection::Cronograma && $item['is_milestone']) {
            $item['end_date'] = $item['start_date'];
        }

        if ($section === PlanSection::Riesgos) {
            $item['probability'] = (int) $item['probability'];
            $item['impact'] = (int) $item['impact'];
            $item['severity'] = $item['probability'] * $item['impact'];
        }

        return $item;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function indexOf(array $items, string $itemId): int
    {
        foreach ($items as $index => $item) {
            if (($item['id'] ?? null) === $itemId) {
                return $index;
            }
        }

        throw new DomainException('El elemento ya no existe en el plan; vuelve a cargar la página.');
    }

    /**
     * Lee el plan, calcula los cambios y los aplica con actualización condicional por versión (reintenta si hubo carrera).
     *
     * @param  callable(ProjectPlan): array<string, mixed>  $change
     */
    private function mutate(User $actor, Project $project, callable $change): ProjectPlan
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $plan = $this->findOrCreate($actor, $project);
            $changes = $change($plan);

            $updated = ProjectPlan::query()
                ->where('_id', $plan->getKey())
                ->where('version', $plan->version)
                ->update([...$changes, 'version' => $plan->version + 1, 'updated_by' => (string) $actor->getKey(), 'updated_at' => now('UTC')]);

            if ($updated > 0) {
                return $plan->refresh();
            }
        }

        throw new DomainException('El plan cambió mientras lo editabas; vuelve a cargarlo e inténtalo de nuevo.');
    }

    private function findOrCreate(User $actor, Project $project): ProjectPlan
    {
        $existing = $this->find($project);
        if ($existing instanceof ProjectPlan) {
            return $existing;
        }

        try {
            return ProjectPlan::query()->create([
                'project_id' => (string) $project->getKey(),
                'version' => 1,
                'scope' => [], 'schedule' => [], 'budget' => [], 'team' => [],
                'raci' => [], 'risks' => [], 'communications' => [], 'quality' => [],
                'created_by' => (string) $actor->getKey(),
                'updated_by' => (string) $actor->getKey(),
            ]);
        } catch (BulkWriteException) {
            return $this->find($project) ?? throw new DomainException('No se pudo crear el plan; inténtalo de nuevo.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, ProjectPlan $plan, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'project_plan',
            entityId: (string) $plan->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $plan->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
