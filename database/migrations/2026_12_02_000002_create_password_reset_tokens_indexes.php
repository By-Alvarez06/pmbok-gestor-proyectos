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
        Schema::connection('mongodb')->table('password_reset_tokens', function (Blueprint $collection): void {
            $collection->unique('token_hash', 'prt_token_hash_unique');
            $collection->index('email', 'prt_email_idx');
            $collection->index(['expires_at' => 1], 'prt_expires_ttl_idx', null, ['expireAfterSeconds' => 0]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('password_reset_tokens', function (Blueprint $collection): void {
            $collection->dropIndexIfExists('prt_token_hash_unique');
            $collection->dropIndexIfExists('prt_email_idx');
            $collection->dropIndexIfExists('prt_expires_ttl_idx');
        });
    }
};
