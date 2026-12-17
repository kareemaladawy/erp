<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use App\Models\User;
use JsonSerializable;

final readonly class UserSummaryData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self($user->id, $user->name, $user->email);
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'email' => $this->email];
    }
}
