<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controlador delgado de inicio y cierre de sesión.
 */
final class LoginController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = is_string($validated['email'] ?? null) ? $validated['email'] : '';
        $password = is_string($validated['password'] ?? null) ? $validated['password'] : '';

        /** @var User|null $candidate */
        $candidate = User::query()->where('email', $email)->first();

        if ($candidate instanceof User && ! $candidate->isActive()) {
            $this->auditService->record(
                actor: $candidate,
                action: 'auth.login_failed',
                entityType: 'auth',
                entityId: (string) $candidate->getKey(),
                oldValues: null,
                newValues: ['reason' => 'inactive_account'],
                ipAddress: $request->ip(),
            );

            return back()
                ->withErrors(['email' => 'Las credenciales proporcionadas no son válidas o la cuenta está desactivada.'])
                ->onlyInput('email');
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => true])) {
            $this->auditService->record(
                actor: $candidate,
                action: 'auth.login_failed',
                entityType: 'auth',
                entityId: $candidate instanceof User ? (string) $candidate->getKey() : null,
                oldValues: null,
                newValues: ['reason' => 'invalid_credentials'],
                ipAddress: $request->ip(),
                fallbackEmail: $email,
            );

            return back()
                ->withErrors(['email' => 'Las credenciales proporcionadas no son válidas o la cuenta está desactivada.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        /** @var User $authenticated */
        $authenticated = $request->user();
        $loginAt = CarbonImmutable::now('UTC');
        $authenticated->update(['last_login_at' => $loginAt]);

        $this->auditService->record(
            actor: $authenticated,
            action: 'auth.login_succeeded',
            entityType: 'auth',
            entityId: (string) $authenticated->getKey(),
            oldValues: null,
            newValues: [
                'role' => $authenticated->role->value,
                'last_login_at' => $loginAt->toIso8601ZuluString(),
            ],
            ipAddress: $request->ip(),
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $actor = $user instanceof User ? $user : null;

        $this->auditService->record(
            actor: $actor,
            action: 'auth.logout',
            entityType: 'auth',
            entityId: $actor !== null ? (string) $actor->getKey() : null,
            oldValues: null,
            newValues: null,
            ipAddress: $request->ip(),
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Has cerrado sesión correctamente.');
    }
}
