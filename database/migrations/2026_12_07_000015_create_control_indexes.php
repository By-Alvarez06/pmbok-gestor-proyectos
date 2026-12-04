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
        Schema::connection('mongodb')->table('baseline_versions', function (Blueprint $collection): void {
            $collection->unique(['project_id', 'number'], 'bv_project_number_unique');
        });

        Schema::connection('mongodb')->table('change_requests', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'status' => 1], 'cr_project_status');
        });

        Schema::connection('mongodb')->table('performance_measurements', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'cutoff_date' => 1], 'pm_project_cutoff');
        });

        // Único solo para riesgos del plan: los riesgos nuevos tienen risk_id nulo.
        Schema::connection('mongodb')->table('risk_trackings', function (Blueprint $collection): void {
            $collection->unique(['project_id', 'risk_id'], 'rt_project_risk_unique', null, ['partialFilterExpression' => ['risk_id' => ['$type' => 'string']]]);
        });

        Schema::connection('mongodb')->table('lessons_learned', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'category' => 1], 'll_project_category');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('baseline_versions', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('bv_project_number_unique');
        });

        Schema::connection('mongodb')->table('change_requests', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('cr_project_status');
        });

        Schema::connection('mongodb')->table('performance_measurements', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('pm_project_cutoff');
        });

        Schema::connection('mongodb')->table('risk_trackings', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('rt_project_risk_unique');
        });

        Schema::connection('mongodb')->table('lessons_learned', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('ll_project_category');
        });
    }
};
