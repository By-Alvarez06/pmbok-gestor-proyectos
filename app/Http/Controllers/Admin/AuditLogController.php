<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

/**
 * Controlador de solo lectura para la bitácora inmutable de auditoría.
 */
final class AuditLogController extends Controller
{
    private const KNOWN_ACTIONS = [
        'auth.login_succeeded',
        'auth.login_failed',
        'auth.logout',
        'auth.password_reset_requested',
        'auth.password_reset_completed',
        'user.created',
        'user.updated',
        'user.role_changed',
        'user.activated',
        'user.deactivated',
        'access.denied',
    ];

    private const ENTITY_TYPES = [
        'auth' => 'Autenticación',
        'user' => 'Usuario',
        'project' => 'Proyecto',
        'audit_log' => 'Bitácora de auditoría',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $rawActorId = $request->query('actor_id', '');
        $actorId = is_string($rawActorId) ? trim($rawActorId) : '';

        $rawAction = $request->query('action', '');
        $action = is_string($rawAction) ? trim($rawAction) : '';

        $rawEntityType = $request->query('entity_type', '');
        $entityType = is_string($rawEntityType) ? trim($rawEntityType) : '';

        $rawDateFrom = $request->query('date_from', '');
        $dateFrom = is_string($rawDateFrom) ? trim($rawDateFrom) : '';

        $rawDateTo = $request->query('date_to', '');
        $dateTo = is_string($rawDateTo) ? trim($rawDateTo) : '';

        $query = AuditLog::query()->orderByDesc('occurred_at');

        if ($actorId !== '') {
            $query->where('actor_id', $actorId);
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }

        $parsedFrom = $this->parseUtcDate($dateFrom);
        if ($parsedFrom !== null) {
            $query->where('occurred_at', '>=', $parsedFrom->startOfDay());
        }

        $parsedTo = $this->parseUtcDate($dateTo);
        if ($parsedTo !== null) {
            $query->where('occurred_at', '<=', $parsedTo->endOfDay());
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'actors' => User::query()->orderBy('name')->get(),
            'knownActions' => self::KNOWN_ACTIONS,
            'entityTypes' => self::ENTITY_TYPES,
            'filters' => [
                'actor_id' => $actorId,
                'action' => $action,
                'entity_type' => $entityType,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    private function parseUtcDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value, 'UTC');
        } catch (Throwable) {
            return null;
        }
    }
}
