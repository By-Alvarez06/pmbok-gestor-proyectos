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
        Schema::connection('mongodb')->table('project_charters', function (Blueprint $collection): void {
            $collection->unique('project_id', 'pc_project_unique');
            $collection->index(['status' => 1], 'pc_status_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('project_charters', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('pc_project_unique');
            $collection->dropIndexIfExists('pc_status_idx');
        });
    }
};
