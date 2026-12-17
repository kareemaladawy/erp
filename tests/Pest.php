<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\Account;
use App\Models\StockItem;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\Finance\LedgerEntryRepository;
use App\Repositories\Inventory\StockMovementRepository;
use App\Support\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Creates a tenant with an active membership for a fresh user and returns
 * [tenant, user, membership]. Shared across Tenancy/Inventory/Finance/
 * Procurement feature tests to stand up tenant-scoped fixtures quickly.
 *
 * @return array{0: Tenant, 1: User, 2: TenantMembership}
 */
function createTenantWithUser(MembershipRole $role = MembershipRole::Admin, bool $isActive = true): array
{
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create();
    $membership = TenantMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'role' => $role,
        'is_active' => $isActive,
    ]);

    return [$tenant, $user, $membership];
}

/**
 * Sets the tenant context the way ResolveTenant does for HTTP requests,
 * for tests that call services directly.
 */
function actAsTenantMember(Tenant $tenant, User $user, MembershipRole $role = MembershipRole::Admin): void
{
    test()->actingAs($user);

    app(CurrentTenant::class)->set($tenant, TenantMembership::factory()->make([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'role' => $role,
    ]));
}

function onHandAt(StockItem $item, Warehouse $warehouse): int
{
    return app(StockMovementRepository::class)->onHandAt($item->id, $warehouse->id);
}

function accountBalance(Account $account): int
{
    return app(LedgerEntryRepository::class)->balanceOf($account->id);
}
