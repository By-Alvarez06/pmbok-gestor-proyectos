<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estados del acta de constitución del proyecto.
 */
enum CharterStatus: string
{
    case Borrador = 'borrador';
    case ListaParaAprobacion = 'lista_para_aprobacion';
    case Aprobada = 'aprobada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::ListaParaAprobacion => 'Lista para aprobación',
            self::Aprobada => 'Aprobada',
        };
    }
}
