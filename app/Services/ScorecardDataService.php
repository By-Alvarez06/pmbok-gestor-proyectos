<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\TeamMovement;
use App\Models\TrainingSession;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;

/**
 * Captura manual de la satisfacción del sponsor, la capacitación y los movimientos de equipo (spec 010, US6).
 */
final class ScorecardDataService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function recordSatisfaction(User $actor, Project $project, int $score, string $date, ?string $comment, ?string $ip = null): SponsorSatisfaction
    {
        $this->assertWritable($project);
        $record = SponsorSatisfaction::query()->create([
            'project_id' => (string) $project->getKey(), 'date' => $date, 'score' => $score,
            'comment' => $comment, 'created_by' => (string) $actor->getKey(),
        ]);
        $this->audit($actor, 'scorecard.satisfaction_recorded', $record, ['score' => $score, 'date' => $date], $ip);

        return $record;
    }

    public function recordTraining(User $actor, Project $project, float $hours, string $date, string $description, ?string $ip = null): TrainingSession
    {
        $this->assertWritable($project);
        $record = TrainingSession::query()->create([
            'project_id' => (string) $project->getKey(), 'date' => $date, 'description' => $description,
            'hours' => $hours, 'created_by' => (string) $actor->getKey(),
        ]);
        $this->audit($actor, 'scorecard.training_recorded', $record, ['hours' => $hours, 'date' => $date], $ip);

        return $record;
    }

    public function recordMovement(User $actor, Project $project, string $type, string $person, string $date, ?string $ip = null): TeamMovement
    {
        $this->assertWritable($project);
        $record = TeamMovement::query()->create([
            'project_id' => (string) $project->getKey(), 'date' => $date, 'type' => $type,
            'person' => $person, 'created_by' => (string) $actor->getKey(),
        ]);
        $this->audit($actor, 'scorecard.movement_recorded', $record, ['type' => $type, 'person' => $person, 'date' => $date], $ip);

        return $record;
    }

    /**
     * Elimina un registro del proyecto (`satisfaccion`, `capacitacion` o `equipo`).
     */
    public function delete(User $actor, Project $project, string $kind, string $id, ?string $ip = null): void
    {
        $this->assertWritable($project);
        $model = match ($kind) {
            'satisfaccion' => SponsorSatisfaction::class,
            'capacitacion' => TrainingSession::class,
            'equipo' => TeamMovement::class,
            default => throw new DomainException('El tipo de registro no existe.'),
        };

        $record = $model::query()->where('project_id', (string) $project->getKey())->find($id);
        if (! $record instanceof Model) {
            throw new DomainException('El registro no existe en este proyecto.');
        }

        $old = $record->toArray();
        $record->delete();
        $this->auditService->record($actor, 'scorecard.record_deleted', 'scorecard', $id, ['kind' => $kind] + $old, null, $ip);
    }

    /**
     * @return array{satisfactions: list<SponsorSatisfaction>, trainings: list<TrainingSession>, movements: list<TeamMovement>}
     */
    public function records(Project $project): array
    {
        $id = (string) $project->getKey();

        return [
            'satisfactions' => SponsorSatisfaction::query()->where('project_id', $id)->orderBy('date')->get()->all(),
            'trainings' => TrainingSession::query()->where('project_id', $id)->orderBy('date')->get()->all(),
            'movements' => TeamMovement::query()->where('project_id', $id)->orderBy('date')->get()->all(),
        ];
    }

    private function assertWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado: los registros son de solo lectura.');
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function audit(User $actor, string $action, Model $record, array $values, ?string $ip): void
    {
        $this->auditService->record($actor, $action, 'scorecard', (string) $record->getKey(), null, $values, $ip);
    }
}
