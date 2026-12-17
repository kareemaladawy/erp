<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Enums\MembershipRole;
use App\Models\TenantMembership;
use App\Models\User;

test('registering a new tenant creates an isolated workspace with its admin as first member', function (): void {
    $response = $this->postJson('/api/v1/tenants', [
        'company_name' => 'Acme Co',
        'admin_name' => 'Jane Doe',
        'admin_email' => 'jane@acme.com',
        'password' => 'password123',
    ]);

    $response->assertCreated();
    $response->assertJsonPath('tenant.name', 'Acme Co');
    $response->assertJsonPath('tenant.status', 'active');
    $response->assertJsonPath('user.email', 'jane@acme.com');

    $user = User::where('email', 'jane@acme.com')->firstOrFail();

    expect(TenantMembership::where('user_id', $user->id)->first())
        ->role->toBe(MembershipRole::Admin)
        ->is_active->toBeTrue();
});

test('registering a tenant requires a company name and admin email', function (): void {
    $response = $this->postJson('/api/v1/tenants', []);

    $response->assertUnprocessable();
    $response->assertJsonPath('error.code', ErrorCode::ValidationFailed->value);
    $response->assertJsonValidationErrors(['company_name', 'admin_email', 'admin_name', 'password'], 'error.details.fields');
});
