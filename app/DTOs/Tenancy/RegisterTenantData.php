<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use SensitiveParameter;

final readonly class RegisterTenantData
{
    public function __construct(
        public string $companyName,
        public string $adminName,
        public string $adminEmail,
        #[SensitiveParameter] public string $password,
    ) {}
}
