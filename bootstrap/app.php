<?php

declare(strict_types=1);

use App\Enums\RateLimiterName;
use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\EnsureOwnership;
use App\Http\Middleware\LogRequest;
use App\Http\Middleware\ResolveTenant;
use App\Support\ContextKey;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Context;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Correlation id first, so every later log line carries it.
        $middleware->prepend(AssignCorrelationId::class);
        $middleware->appendToGroup('api', LogRequest::class);
        $middleware->throttleApi(RateLimiterName::Api->value);

        // Tenant must be resolved before route-model binding (so bound
        // models are tenant-scoped); ownership is checked right after it.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolveTenant::class);
        $middleware->appendToPriorityList(after: SubstituteBindings::class, append: EnsureOwnership::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates();

        // Formal context on every reported error (in addition to the stack
        // trace and Context's correlation/tenant/user ids).
        // Guarded: a boot failure (e.g. a missing env var) must surface its
        // own message rather than fail here on unbooted facades.
        $exceptions->context(fn (): array => app()->isBooted() ? [
            'correlation_id' => Context::get(ContextKey::CORRELATION_ID),
            'url' => request()->fullUrl(),
            'method' => request()->method(),
        ] : []);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return app(ApiExceptionRenderer::class)->render($exception);
            }

            return null;
        });
    })->create();
