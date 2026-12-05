<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Observability\MetricsRegistry;
use App\Observability\PrometheusRenderer;
use App\Services\HealthCheckService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Punto de métricas para Prometheus, protegido por token de portador (spec 011, FR-001).
 */
final class MetricsController extends Controller
{
    public function __construct(
        private readonly MetricsRegistry $registry,
        private readonly PrometheusRenderer $renderer,
        private readonly HealthCheckService $health,
    ) {}

    public function show(Request $request): Response
    {
        $token = config('observability.token');
        if (! is_string($token) || $token === '') {
            abort(404);
        }

        if (! hash_equals($token, (string) $request->bearerToken())) {
            return response('No autorizado.', 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $mongoUp = 0.0;
        foreach ($this->health->check()->checks as $check) {
            if ($check->name === 'mongodb' && $check->status === 'ok') {
                $mongoUp = 1.0;
            }
        }

        $snapshot = $this->registry->snapshot();
        $snapshot['gauges']['app_up'][''] = ['labels' => [], 'value' => 1.0];
        $snapshot['gauges']['app_mongodb_up'][''] = ['labels' => [], 'value' => $mongoUp];

        return response($this->renderer->render($snapshot), 200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']);
    }
}
