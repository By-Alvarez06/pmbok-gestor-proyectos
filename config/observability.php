<?php

declare(strict_types=1);

/*
| Observabilidad (spec 011). Sin METRICS_TOKEN el punto /metrics no existe (404).
*/
return [
    'enabled' => (bool) env('METRICS_ENABLED', true),
    'token' => env('METRICS_TOKEN'),
    'storage_path' => env('METRICS_STORAGE_PATH', storage_path('framework/metrics.json')),
    'buckets' => [0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0],
    'excluded_routes' => ['metrics', 'health'],
];
