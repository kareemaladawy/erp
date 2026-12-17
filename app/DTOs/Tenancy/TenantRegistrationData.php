<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use JsonSerializable;

final readonly class TenantRegistrationData implements JsonSerializable
{
    public function __construct(
        public TenantData $tenant,
        public UserSummaryData $user,
    ) {}

    /**
     * @return array{tenant: TenantData, user: UserSummaryData}
     */
    public function jsonSerialize(): array
    {
        return ['tenant' => $this->tenant, 'user' => $this->user];
    }
}
