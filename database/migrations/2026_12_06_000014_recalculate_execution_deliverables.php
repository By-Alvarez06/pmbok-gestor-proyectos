<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\ExecutionDeliverableSync;
use Illuminate\Database\Migrations\Migration;

/**
 * Recalcula los entregables gestionados de los proyectos que ya están en Ejecución. Idempotente.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        $sync = app(ExecutionDeliverableSync::class);

        Project::query()
            ->where('status', ProjectStatus::Activo->value)
            ->where('current_phase', ProjectPhase::Ejecucion->value)
            ->get()
            ->each(static fn (Project $project) => $sync->recalculate($project, null, 'migracion_007'));
    }

    public function down(): void
    {
        // Migración de datos: no hay estado previo que restaurar.
    }
};
