<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PhaseDeliverableTemplate;
use App\Models\User;

/**
 * Lógica de negocio para gestionar el catálogo configurable de entregables PMBOK 7 por fase.
 */
final class DeliverableCatalogService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{
     *     code: string,
     *     phase: string,
     *     name: string,
     *     description?: ?string,
     *     performance_domains: list<string>,
     *     is_required: bool,
     *     sort_order: int|string
     * }  $data
     */
    public function create(User $actor, array $data, ?string $ipAddress = null): PhaseDeliverableTemplate
    {
        $domains = array_values(array_unique($data['performance_domains']));

        $template = PhaseDeliverableTemplate::query()->create([
            'code' => mb_strtolower(trim($data['code'])),
            'phase' => $data['phase'],
            'name' => trim($data['name']),
            'description' => isset($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null,
            'performance_domains' => $domains,
            'is_required' => (bool) $data['is_required'],
            'is_active' => true,
            'sort_order' => (int) $data['sort_order'],
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'deliverable_template.created',
            entityType: 'deliverable_template',
            entityId: (string) $template->getKey(),
            oldValues: null,
            newValues: [
                'code' => $template->code,
                'phase' => $template->phase->value,
                'name' => $template->name,
                'is_required' => $template->is_required,
                'performance_domains' => $domains,
                'is_active' => $template->is_active,
            ],
            ipAddress: $ipAddress,
        );

        return $template;
    }

    /**
     * @param  array{
     *     code: string,
     *     phase: string,
     *     name: string,
     *     description?: ?string,
     *     performance_domains: list<string>,
     *     is_required: bool,
     *     sort_order: int|string
     * }  $data
     */
    public function update(User $actor, PhaseDeliverableTemplate $template, array $data, ?string $ipAddress = null): PhaseDeliverableTemplate
    {
        $previous = [
            'code' => $template->code,
            'phase' => $template->phase->value,
            'name' => $template->name,
            'description' => $template->description,
            'performance_domains' => $template->getAttribute('performance_domains'),
            'is_required' => $template->is_required,
            'sort_order' => $template->sort_order,
        ];

        $domains = array_values(array_unique($data['performance_domains']));
        $newAttributes = [
            'code' => mb_strtolower(trim($data['code'])),
            'phase' => $data['phase'],
            'name' => trim($data['name']),
            'description' => isset($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null,
            'performance_domains' => $domains,
            'is_required' => (bool) $data['is_required'],
            'sort_order' => (int) $data['sort_order'],
        ];

        $template->update($newAttributes);

        $oldDiff = [];
        $newDiff = [];
        foreach ($newAttributes as $field => $value) {
            if ($previous[$field] !== $value) {
                $oldDiff[$field] = $previous[$field];
                $newDiff[$field] = $value;
            }
        }

        if ($oldDiff !== []) {
            $this->auditService->record(
                actor: $actor,
                action: 'deliverable_template.updated',
                entityType: 'deliverable_template',
                entityId: (string) $template->getKey(),
                oldValues: $oldDiff,
                newValues: $newDiff,
                ipAddress: $ipAddress,
            );
        }

        return $template;
    }

    public function toggleActive(User $actor, PhaseDeliverableTemplate $template, ?string $ipAddress = null): PhaseDeliverableTemplate
    {
        $wasActive = $template->is_active;
        $template->update(['is_active' => ! $wasActive]);

        $this->auditService->record(
            actor: $actor,
            action: $template->is_active ? 'deliverable_template.activated' : 'deliverable_template.deactivated',
            entityType: 'deliverable_template',
            entityId: (string) $template->getKey(),
            oldValues: ['is_active' => $wasActive],
            newValues: ['is_active' => $template->is_active],
            ipAddress: $ipAddress,
        );

        return $template;
    }
}
