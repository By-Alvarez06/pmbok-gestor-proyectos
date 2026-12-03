<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado para la gestión administrativa de usuarios por el Superadmin.
 */
final class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $rawSearch = $request->query('search', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawRole = $request->query('role', '');
        $role = is_string($rawRole) && in_array($rawRole, UserRole::values(), true) ? $rawRole : '';

        $rawStatus = $request->query('status', '');
        $status = is_string($rawStatus) && in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : '';

        $query = User::query()->orderBy('name');

        if ($search !== '') {
            $query->where(static function ($subQuery) use ($search): void {
                $subQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if ($role !== '') {
            $query->where('role', $role);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return view('admin.users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
            'roles' => UserRole::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, email: string, role: string, password: string} $validated */
        $validated = $request->validated();

        $created = $this->userManagementService->create($actor, $validated, $request->ip());

        return to_route('admin.users.index')
            ->with('status', 'Usuario '.$created->name.' creado correctamente.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [
            'managedUser' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, email: string, role: string} $validated */
        $validated = $request->validated();

        try {
            $updated = $this->userManagementService->update($actor, $user, $validated, $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['user' => $exception->getMessage()]);
        }

        return to_route('admin.users.index')
            ->with('status', 'Usuario '.$updated->name.' actualizado correctamente.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleStatus', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $this->userManagementService->toggleStatus($actor, $user, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['user' => $exception->getMessage()]);
        }

        $actionLabel = $updated->isActive() ? 'activado' : 'desactivado';

        return to_route('admin.users.index')
            ->with('status', 'Usuario '.$updated->name.' '.$actionLabel.' correctamente.');
    }
}
