<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un entregable del proyecto frente al cliente. Un rechazo vuelve a `EnTrabajo`
 * y queda registrado como decisión.
 */
enum DeliverableAcceptanceStatus: string
{
    case EnTrabajo = 'en_trabajo';
    case Presentado = 'presentado';
    case Aceptado = 'aceptado';

    public function label(): string
    {
        return match ($this) {
            self::EnTrabajo => 'En trabajo',
            self::Presentado => 'Presentado',
            self::Aceptado => 'Aceptado',
        };
    }
}
