<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RecordRequestMetrics;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
        ]);

        $middleware->append(RecordRequestMetrics::class);
        $middleware->redirectGuestsTo(static fn (): string => route('login'));
        $middleware->redirectUsersTo(static fn (): string => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) {
            $user = $request->user();
            $actor = $user instanceof User ? $user : null;

            $entityType = match (true) {
                $request->is('admin/usuarios*') => 'user',
                $request->is('admin/auditoria*') => 'audit_log',
                $request->is('admin/entregables*') => 'deliverable_template',
                $request->is('cmi*', 'admin/cmi*', 'proyectos/*/cmi*') => 'cmi',
                $request->is('proyectos/*/planificacion*') => 'project_plan',
                $request->is('proyectos/*/ejecucion*') => 'project_execution',
                $request->is('proyectos/*/seguimiento*') => 'project_control',
                $request->is('proyectos/*/cierre*') => 'project_closure',
                $request->is('proyectos/*/acta*') => 'project_charter',
                $request->is('proyectos/*/interesados*') => 'stakeholder',
                $request->is('admin/proyectos*', 'proyectos*') => 'project',
                default => 'auth',
            };

            app(AuditService::class)->record(
                actor: $actor,
                action: 'access.denied',
                entityType: $entityType,
                entityId: null,
                oldValues: null,
                newValues: [
                    'path' => '/'.ltrim($request->path(), '/'),
                    'method' => $request->method(),
                    'reason' => 'forbidden',
                ],
                ipAddress: $request->ip(),
            );

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Acceso denegado.'], 403);
            }

            return response()
                ->view('errors.403', [], 403)
                ->header('Content-Type', 'text/html; charset=UTF-8');
        });
    })->create();
