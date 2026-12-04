<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('project_tasks', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'status' => 1], 'pt_project_status');
        });

        Schema::connection('mongodb')->table('work_entries', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'date' => 1], 'we_project_date');
            $collection->index('task_id', 'we_task');
        });

        Schema::connection('mongodb')->table('incidents', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'status' => 1, 'priority' => 1], 'inc_project_status_priority');
        });

        Schema::connection('mongodb')->table('project_deliverables', function (Blueprint $collection): void {
            $collection->unique(['project_id', 'scope_item_id'], 'pd_project_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('project_tasks', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('pt_project_status');
        });

        Schema::connection('mongodb')->table('work_entries', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('we_project_date');
            $collection->dropIndexIfExists('we_task');
        });

        Schema::connection('mongodb')->table('incidents', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('inc_project_status_priority');
        });

        Schema::connection('mongodb')->table('project_deliverables', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('pd_project_scope_unique');
        });
    }
};
