<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador delgado para la recuperación y restablecimiento de contraseña.
 */
final class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {}

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(ForgotPasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = is_string($validated['email'] ?? null) ? $validated['email'] : '';

        $this->passwordResetService->requestReset($email, $request->ip());

        return back()->with(
            'status',
            'Si el correo corresponde a una cuenta activa, recibirás un enlace temporal para restablecer tu contraseña.',
        );
    }

    public function resetForm(Request $request, string $token): View
    {
        $rawEmail = $request->query('email', '');
        $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = is_string($validated['email'] ?? null) ? $validated['email'] : '';
        $token = is_string($validated['token'] ?? null) ? $validated['token'] : '';
        $password = is_string($validated['password'] ?? null) ? $validated['password'] : '';

        $updated = $this->passwordResetService->resetPassword($email, $token, $password, $request->ip());

        if (! $updated) {
            return back()
                ->withErrors(['email' => 'El enlace de recuperación es inválido, expiró o ya fue utilizado. Solicita uno nuevo.'])
                ->onlyInput('email');
        }

        return redirect()
            ->route('login')
            ->with('status', 'Tu contraseña se actualizó correctamente. Ya puedes iniciar sesión.');
    }
}
