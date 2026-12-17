<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

use App\Enums\AccountType;
use App\Models\Account;
use JsonSerializable;

final readonly class AccountData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public AccountType $type,
        public bool $isActive,
        public int $balanceMinorUnits,
    ) {}

    public static function fromModel(Account $account, int $balanceMinorUnits): self
    {
        return new self($account->id, $account->name, $account->type, $account->is_active, $balanceMinorUnits);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'is_active' => $this->isActive,
            'balance_minor_units' => $this->balanceMinorUnits,
        ];
    }
}
