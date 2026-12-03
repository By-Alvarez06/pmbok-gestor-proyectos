<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estados operativos de un proyecto dentro del portafolio.
 */
enum ProjectStatus: string
{
    case Activo = 'activo';
    case Archivado = 'archivado';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Archivado => 'Archivado',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
