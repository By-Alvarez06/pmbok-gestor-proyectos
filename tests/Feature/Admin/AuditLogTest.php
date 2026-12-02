<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('muestra la bitácora paginada en orden cronológico inverso y aplica filtros al Superadmin', function (): void {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Líder PMO']);
    $manager = User::factory()->administrador()->create(['name' => 'Gerente Norte']);

    foreach (range(1, 26) as $index) {
        AuditLog::query()->create([
            'actor_id' => (string) $superadmin->getKey(),
            'actor_name' => $superadmin->name,
            'actor_email' => $superadmin->email,
            'actor_role' => $superadmin->role->value,
            'action' => 'user.updated',
            'entity_type' => 'user',
            'entity_id' => 'user-'.$index,
            'new_values' => [
                'sequence' => sprintf('Evento-%02d', $index),
                'password' => '[REDACTADO]',
            ],
            'ip_address' => '127.0.0.1',
            'occurred_at' => CarbonImmutable::parse('2026-12-01 10:00:00', 'UTC')->addMinutes($index),
        ]);
    }

    AuditLog::query()->create([
        'actor_id' => (string) $manager->getKey(),
        'actor_name' => $manager->name,
        'actor_email' => $manager->email,
        'actor_role' => $manager->role->value,
        'action' => 'access.denied',
        'entity_type' => 'project',
        'entity_id' => 'proj-99',
        'new_values' => ['path' => '/proyectos/proj-99', 'token' => '[REDACTADO]'],
        'ip_address' => '10.0.0.2',
        'occurred_at' => CarbonImmutable::parse('2026-12-02 15:30:00', 'UTC'),
    ]);

    // Página 1 muestra lo más reciente primero y no mezcla secretos en texto plano
    $response = $this->actingAs($superadmin)->get('/admin/auditoria');
    $response->assertOk()
        ->assertSee('Bitácora de auditoría')
        ->assertSee('access.denied')
        ->assertSee('Evento-26')
        ->assertDontSee('Evento-01');

    // Página 2 incluye el evento más antiguo
    $this->actingAs($superadmin)
        ->get('/admin/auditoria?page=2')
        ->assertOk()
        ->assertSee('Evento-01');

    // Filtros combinados por actor, acción, entidad y rango de fechas
    $query = http_build_query([
        'actor_id' => (string) $manager->getKey(),
        'action' => 'access.denied',
        'entity_type' => 'project',
        'date_from' => '2026-12-02',
        'date_to' => '2026-12-02',
    ]);

    $this->actingAs($superadmin)
        ->get('/admin/auditoria?'.$query)
        ->assertOk()
        ->assertSee('Gerente Norte')
        ->assertSee('/proyectos/proj-99')
        ->assertDontSee('Evento-26');
});

it('deniega con 403 y audita intentos de acceso de un Administrador a la bitácora', function (): void {
    $manager = User::factory()->administrador()->create();

    $this->actingAs($manager)
        ->get('/admin/auditoria')
        ->assertForbidden();

    $denied = AuditLog::query()
        ->where('action', 'access.denied')
        ->where('entity_type', 'audit_log')
        ->where('actor_id', (string) $manager->getKey())
        ->first();

    expect($denied)->not->toBeNull();
});
