<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use App\DTOs\Procurement\CreateSupplierData;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.FieldLength::SUPPLIER_NAME],
        ];
    }

    public function toData(): CreateSupplierData
    {
        return new CreateSupplierData($this->string('name')->toString());
    }
}
