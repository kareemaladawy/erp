<?php

declare(strict_types=1);

namespace App\Repositories\Finance;

use App\DTOs\Finance\IssueInvoiceData;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;

class InvoiceRepository
{
    public function create(int $tenantId, IssueInvoiceData $data): Invoice
    {
        return Invoice::query()->create([
            'tenant_id' => $tenantId,
            'direction' => $data->direction,
            'counterparty_name' => $data->counterpartyName,
            'total_amount_minor_units' => $data->totalAmountMinorUnits,
            'outstanding_amount_minor_units' => $data->totalAmountMinorUnits,
            'status' => InvoiceStatus::Outstanding,
        ]);
    }

    /**
     * Re-reads the row under a lock so concurrent payments never act on a
     * stale outstanding balance.
     */
    public function findForUpdate(int $id): ?Invoice
    {
        return Invoice::query()->lockForUpdate()->find($id);
    }

    public function applyPayment(Invoice $invoice, int $outstandingMinorUnits, InvoiceStatus $status): Invoice
    {
        $invoice->update([
            'outstanding_amount_minor_units' => $outstandingMinorUnits,
            'status' => $status,
        ]);

        return $invoice;
    }
}
