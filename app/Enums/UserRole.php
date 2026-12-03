<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Roles funcionales admitidos en la plataforma PMBOK.
 */
enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Administrador = 'administrador';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin (Líder PMO)',
            self::Administrador => 'Administrador (Gerente de proyecto)',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }
}
