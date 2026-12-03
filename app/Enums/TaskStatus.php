<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Columna del tablero Kanban de ejecución.
 */
enum TaskStatus: string
{
    case PorHacer = 'por_hacer';
    case EnCurso = 'en_curso';
    case Bloqueada = 'bloqueada';
    case Hecha = 'hecha';

    public function label(): string
    {
        return match ($this) {
            self::PorHacer => 'Por hacer',
            self::EnCurso => 'En curso',
            self::Bloqueada => 'Bloqueada',
            self::Hecha => 'Hecha',
        };
    }
}
