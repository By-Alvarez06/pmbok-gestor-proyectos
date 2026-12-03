<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Prioridad de un incidente de ejecución.
 */
enum IncidentPriority: string
{
    case Critica = 'critica';
    case Alta = 'alta';
    case Media = 'media';
    case Baja = 'baja';

    public function label(): string
    {
        return match ($this) {
            self::Critica => 'Crítica',
            self::Alta => 'Alta',
            self::Media => 'Media',
            self::Baja => 'Baja',
        };
    }
}
