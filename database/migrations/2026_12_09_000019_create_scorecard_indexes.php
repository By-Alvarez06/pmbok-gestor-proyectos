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
        Schema::connection('mongodb')->table('cmi_indicator_settings', function (Blueprint $collection): void {
            $collection->unique(['key'], 'cis_key_unique');
        });

        foreach (['sponsor_satisfactions' => 'ss_project_date', 'training_sessions' => 'ts_project_date', 'team_movements' => 'tm_project_date'] as $table => $name) {
            Schema::connection('mongodb')->table($table, function (Blueprint $collection) use ($name): void {
                $collection->index(['project_id' => 1, 'date' => 1], $name);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('cmi_indicator_settings', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('cis_key_unique');
        });

        foreach (['sponsor_satisfactions' => 'ss_project_date', 'training_sessions' => 'ts_project_date', 'team_movements' => 'tm_project_date'] as $table => $name) {
            Schema::connection('mongodb')->table($table, function (Blueprint $collection) use ($name): void {
                $collection->dropIndexIfExists($name);
            });
        }
    }
};
