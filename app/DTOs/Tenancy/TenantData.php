<?php

declare(strict_types=1);

namespace App\DTOs\Tenancy;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use JsonSerializable;

final readonly class TenantData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $name,
        public TenantStatus $status,
    ) {}

    public static function fromModel(Tenant $tenant): self
    {
        return new self($tenant->id, $tenant->name, $tenant->status);
    }

    /**
     * @return array{id: int, name: string, status: string}
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'status' => $this->status->value];
    }
}
