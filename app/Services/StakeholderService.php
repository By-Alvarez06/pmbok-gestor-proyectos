<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InfluenceLevel;
use App\Enums\StakeholderQuadrant;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use DomainException;

/**
 * Registro de interesados y matriz de poder e interés (spec 004).
 */
final class StakeholderService
{
    private const array FIELDS = ['name', 'role', 'organization', 'contact', 'power', 'interest', 'engagement_strategy', 'notes'];

    public function __construct(
        private readonly AuditService $auditService,
        private readonly PhaseEngineService $phaseEngine,
        private readonly InitiationDeliverableSync $deliverableSync,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): Stakeholder
    {
        $this->assertWritable($project);
        $attributes = $this->normalize($data);

        $stakeholder = Stakeholder::query()->create([
            ...$attributes,
            'project_id' => (string) $project->getKey(),
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $logged = array_filter($attributes, static fn (mixed $value): bool => $value !== null);
        if (isset($logged['contact'])) {
            $logged['contact'] = '[registrado]';
        }

        $this->auditService->record(
            actor: $actor,
            action: 'stakeholder.created',
            entityType: 'stakeholder',
            entityId: (string) $stakeholder->getKey(),
            oldValues: null,
            newValues: [...$logged, 'project_id' => (string) $project->getKey()],
            ipAddress: $ipAddress,
        );

        $this->deliverableSync->recalculate($project, $actor, 'interesados', $ipAddress);

        return $stakeholder;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Project $project, Stakeholder $stakeholder, array $data, ?string $ipAddress = null): Stakeholder
    {
        $this->assertWritable($project);
        $before = $this->snapshot($stakeholder);
        $after = $this->normalize($data);

        $old = [];
        $new = [];
        foreach ($after as $field => $value) {
            if (($before[$field] ?? null) !== $value) {
                $old[$field] = $field === 'contact' ? '[modificado]' : ($before[$field] ?? null);
                $new[$field] = $field === 'contact' ? '[modificado]' : $value;
            }
        }

        $stakeholder->update([...$after, 'updated_by' => (string) $actor->getKey()]);

        if ($new !== []) {
            $this->auditService->record(
                actor: $actor,
                action: 'stakeholder.updated',
                entityType: 'stakeholder',
                entityId: (string) $stakeholder->getKey(),
                oldValues: $old,
                newValues: $new,
                ipAddress: $ipAddress,
            );
        }

        return $stakeholder->refresh();
    }

    public function delete(User $actor, Project $project, Stakeholder $stakeholder, ?string $ipAddress = null): void
    {
        $this->assertWritable($project);
        $before = $this->snapshot($stakeholder);
        unset($before['contact']);

        $stakeholder->delete();

        $this->auditService->record(
            actor: $actor,
            action: 'stakeholder.deleted',
            entityType: 'stakeholder',
            entityId: (string) $stakeholder->getKey(),
            oldValues: [...$before, 'project_id' => (string) $project->getKey()],
            newValues: null,
            ipAddress: $ipAddress,
        );

        $this->deliverableSync->recalculate($project, $actor, 'interesados', $ipAddress);
    }

    /**
     * Otro interesado del proyecto con igual nombre y organización, sin distinguir mayúsculas ni espacios (R11).
     */
    public function findDuplicate(Project $project, string $name, ?string $organization, ?string $ignoreId = null): ?Stakeholder
    {
        $key = static fn (?string $value): string => mb_strtolower(trim((string) $value));

        return Stakeholder::query()
            ->where('project_id', (string) $project->getKey())
            ->get()
            ->first(static fn (Stakeholder $candidate): bool => (string) $candidate->getKey() !== $ignoreId
                && $key($candidate->name) === $key($name)
                && $key($candidate->organization) === $key($organization));
    }

    private function assertWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar los interesados hasta que la PMO la resuelva.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $attributes = [];
        foreach (self::FIELDS as $field) {
            $value = $data[$field] ?? null;
            $attributes[$field] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        $power = InfluenceLevel::from((string) $attributes['power']);
        $interest = InfluenceLevel::from((string) $attributes['interest']);
        $attributes['engagement_strategy'] ??= StakeholderQuadrant::fromLevels($power, $interest)->suggestedStrategy();

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Stakeholder $stakeholder): array
    {
        return [
            'name' => $stakeholder->name,
            'role' => $stakeholder->role,
            'organization' => $stakeholder->organization,
            'contact' => $stakeholder->contact,
            'power' => $stakeholder->power->value,
            'interest' => $stakeholder->interest->value,
            'engagement_strategy' => $stakeholder->engagement_strategy,
            'notes' => $stakeholder->notes,
        ];
    }
}
