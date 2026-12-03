<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $rawEmail = env('SEED_SUPERADMIN_EMAIL', 'admin@pmbok.local');
        $email = mb_strtolower(trim(is_string($rawEmail) && $rawEmail !== '' ? $rawEmail : 'admin@pmbok.local'));

        $rawName = env('SEED_SUPERADMIN_NAME', 'Líder PMO');
        $name = is_string($rawName) && trim($rawName) !== '' ? trim($rawName) : 'Líder PMO';

        $rawPassword = env('SEED_SUPERADMIN_PASSWORD', 'CambioObligatorio2026!');
        $password = is_string($rawPassword) && $rawPassword !== '' ? $rawPassword : 'CambioObligatorio2026!';

        if (! User::query()->where('email', $email)->exists()) {
            User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => UserRole::Superadmin->value,
                'is_active' => true,
            ]);
        }

        $this->call(PhaseDeliverableTemplateSeeder::class);

        if (app()->environment('local')) {
            $this->call(InitiationDemoSeeder::class);
        }
    }
}
