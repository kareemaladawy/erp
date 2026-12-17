<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use App\DTOs\Inventory\CreateWarehouseData;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;

class StoreWarehouseRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.FieldLength::WAREHOUSE_NAME],
        ];
    }

    public function toData(): CreateWarehouseData
    {
        return new CreateWarehouseData($this->string('name')->toString());
    }
}
