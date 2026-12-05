<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use DomainException;

/**
 * Lecciones aprendidas registradas durante la ejecución y el seguimiento (spec 008, US4; las reutiliza la 009).
 */
final class LessonLearnedService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExecutionGuard $guard,
        private readonly ControlDeliverableSync $deliverableSync,
        private readonly ClosureDeliverableSync $closureSync,
    ) {}

    /**
     * Lecciones del proyecto, de la más reciente a la más antigua, con filtro opcional por categoría.
     *
     * @return list<LessonLearned>
     */
    public function list(Project $project, ?string $category = null): array
    {
        $query = LessonLearned::query()->where('project_id', (string) $project->getKey());

        if ($category !== null && $category !== '') {
            if (LessonCategory::tryFrom($category) === null) {
                return [];
            }

            $query->where('category', $category);
        }

        return $query->orderByDesc('_id')->get()->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): LessonLearned
    {
        $this->guard->assertWritableThroughClosure($project);

        $lesson = LessonLearned::query()->create([
            'project_id' => (string) $project->getKey(),
            ...$this->fields($data),
            'created_by' => (string) $actor->getKey(),
            'created_by_name' => $actor->name,
        ]);

        $this->audit($actor, 'lesson_learned.created', $lesson, null, $this->snapshot($lesson), $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'leccion', $ipAddress);
        $this->closureSync->recalculate($project, $actor, 'leccion', $ipAddress);

        return $lesson;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Project $project, LessonLearned $lesson, array $data, ?string $ipAddress = null): LessonLearned
    {
        $this->guard->assertWritableThroughClosure($project);
        $this->assertBelongs($project, $lesson);

        $before = $this->snapshot($lesson);
        $lesson->update($this->fields($data));
        $after = $this->snapshot($lesson->refresh());

        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit($actor, 'lesson_learned.updated', $lesson, array_intersect_key($before, array_flip($changed)), array_intersect_key($after, array_flip($changed)), $ipAddress);
        }

        $this->closureSync->recalculate($project, $actor, 'leccion', $ipAddress);

        return $lesson;
    }

    /** Marca o desmarca una lección como compartida con el portafolio (spec 009). */
    public function setShared(User $actor, Project $project, LessonLearned $lesson, bool $shared, ?string $ipAddress = null): LessonLearned
    {
        $this->guard->assertWritableThroughClosure($project);
        $this->assertBelongs($project, $lesson);

        if ($lesson->shared === $shared) {
            return $lesson;
        }

        $lesson->update(['shared' => $shared]);
        $this->audit($actor, 'lesson_learned.updated', $lesson, ['shared' => ! $shared], ['shared' => $shared], $ipAddress);
        $this->closureSync->recalculate($project, $actor, 'leccion', $ipAddress);

        return $lesson->refresh();
    }

    public function delete(User $actor, Project $project, LessonLearned $lesson, ?string $ipAddress = null): void
    {
        $this->guard->assertWritableThroughClosure($project);
        $this->assertBelongs($project, $lesson);

        $before = $this->snapshot($lesson);
        $lesson->delete();

        $this->audit($actor, 'lesson_learned.deleted', $lesson, $before, null, $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'leccion', $ipAddress);
        $this->closureSync->recalculate($project, $actor, 'leccion', $ipAddress);
    }

    private function assertBelongs(Project $project, LessonLearned $lesson): void
    {
        if ($lesson->project_id !== (string) $project->getKey()) {
            throw new DomainException('La lección no pertenece a este proyecto.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, description: string, category: string, domain: string|null}
     */
    private function fields(array $data): array
    {
        $title = $this->text($data, 'title');
        if ($title === '') {
            throw new DomainException('Indica el título de la lección.');
        }

        $description = $this->text($data, 'description');
        if ($description === '') {
            throw new DomainException('Indica la descripción de la lección.');
        }

        $category = LessonCategory::tryFrom($this->text($data, 'category'));
        if (! $category instanceof LessonCategory) {
            throw new DomainException('Selecciona una categoría válida para la lección.');
        }

        $domain = $this->text($data, 'domain');
        if ($domain !== '' && PerformanceDomain::tryFrom($domain) === null) {
            throw new DomainException('Selecciona un dominio de desempeño válido.');
        }

        return ['title' => $title, 'description' => $description, 'category' => $category->value, 'domain' => $domain !== '' ? $domain : null];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    /**
     * @return array{title: string, description: string, category: string, domain: string|null, shared: bool}
     */
    private function snapshot(LessonLearned $lesson): array
    {
        return ['title' => $lesson->title, 'description' => $lesson->description, 'category' => $lesson->category->value, 'domain' => $lesson->domain, 'shared' => $lesson->shared];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, LessonLearned $lesson, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'lesson_learned',
            entityId: (string) $lesson->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $lesson->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
