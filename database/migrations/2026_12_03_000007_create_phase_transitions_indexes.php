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
        Schema::connection('mongodb')->table('phase_transitions', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'status' => 1, 'requested_at' => -1], 'pt_project_status_requested_idx');
            $collection->index(['status' => 1, 'requested_at' => -1], 'pt_status_requested_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('phase_transitions', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('pt_project_status_requested_idx');
            $collection->dropIndexIfExists('pt_status_requested_idx');
        });
    }
};
