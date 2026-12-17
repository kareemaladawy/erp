<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\DTOs\Auth\AuthTokenData;
use App\DTOs\Auth\LoginData;
use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthService
{
    private const int DUMMY_PASSWORD_LENGTH = 40;

    private ?string $dummyHash = null;

    public function __construct(
        private readonly UserService $users,
        private readonly Hasher $hasher,
        private readonly Config $config,
    ) {}

    /**
     * A password hash comparison always runs, even when no user has this
     * email, so response timing does not reveal which emails exist.
     *
     * @throws InvalidCredentialsException
     */
    public function login(LoginData $data): AuthTokenData
    {
        $user = $this->users->findByEmail($data->email);

        $passwordMatches = $this->hasher->check($data->password, $user !== null ? $user->password : $this->dummyHash());

        if ($user === null || ! $passwordMatches) {
            Log::warning('auth.login.failed');

            throw new InvalidCredentialsException;
        }

        $expiresAt = now()->addMinutes((int) $this->config->get('auth.token_ttl_minutes'));
        $token = $user->createToken($data->deviceName, expiresAt: $expiresAt);

        Log::info('auth.login.succeeded', ['user_id' => $user->id]);

        return new AuthTokenData($token->plainTextToken, $expiresAt);
    }

    public function logout(User $user): void
    {
        // API requests authenticate with bearer tokens only (no session
        // guard), so the current token is always a persisted token.
        $user->currentAccessToken()->delete();
    }

    /**
     * Hash computed with the currently configured cost, so the dummy
     * comparison costs the same as a real one. Memoized per process.
     */
    private function dummyHash(): string
    {
        return $this->dummyHash ??= $this->hasher->make(Str::random(self::DUMMY_PASSWORD_LENGTH));
    }
}
