<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Observability\MetricsRegistry;
use App\Policies\AuditLogPolicy;
use App\Policies\PhaseDeliverableTemplatePolicy;
use App\Policies\ProjectPolicy;
use App\Policies\UserPolicy;
use App\Services\ClosureApprovalGuard;
use App\Services\ClosureSnapshot;
use App\Services\ControlSnapshot;
use App\Services\ExecutionSnapshot;
use App\Services\InitiationSnapshot;
use App\Services\PhaseEngineService;
use App\Services\PlanningSnapshot;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const string SNAPSHOT_CONTRIBUTORS_TAG = 'phase.snapshot_contributors';

    public const string APPROVAL_GUARDS_TAG = 'phase.approval_guards';

    public function register(): void
    {
        $this->app->bind(MetricsRegistry::class, static fn (): MetricsRegistry => new MetricsRegistry((string) config('observability.storage_path')));

        $this->app->tag([InitiationSnapshot::class, PlanningSnapshot::class, ExecutionSnapshot::class, ControlSnapshot::class, ClosureSnapshot::class], self::SNAPSHOT_CONTRIBUTORS_TAG);

        $this->app->when(PhaseEngineService::class)
            ->needs('$snapshotContributors')
            ->giveTagged(self::SNAPSHOT_CONTRIBUTORS_TAG);

        $this->app->tag([ClosureApprovalGuard::class], self::APPROVAL_GUARDS_TAG);

        $this->app->when(PhaseEngineService::class)
            ->needs('$approvalGuards')
            ->giveTagged(self::APPROVAL_GUARDS_TAG);
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(PhaseDeliverableTemplate::class, PhaseDeliverableTemplatePolicy::class);
        RateLimiter::for('login', static function (Request $request): Limit {
            $rawEmail = $request->input('email', '');
            $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('password-reset', static function (Request $request): Limit {
            $rawEmail = $request->input('email', '');
            $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';

            return Limit::perMinute(5)->by('reset|'.$email.'|'.$request->ip());
        });
    }
}
