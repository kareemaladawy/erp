<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

use App\Enums\InvoiceDirection;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use JsonSerializable;

final readonly class InvoiceData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public InvoiceDirection $direction,
        public string $counterpartyName,
        public int $totalAmountMinorUnits,
        public int $outstandingAmountMinorUnits,
        public InvoiceStatus $status,
    ) {}

    public static function fromModel(Invoice $invoice): self
    {
        return new self(
            id: $invoice->id,
            direction: $invoice->direction,
            counterpartyName: $invoice->counterparty_name,
            totalAmountMinorUnits: $invoice->total_amount_minor_units,
            outstandingAmountMinorUnits: $invoice->outstanding_amount_minor_units,
            status: $invoice->status,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'direction' => $this->direction->value,
            'counterparty_name' => $this->counterpartyName,
            'total_amount_minor_units' => $this->totalAmountMinorUnits,
            'outstanding_amount_minor_units' => $this->outstandingAmountMinorUnits,
            'status' => $this->status->value,
        ];
    }
}
