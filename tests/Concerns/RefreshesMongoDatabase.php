<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection as MongoConnection;

/**
 * Garantiza migraciones/índices en MongoDB y limpia colecciones entre pruebas.
 */
trait RefreshesMongoDatabase
{
    protected static bool $mongoMigrated = false;

    protected function setUpRefreshesMongoDatabase(): void
    {
        if (! static::$mongoMigrated) {
            Artisan::call('migrate', ['--force' => true]);
            static::$mongoMigrated = true;
        }

        $connection = DB::connection('mongodb');
        if (! $connection instanceof MongoConnection) {
            return;
        }

        $database = $connection->getDatabase();
        if (! str_ends_with($database->getDatabaseName(), '_testing')) {
            throw new \RuntimeException(sprintf(
                'Las pruebas solo limpian bases terminadas en "_testing"; se recibió "%s". Revisa MONGODB_DATABASE en phpunit.xml.',
                $database->getDatabaseName(),
            ));
        }

        foreach (['users', 'password_reset_tokens', 'audit_logs', 'projects', 'phase_deliverable_templates', 'phase_transitions', 'project_charters', 'stakeholders', 'project_plans', 'project_tasks', 'work_entries', 'incidents', 'project_deliverables', 'performance_measurements', 'change_requests', 'baseline_versions', 'risk_trackings', 'lessons_learned', 'closure_reports', 'lesson_consolidations', 'cmi_indicator_settings', 'sponsor_satisfactions', 'training_sessions', 'team_movements'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }
}
