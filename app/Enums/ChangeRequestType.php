<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipo de solicitud de cambio: define la sección de la línea base que modifica.
 */
enum ChangeRequestType: string
{
    case Alcance = 'alcance';
    case Cronograma = 'cronograma';
    case Costo = 'costo';

    public function label(): string
    {
        return match ($this) {
            self::Alcance => 'Alcance',
            self::Cronograma => 'Cronograma',
            self::Costo => 'Costo',
        };
    }

    /** Clave de la sección dentro de la línea base. */
    public function section(): string
    {
        return match ($this) {
            self::Alcance => 'scope',
            self::Cronograma => 'schedule',
            self::Costo => 'cost',
        };
    }
}
