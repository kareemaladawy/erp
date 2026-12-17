<?php

declare(strict_types=1);

namespace App\DTOs\Auth;

use Carbon\CarbonInterface;
use JsonSerializable;

final readonly class AuthTokenData implements JsonSerializable
{
    public function __construct(
        public string $token,
        public CarbonInterface $expiresAt,
    ) {}

    /**
     * @return array{token: string, token_type: string, expires_at: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'token' => $this->token,
            'token_type' => 'Bearer',
            'expires_at' => $this->expiresAt->toIso8601String(),
        ];
    }
}
