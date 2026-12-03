<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Cuadrantes de la matriz de poder e interés, derivados de los niveles del interesado.
 */
enum StakeholderQuadrant: string
{
    case GestionarDeCerca = 'gestionar_de_cerca';
    case MantenerSatisfecho = 'mantener_satisfecho';
    case MantenerInformado = 'mantener_informado';
    case Monitorear = 'monitorear';

    public static function fromLevels(InfluenceLevel $power, InfluenceLevel $interest): self
    {
        return match (true) {
            $power === InfluenceLevel::Alto && $interest === InfluenceLevel::Alto => self::GestionarDeCerca,
            $power === InfluenceLevel::Alto => self::MantenerSatisfecho,
            $interest === InfluenceLevel::Alto => self::MantenerInformado,
            default => self::Monitorear,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::GestionarDeCerca => 'Gestionar de cerca',
            self::MantenerSatisfecho => 'Mantener satisfecho',
            self::MantenerInformado => 'Mantener informado',
            self::Monitorear => 'Monitorear',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::GestionarDeCerca => 'Poder alto e interés alto',
            self::MantenerSatisfecho => 'Poder alto e interés bajo',
            self::MantenerInformado => 'Poder bajo e interés alto',
            self::Monitorear => 'Poder bajo e interés bajo',
        };
    }

    public function suggestedStrategy(): string
    {
        return match ($this) {
            self::GestionarDeCerca => 'Gestionar de cerca: involucrar activamente en las decisiones clave.',
            self::MantenerSatisfecho => 'Mantener satisfecho: consultar en hitos y cuidar sus expectativas.',
            self::MantenerInformado => 'Mantener informado: comunicar avances con regularidad.',
            self::Monitorear => 'Monitorear: seguimiento ocasional con mínimo esfuerzo.',
        };
    }
}
