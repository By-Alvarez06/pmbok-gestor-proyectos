<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro de la spec 010 (CMI completo).
 *
 * @property string $key
 * @property float $target
 * @property float $warning
 * @property float $critical
 * @property string|null $updated_by
 */
class CmiIndicatorSetting extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'cmi_indicator_settings';

    protected $fillable = ['key', 'target', 'warning', 'critical', 'updated_by'];
}
