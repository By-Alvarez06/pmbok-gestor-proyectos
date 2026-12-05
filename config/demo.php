<?php

declare(strict_types=1);

/*
| Credenciales mostradas por `php artisan demo:cargar` (spec 012). Deben coincidir con las que usan los seeders.
*/
return [
    'manager_password' => env('SEED_DEMO_PASSWORD') ?: 'DemoGerente2026!',
    'superadmin_password' => env('SEED_SUPERADMIN_PASSWORD') ?: 'CambioObligatorio2026!',
];
