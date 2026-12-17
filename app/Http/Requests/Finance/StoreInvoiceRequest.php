<?php

declare(strict_types=1);

namespace App\Http\Requests\Finance;

use App\DTOs\Finance\IssueInvoiceData;
use App\Enums\InvoiceDirection;
use App\Support\FieldLength;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::enum(InvoiceDirection::class)],
            'counterparty_name' => ['required', 'string', 'max:'.FieldLength::COUNTERPARTY_NAME],
            'total_amount_minor_units' => ['required', 'integer', 'min:1'],
        ];
    }

    public function toData(): IssueInvoiceData
    {
        return new IssueInvoiceData(
            direction: $this->enum('direction', InvoiceDirection::class) ?? InvoiceDirection::Receivable,
            counterpartyName: $this->string('counterparty_name')->toString(),
            totalAmountMinorUnits: $this->integer('total_amount_minor_units'),
        );
    }
}
