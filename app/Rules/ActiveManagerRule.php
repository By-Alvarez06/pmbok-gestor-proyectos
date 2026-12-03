<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida que el gerente seleccionado exista, esté activo y tenga rol Administrador.
 */
final class ActiveManagerRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('Debes seleccionar un gerente responsable válido.');

            return;
        }

        $manager = User::query()->find(trim($value));

        if (! $manager instanceof User || ! $manager->isActive() || ! $manager->isAdministrador()) {
            $fail('El gerente asignado debe ser un usuario activo con rol Administrador.');
        }
    }
}
