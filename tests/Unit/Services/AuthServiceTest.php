<?php

declare(strict_types=1);

use App\DTOs\Auth\LoginData;
use App\Exceptions\InvalidCredentialsException;
use App\Services\Identity\AuthService;
use App\Services\Identity\UserService;
use Illuminate\Contracts\Hashing\Hasher;

test('login with an unknown email still runs a password hash comparison', function (): void {
    $users = Mockery::mock(UserService::class);
    $users->shouldReceive('findByEmail')->once()->with('ghost@example.com')->andReturnNull();

    $hasher = Mockery::mock(Hasher::class);
    $hasher->shouldReceive('make')->once()->andReturn('dummy-hash');
    $hasher->shouldReceive('check')->once()->with('secret-password', 'dummy-hash')->andReturnFalse();

    $service = new AuthService($users, $hasher, config());

    expect(fn () => $service->login(new LoginData('ghost@example.com', 'secret-password', 'cli')))
        ->toThrow(InvalidCredentialsException::class);
});
