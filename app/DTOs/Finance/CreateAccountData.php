<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

use App\Enums\AccountType;

final readonly class CreateAccountData
{
    public function __construct(
        public string $name,
        public AccountType $type,
    ) {}
}
