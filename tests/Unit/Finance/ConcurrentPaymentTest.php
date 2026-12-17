<?php

declare(strict_types=1);

use App\DTOs\Finance\IssueInvoiceData;
use App\DTOs\Finance\RecordPaymentData;
use App\Enums\InvoiceDirection;
use App\Exceptions\OverpaymentException;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\FinanceService;

/**
 * spec.md Edge Cases: concurrent updates to the same balance must not be
 * lost. FinanceService::recordPayment() re-reads the invoice row with
 * lockForUpdate() inside its own transaction rather than trusting the
 * caller's possibly-stale in-memory copy.
 */
test('recording a payment always re-reads the current outstanding balance instead of a stale snapshot', function (): void {
    actAsTenantMember(Tenant::factory()->create(), User::factory()->create());

    $service = app(FinanceService::class);

    $invoice = $service->issueInvoice(new IssueInvoiceData(InvoiceDirection::Receivable, 'Customer A', 100000));

    // Two "concurrent" requests both loaded the invoice while it was fully
    // outstanding, then each attempts to pay 60000 (sum > total).
    $staleCopyA = Invoice::findOrFail($invoice->id);
    $staleCopyB = Invoice::findOrFail($invoice->id);

    $service->recordPayment($staleCopyA, new RecordPaymentData(60000));

    expect(fn () => $service->recordPayment($staleCopyB, new RecordPaymentData(60000)))
        ->toThrow(OverpaymentException::class);

    expect(Invoice::findOrFail($invoice->id)->outstanding_amount_minor_units)->toBe(40000);
});
