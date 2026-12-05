<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoPortfolioSeeder;
use Illuminate\Console\Command;

/**
 * Carga los datos del sistema y de demostración con un solo comando (spec 012, US3).
 */
final class LoadDemoData extends Command
{
    protected $signature = 'demo:cargar {--fresh : Recrea la base de datos antes de cargar} {--force : Permite ejecutarlo en producción}';

    protected $description = 'Carga el Superadmin, 3 gerentes y 5 proyectos de demostración en distintas fases y estados de salud';

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->components->error('Este comando carga datos de demostración y no se ejecuta en producción sin --force.');

            return self::FAILURE;
        }

        $this->call($this->option('fresh') ? 'migrate:fresh' : 'migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => DemoPortfolioSeeder::class, '--force' => true]);

        $password = (string) config('demo.manager_password');
        $adminPassword = (string) config('demo.superadmin_password');

        $rows = [];
        foreach (User::query()->orderBy('role')->orderBy('email')->get() as $user) {
            $rows[] = [$user->role->value, $user->email, $user->role->value === 'superadmin' ? $adminPassword : $password];
        }

        $this->components->info('Demostración cargada. Credenciales:');
        $this->table(['Rol', 'Correo', 'Contraseña'], $rows);

        return self::SUCCESS;
    }
}
