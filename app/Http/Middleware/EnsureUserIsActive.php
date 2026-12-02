<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Expulsa de inmediato a usuarios autenticados cuya cuenta haya sido desactivada.
 */
final class EnsureUserIsActive
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            $this->auditService->record(
                actor: $user,
                action: 'auth.session_revoked',
                entityType: 'auth',
                entityId: (string) $user->getKey(),
                oldValues: ['is_active' => true],
                newValues: ['is_active' => false],
                ipAddress: $request->ip(),
            );

            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Tu cuenta ha sido desactivada. Contacta al líder de la PMO.']);
        }

        return $next($request);
    }
}
