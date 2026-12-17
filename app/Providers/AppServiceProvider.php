<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\RateLimiterName;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\PersonalAccessToken;
use App\Models\PurchaseOrder;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Warehouse;
use App\Policies\FinancePolicy;
use App\Policies\InventoryPolicy;
use App\Policies\MembershipPolicy;
use App\Policies\ProcurementPolicy;
use App\Services\Health\DatabaseHealthCheck;
use App\Services\Health\HealthService;
use App\Services\Health\RedisHealthCheck;
use App\Support\CurrentTenant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    private const string HEALTH_CHECKS_TAG = 'health.checks';

    private const int API_REQUESTS_PER_MINUTE = 120;

    private const int LOGIN_ATTEMPTS_PER_MINUTE = 5;

    private const int LOGIN_ATTEMPTS_PER_IP_PER_MINUTE = 20;

    private const int REGISTRATIONS_PER_HOUR = 10;

    private const int SENSITIVE_WRITES_PER_MINUTE = 30;

    public function register(): void
    {
        // Scoped: reset between requests and between queued jobs.
        $this->app->scoped(CurrentTenant::class);

        $this->app->tag([DatabaseHealthCheck::class, RedisHealthCheck::class], self::HEALTH_CHECKS_TAG);
        $this->app->bind(HealthService::class, fn (Application $app): HealthService => new HealthService(
            $app->tagged(self::HEALTH_CHECKS_TAG),
        ));
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Surface lazy loading (N+1) and silently discarded attributes
        // during development and tests instead of in production.
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->registerPolicies();
        $this->registerRateLimiters();
    }

    private function registerPolicies(): void
    {
        Gate::policy(TenantMembership::class, MembershipPolicy::class);
        Gate::policy(StockItem::class, InventoryPolicy::class);
        Gate::policy(Warehouse::class, InventoryPolicy::class);
        Gate::policy(Account::class, FinancePolicy::class);
        Gate::policy(Invoice::class, FinancePolicy::class);
        Gate::policy(Supplier::class, ProcurementPolicy::class);
        Gate::policy(PurchaseOrder::class, ProcurementPolicy::class);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for(RateLimiterName::Api->value, fn (Request $request): Limit => Limit::perMinute(self::API_REQUESTS_PER_MINUTE)
            ->by($this->userOrIp($request)));

        // Keyed by email + IP so one attacker cannot lock out a victim
        // from everywhere, and by IP alone to stop credential stuffing.
        RateLimiter::for(RateLimiterName::Login->value, fn (Request $request): array => [
            Limit::perMinute(self::LOGIN_ATTEMPTS_PER_MINUTE)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(self::LOGIN_ATTEMPTS_PER_IP_PER_MINUTE)->by((string) $request->ip()),
        ]);

        RateLimiter::for(RateLimiterName::Registration->value, fn (Request $request): Limit => Limit::perHour(self::REGISTRATIONS_PER_HOUR)
            ->by((string) $request->ip()));

        RateLimiter::for(RateLimiterName::SensitiveWrite->value, fn (Request $request): Limit => Limit::perMinute(self::SENSITIVE_WRITES_PER_MINUTE)
            ->by($this->userOrIp($request)));
    }

    private function userOrIp(Request $request): string
    {
        $user = $request->user();

        return $user instanceof User ? 'user:'.$user->id : 'ip:'.$request->ip();
    }
}
