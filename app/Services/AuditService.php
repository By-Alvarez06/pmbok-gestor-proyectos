<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Servicio centralizado para registrar eventos inmutables de auditoría sin exponer secretos.
 */
final class AuditService
{
    /**
     * Registra un evento en la bitácora inmutable sanitizando campos sensibles.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        ?User $actor,
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null,
        ?string $fallbackEmail = null,
    ): AuditLog {
        $actorEmail = $actor?->email;
        if ($actorEmail === null && $fallbackEmail !== null && trim($fallbackEmail) !== '') {
            $actorEmail = mb_strtolower(trim($fallbackEmail));
        }

        return AuditLog::query()->create([
            'actor_id' => $actor !== null ? (string) $actor->getKey() : null,
            'actor_name' => $actor?->name,
            'actor_email' => $actorEmail,
            'actor_role' => $actor?->role->value,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues !== null ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues !== null ? $this->sanitize($newValues) : null,
            'ip_address' => $ipAddress,
            'occurred_at' => CarbonImmutable::now('UTC'),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function sanitize(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $sanitized[$key] = '[REDACTADO]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitize($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        return preg_match('/password|token|secret|api_key/i', $key) === 1;
    }
}
