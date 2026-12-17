<?php

declare(strict_types=1);

namespace App\Repositories\Inventory;

use App\DTOs\Inventory\CreateWarehouseData;
use App\Models\Warehouse;

class WarehouseRepository
{
    public function create(int $tenantId, CreateWarehouseData $data): Warehouse
    {
        return Warehouse::query()->create([
            'tenant_id' => $tenantId,
            'name' => $data->name,
            'is_active' => true,
        ]);
    }
}
