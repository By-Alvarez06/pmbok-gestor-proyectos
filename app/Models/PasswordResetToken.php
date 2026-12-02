<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro temporal de recuperación de contraseña de un solo uso (TTL 60 minutos).
 *
 * @property string $id
 * @property string $email
 * @property string $token_hash
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $used_at
 * @property CarbonInterface $created_at
 */
class PasswordResetToken extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'password_reset_tokens';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'email',
        'token_hash',
        'expires_at',
        'used_at',
        'created_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: static fn (string $value): string => mb_strtolower(trim($value)),
        );
    }
}
