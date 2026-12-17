<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\TenantMembership;
use Laravel\Sanctum\Sanctum;

test('deactivating a membership blocks the very next request from that user', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    [, $member, $membership] = createTenantWithUser(MembershipRole::InventoryManager);
    $membership->update(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($admin);
    $this->patchJson("/api/v1/memberships/{$membership->id}", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('is_active', false);

    Sanctum::actingAs($member);
    $this->getJson('/api/v1/memberships')->assertForbidden();
});

test('an admin can change a membership role', function (): void {
    [$tenant, $admin] = createTenantWithUser(MembershipRole::Admin);
    [, , $membership] = createTenantWithUser(MembershipRole::Viewer);
    $membership->update(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($admin);

    $this->patchJson("/api/v1/memberships/{$membership->id}", ['role' => 'accountant'])
        ->assertOk()
        ->assertJsonPath('role', 'accountant');

    expect(TenantMembership::find($membership->id)->role)->toBe(MembershipRole::Accountant);
});
