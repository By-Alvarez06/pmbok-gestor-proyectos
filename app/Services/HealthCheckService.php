<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ServiceCheckResult;
use App\Support\SystemHealthStatus;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MongoDB\Laravel\Connection as MongoConnection;
use RuntimeException;
use Throwable;

/**
 * Verifica el estado operativo de la aplicación y la conectividad con MongoDB.
 */
final class HealthCheckService
{
    /** @var (Closure(): mixed)|null */
    private ?Closure $mongoPing;

    private string $appVersion;

    private string $environment;

    /**
     * @param  (Closure(): mixed)|null  $mongoPing
     */
    public function __construct(
        ?Closure $mongoPing = null,
        ?string $appVersion = null,
        ?string $environment = null,
    ) {
        $this->mongoPing = $mongoPing;

        $configuredVersion = $appVersion ?? config('app.version', '0.1.0');
        $this->appVersion = is_string($configuredVersion) && trim($configuredVersion) !== ''
            ? $configuredVersion
            : '0.1.0';

        $resolvedEnv = $environment ?? (string) app()->environment();
        $this->environment = trim($resolvedEnv) !== ''
            ? $resolvedEnv
            : 'production';
    }

    public function check(): SystemHealthStatus
    {
        $checkedAt = CarbonImmutable::now('UTC');

        $applicationCheck = new ServiceCheckResult(
            name: 'application',
            label: 'Aplicación web',
            status: 'ok',
            message: 'Aplicación operativa.',
            latencyMs: null,
        );

        $mongoCheck = $this->checkMongoDb();

        $overallStatus = $mongoCheck->status === 'ok' ? 'operational' : 'degraded';

        return new SystemHealthStatus(
            overallStatus: $overallStatus,
            checkedAt: $checkedAt,
            appVersion: $this->appVersion,
            environment: $this->environment,
            checks: [$applicationCheck, $mongoCheck],
        );
    }

    private function checkMongoDb(): ServiceCheckResult
    {
        $startedAt = hrtime(true);

        try {
            $this->executePing();
            $elapsedMs = (int) max(0, round((hrtime(true) - $startedAt) / 1_000_000));

            return new ServiceCheckResult(
                name: 'mongodb',
                label: 'Almacenamiento (MongoDB)',
                status: 'ok',
                message: 'Conexión verificada correctamente.',
                latencyMs: $elapsedMs,
            );
        } catch (Throwable $exception) {
            Log::warning('Error al verificar conectividad con MongoDB en página de estado.', [
                'exception_class' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return new ServiceCheckResult(
                name: 'mongodb',
                label: 'Almacenamiento (MongoDB)',
                status: 'error',
                message: 'No se pudo establecer conexión con el almacenamiento en este momento.',
                latencyMs: null,
            );
        }
    }

    private function executePing(): void
    {
        if ($this->mongoPing !== null) {
            ($this->mongoPing)();

            return;
        }

        $connection = DB::connection('mongodb');
        if (! $connection instanceof MongoConnection) {
            throw new RuntimeException('La conexión configurada no corresponde al controlador MongoDB.');
        }

        $connection->getDatabase()->command(['ping' => 1]);
    }
}
