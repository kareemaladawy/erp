<?php

declare(strict_types=1);

use App\Enums\RateLimiterName;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Health\HealthController;
use App\Http\Controllers\Tenancy\TenantController;
use App\Http\Middleware\EnsureOwnership;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

// Dependency health (database, redis) for load balancers/orchestrators.
Route::get('/health', [HealthController::class, 'show']);

Route::prefix('v1')->group(function (): void {
    // Public: registering a brand-new tenant has no tenant/auth context yet.
    Route::post('/tenants', [TenantController::class, 'store'])
        ->middleware('throttle:'.RateLimiterName::Registration->value);

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:'.RateLimiterName::Login->value);

    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->middleware('auth:sanctum');

    // Contracts under specs/001-multi-tenant-erp-core/contracts/.
    Route::middleware(['auth:sanctum', ResolveTenant::class, EnsureOwnership::class])
        ->group(base_path('routes/api_tenant.php'));
});
