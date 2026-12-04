<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\ControlDeliverableSync;
use Illuminate\Database\Migrations\Migration;

/**
 * Recalcula los entregables gestionados de los proyectos que ya están en Seguimiento y control. Idempotente.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        $sync = app(ControlDeliverableSync::class);

        Project::query()
            ->where('status', ProjectStatus::Activo->value)
            ->where('current_phase', ProjectPhase::SeguimientoControl->value)
            ->get()
            ->each(static fn (Project $project) => $sync->recalculate($project, null, 'migracion_008'));
    }

    public function down(): void
    {
        // Migración de datos: no hay estado previo que restaurar.
    }
};
