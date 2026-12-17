<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\DTOs\Finance\RecordPaymentData;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount_minor_units' => ['required', 'integer', 'min:1'],
        ];
    }

    public function toData(): RecordPaymentData
    {
        return new RecordPaymentData($this->integer('amount_minor_units'));
    }
}
