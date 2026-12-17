<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\DTOs\Inventory\CreateStockItemData;
use App\Support\CurrentTenant;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockItemRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(CurrentTenant $currentTenant): array
    {
        return [
            // data-model.md § StockItem.code: unique within tenant.
            'code' => [
                'required', 'string', 'max:'.FieldLength::STOCK_ITEM_CODE,
                Rule::unique('stock_items', 'code')->where('tenant_id', $currentTenant->id()),
            ],
            'description' => ['required', 'string', 'max:'.FieldLength::STOCK_ITEM_DESCRIPTION],
            'unit_of_measure' => ['required', 'string', 'max:'.FieldLength::UNIT_OF_MEASURE],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function toData(): CreateStockItemData
    {
        return new CreateStockItemData(
            code: $this->string('code')->toString(),
            description: $this->string('description')->toString(),
            unitOfMeasure: $this->string('unit_of_measure')->toString(),
            lowStockThreshold: $this->filled('low_stock_threshold') ? $this->integer('low_stock_threshold') : null,
        );
    }
}
