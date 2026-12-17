<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use App\Enums\MembershipRole;

final readonly class InviteMemberData
{
    public function __construct(
        public string $email,
        public string $name,
        public MembershipRole $role,
    ) {}
}
