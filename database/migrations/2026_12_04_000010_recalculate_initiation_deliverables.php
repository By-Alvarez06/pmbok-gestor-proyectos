<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\InitiationDeliverableSync;
use Illuminate\Database\Migrations\Migration;

/**
 * Recalcula los entregables gestionados de los proyectos que ya están en Inicio (research R8). Idempotente.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        $sync = app(InitiationDeliverableSync::class);

        Project::query()
            ->where('status', ProjectStatus::Activo->value)
            ->where('current_phase', ProjectPhase::Inicio->value)
            ->get()
            ->each(static fn (Project $project) => $sync->recalculate($project, null, 'migracion_004'));
    }

    public function down(): void
    {
        // Migración de datos: no hay estado previo que restaurar.
    }
};
