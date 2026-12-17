<?php

declare(strict_types=1);

namespace App\Http\Requests\Procurement;

use App\DTOs\Procurement\RecordReceiptData;
use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function toData(): RecordReceiptData
    {
        return new RecordReceiptData($this->integer('quantity'));
    }
}
