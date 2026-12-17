<?php

declare(strict_types=1);

use App\Enums\ErrorCode;
use App\Models\User;

test('valid credentials return a bearer token that authenticates tenant requests', function (): void {
    [, $admin] = createTenantWithUser();

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
        'device_name' => 'cli',
    ])->assertOk()->assertJsonStructure(['token', 'token_type', 'expires_at'])->json('token');

    $this->withToken($token)->getJson('/api/v1/memberships')->assertOk();
});

test('a wrong password is rejected with INVALID_CREDENTIALS', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password', 'device_name' => 'cli'])
        ->assertUnauthorized()
        ->assertJsonPath('error.code', ErrorCode::InvalidCredentials->value);
});

test('an unknown email gets the same response as a wrong password', function (): void {
    $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'whatever-123', 'device_name' => 'cli'])
        ->assertUnauthorized()
        ->assertJsonPath('error.code', ErrorCode::InvalidCredentials->value);
});

test('login attempts are rate limited per email and ip', function (): void {
    $payload = ['email' => 'target@example.com', 'password' => 'guess', 'device_name' => 'cli'];

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/login', $payload)->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', $payload)
        ->assertTooManyRequests()
        ->assertJsonPath('error.code', ErrorCode::TooManyRequests->value);
});

test('logout revokes the token used for the request', function (): void {
    [, $admin] = createTenantWithUser();
    $token = $admin->createToken('cli')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect($admin->tokens()->count())->toBe(0);
});
