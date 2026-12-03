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
        Schema::connection('mongodb')->table('stakeholders', function (Blueprint $collection): void {
            $collection->index(['project_id' => 1, 'name' => 1], 'sh_project_name_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('stakeholders', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('sh_project_name_idx');
        });
    }
};
