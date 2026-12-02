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
        Schema::connection('mongodb')->table('projects', function (Blueprint $collection): void {
            $collection->unique('code', 'projects_code_unique');
            $collection->index(['manager_id' => 1, 'status' => 1], 'projects_manager_status_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('projects', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('projects_code_unique');
            $collection->dropIndexIfExists('projects_manager_status_idx');
        });
    }
};
