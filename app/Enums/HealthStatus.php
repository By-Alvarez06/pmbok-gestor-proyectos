<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de salud de un proyecto o indicador del CMI.
 */
enum HealthStatus: string
{
    case Verde = 'verde';
    case Ambar = 'ambar';
    case Rojo = 'rojo';
    case Archivado = 'archivado';

    public function label(): string
    {
        return match ($this) {
            self::Verde => 'Verde',
            self::Ambar => 'Ámbar',
            self::Rojo => 'Rojo',
            self::Archivado => 'Archivado',
        };
    }

    /** Mayor número = más grave. */
    public function severity(): int
    {
        return match ($this) {
            self::Archivado => 0,
            self::Verde => 1,
            self::Ambar => 2,
            self::Rojo => 3,
        };
    }

    public function hasAlert(): bool
    {
        return $this === self::Ambar || $this === self::Rojo;
    }
}
