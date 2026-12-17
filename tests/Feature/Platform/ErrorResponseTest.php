<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Enums\MembershipRole;
use App\Support\HttpHeader;
use Laravel\Sanctum\Sanctum;

test('every response carries a correlation id, echoing a valid incoming one', function (): void {
    $this->getJson('/api/v1/memberships', [HttpHeader::CORRELATION_ID => 'trace-abc-123'])
        ->assertHeader(HttpHeader::CORRELATION_ID, 'trace-abc-123');

    $generated = $this->getJson('/api/v1/memberships')->headers->get(HttpHeader::CORRELATION_ID);
    expect($generated)->toBeString()->not->toBeEmpty();
});

test('a malformed incoming correlation id is replaced', function (): void {
    $header = $this->getJson('/api/v1/memberships', [HttpHeader::CORRELATION_ID => "bad id\n"])
        ->headers->get(HttpHeader::CORRELATION_ID);

    expect($header)->not->toBe("bad id\n");
});

test('unauthenticated requests get the uniform error envelope', function (): void {
    $response = $this->getJson('/api/v1/memberships', [HttpHeader::CORRELATION_ID => 'corr-1']);

    $response->assertUnauthorized()
        ->assertJsonPath('error.code', ErrorCode::Unauthenticated->value)
        ->assertJsonPath('correlation_id', 'corr-1')
        ->assertJsonStructure(['error' => ['code', 'message', 'details'], 'correlation_id']);
});

test('a role without permission gets FORBIDDEN', function (): void {
    [, $viewer] = createTenantWithUser(MembershipRole::Viewer);
    Sanctum::actingAs($viewer);

    $this->postJson('/api/v1/warehouses', ['name' => 'Main'])
        ->assertForbidden()
        ->assertJsonPath('error.code', ErrorCode::Forbidden->value);
});

test('a user without an active membership gets NO_ACTIVE_MEMBERSHIP', function (): void {
    [, $user] = createTenantWithUser(MembershipRole::Admin, isActive: false);
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/memberships')
        ->assertForbidden()
        ->assertJsonPath('error.code', ErrorCode::NoActiveMembership->value);
});

test('a missing record gets RESOURCE_NOT_FOUND', function (): void {
    [, $admin] = createTenantWithUser();
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/invoices/999999')
        ->assertNotFound()
        ->assertJsonPath('error.code', ErrorCode::ResourceNotFound->value);
});
