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
        Schema::connection('mongodb')->table('closure_reports', function (Blueprint $collection): void {
            $collection->unique(['project_id'], 'cr_project_unique');
        });

        Schema::connection('mongodb')->table('lesson_consolidations', function (Blueprint $collection): void {
            $collection->unique(['project_id'], 'lc_project_unique');
        });

        Schema::connection('mongodb')->table('lessons_learned', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'shared' => 1], 'll_project_shared');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('closure_reports', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('cr_project_unique');
        });

        Schema::connection('mongodb')->table('lesson_consolidations', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('lc_project_unique');
        });

        Schema::connection('mongodb')->table('lessons_learned', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('ll_project_shared');
        });
    }
};
