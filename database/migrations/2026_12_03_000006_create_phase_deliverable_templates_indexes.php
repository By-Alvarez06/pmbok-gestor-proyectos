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
        Schema::connection('mongodb')->table('phase_deliverable_templates', function (Blueprint $collection): void {
            $collection->unique('code', 'pdt_code_unique');
            $collection->index(['phase' => 1, 'is_active' => 1, 'sort_order' => 1], 'pdt_phase_active_order_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('phase_deliverable_templates', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('pdt_code_unique');
            $collection->dropIndexIfExists('pdt_phase_active_order_idx');
        });
    }
};
