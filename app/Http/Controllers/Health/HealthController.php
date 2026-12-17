<?php

declare(strict_types=1);

namespace App\Http\Controllers\Health;

use App\Enums\HealthStatus;
use App\Http\Controllers\Controller;
use App\Services\Health\HealthService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class HealthController extends Controller
{
    public function __construct(private readonly HealthService $health) {}

    /**
     * GET /api/health — 200 when every dependency (database, redis)
     * answers a ping, 503 otherwise (for load balancers / orchestrators).
     */
    public function show(): JsonResponse
    {
        $report = $this->health->report();

        return new JsonResponse(
            $report,
            $report->status() === HealthStatus::Up ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }
}
