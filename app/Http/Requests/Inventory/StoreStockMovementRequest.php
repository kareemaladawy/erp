<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\DTOs\Inventory\RecordStockMovementData;
use App\Enums\StockMovementType;
use App\Support\CurrentTenant;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(CurrentTenant $currentTenant): array
    {
        $tenantId = $currentTenant->id();

        return [
            'type' => ['required', Rule::enum(StockMovementType::class)],
            'stock_item_id' => ['required', 'integer', Rule::exists('stock_items', 'id')->where('tenant_id', $tenantId)],
            // data-model.md § StockMovement.quantity: always positive.
            'quantity' => ['required', 'integer', 'min:1'],
            // Receipt needs to_, issue needs from_, transfer needs both.
            'from_warehouse_id' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('type'), StockMovementType::valuesRequiringSource(), true)),
                'nullable', 'integer', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId),
            ],
            'to_warehouse_id' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('type'), StockMovementType::valuesRequiringDestination(), true)),
                'nullable', 'integer', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId),
            ],
            'source_reference' => ['nullable', 'string', 'max:'.FieldLength::SOURCE_REFERENCE],
        ];
    }

    public function toData(): RecordStockMovementData
    {
        $type = $this->enum('type', StockMovementType::class) ?? StockMovementType::Receipt;

        return new RecordStockMovementData(
            type: $type,
            stockItemId: $this->integer('stock_item_id'),
            quantity: $this->integer('quantity'),
            fromWarehouseId: $type->requiresSourceWarehouse() ? $this->integer('from_warehouse_id') : null,
            toWarehouseId: $type->requiresDestinationWarehouse() ? $this->integer('to_warehouse_id') : null,
            sourceReference: $this->filled('source_reference') ? $this->string('source_reference')->toString() : null,
        );
    }
}
