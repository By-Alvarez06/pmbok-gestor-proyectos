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
        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection): void {
            $collection->index(['occurred_at' => -1], 'audit_occurred_at_desc_idx');
            $collection->index(['actor_id' => 1, 'occurred_at' => -1], 'audit_actor_occurred_idx');
            $collection->index(['action' => 1, 'occurred_at' => -1], 'audit_action_occurred_idx');
            $collection->index(['entity_type' => 1, 'entity_id' => 1, 'occurred_at' => -1], 'audit_entity_occurred_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('audit_occurred_at_desc_idx');
            $collection->dropIndexIfExists('audit_actor_occurred_idx');
            $collection->dropIndexIfExists('audit_action_occurred_idx');
            $collection->dropIndexIfExists('audit_entity_occurred_idx');
        });
    }
};
