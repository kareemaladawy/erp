<?php

declare(strict_types=1);

namespace App\DTOs\Finance;

use App\Models\Invoice;
use App\Models\Payment;
use JsonSerializable;

/**
 * A recorded payment together with the invoice it settled, so clients get
 * the updated outstanding amount and status without a second request
 * (contracts/finance.md).
 */
final readonly class PaymentData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public int $amountMinorUnits,
        public InvoiceData $invoice,
    ) {}

    public static function fromModels(Payment $payment, Invoice $invoice): self
    {
        return new self($payment->id, $payment->amount_minor_units, InvoiceData::fromModel($invoice));
    }

    /**
     * @return array{id: int, amount_minor_units: int, invoice: InvoiceData}
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'amount_minor_units' => $this->amountMinorUnits,
            'invoice' => $this->invoice,
        ];
    }
}
