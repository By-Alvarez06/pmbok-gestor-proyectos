<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('responde de forma neutra sin emitir enlace cuando el correo no existe o está inactivo', function (): void {
    Notification::fake();

    User::factory()->inactive()->create([
        'email' => 'inactivo@pmbok.local',
    ]);

    $this->post('/contrasena/olvide', ['email' => 'noexiste@pmbok.local'])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->post('/contrasena/olvide', ['email' => 'inactivo@pmbok.local'])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertNothingSent();
    expect(PasswordResetToken::query()->count())->toBe(0);
});

it('emite enlace temporal de un solo uso y permite restablecer la contraseña dentro de 60 minutos', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'gerente@pmbok.local',
        'password' => 'ClaveAnterior123!',
    ]);

    $this->post('/contrasena/olvide', ['email' => 'GERENTE@PMBOK.LOCAL'])
        ->assertRedirect()
        ->assertSessionHas('status');

    $capturedToken = null;
    Notification::assertSentTo($user, PasswordResetNotification::class, function (PasswordResetNotification $notification) use (&$capturedToken): bool {
        $capturedToken = $notification->token;

        return true;
    });

    expect($capturedToken)->toBeString()->not->toBeEmpty();

    $record = PasswordResetToken::query()->where('email', 'gerente@pmbok.local')->first();
    expect($record)->not->toBeNull()
        ->and($record?->token_hash)->toBe(hash('sha256', (string) $capturedToken))
        ->and($record?->used_at)->toBeNull();

    $this->get('/contrasena/restablecer/'.$capturedToken.'?email=gerente@pmbok.local')
        ->assertOk()
        ->assertSee('Restablecer contraseña');

    $this->post('/contrasena/restablecer', [
        'token' => $capturedToken,
        'email' => 'gerente@pmbok.local',
        'password' => 'NuevaClaveSegura456!',
        'password_confirmation' => 'NuevaClaveSegura456!',
    ])
        ->assertRedirect('/login')
        ->assertSessionHas('status');

    $user->refresh();
    $record?->refresh();

    expect(Hash::check('NuevaClaveSegura456!', $user->password))->toBeTrue()
        ->and($record?->used_at)->not->toBeNull();

    // Rechaza reutilización del mismo token
    $this->from('/contrasena/restablecer/'.$capturedToken)
        ->post('/contrasena/restablecer', [
            'token' => $capturedToken,
            'email' => 'gerente@pmbok.local',
            'password' => 'OtraClave789!',
            'password_confirmation' => 'OtraClave789!',
        ])
        ->assertSessionHasErrors('email');

    // Auditoría sanitizada sin secretos
    $completedLog = AuditLog::query()->where('action', 'auth.password_reset_completed')->first();
    expect($completedLog)->not->toBeNull()
        ->and($completedLog?->new_values)->toBe(['credential_status' => 'actualizada'])
        ->and(json_encode($completedLog?->toArray()))->not->toContain((string) $capturedToken)
        ->and(json_encode($completedLog?->toArray()))->not->toContain('NuevaClaveSegura456!');
});

it('rechaza enlaces de recuperación expirados después de 60 minutos sin cambiar la contraseña', function (): void {
    $user = User::factory()->create([
        'email' => 'expirado@pmbok.local',
        'password' => 'ClaveOriginal123!',
    ]);

    $rawToken = str_repeat('a', 64);

    PasswordResetToken::query()->create([
        'email' => 'expirado@pmbok.local',
        'token_hash' => hash('sha256', $rawToken),
        'expires_at' => CarbonImmutable::now('UTC')->subMinutes(5),
        'used_at' => null,
        'created_at' => CarbonImmutable::now('UTC')->subMinutes(65),
    ]);

    $this->post('/contrasena/restablecer', [
        'token' => $rawToken,
        'email' => 'expirado@pmbok.local',
        'password' => 'NuevaClaveNoAplicada123!',
        'password_confirmation' => 'NuevaClaveNoAplicada123!',
    ])->assertSessionHasErrors('email');

    $user->refresh();
    expect(Hash::check('ClaveOriginal123!', $user->password))->toBeTrue();
});
