<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enfoque de desarrollo elegido para el proyecto.
 */
enum DevelopmentApproach: string
{
    case Predictivo = 'predictivo';
    case Agil = 'agil';
    case Hibrido = 'hibrido';

    public function label(): string
    {
        return match ($this) {
            self::Predictivo => 'Predictivo',
            self::Agil => 'Ágil',
            self::Hibrido => 'Híbrido',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Predictivo => 'Alcance definido al inicio y descompuesto en una EDT con código.',
            self::Agil => 'Alcance como backlog priorizado que evoluciona por iteraciones.',
            self::Hibrido => 'Combina una EDT para lo estable y backlog para lo incierto.',
        };
    }
}
