<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use App\DTOs\Procurement\CreatePurchaseOrderData;
use App\DTOs\Procurement\PurchaseOrderLineInputData;
use App\Support\CurrentTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseOrderRequest extends FormRequest
{
    private const int MAX_LINES = 200;

    /**
     * @return array<string, mixed>
     */
    public function rules(CurrentTenant $currentTenant): array
    {
        $tenantId = $currentTenant->id();

        return [
            'supplier_id' => [
                'required', 'integer',
                Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)->where('is_active', true),
            ],
            'lines' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINES],
            // Edge Cases (spec.md): a deactivated stock item must not be
            // selectable on a new purchase order.
            'lines.*.stock_item_id' => [
                'required', 'integer',
                Rule::exists('stock_items', 'id')->where('tenant_id', $tenantId)->where('is_active', true),
            ],
            'lines.*.ordered_quantity' => ['required', 'integer', 'min:1'],
            'lines.*.unit_price_minor_units' => ['required', 'integer', 'min:0'],
            'lines.*.destination_warehouse_id' => [
                'required', 'integer',
                Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId),
            ],
        ];
    }

    public function toData(): CreatePurchaseOrderData
    {
        /** @var list<array{stock_item_id: int|string, ordered_quantity: int|string, unit_price_minor_units: int|string, destination_warehouse_id: int|string}> $lines */
        $lines = $this->validated('lines');

        return new CreatePurchaseOrderData(
            supplierId: $this->integer('supplier_id'),
            lines: array_map(static fn (array $line): PurchaseOrderLineInputData => new PurchaseOrderLineInputData(
                stockItemId: (int) $line['stock_item_id'],
                orderedQuantity: (int) $line['ordered_quantity'],
                unitPriceMinorUnits: (int) $line['unit_price_minor_units'],
                destinationWarehouseId: (int) $line['destination_warehouse_id'],
            ), $lines),
        );
    }
}
