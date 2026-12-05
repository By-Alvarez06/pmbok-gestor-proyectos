<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Perspectivas del cuadro de mando integral (spec 010).
 */
enum CmiPerspective: string
{
    case Financiera = 'financiera';
    case Cliente = 'cliente';
    case Procesos = 'procesos';
    case Aprendizaje = 'aprendizaje';

    public function label(): string
    {
        return match ($this) {
            self::Financiera => 'Financiera',
            self::Cliente => 'Cliente e interesados',
            self::Procesos => 'Procesos internos',
            self::Aprendizaje => 'Aprendizaje y crecimiento',
        };
    }
}
