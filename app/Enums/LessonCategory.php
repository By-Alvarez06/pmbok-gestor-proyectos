<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Categoría de una lección aprendida.
 */
enum LessonCategory: string
{
    case Funciono = 'funciono';
    case NoFunciono = 'no_funciono';
    case Recomendacion = 'recomendacion';

    public function label(): string
    {
        return match ($this) {
            self::Funciono => 'Qué funcionó',
            self::NoFunciono => 'Qué no funcionó',
            self::Recomendacion => 'Recomendación',
        };
    }
}
