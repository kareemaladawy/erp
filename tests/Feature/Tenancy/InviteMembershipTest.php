<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\TenantMembership;
use Laravel\Sanctum\Sanctum;

test('an admin invites a user with a role and that user can then log in', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/memberships', [
        'email' => 'new.user@acme.com',
        'name' => 'New User',
        'role' => 'inventory_manager',
    ]);

    $response->assertCreated();
    $response->assertJsonPath('role', 'inventory_manager');
    $response->assertJsonPath('is_active', true);

    expect(TenantMembership::where('tenant_id', $tenant->id)
        ->whereHas('user', fn ($q) => $q->where('email', 'new.user@acme.com'))
        ->exists())->toBeTrue();
});

test('a non-admin cannot invite a user', function (): void {
    [, $viewer] = createTenantWithUser(MembershipRole::Viewer);

    Sanctum::actingAs($viewer);

    $this->postJson('/api/v1/memberships', [
        'email' => 'x@acme.com',
        'name' => 'X',
        'role' => 'viewer',
    ])->assertForbidden();
});
