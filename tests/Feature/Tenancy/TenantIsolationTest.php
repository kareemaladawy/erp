<?php

declare(strict_types=1);

use App\Enums\MembershipRole;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('a user in one tenant cannot list or see members of another tenant', function (): void {
    [$tenantA, $adminA] = createTenantWithUser(MembershipRole::Admin);
    [$tenantB, $adminB] = createTenantWithUser(MembershipRole::Admin);

    Sanctum::actingAs($adminA);

    $response = $this->getJson('/api/v1/memberships');

    $response->assertOk();
    $emails = collect($response->json('data'))->pluck('user.email');

    expect($emails)->toContain($adminA->email);
    expect($emails)->not->toContain($adminB->email);
});

test('a user without any tenant membership is denied access', function (): void {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/memberships')->assertForbidden();
});
