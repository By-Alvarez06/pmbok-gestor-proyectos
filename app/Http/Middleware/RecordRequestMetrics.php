<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Observability\MetricsRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registra cada petición en las métricas de la aplicación al terminar la respuesta (spec 011, FR-002 y FR-004).
 */
final class RecordRequestMetrics
{
    public function __construct(private readonly MetricsRegistry $registry) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('metrics_started_at', hrtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('observability.enabled')) {
            return;
        }

        $route = $request->route()?->uri() ?? 'sin_ruta';
        if (in_array($route, (array) config('observability.excluded_routes'), true)) {
            return;
        }

        $started = $request->attributes->get('metrics_started_at');
        $seconds = is_int($started) ? (hrtime(true) - $started) / 1_000_000_000 : 0.0;
        $statusClass = intdiv($response->getStatusCode(), 100).'xx';

        $this->registry->increment('app_http_requests_total', ['method' => $request->method(), 'status' => $statusClass]);
        $this->registry->observe('app_http_request_duration_seconds', ['route' => '/'.ltrim($route, '/')], $seconds, array_map('floatval', (array) config('observability.buckets')));
        $this->registry->set('app_memory_peak_bytes', [], (float) memory_get_peak_usage(true));
    }
}
