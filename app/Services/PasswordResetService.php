<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Gestiona solicitudes y restablecimiento temporal de contraseñas sobre MongoDB.
 */
final class PasswordResetService
{
    public const int EXPIRATION_MINUTES = 60;

    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * Emite un enlace de recuperación de un solo uso solo si el usuario existe y está activo.
     */
    public function requestReset(string $email, ?string $ipAddress = null): void
    {
        $normalizedEmail = mb_strtolower(trim($email));

        /** @var User|null $user */
        $user = User::query()->where('email', $normalizedEmail)->first();

        if (! $user instanceof User || ! $user->isActive()) {
            return;
        }

        PasswordResetToken::query()
            ->where('email', $normalizedEmail)
            ->whereNull('used_at')
            ->delete();

        $rawToken = Str::random(64);
        $now = CarbonImmutable::now('UTC');

        PasswordResetToken::query()->create([
            'email' => $normalizedEmail,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => $now->addMinutes(self::EXPIRATION_MINUTES),
            'used_at' => null,
            'created_at' => $now,
        ]);

        $user->notify(new PasswordResetNotification($rawToken));

        $this->auditService->record(
            actor: $user,
            action: 'auth.password_reset_requested',
            entityType: 'auth',
            entityId: (string) $user->getKey(),
            oldValues: null,
            newValues: ['status' => 'issued'],
            ipAddress: $ipAddress,
        );
    }

    /**
     * Valida el token temporal y actualiza la contraseña del usuario activo.
     */
    public function resetPassword(
        string $email,
        string $rawToken,
        string $newPassword,
        ?string $ipAddress = null,
    ): bool {
        $normalizedEmail = mb_strtolower(trim($email));
        $tokenHash = hash('sha256', $rawToken);

        /** @var PasswordResetToken|null $record */
        $record = PasswordResetToken::query()
            ->where('email', $normalizedEmail)
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $record instanceof PasswordResetToken || $record->used_at !== null) {
            return false;
        }

        $now = CarbonImmutable::now('UTC');
        if ($record->expires_at->lessThanOrEqualTo($now)) {
            return false;
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $normalizedEmail)->first();
        if (! $user instanceof User || ! $user->isActive()) {
            return false;
        }

        $user->update(['password' => $newPassword]);

        $record->update(['used_at' => $now]);

        $this->auditService->record(
            actor: $user,
            action: 'auth.password_reset_completed',
            entityType: 'auth',
            entityId: (string) $user->getKey(),
            oldValues: ['credential_status' => 'anterior'],
            newValues: ['credential_status' => 'actualizada'],
            ipAddress: $ipAddress,
        );

        return true;
    }
}
