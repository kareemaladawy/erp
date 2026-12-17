<?php

declare(strict_types=1);

namespace App\Repositories\Procurement;

use App\DTOs\Procurement\CreateSupplierData;
use App\Models\Supplier;

class SupplierRepository
{
    public function create(int $tenantId, CreateSupplierData $data): Supplier
    {
        return Supplier::query()->create([
            'tenant_id' => $tenantId,
            'name' => $data->name,
            'is_active' => true,
        ]);
    }

    public function deactivate(Supplier $supplier): Supplier
    {
        $supplier->update(['is_active' => false]);

        return $supplier;
    }
}
