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
        Schema::connection('mongodb')->table('users', function (Blueprint $collection): void {
            $collection->unique('email', 'users_email_unique');
            $collection->index(['role' => 1, 'is_active' => 1], 'users_role_active_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('users_email_unique');
            $collection->dropIndexIfExists('users_role_active_idx');
        });
    }
};
