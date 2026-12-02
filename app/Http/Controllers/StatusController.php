<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Controlador delgado para la página pública de estado y el endpoint /health.
 */
final class StatusController extends Controller
{
    public function show(HealthCheckService $healthCheck): Response
    {
        $status = $healthCheck->check();
        $httpCode = $status->isOperational() ? 200 : 503;

        return response()
            ->view('status', ['health' => $status], $httpCode)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function health(HealthCheckService $healthCheck): JsonResponse
    {
        $status = $healthCheck->check();
        $httpCode = $status->isOperational() ? 200 : 503;

        return response()->json($status->toHealthArray(), $httpCode);
    }
}
