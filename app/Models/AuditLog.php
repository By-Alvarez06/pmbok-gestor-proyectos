<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro histórico e inmutable de eventos relevantes del sistema.
 *
 * @property string $id
 * @property string|null $actor_id
 * @property string|null $actor_name
 * @property string|null $actor_email
 * @property string|null $actor_role
 * @property string $action
 * @property string $entity_type
 * @property string|null $entity_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip_address
 * @property CarbonInterface $occurred_at
 */
class AuditLog extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'audit_logs';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_email',
        'actor_role',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'ip_address',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Los registros de auditoría son inmutables y no pueden modificarse.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Los registros de auditoría son inmutables y no pueden eliminarse.');
        });
    }
}
